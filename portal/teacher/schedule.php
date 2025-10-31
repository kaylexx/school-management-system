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

// Initialize variables
$weeklySchedule = [];
$todaysSchedule = [];
$totalClasses = 0;
$totalStudents = 0;
$avgClassSize = 0;
$roomsUsed = [];

// Get current time info
$currentTime = date('H:i');
$currentDay = date('l');
$currentDate = date('Y-m-d');

// Time periods mapping - Updated to match new teacherschedule table
$periods = [
    '1st' => ['start' => '09:00:00', 'end' => '09:45:00', 'display' => '9:00-9:45'],
    '2nd' => ['start' => '10:00:00', 'end' => '10:45:00', 'display' => '10:00-10:45'],
    '3rd' => ['start' => '11:00:00', 'end' => '11:45:00', 'display' => '11:00-11:45'],
    '4th' => ['start' => '12:00:00', 'end' => '12:45:00', 'display' => '12:00-12:45']
];

try {
    // Get the teacher's weekly schedule directly from teacherschedule table
    $sql = "SELECT ts.*, s.subjectName, s.subjectCode, c.className
            FROM teacherschedule ts
            INNER JOIN subjects s ON ts.subjectID = s.subjectID
            INNER JOIN classtable c ON ts.classID = c.classID
            WHERE ts.teacherID = :teacherID
            ORDER BY ts.dayOfWeek, ts.period";
    
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':teacherID', $teacherID);
    $stmt->execute();
    $scheduleData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($scheduleData)) {
        // Process schedule data into weekly format
        foreach ($scheduleData as $class) {
            $day = $class['dayOfWeek'];
            $period = $class['period'];
            
            if (!isset($weeklySchedule[$day])) {
                $weeklySchedule[$day] = [];
            }
            
            // Count students for this specific class and period
            $sql = "SELECT COUNT(*) as student_count FROM teacherstudenttable tst
                    INNER JOIN studentschedule ss ON tst.studentID = ss.studentID
                    WHERE tst.teacherID = :teacherID 
                    AND ss.classID = :classID 
                    AND ss.subjectID = :subjectID
                    AND ss.dayOfWeek = :day 
                    AND ss.period = :period";
            $stmt = $dbh->prepare($sql);
            $stmt->bindParam(':teacherID', $teacherID);
            $stmt->bindParam(':classID', $class['classID']);
            $stmt->bindParam(':subjectID', $class['subjectID']);
            $stmt->bindParam(':day', $day);
            $stmt->bindParam(':period', $period);
            $stmt->execute();
            $studentCount = $stmt->fetch(PDO::FETCH_ASSOC)['student_count'];
            
            // If no students found, use a default count from teacherstudenttable
            if ($studentCount == 0) {
                $sql = "SELECT COUNT(*) as student_count FROM teacherstudenttable WHERE teacherID = :teacherID";
                $stmt = $dbh->prepare($sql);
                $stmt->bindParam(':teacherID', $teacherID);
                $stmt->execute();
                $studentCount = $stmt->fetch(PDO::FETCH_ASSOC)['student_count'];
            }
            
            $weeklySchedule[$day][$period] = [
                'subject' => $class['subjectName'],
                'subjectCode' => $class['subjectCode'],
                'room' => $class['className'] ?: 'Room ' . $class['classID'], // Use className from classtable
                'students' => $studentCount,
                'startTime' => $class['startTime'],
                'endTime' => $class['endTime'],
                'type' => 'Lecture'
            ];
            
            // Track rooms used
            $roomsUsed[$class['className'] ?: 'Room ' . $class['classID']] = true;
            
            // If it's today's schedule, add to today's array
            if ($day === $currentDay) {
                $todaysSchedule[] = [
                    'period' => $period,
                    'time' => $periods[$period]['display'] ?? $class['startTime'] . '-' . $class['endTime'],
                    'subject' => $class['subjectName'],
                    'subjectCode' => $class['subjectCode'],
                    'room' => $class['className'] ?: 'Room ' . $class['classID'],
                    'students' => $studentCount,
                    'type' => 'Lecture'
                ];
            }
        }
        
        // Calculate statistics
        $totalClasses = count($scheduleData);
        
        // Calculate total students from all periods
        $studentCounts = [];
        foreach ($scheduleData as $class) {
            $sql = "SELECT COUNT(*) as student_count FROM teacherstudenttable WHERE teacherID = :teacherID";
            $stmt = $dbh->prepare($sql);
            $stmt->bindParam(':teacherID', $teacherID);
            $stmt->execute();
            $studentCounts[] = $stmt->fetch(PDO::FETCH_ASSOC)['student_count'];
        }
        
        $totalStudents = !empty($studentCounts) ? max($studentCounts) : 0; // Use max to avoid duplicating students
        $avgClassSize = $totalClasses > 0 ? round($totalStudents / $totalClasses) : 0;
    }

} catch (PDOException $e) {
    error_log("Schedule error: " . $e->getMessage());
    // Continue with empty schedule if there's an error
}

// Function to determine current period
function getCurrentPeriod($currentTime, $periods) {
    foreach ($periods as $period => $times) {
        if ($currentTime >= $times['start'] && $currentTime <= $times['end']) {
            return $period;
        }
    }
    return 'No Class';
}

$currentPeriod = getCurrentPeriod($currentTime, $periods);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>My Schedule - Baltimore School</title>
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

        /* Schedule Cards */
        .schedule-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
        }

        /* Statistics Cards */
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            text-align: center;
            margin-bottom: 1rem;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
        }

        .stat-label {
            color: #858796;
            font-size: 0.875rem;
            text-transform: uppercase;
        }

        /* Current Time Display */
        .current-time {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .current-time h4 {
            margin: 0;
            font-size: 1.5rem;
        }

        .current-time p {
            margin: 0;
            opacity: 0.9;
        }

        /* Schedule Grid */
        .schedule-grid {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
        }

        .schedule-header {
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem;
            text-align: center;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.875rem;
        }

        .period-label {
            background: #f8f9fc;
            padding: 1rem;
            text-align: center;
            font-weight: 600;
            color: var(--primary-color);
            border-right: 1px solid #e3e6f0;
        }

        .class-slot {
            padding: 1rem;
            border-right: 1px solid #e3e6f0;
            border-bottom: 1px solid #e3e6f0;
            min-height: 120px;
            position: relative;
        }

        .class-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.75rem;
            border-radius: 8px;
            font-size: 0.875rem;
        }

        .class-info h6 {
            margin: 0 0 0.5rem 0;
            font-size: 1rem;
            font-weight: 600;
        }

        .class-info small {
            opacity: 0.9;
        }

        .class-type {
            background: rgba(255,255,255,0.2);
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            display: inline-block;
            margin-top: 0.5rem;
        }

        /* Today's Schedule */
        .todays-class {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .todays-class.current {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .attendance-btn {
            background: var(--success-color);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            transition: all 0.3s;
        }

        .attendance-btn:hover {
            background: #17a673;
            transform: scale(1.05);
        }

        /* Week Navigation */
        .week-nav {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .week-nav button {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            transition: all 0.3s;
        }

        .week-nav button:hover {
            background: #2e59d9;
            transform: scale(1.05);
        }

        .week-nav button.active {
            background: var(--success-color);
        }

        /* Class Types Legend */
        .class-types {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
        }

        .type-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.75rem;
            margin: 0.25rem;
            display: inline-block;
        }

        .type-lecture { background: #d1ecf1; color: #0c5460; }
        .type-tutorial { background: #d4edda; color: #155724; }
        .type-prep { background: #fff3cd; color: #856404; }
        .type-meeting { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 sidebar">
                <div class="p-3">
                    <h5 class="text-white text-center mb-4">
                        <i class="fas fa-school"></i> Baltimore School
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
                            <a class="nav-link active" href="schedule.php">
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
                        <h2>My Schedule</h2>
                        <p class="text-muted mb-0">View and manage your teaching schedule</p>
                    </div>
                    <div class="text-end">
                        <p class="mb-0"><strong><?php echo date('l, F j, Y'); ?></strong></p>
                        <p class="mb-0 text-muted">Current: <span class="badge bg-primary"><?php echo $currentPeriod; ?></span></p>
                    </div>
                </div>

                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $totalClasses; ?></div>
                            <div class="stat-label">Classes Per Week</div>
                            <small class="text-muted">Active teaching periods</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo $totalStudents; ?></div>
                            <div class="stat-label">Total Students</div>
                            <small class="text-muted">Across all classes</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo $avgClassSize; ?></div>
                            <div class="stat-label">Avg Class Size</div>
                            <small class="text-muted">Students per class</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo count($roomsUsed); ?></div>
                            <div class="stat-label">Rooms Used</div>
                            <small class="text-muted">Different locations</small>
                        </div>
                    </div>
                </div>

                <!-- Current Time -->
                <div class="current-time">
                    <h4><i class="fas fa-clock"></i> Current Time: <?php echo date('g:i A'); ?></h4>
                    <p><?php echo $currentPeriod === 'No Class' ? 'No class currently in session' : 'Currently in ' . $currentPeriod . ' period'; ?></p>
                </div>

                <!-- Week Navigation -->
                <div class="week-nav">
                    <button onclick="previousWeek()">
                        <i class="fas fa-chevron-left"></i> Previous Week
                    </button>
                    <span><strong>Current Week</strong></span>
                    <button onclick="nextWeek()">
                        Next Week <i class="fas fa-chevron-right"></i>
                    </button>
                </div>

                <!-- Weekly Schedule Grid -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="schedule-card">
                            <h5 class="mb-3">Week View</h5>
                            <div class="schedule-grid">
                                <div class="table-responsive">
                                    <table class="table mb-0">
                                        <thead>
                                            <tr>
                                                <th class="schedule-header">Period</th>
                                                <th class="schedule-header">Monday</th>
                                                <th class="schedule-header">Tuesday</th>
                                                <th class="schedule-header">Wednesday</th>
                                                <th class="schedule-header">Thursday</th>
                                                <th class="schedule-header">Friday</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($periods as $period => $timeInfo): ?>
                                            <tr>
                                                <td class="period-label">
                                                    <strong><?php echo $period; ?></strong><br>
                                                    <small><?php echo $timeInfo['display']; ?></small>
                                                </td>
                                                <?php foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'] as $day): ?>
                                                <td class="class-slot">
                                                    <?php if (isset($weeklySchedule[$day][$period])): ?>
                                                        <?php $class = $weeklySchedule[$day][$period]; ?>
                                                        <div class="class-info">
                                                            <h6><?php echo htmlspecialchars($class['subject']); ?></h6>
                                                            <div><i class="fas fa-map-marker-alt"></i> <?php echo $class['room']; ?></div>
                                                            <div><i class="fas fa-users"></i> <?php echo $class['students']; ?> students</div>
                                                            <span class="class-type"><?php echo $class['type']; ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <?php endforeach; ?>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Today's Schedule Sidebar -->
                    <div class="col-md-4">
                        <div class="schedule-card">
                            <h5 class="mb-3"><i class="fas fa-calendar-day"></i> Today's Schedule - <?php echo $currentDay; ?></h5>
                            
                            <?php if (!empty($todaysSchedule)): ?>
                                <?php foreach ($todaysSchedule as $class): ?>
                                <div class="todays-class <?php echo (getCurrentPeriod($currentTime, $periods) === $class['period']) ? 'current' : ''; ?>">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($class['subject']); ?></h6>
                                        <small><?php echo $class['time']; ?> | <?php echo $class['room']; ?></small><br>
                                        <small><i class="fas fa-users"></i> <?php echo $class['students']; ?> students</small>
                                    </div>
                                    <button class="attendance-btn" onclick="markAttendance('<?php echo $class['period']; ?>')">
                                        <i class="fas fa-check"></i> Attendance
                                    </button>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> No classes scheduled for today
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Class Types Legend -->
                        <div class="class-types">
                            <h6><i class="fas fa-info-circle"></i> Class Types</h6>
                            <span class="type-badge type-lecture">Lecture</span>
                            <span class="type-badge type-tutorial">Tutorial</span>
                            <span class="type-badge type-prep">Prep</span>
                            <span class="type-badge type-meeting">Meeting</span>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mark Attendance for a period
        function markAttendance(period) {
            // Redirect to attendance page with period parameter
            window.location.href = 'attendance.php?period=' + period;
        }

        // Week Navigation
        function previousWeek() {
            alert('Previous week functionality would be implemented here');
            // In real implementation, you would reload with different date parameters
        }

        function nextWeek() {
            alert('Next week functionality would be implemented here');
            // In real implementation, you would reload with different date parameters
        }

        // Update current time every minute
        setInterval(function() {
            location.reload();
        }, 60000); // Refresh every minute to update current period
    </script>
</body>
</html>