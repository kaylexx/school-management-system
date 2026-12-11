<?php
session_start();

// Check if user is logged in and is a teacher
if (!isset($_SESSION['userID']) || $_SESSION['categoryID'] != 3) {
    header('Location: ../index.php');
    exit();
}

$teacherID = $_SESSION['userID'];
$teacherName = $_SESSION['firstName'] . ' ' . $_SESSION['surName'];

// Database connection
require_once('../../essentials/config.php');

// Include SMS functions
require_once('sms_functions.php');

// Get today's schedule for this specific teacher from teacherschedule table
$currentDay = date('l'); // Get current day (Monday, Tuesday, etc.)
$autoAbsenceConfig = [];

try {
    // Query teacherschedule to get only today's classes for this teacher
    $sql = "SELECT ts.*, s.subjectName, c.className
            FROM teacherschedule ts
            INNER JOIN subjects s ON ts.subjectID = s.subjectID
            INNER JOIN classtable c ON ts.classID = c.classID
            WHERE ts.teacherID = :teacherID 
            AND ts.dayOfWeek = :currentDay
            ORDER BY ts.period";
    
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':teacherID', $teacherID);
    $stmt->bindParam(':currentDay', $currentDay);
    $stmt->execute();
    $todaysClasses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Build autoAbsenceConfig array only for periods where teacher has classes today
    foreach ($todaysClasses as $class) {
        $period = $class['period'];
        $startTime = substr($class['startTime'], 0, 5); // Format HH:MM
        
        // Calculate mark_after time (10 minutes after start)
        $startMinutes = (int)substr($startTime, 0, 2) * 60 + (int)substr($startTime, 3, 2);
        $markAfterMinutes = $startMinutes + 10;
        $markAfterHour = intval($markAfterMinutes / 60);
        $markAfterMin = $markAfterMinutes % 60;
        $markAfterTime = sprintf('%02d:%02d', $markAfterHour, $markAfterMin);
        
        $autoAbsenceConfig[$period] = [
            'start' => $startTime,
            'mark_after' => $markAfterTime,
            'subject' => $class['subjectName'],
            'room' => $class['className'] ?: 'Room ' . $class['classID'],
            'classID' => $class['classID'],
            'subjectID' => $class['subjectID']
        ];
    }
} catch (PDOException $e) {
    error_log("Error getting teacher schedule: " . $e->getMessage());
    // Continue with empty config if there's an error
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'run_auto_absence':
            echo json_encode(runAutoAbsence());
            exit;
            
        case 'get_attendance_status':
            echo json_encode(getAttendanceStatus());
            exit;
            
        case 'manual_override':
            echo json_encode(handleManualOverride());
            exit;
    }
}

function getCurrentPeriod() {
    $currentHour = date('H');
    $currentMinute = date('i');
    $currentTime = $currentHour * 60 + $currentMinute;
    
    // Updated to match new teacherschedule (4 periods, 45-minute classes)
    if ($currentTime >= 540 && $currentTime < 585) return ['period' => '1st', 'time' => '9:00 - 9:45 AM'];
    elseif ($currentTime >= 600 && $currentTime < 645) return ['period' => '2nd', 'time' => '10:00 - 10:45 AM'];
    elseif ($currentTime >= 660 && $currentTime < 705) return ['period' => '3rd', 'time' => '11:00 - 11:45 AM'];
    elseif ($currentTime >= 720 && $currentTime < 765) return ['period' => '4th', 'time' => '12:00 - 12:45 PM'];
    else return ['period' => 'No Class', 'time' => 'Outside class hours'];
}

function runAutoAbsence() {
    global $dbh, $teacherID, $autoAbsenceConfig;
    
    $currentDate = date('Y-m-d');
    $currentTime = date('H:i');
    $currentPeriod = null;
    
    // Determine which period to process based on current time
    foreach ($autoAbsenceConfig as $period => $config) {
        if ($currentTime >= $config['mark_after']) {
            $currentPeriod = $period;
        }
    }
    
    if (!$currentPeriod) {
        return [
            'success' => false,
            'message' => 'No period ready for auto-absence marking. Current time: ' . $currentTime
        ];
    }
    
    try {
        // First check if teacher has a class scheduled for this period today
        $currentDay = date('l'); // Get current day (Monday, Tuesday, etc.)
        
        $sql = "SELECT ts.*, s.subjectName, c.className
                FROM teacherschedule ts
                INNER JOIN subjects s ON ts.subjectID = s.subjectID
                INNER JOIN classtable c ON ts.classID = c.classID
                WHERE ts.teacherID = :teacherID 
                AND ts.dayOfWeek = :currentDay 
                AND ts.period = :period";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':teacherID', $teacherID);
        $stmt->bindParam(':currentDay', $currentDay);
        $stmt->bindParam(':period', $currentPeriod);
        $stmt->execute();
        $teacherClass = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$teacherClass) {
            return [
                'success' => false,
                'message' => 'No class scheduled for ' . $currentPeriod . ' period on ' . $currentDay
            ];
        }
        
        // Get ALL students assigned to this teacher - no need for studentschedule
        // The teacher is holding the class, so all their students should be marked
        $sql = "SELECT DISTINCT u.userID, u.firstName, u.surName, u.phone as studentPhone
                FROM teacherstudenttable ts
                INNER JOIN usertable u ON ts.studentID = u.userID
                WHERE ts.teacherID = :teacherID
                ORDER BY u.firstName, u.surName";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':teacherID', $teacherID);
        $stmt->execute();
        $allStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($allStudents)) {
            return [
                'success' => false,
                'message' => 'No students found for this teacher'
            ];
        }
        
        // Check which students already have attendance marked for this period today
        $sql = "SELECT DISTINCT a.studentID 
                FROM attendance a
                INNER JOIN teacherstudenttable ts ON a.studentID = ts.studentID
                WHERE ts.teacherID = :teacherID 
                AND a.date = :currentDate 
                AND a.period = :period";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':teacherID', $teacherID);
        $stmt->bindParam(':currentDate', $currentDate);
        $stmt->bindParam(':period', $currentPeriod);
        $stmt->execute();
        $markedStudents = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Find students who haven't been marked yet
        $unmarkedStudents = [];
        foreach ($allStudents as $student) {
            if (!in_array($student['userID'], $markedStudents)) {
                $unmarkedStudents[] = $student;
            }
        }
        
        if (empty($unmarkedStudents)) {
            return [
                'success' => true,
                'message' => 'All students already marked for ' . $currentPeriod . ' period',
                'marked_count' => 0,
                'total_students' => count($allStudents)
            ];
        }
        
        // Mark unmarked students as absent
        $markedCount = 0;
        $smsResults = [];
        $markedAt = date('Y-m-d H:i:s');
        $classID = 1; // Default class ID
        
        foreach ($unmarkedStudents as $student) {
            try {
                // Insert attendance record (same structure as attendance.php)
                $sql = "INSERT INTO attendance (studentID, teacherID, classID, status, date, period, notes, marked_at) 
                        VALUES (:studentID, :teacherID, :classID, :status, :date, :period, :notes, :marked_at)";
                
                $stmt = $dbh->prepare($sql);
                $stmt->execute([
                    ':studentID' => $student['userID'],
                    ':teacherID' => $teacherID,
                    ':classID' => $classID,
                    ':status' => 'absent',
                    ':date' => $currentDate,
                    ':period' => $currentPeriod,
                    ':notes' => 'Auto-marked absent - not present 10 minutes after class start',
                    ':marked_at' => $markedAt
                ]);
                
                $markedCount++;
                
                // Send SMS notification to parent (same as attendance.php)
                try {
                    $smsResult = sendAbsenceNotification($student['userID'], $currentPeriod, $teacherID, $dbh);
                    $smsResults[] = $smsResult;
                } catch (Exception $smsError) {
                    error_log("SMS error for student {$student['userID']}: " . $smsError->getMessage());
                    $smsResults[] = [
                        'success' => false,
                        'sms_sent' => false,
                        'message' => 'SMS error: ' . $smsError->getMessage()
                    ];
                }
                
            } catch (PDOException $e) {
                error_log("Error marking student {$student['userID']} absent: " . $e->getMessage());
            }
        }
        
        // Count SMS results (same logic as attendance.php)
        $smsCount = count(array_filter($smsResults, function($r) { return $r['sms_sent']; }));
        $smsFailedCount = count(array_filter($smsResults, function($r) { return !$r['sms_sent'] && isset($r['sms_sent']); }));
        
        $responseMessage = "Auto-absence completed for {$currentPeriod} period. Marked {$markedCount} students absent.";
        if ($smsCount > 0) {
            $responseMessage .= " SMS notifications " . notify_outcome_label() . " for {$smsCount} parents.";
        }
        if ($smsFailedCount > 0) {
            $responseMessage .= " {$smsFailedCount} SMS notifications failed.";
        }
        
        return [
            'success' => true,
            'message' => $responseMessage,
            'period' => $currentPeriod,
            'marked_count' => $markedCount,
            'total_students' => count($allStudents),
            'sms_results' => $smsResults
        ];
        
    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ];
    }
}

function getAttendanceStatus() {
    global $dbh, $teacherID;
    
    $currentDate = date('Y-m-d');
    $currentPeriod = getCurrentPeriod();
    
    try {
        // Get attendance summary for today
        $sql = "SELECT 
                    COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present,
                    COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent,
                    COUNT(CASE WHEN a.status = 'late' THEN 1 END) as late,
                    COUNT(*) as total
                FROM attendance a
                INNER JOIN teacherstudenttable ts ON a.studentID = ts.studentID
                WHERE ts.teacherID = :teacherID AND a.date = :currentDate";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':teacherID', $teacherID);
        $stmt->bindParam(':currentDate', $currentDate);
        $stmt->execute();
        $attendanceStats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get total students for this teacher
        $sql = "SELECT COUNT(*) as total FROM teacherstudenttable WHERE teacherID = :teacherID";
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':teacherID', $teacherID);
        $stmt->execute();
        $totalStudents = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        return [
            'success' => true,
            'current_period' => $currentPeriod,
            'attendance_stats' => $attendanceStats,
            'total_students' => $totalStudents,
            'current_time' => date('H:i')
        ];
        
    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ];
    }
}

function handleManualOverride() {
    global $dbh, $teacherID;
    
    if (!isset($_POST['student_id']) || !isset($_POST['status'])) {
        return [
            'success' => false,
            'message' => 'Missing required parameters'
        ];
    }
    
    $studentID = (int)$_POST['student_id'];
    $status = $_POST['status'];
    $period = $_POST['period'] ?? getCurrentPeriod()['period'];
    $currentDate = date('Y-m-d');
    $markedAt = date('Y-m-d H:i:s');
    $classID = 1;
    
    try {
        // Check if attendance already exists for this student/period/date
        $sql = "SELECT id FROM attendance 
                WHERE studentID = :studentID AND date = :date AND period = :period";
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            ':studentID' => $studentID,
            ':date' => $currentDate,
            ':period' => $period
        ]);
        
        if ($stmt->fetch()) {
            // Update existing record
            $sql = "UPDATE attendance 
                    SET status = :status, notes = :notes, marked_at = :marked_at
                    WHERE studentID = :studentID AND date = :date AND period = :period";
            $stmt = $dbh->prepare($sql);
            $stmt->execute([
                ':status' => $status,
                ':notes' => 'Manual override by teacher',
                ':marked_at' => $markedAt,
                ':studentID' => $studentID,
                ':date' => $currentDate,
                ':period' => $period
            ]);
        } else {
            // Insert new record
            $sql = "INSERT INTO attendance (studentID, teacherID, classID, status, date, period, notes, marked_at) 
                    VALUES (:studentID, :teacherID, :classID, :status, :date, :period, :notes, :marked_at)";
            $stmt = $dbh->prepare($sql);
            $stmt->execute([
                ':studentID' => $studentID,
                ':teacherID' => $teacherID,
                ':classID' => $classID,
                ':status' => $status,
                ':date' => $currentDate,
                ':period' => $period,
                ':notes' => 'Manual override by teacher',
                ':marked_at' => $markedAt
            ]);
        }
        
        return [
            'success' => true,
            'message' => 'Attendance updated successfully'
        ];
        
    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ];
    }
}

$currentPeriodInfo = getCurrentPeriod();
$currentDate = date('Y-m-d');

// Get today's attendance for display
$todayAttendance = [];
try {
    $sql = "SELECT a.period, 
                   COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present,
                   COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent,
                   COUNT(CASE WHEN a.status = 'late' THEN 1 END) as late,
                   COUNT(*) as total
            FROM attendance a
            INNER JOIN teacherstudenttable ts ON a.studentID = ts.studentID
            WHERE ts.teacherID = :teacherID AND a.date = :currentDate
            GROUP BY a.period
            ORDER BY a.period";
    
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':teacherID', $teacherID);
    $stmt->bindParam(':currentDate', $currentDate);
    $stmt->execute();
    $todayAttendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Auto-absence attendance error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Auto-Absence System - Maryland Public School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --light-bg: #f8f9fc;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        /* Sidebar - EXACT same styling as your existing system */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 16.666667%;
            overflow-y: auto;
            background: linear-gradient(180deg, #4e73df 10%, #224abe 100%);
            padding: 0;
            z-index: 1000;
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,.8);
            padding: 1rem;
            display: flex;
            align-items: center;
            transition: all 0.3s;
        }

        .sidebar .nav-link:hover {
            color: #fff;
            background-color: rgba(255,255,255,.1);
        }

        .sidebar .nav-link.active {
            color: #fff;
            background-color: rgba(255,255,255,.15);
            border-left: 3px solid #fff;
        }

        .sidebar .nav-link i {
            margin-right: 0.5rem;
            width: 20px;
        }

        /* Main Cards - same as your existing system */
        .main-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
        }

        /* Auto-Absence Control Panel - matching your gradients */
        .auto-absence-control {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 1.5rem;
        }

        .auto-run-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 2px solid white;
            padding: 1rem 2rem;
            border-radius: 30px;
            font-size: 1.1rem;
            font-weight: 600;
            transition: all 0.3s;
        }

        .auto-run-btn:hover {
            background: white;
            color: #667eea;
            transform: scale(1.05);
        }

        .auto-run-btn:disabled {
            opacity: 0.6;
            transform: none;
        }

        /* Period Status Cards */
        .period-status {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 5px solid #1cc88a;
            transition: all 0.3s;
        }

        .period-status:hover {
            transform: translateX(3px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15);
        }

        .period-status.pending {
            border-left-color: #f6c23e;
        }

        .period-status.completed {
            border-left-color: #1cc88a;
        }

        .period-status.not-ready {
            border-left-color: #858796;
        }

        /* Results Display */
        .result-item {
            background: #f8f9fc;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 0.5rem;
            border-left: 4px solid #1cc88a;
        }

        .result-item.error {
            border-left-color: #e74a3b;
            background: #fdf0f0;
        }

        /* Status Indicators */
        .status-success {
            background: linear-gradient(135deg, #1cc88a 0%, #36d1dc 100%);
            color: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        /* Quick Action Buttons */
        .quick-action-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 10px;
            transition: all 0.3s;
            text-align: center;
            display: block;
            width: 100%;
            margin-bottom: 1rem;
        }

        .quick-action-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar - EXACT same styling as your system -->
            <nav class="col-md-2 sidebar">
                <div class="p-3">
                    <h5 class="text-white text-center mb-4">
                        <i class="fas fa-school"></i> Maryland Public School
                    </h5>
                    <p class="text-white text-center small">Teacher Portal</p>
                    <hr class="bg-white">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="attendance.php">
                                <i class="fas fa-calendar-check"></i> Mark Attendance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="auto_absence.php">
                                <i class="fas fa-robot"></i> Auto-Absence System
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="grades.php">
                                <i class="fas fa-chart-line"></i> Manage Grades
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="students.php">
                                <i class="fas fa-users"></i> My Students
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="schedule.php">
                                <i class="fas fa-clock"></i> Schedule
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assignments.php">
                                <i class="fas fa-tasks"></i> Assignments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="messages.php">
                                <i class="fas fa-envelope"></i> Messages
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reports.php">
                                <i class="fas fa-file-alt"></i> Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="profile.php">
                                <i class="fas fa-user"></i> Profile
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4" style="margin-left: 16.666667%;">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <div>
                        <h2><i class="fas fa-robot me-2"></i>Auto-Absence System</h2>
                        <p class="text-muted mb-0">Automatically mark students absent based on class schedules</p>
                    </div>
                    <div class="text-end">
                        <p class="mb-0"><strong><?php echo date('l, F j, Y'); ?></strong></p>
                        <p class="mb-0">Current: <span class="badge bg-primary"><?php echo $currentPeriodInfo['period']; ?></span> <?php echo $currentPeriodInfo['time']; ?></p>
                    </div>
                </div>

                <!-- Status Display -->
                <div class="status-success">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1"><i class="fas fa-check-circle"></i> Auto-Absence System Active</h6>
                            <p class="mb-0">System automatically marks students absent 10 minutes after class starts | SMS notifications enabled</p>
                        </div>
                        <div>
                            <i class="fas fa-robot fa-2x"></i>
                        </div>
                    </div>
                </div>

                <!-- Auto-Absence Control Panel -->
                <div class="auto-absence-control">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h4 class="mb-2"><i class="fas fa-magic me-2"></i>Automatic Attendance Control</h4>
                            <p class="mb-3">Students are automatically marked absent if not marked present within 10 minutes of class start time.</p>
                            <div class="mb-3">
                                <strong>System Features:</strong>
                                <ul class="mt-2">
                                    <li>Automated absence marking based on class schedule</li>
                                    <li>Real-time SMS notifications to parents via Twilio</li>
                                    <li>Manual override capability for teachers</li>
                                    <li>Complete integration with existing attendance system</li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-4 text-center">
                            <button class="auto-run-btn" onclick="runAutoAbsence()" <?php echo empty($autoAbsenceConfig) ? 'disabled' : ''; ?>>
                                <i class="fas fa-play me-2"></i>Run Auto-Absence Now
                            </button>
                            <p class="mt-2 mb-0 small"><?php echo empty($autoAbsenceConfig) ? 'No classes today' : 'Manual trigger available'; ?></p>
                        </div>
                    </div>
                </div>

                <!-- Period Schedule Status -->
                <div class="main-card">
                    <h5 class="mb-3"><i class="fas fa-clock me-2"></i>Class Period Schedule & Status</h5>
                    <div class="row">
                        <?php
                        $currentTime = date('H:i');
                        foreach ($autoAbsenceConfig as $period => $config):
                            $status = 'not-ready';
                            $statusText = 'Not Ready';
                            $statusIcon = 'far fa-clock';
                            
                            if ($currentTime >= $config['mark_after']) {
                                $status = 'completed';
                                $statusText = 'Ready for Auto-Mark';
                                $statusIcon = 'fas fa-check-circle';
                            } elseif ($currentTime >= $config['start']) {
                                $status = 'pending';
                                $statusText = 'In Progress';
                                $statusIcon = 'fas fa-spinner';
                            }
                        ?>
                        <div class="col-md-6">
                            <div class="period-status <?php echo $status; ?>">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1"><?php echo $period; ?> Period - <?php echo $config['subject']; ?></h6>
                                        <p class="mb-0 text-muted"><?php echo $config['start']; ?> - Auto-mark after <?php echo $config['mark_after']; ?></p>
                                        <small class="text-muted"><i class="fas fa-map-marker-alt"></i> <?php echo $config['room']; ?></small>
                                    </div>
                                    <div class="text-end">
                                        <i class="<?php echo $statusIcon; ?> text-<?php echo $status === 'completed' ? 'success' : ($status === 'pending' ? 'warning' : 'muted'); ?>"></i>
                                        <p class="mb-0 small"><?php echo $statusText; ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($autoAbsenceConfig)): ?>
                        <div class="col-12">
                            <div class="alert alert-info text-center">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>No classes scheduled for today (<?php echo $currentDay; ?>)</strong>
                                <p class="mb-0 mt-2">You don't have any classes scheduled for today, so there's no auto-absence to manage.</p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Results Display -->
                <div class="main-card" id="resultsSection" style="display: none;">
                    <h5 class="mb-3"><i class="fas fa-clipboard-list me-2"></i>Auto-Absence Results</h5>
                    <div id="resultsContent"></div>
                </div>

                <!-- Today's Attendance Overview -->
                <div class="main-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Today's Attendance Overview</h5>
                        <button class="btn btn-outline-primary btn-sm" onclick="refreshAttendanceStatus()">
                            <i class="fas fa-sync-alt me-1"></i>Refresh
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Period</th>
                                    <th>Time</th>
                                    <th><span class="badge bg-success">Present</span></th>
                                    <th><span class="badge bg-danger">Absent</span></th>
                                    <th><span class="badge bg-warning">Late</span></th>
                                    <th>Total Marked</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="attendanceTableBody">
                                <?php if (!empty($todayAttendance)): ?>
                                    <?php foreach ($todayAttendance as $attendance): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($attendance['period']); ?> Period</td>
                                        <td><?php 
                                            $period = $attendance['period'];
                                            switch($period) {
                                                case '1st': echo '9:00 - 9:45 AM'; break;
                                                case '2nd': echo '10:00 - 10:45 AM'; break;
                                                case '3rd': echo '11:00 - 11:45 AM'; break;
                                                case '4th': echo '12:00 - 12:45 PM'; break;
                                                default: echo 'TBD';
                                            }
                                        ?></td>
                                        <td><span class="badge bg-success"><?php echo $attendance['present']; ?></span></td>
                                        <td><span class="badge bg-danger"><?php echo $attendance['absent']; ?></span></td>
                                        <td><span class="badge bg-warning"><?php echo $attendance['late']; ?></span></td>
                                        <td><?php echo $attendance['total']; ?></td>
                                        <td>
                                            <span class="badge bg-success">Complete</span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            <i class="fas fa-info-circle"></i> No attendance records for today yet
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="main-card">
                    <h5 class="mb-3"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                    <div class="row">
                        <div class="col-md-3">
                            <a href="attendance.php" class="quick-action-btn">
                                <i class="fas fa-user-check"></i>
                                <strong>Manual Attendance</strong>
                                <small>Override automatic system</small>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="students.php" class="quick-action-btn">
                                <i class="fas fa-users"></i>
                                <strong>View Students</strong>
                                <small>Manage student list</small>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="grades.php" class="quick-action-btn">
                                <i class="fas fa-chart-line"></i>
                                <strong>Manage Grades</strong>
                                <small>Update scores</small>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="index.php" class="quick-action-btn">
                                <i class="fas fa-tachometer-alt"></i>
                                <strong>Dashboard</strong>
                                <small>Main overview</small>
                            </a>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Run auto-absence with proper error handling
        function runAutoAbsence() {
            const button = document.querySelector('.auto-run-btn');
            const originalContent = button.innerHTML;
            
            // Show loading state
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            
            // Show results section
            document.getElementById('resultsSection').style.display = 'block';
            document.getElementById('resultsContent').innerHTML = `
                <div class="text-center py-4">
                    <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                    <p class="mt-2">Running auto-absence system...</p>
                </div>
            `;
            
            fetch('auto_absence.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=run_auto_absence'
            })
            .then(response => response.json())
            .then(data => {
                let resultsHtml = '';
                
                if (data.success) {
                    resultsHtml += `<div class="result-item">
                        <h6><i class="fas fa-check-circle text-success me-2"></i>Auto-Absence Completed Successfully</h6>
                        <p><strong>Period:</strong> ${data.period} | <strong>Students Marked Absent:</strong> ${data.marked_count} | <strong>Total Students:</strong> ${data.total_students}</p>
                        <p class="mb-0">${data.message}</p>
                    </div>`;
                    
                    if (data.sms_results && data.sms_results.length > 0) {
                        resultsHtml += '<div class="mt-3"><h6>SMS Notification Results:</h6>';
                        data.sms_results.forEach(result => {
                            const iconClass = result.sms_sent ? 'fas fa-check-circle text-success' : 'fas fa-times-circle text-danger';
                            resultsHtml += `<div class="result-item ${result.sms_sent ? '' : 'error'}">
                                <i class="${iconClass} me-2"></i>
                                <strong>SMS Status:</strong> ${result.message}
                            </div>`;
                        });
                        resultsHtml += '</div>';
                    }
                } else {
                    resultsHtml += `<div class="result-item error">
                        <h6><i class="fas fa-exclamation-triangle text-danger me-2"></i>Auto-Absence Failed</h6>
                        <p class="mb-0">${data.message}</p>
                    </div>`;
                }
                
                document.getElementById('resultsContent').innerHTML = resultsHtml;
                
                // Refresh attendance table
                refreshAttendanceStatus();
                
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('resultsContent').innerHTML = `<div class="result-item error">
                    <h6><i class="fas fa-exclamation-triangle text-danger me-2"></i>System Error</h6>
                    <p class="mb-0">Failed to run auto-absence system. Please try again.</p>
                </div>`;
            })
            .finally(() => {
                // Reset button
                button.disabled = false;
                button.innerHTML = originalContent;
            });
        }

        // Refresh attendance status
        function refreshAttendanceStatus() {
            fetch('auto_absence.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_attendance_status'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.attendance_stats) {
                    // You can add attendance refresh logic here if needed
                    console.log('Attendance status refreshed');
                }
            })
            .catch(error => {
                console.error('Error refreshing attendance:', error);
            });
        }

        // Auto-refresh every 2 minutes
        setInterval(refreshAttendanceStatus, 120000);
    </script>
</body>
</html>