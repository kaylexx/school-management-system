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

// Handle AJAX attendance submission
if ($_POST && isset($_POST['action']) && $_POST['action'] == 'submit_attendance') {
    header('Content-Type: application/json');
    
    try {
        $attendanceData = json_decode($_POST['attendance_data'], true);
        $period = $_POST['period'];
        $classID = $_POST['class_id'] ?? 1; // Default to class 1
        $date = date('Y-m-d');
        $markedAt = date('Y-m-d H:i:s');
        
        $successCount = 0;
        $smsResults = array();
        $errors = array();
        
        foreach ($attendanceData as $studentID => $data) {
            try {
                // Insert attendance record
                $sql = "INSERT INTO attendance (studentID, teacherID, classID, status, date, period, notes, marked_at) 
                        VALUES (:studentID, :teacherID, :classID, :status, :date, :period, :notes, :marked_at)";
                
                $stmt = $dbh->prepare($sql);
                $stmt->execute([
                    ':studentID' => $studentID,
                    ':teacherID' => $teacherID,
                    ':classID' => $classID,
                    ':status' => $data['status'],
                    ':date' => $date,
                    ':period' => $period,
                    ':notes' => $data['notes'] ?? 'Marked via teacher portal',
                    ':marked_at' => $markedAt
                ]);
                
                $successCount++;
                
                // Send SMS to parent if student is absent
                if ($data['status'] == 'absent') {
                    $smsResult = sendAbsenceNotification($studentID, $period, $teacherID, $dbh);
                    $smsResults[] = $smsResult;
                }
                
            } catch (PDOException $e) {
                $errors[] = "Error for student $studentID: " . $e->getMessage();
            }
        }
        
        // Count SMS results
        $smsCount = count(array_filter($smsResults, function($r) { return $r['sms_sent']; }));
        $smsFailedCount = count(array_filter($smsResults, function($r) { return !$r['sms_sent'] && isset($r['sms_sent']); }));
        
        $responseMessage = "Attendance saved for $successCount students";
        if ($smsCount > 0) {
            $responseMessage .= ". SMS notifications " . notify_outcome_label() . " for $smsCount parents";
        }
        if ($smsFailedCount > 0) {
            $responseMessage .= ". $smsFailedCount SMS notifications failed";
        }
        
        echo json_encode([
            'success' => true,
            'message' => $responseMessage,
            'sms_results' => $smsResults,
            'errors' => $errors
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error saving attendance: ' . $e->getMessage()
        ]);
    }
    exit;
}

// Get current period based on time
function getCurrentPeriod() {
    $currentHour = date('H');
    $currentMinute = date('i');
    $currentTime = $currentHour * 60 + $currentMinute;
    
    if ($currentTime >= 480 && $currentTime < 540) return ['period' => '1st', 'time' => '8:00 - 9:00 AM'];
    elseif ($currentTime >= 555 && $currentTime < 615) return ['period' => '2nd', 'time' => '9:15 - 10:15 AM'];
    elseif ($currentTime >= 630 && $currentTime < 690) return ['period' => '3rd', 'time' => '10:30 - 11:30 AM'];
    elseif ($currentTime >= 735 && $currentTime < 795) return ['period' => '4th', 'time' => '12:15 - 1:15 PM'];
    elseif ($currentTime >= 810 && $currentTime < 870) return ['period' => '5th', 'time' => '1:30 - 2:30 PM'];
    else return ['period' => 'No Class', 'time' => 'Outside class hours'];
}

$currentPeriodInfo = getCurrentPeriod();
$currentDate = date('Y-m-d');

// Initialize variables
$students = [];
$todayAttendance = [];
$parentedStudents = [];

try {
    // Get students for this teacher from teacherstudenttable
    $sql = "SELECT DISTINCT u.userID, u.firstName, u.surName, u.phone as studentPhone
            FROM teacherstudenttable ts
            INNER JOIN usertable u ON ts.studentID = u.userID
            WHERE ts.teacherID = :teacherID
            ORDER BY u.firstName, u.surName";
    
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':teacherID', $teacherID);
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Check which students have parent contacts
    $sql = "SELECT sp.studentID 
            FROM studentparenttable sp
            INNER JOIN usertable u ON sp.parentID = u.userID
            WHERE u.categoryID = 4 AND u.phone IS NOT NULL AND u.phone != ''";
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $parentedStudents = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'studentID');

    // Get today's attendance history for this teacher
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
    error_log("Attendance error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Mark Attendance - Maryland Public School</title>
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

        /* Sidebar */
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

        /* Attendance Card */
        .attendance-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
        }

        /* Student Row */
        .student-row {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            border: 2px solid #e3e6f0;
            transition: all 0.3s;
        }

        .student-row:hover {
            transform: translateX(5px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15);
        }

        .student-row.marked-absent {
            background: #fdf0f0;
            border-color: #e74a3b;
        }

        .student-row.marked-late {
            background: #fff9e6;
            border-color: #f6c23e;
        }

        .student-row.marked-present {
            background: #edfff7;
            border-color: #1cc88a;
        }

        .student-row.no-parent {
            border-left: 5px solid #f6c23e;
        }

        .student-photo {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }

        /* Attendance Buttons */
        .attendance-btn {
            min-width: 90px;
            padding: 0.5rem 0.75rem;
            border-radius: 20px;
            border: 2px solid;
            background: white;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.3s;
            margin: 0.25rem;
        }

        .btn-present {
            color: #1cc88a;
            border-color: #1cc88a;
        }

        .btn-present:hover, .btn-present.active {
            background: #1cc88a;
            color: white;
        }

        .btn-absent {
            color: #e74a3b;
            border-color: #e74a3b;
        }

        .btn-absent:hover, .btn-absent.active {
            background: #e74a3b;
            color: white;
        }

        .btn-late {
            color: #f6c23e;
            border-color: #f6c23e;
        }

        .btn-late:hover, .btn-late.active {
            background: #f6c23e;
            color: white;
        }

        /* Submit Button */
        .submit-attendance-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 1rem 3rem;
            border-radius: 30px;
            font-size: 1.1rem;
            font-weight: 600;
            transition: all 0.3s;
        }

        .submit-attendance-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }

        .submit-attendance-btn:disabled {
            opacity: 0.6;
            transform: none;
            box-shadow: none;
        }

        /* SMS Status */
        .sms-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-left: 8px;
        }

        .sms-indicator.has-parent {
            background-color: #1cc88a;
            title: "SMS notifications available";
        }

        .sms-indicator.no-parent {
            background-color: #f6c23e;
            title: "No parent contact - SMS not available";
        }

        /* Twilio Status */
        .twilio-status {
            background: linear-gradient(135deg, #1cc88a 0%, #36d1dc 100%);
            color: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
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
                            <a class="nav-link active" href="attendance.php">
                                <i class="fas fa-calendar-check"></i> Mark Attendance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="auto_absence.php">
                                <i class="fas fa-random"></i> Auto-Absence System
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
                        <h2>Mark Attendance</h2>
                        <p class="text-muted mb-0">Record student attendance for your classes</p>
                    </div>
                    <div class="text-end">
                        <p class="mb-0"><strong><?php echo date('l, F j, Y'); ?></strong></p>
                        <p class="mb-0">Current: <span class="badge bg-primary"><?php echo $currentPeriodInfo['period']; ?></span> <?php echo $currentPeriodInfo['time']; ?></p>
                    </div>
                </div>

                <!-- Twilio Status -->
                <div class="twilio-status">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1"><i class="fas fa-check-circle"></i> Twilio SMS Service Connected</h6>
                            <p class="mb-0">Phone: +13073573142 | Ready to send notifications</p>
                        </div>
                        <div>
                            <a href="test_sms.php" class="btn btn-light btn-sm">
                                <i class="fas fa-vial"></i> Test SMS System
                            </a>
                        </div>
                    </div>
                </div>

                <!-- SMS Status Alert -->
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>SMS Status:</strong> 
                    <?php echo count($parentedStudents); ?> of <?php echo count($students); ?> students have parent contacts configured for SMS notifications.
                    <small class="text-muted">
                        (Students: <?php echo implode(', ', $parentedStudents); ?> have SMS-capable parents)
                    </small>
                </div>

                <!-- Period Selection -->
                <div class="attendance-card">
                    <div class="mb-3">
                        <label for="periodSelect" class="form-label"><strong>Select Class Period:</strong></label>
                        <select class="form-select" id="periodSelect" style="width: 200px; display: inline-block;">
                            <option value="1st" <?php echo ($currentPeriodInfo['period'] == '1st') ? 'selected' : ''; ?>>1st Period (8:00-9:00 AM)</option>
                            <option value="2nd" <?php echo ($currentPeriodInfo['period'] == '2nd') ? 'selected' : ''; ?>>2nd Period (9:15-10:15 AM)</option>
                            <option value="3rd" <?php echo ($currentPeriodInfo['period'] == '3rd') ? 'selected' : ''; ?>>3rd Period (10:30-11:30 AM)</option>
                            <option value="4th" <?php echo ($currentPeriodInfo['period'] == '4th') ? 'selected' : ''; ?>>4th Period (12:15-1:15 PM)</option>
                            <option value="5th" <?php echo ($currentPeriodInfo['period'] == '5th') ? 'selected' : ''; ?>>5th Period (1:30-2:30 PM)</option>
                        </select>
                    </div>
                </div>

                <!-- Student List -->
                <div class="attendance-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">My Students (<?php echo count($students); ?> students)</h5>
                        <div>
                            <button class="btn btn-sm btn-outline-success" onclick="markAllPresent()">
                                <i class="fas fa-check-double"></i> Mark All Present
                            </button>
                            <button class="btn btn-sm btn-outline-secondary ms-2" onclick="resetAttendance()">
                                <i class="fas fa-redo"></i> Reset
                            </button>
                        </div>
                    </div>

                    <!-- Search Box -->
                    <div class="mb-3">
                        <input type="text" class="form-control" placeholder="Search student..." id="searchStudent">
                    </div>

                    <!-- Student List -->
                    <div id="studentList">
                        <?php if (!empty($students)): ?>
                            <?php foreach($students as $student): ?>
                            <?php $hasParent = in_array($student['userID'], $parentedStudents); ?>
                            <div class="student-row <?php echo $hasParent ? '' : 'no-parent'; ?>" data-student-id="<?php echo $student['userID']; ?>">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center">
                                        <img src="https://via.placeholder.com/50" class="student-photo me-3" alt="Student">
                                        <div>
                                            <div class="fw-bold">
                                                <?php echo htmlspecialchars($student['firstName'] . ' ' . $student['surName']); ?>
                                                <span class="sms-indicator <?php echo $hasParent ? 'has-parent' : 'no-parent'; ?>" 
                                                      title="<?php echo $hasParent ? 'SMS notifications available' : 'No parent contact - SMS not available'; ?>"></span>
                                            </div>
                                            <div class="text-muted">ID: <?php echo $student['userID']; ?></div>
                                            <div class="text-muted">
                                                <i class="fas fa-phone"></i>
                                                <span>Phone: <?php echo htmlspecialchars($student['studentPhone'] ?? 'N/A'); ?></span>
                                                <?php if (!$hasParent): ?>
                                                <span class="badge bg-warning text-dark ms-2">No SMS</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <button type="button" class="attendance-btn btn-present" 
                                                onclick="markAttendance(<?php echo $student['userID']; ?>, 'present')">
                                            <i class="fas fa-check"></i> Present
                                        </button>
                                        <button type="button" class="attendance-btn btn-absent"
                                                onclick="markAttendance(<?php echo $student['userID']; ?>, 'absent')">
                                            <i class="fas fa-times"></i> Absent
                                        </button>
                                        <button type="button" class="attendance-btn btn-late"
                                                onclick="markAttendance(<?php echo $student['userID']; ?>, 'late')">
                                            <i class="fas fa-clock"></i> Late
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> No students found in teacherstudenttable for Teacher ID <?php echo $teacherID; ?>. Please check your database.
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Submit Button -->
                    <?php if (!empty($students)): ?>
                    <div class="text-center mt-4">
                        <button class="submit-attendance-btn" onclick="submitAttendance()">
                            <i class="fas fa-save me-2"></i>Submit Attendance
                        </button>
                        <p class="text-muted mt-2">
                            <i class="fas fa-sms"></i> 
                            Parents of absent students will receive automatic SMS notifications
                        </p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Today's History -->
                <div class="attendance-card">
                    <h5 class="mb-3">Today's Attendance History</h5>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Period</th>
                                    <th>Time</th>
                                    <th>Present</th>
                                    <th>Absent</th>
                                    <th>Late</th>
                                    <th>Total</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($todayAttendance)): ?>
                                    <?php foreach ($todayAttendance as $attendance): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($attendance['period']); ?> Period</td>
                                        <td><?php 
                                            $period = $attendance['period'];
                                            switch($period) {
                                                case '1st': echo '8:00 - 9:00 AM'; break;
                                                case '2nd': echo '9:15 - 10:15 AM'; break;
                                                case '3rd': echo '10:30 - 11:30 AM'; break;
                                                case '4th': echo '12:15 - 1:15 PM'; break;
                                                case '5th': echo '1:30 - 2:30 PM'; break;
                                                default: echo 'TBD';
                                            }
                                        ?></td>
                                        <td><span class="badge bg-success"><?php echo $attendance['present']; ?></span></td>
                                        <td><span class="badge bg-danger"><?php echo $attendance['absent']; ?></span></td>
                                        <td><span class="badge bg-warning"><?php echo $attendance['late']; ?></span></td>
                                        <td><?php echo $attendance['total']; ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            <i class="fas fa-info-circle"></i> No attendance records for today
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Attendance tracking object
        let attendanceData = {};
        const parentedStudents = <?php echo json_encode($parentedStudents); ?>;

        // Get current period
        function getCurrentPeriod() {
            return document.getElementById('periodSelect').value;
        }

        // Mark attendance for a student
        function markAttendance(studentId, status) {
            // Remove all active classes from this student's buttons
            const studentRow = document.querySelector(`[data-student-id="${studentId}"]`);
            studentRow.querySelectorAll('.attendance-btn').forEach(btn => {
                btn.classList.remove('active');
            });

            // Add active class to clicked button
            const clickedBtn = event.target.closest('.attendance-btn');
            clickedBtn.classList.add('active');

            // Update row appearance
            studentRow.classList.remove('marked-present', 'marked-absent', 'marked-late');
            studentRow.classList.add(`marked-${status}`);

            // Store attendance data
            attendanceData[studentId] = {
                status: status,
                period: getCurrentPeriod(),
                notes: status === 'absent' ? 'Marked absent by teacher' : 'Present in class',
                time: new Date().toISOString()
            };

            // Show SMS alert for absent students
            if (status === 'absent') {
                showAbsentAlert(studentId);
            }

            console.log('Marked attendance:', studentId, status);
        }

        // Mark all students present
        function markAllPresent() {
            document.querySelectorAll('.student-row').forEach(row => {
                const studentId = row.dataset.studentId;
                row.classList.remove('marked-absent', 'marked-late');
                row.classList.add('marked-present');
                
                // Mark present button as active
                row.querySelectorAll('.attendance-btn').forEach(btn => btn.classList.remove('active'));
                row.querySelector('.btn-present').classList.add('active');
                
                // Store data
                attendanceData[studentId] = {
                    status: 'present',
                    period: getCurrentPeriod(),
                    notes: 'Present in class',
                    time: new Date().toISOString()
                };
            });
        }

        // Reset attendance
        function resetAttendance() {
            attendanceData = {};
            document.querySelectorAll('.student-row').forEach(row => {
                row.classList.remove('marked-present', 'marked-absent', 'marked-late');
                row.querySelectorAll('.attendance-btn').forEach(btn => btn.classList.remove('active'));
            });
        }

        // Show absent alert
        function showAbsentAlert(studentId) {
            // Get student name from the row
            const studentRow = document.querySelector(`[data-student-id="${studentId}"]`);
            const studentName = studentRow.querySelector('.fw-bold').textContent.replace(/\s*●\s*$/, ''); // Remove SMS indicator
            
            const hasParent = parentedStudents.includes(parseInt(studentId));
            
            if (hasParent) {
                alert(`${studentName} marked absent. SMS notification will be sent to parent after submission.`);
            } else {
                alert(`${studentName} marked absent. Note: No parent contact available for SMS notification.`);
            }
        }

        // Submit attendance
        function submitAttendance() {
            if (Object.keys(attendanceData).length === 0) {
                alert('Please mark attendance for at least one student.');
                return;
            }

            // Disable submit button
            const submitBtn = document.querySelector('.submit-attendance-btn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';

            // Prepare form data
            const formData = new FormData();
            formData.append('action', 'submit_attendance');
            formData.append('attendance_data', JSON.stringify(attendanceData));
            formData.append('period', getCurrentPeriod());
            formData.append('class_id', '1');

            // Submit via AJAX
            fetch('attendance.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    let message = data.message;
                    
                    // Show detailed SMS results if available
                    if (data.sms_results && data.sms_results.length > 0) {
                        message += '\n\nSMS Results:\n';
                        data.sms_results.forEach(result => {
                            if (result.sms_sent) {
                                message += `✓ ${result.message}\n`;
                            } else {
                                message += `✗ ${result.message}\n`;
                            }
                        });
                    }
                    
                    alert(message);
                    
                    // Reset form
                    resetAttendance();
                    // Reload page to show updated history
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error submitting attendance. Please try again.');
            })
            .finally(() => {
                // Re-enable submit button
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-save me-2"></i>Submit Attendance';
            });
        }

        // Search functionality
        document.getElementById('searchStudent').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            
            document.querySelectorAll('.student-row').forEach(row => {
                const studentName = row.textContent.toLowerCase();
                
                if (studentName.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>