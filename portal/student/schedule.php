<?php
session_start();

// Check if user is logged in and is a student
if (!isset($_SESSION['userID']) || $_SESSION['categoryID'] != 5) {
    header('Location: ../index.php');
    exit();
}

$studentID = $_SESSION['userID'];
$studentName = $_SESSION['firstName'] . ' ' . $_SESSION['surName'];

// Database connection
require_once('../../essentials/config.php');

// Initialize variables
$currentDate = date('Y-m-d');
$currentDay = date('l');
$selectedDate = isset($_GET['date']) ? $_GET['date'] : $currentDate;
$viewMode = isset($_GET['view']) ? $_GET['view'] : 'daily';

$schedule = [];
$weekSchedule = [];
$todaySchedule = [];

// Define class periods and times
$classPeriods = [
    '1st Period' => ['start' => '08:00', 'end' => '09:00'],
    '2nd Period' => ['start' => '09:15', 'end' => '10:15'],
    '3rd Period' => ['start' => '10:30', 'end' => '11:30'],
    '4th Period' => ['start' => '12:15', 'end' => '13:15'],
    '5th Period' => ['start' => '13:30', 'end' => '14:30']
];

try {
    // Get student's enrolled subjects with teacher information
    $sql = "SELECT 
            s.subjectID,
            s.subjectName,
            s.subjectCode,
            s.credits,
            CONCAT(u.firstName, ' ', u.surName) as teacherName,
            u.email as teacherEmail
            FROM student_subjects ss
            INNER JOIN subjects s ON ss.subjectID = s.subjectID
            LEFT JOIN usertable u ON s.teacherID = u.userID
            WHERE ss.studentID = :studentID AND ss.status = 'active'
            ORDER BY s.subjectName";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $enrolledSubjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // For this demo, let's create a sample weekly schedule
    // In a real system, you'd have a proper schedule table
    $weekDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    $periods = ['1st Period', '2nd Period', '3rd Period', '4th Period', '5th Period'];
    
    // Create a sample schedule mapping subjects to periods
    $scheduleMapping = [];
    $subjectIndex = 0;
    foreach ($periods as $period) {
        foreach ($weekDays as $day) {
            if ($subjectIndex < count($enrolledSubjects)) {
                $scheduleMapping[$day][$period] = $enrolledSubjects[$subjectIndex % count($enrolledSubjects)];
                $subjectIndex++;
            }
        }
    }

    // Get today's schedule
    $todaySchedule = isset($scheduleMapping[$currentDay]) ? $scheduleMapping[$currentDay] : [];

    // Get attendance for today
    $sql = "SELECT a.*, s.subjectName 
            FROM attendance a
            LEFT JOIN subjects s ON a.classID = s.subjectID
            WHERE a.studentID = :studentID AND a.date = :currentDate
            ORDER BY a.period";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->bindParam(':currentDate', $currentDate);
    $stmt->execute();
    $todayAttendance = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Create attendance lookup
    $attendanceLookup = [];
    foreach ($todayAttendance as $att) {
        $attendanceLookup[$att['period']] = $att;
    }

} catch(PDOException $e) {
    error_log("Student Schedule DB Error: " . $e->getMessage());
    $enrolledSubjects = [];
    $todaySchedule = [];
    $scheduleMapping = [];
    $todayAttendance = [];
}

// Calculate current period
function getCurrentPeriod() {
    $currentHour = date('H');
    $currentMinute = date('i');
    $currentTime = $currentHour * 60 + $currentMinute;
    
    if ($currentTime >= 480 && $currentTime < 540) return '1st Period';
    elseif ($currentTime >= 555 && $currentTime < 615) return '2nd Period';
    elseif ($currentTime >= 630 && $currentTime < 690) return '3rd Period';
    elseif ($currentTime >= 735 && $currentTime < 795) return '4th Period';
    elseif ($currentTime >= 810 && $currentTime < 870) return '5th Period';
    else return 'Break/Lunch';
}

$currentPeriod = getCurrentPeriod();

// Helper function to get status badge class
function getStatusBadgeClass($status) {
    switch(strtolower($status)) {
        case 'present': return 'bg-success';
        case 'absent': return 'bg-danger';
        case 'late': return 'bg-warning';
        default: return 'bg-secondary';
    }
}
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
    <link href="assets/css/modern-dashboard.css" rel="stylesheet">
    <link href="assets/css/modern-pages.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --light-bg: #f8f9fc;
            --student-primary: #36b9cc;
            --student-secondary: #1cc88a;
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
            background: linear-gradient(180deg, var(--student-primary) 10%, #2c9faf 100%);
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

        /* Dashboard Cards */
        .dashboard-card {
            border: none;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
        }

        .dashboard-card:hover {
            transform: translateY(-3px);
        }

        .dashboard-card .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
            font-weight: 700;
            color: var(--student-primary);
        }

        /* Schedule Cards */
        .period-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1rem;
            transition: all 0.3s;
        }

        .period-card:hover {
            transform: translateY(-2px);
        }

        .period-card.current {
            border-left: 5px solid var(--student-primary);
            background: linear-gradient(135deg, #f8f9fc 0%, #e3f2fd 100%);
        }

        .period-card.completed {
            opacity: 0.7;
        }

        .period-card.upcoming {
            border-left: 3px solid var(--warning-color);
        }

        .time-badge {
            background: var(--student-primary);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .weekly-schedule {
            display: grid;
            grid-template-columns: 1fr repeat(5, 2fr);
            gap: 1px;
            background-color: #dee2e6;
            border-radius: 0.375rem;
            overflow: hidden;
        }

        .schedule-cell {
            background-color: white;
            padding: 0.75rem;
            min-height: 80px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        .schedule-cell.header {
            background-color: var(--student-primary);
            color: white;
            font-weight: bold;
        }

        .schedule-cell.time-header {
            background-color: #6c757d;
            color: white;
            font-weight: bold;
        }

        .schedule-cell.has-class {
            background-color: #e3f2fd;
            border-left: 3px solid var(--student-primary);
        }

        .schedule-cell.current-time {
            background-color: #fff3cd;
            border-left: 3px solid var(--warning-color);
        }

        .class-info {
            font-size: 0.8rem;
        }

        .class-title {
            font-weight: bold;
            color: var(--student-primary);
        }

        .view-toggle {
            background: white;
            border-radius: 0.375rem;
            padding: 0.25rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
        }

        .view-toggle .btn {
            border: none;
            border-radius: 0.25rem;
            padding: 0.375rem 1rem;
        }

        .view-toggle .btn.active {
            background-color: var(--student-primary);
            color: white;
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
                        <i class="fas fa-graduation-cap"></i> Maryland Public School
                    </h5>
                    <p class="text-white text-center small">Student Portal</p>
                    <hr class="bg-white">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="grades.php">
                                <i class="fas fa-chart-line"></i> My Grades
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="attendance.php">
                                <i class="fas fa-calendar-check"></i> Attendance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="schedule.php">
                                <i class="fas fa-clock"></i> My Schedule
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assignments.php">
                                <i class="fas fa-tasks"></i> Assignments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="courses.php">
                                <i class="fas fa-book"></i> My Courses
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
                <div class="page-header-enhanced fade-in-up">
                    <div>
                        <h1 class="page-title-large">
                            <span>🕐</span>
                            My Schedule
                        </h1>
                        <p class="page-subtitle">View your daily and weekly class schedule</p>
                    </div>
                    <div class="view-toggle-buttons">
                        <a href="schedule.php?view=daily" class="view-toggle-btn <?php echo $viewMode === 'daily' ? 'active' : ''; ?>">
                            <i class="fas fa-list me-1"></i>Daily
                        </a>
                        <a href="schedule.php?view=weekly" class="view-toggle-btn <?php echo $viewMode === 'weekly' ? 'active' : ''; ?>">
                            <i class="fas fa-calendar me-1"></i>Weekly
                        </a>
                    </div>
                </div>

                <!-- Current Period Alert -->
                <div class="current-time-banner fade-in-up">
                    <i class="fas fa-clock me-2"></i>
                    <strong>Current Time:</strong> <?php echo date('g:i A'); ?> |
                    <strong>Current Period:</strong> <?php echo $currentPeriod; ?>
                </div>

                <?php if ($viewMode === 'daily'): ?>
                <!-- Daily Schedule View -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">
                                    <i class="fas fa-calendar-day me-2"></i>Today's Schedule - <?php echo date('l, F j, Y'); ?>
                                </h6>
                            </div>
                            <div class="card-body">
                                <?php if(count($todaySchedule) > 0): ?>
                                    <?php foreach($classPeriods as $period => $times): ?>
                                        <?php 
                                        $class = isset($todaySchedule[$period]) ? $todaySchedule[$period] : null;
                                        $attendance = isset($attendanceLookup[$period]) ? $attendanceLookup[$period] : null;
                                        $isCurrent = ($currentPeriod === $period);
                                        $currentHour = date('H');
                                        $currentMinute = date('i');
                                        $currentTimeMinutes = $currentHour * 60 + $currentMinute;
                                        $periodStartMinutes = intval(substr($times['start'], 0, 2)) * 60 + intval(substr($times['start'], 3, 2));
                                        $isCompleted = $currentTimeMinutes > $periodStartMinutes + 60;
                                        ?>
                                        <div class="schedule-subject-card <?php echo $isCurrent ? 'current' : ($isCompleted ? 'completed' : 'upcoming'); ?> fade-in-up delay-<?php echo array_search($period, array_keys($classPeriods)) + 1; ?>">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1">
                                                        <?php echo $period; ?>
                                                        <?php if($isCurrent): ?>
                                                            <span class="badge bg-warning ms-2">Current</span>
                                                        <?php endif; ?>
                                                    </h6>
                                                    <span class="time-badge"><?php echo $times['start']; ?> - <?php echo $times['end']; ?></span>
                                                </div>
                                                <div class="text-end">
                                                    <?php if($class): ?>
                                                        <h6 class="text-info mb-1"><?php echo htmlspecialchars($class['subjectName']); ?></h6>
                                                        <p class="mb-1"><?php echo htmlspecialchars($class['subjectCode']); ?></p>
                                                        <small class="text-muted"><?php echo htmlspecialchars($class['teacherName']); ?></small>
                                                        <?php if($attendance): ?>
                                                            <br><span class="badge <?php echo getStatusBadgeClass($attendance['status']); ?> mt-1">
                                                                <?php echo ucfirst($attendance['status']); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">Free Period</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> No classes scheduled for today.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Today's Quick Info -->
                    <div class="col-md-4">
                        <div class="quick-info-card fade-in-up delay-2">
                            <div class="quick-info-date">📅</div>
                            <h5><?php echo $currentDay; ?></h5>
                            <p class="text-muted"><?php echo date('F j, Y'); ?></p>

                            <hr style="margin: 1.5rem 0;">

                            <h6>Today's Classes:</h6>
                            <ul class="list-unstyled">
                                <?php
                                $classCount = 0;
                                foreach($todaySchedule as $period => $class):
                                    $classCount++;
                                ?>
                                    <li class="mb-2">
                                        <i class="fas fa-book text-info me-2"></i>
                                        <?php echo htmlspecialchars($class['subjectName']); ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>

                            <div class="quick-info-classes mt-3">
                                <?php echo $classCount; ?>
                            </div>
                            <small class="text-muted">classes today</small>
                        </div>
                    </div>
                </div>

                <?php else: ?>
                <!-- Weekly Schedule View -->
                <div class="row">
                    <div class="col-12">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">
                                    <i class="fas fa-calendar me-2"></i>Weekly Schedule
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="weekly-schedule">
                                    <!-- Header row -->
                                    <div class="schedule-cell header">Time</div>
                                    <div class="schedule-cell header">Monday</div>
                                    <div class="schedule-cell header">Tuesday</div>
                                    <div class="schedule-cell header">Wednesday</div>
                                    <div class="schedule-cell header">Thursday</div>
                                    <div class="schedule-cell header">Friday</div>

                                    <!-- Period rows -->
                                    <?php foreach($classPeriods as $period => $times): ?>
                                        <div class="schedule-cell time-header">
                                            <div><?php echo $period; ?></div>
                                            <small><?php echo $times['start']; ?> - <?php echo $times['end']; ?></small>
                                        </div>
                                        
                                        <?php foreach(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'] as $day): ?>
                                            <?php 
                                            $class = isset($scheduleMapping[$day][$period]) ? $scheduleMapping[$day][$period] : null;
                                            $isCurrent = ($day === $currentDay && $period === $currentPeriod);
                                            ?>
                                            <div class="schedule-cell <?php echo $class ? 'has-class' : ''; ?> <?php echo $isCurrent ? 'current-time' : ''; ?>">
                                                <?php if($class): ?>
                                                    <div class="class-info">
                                                        <div class="class-title"><?php echo htmlspecialchars($class['subjectName']); ?></div>
                                                        <div><?php echo htmlspecialchars($class['subjectCode']); ?></div>
                                                        <small class="text-muted"><?php echo htmlspecialchars($class['teacherName']); ?></small>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">Free</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Enrolled Subjects Summary -->
                <div class="row">
                    <div class="col-12">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">Enrolled Subjects (<?php echo count($enrolledSubjects); ?>)</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php foreach($enrolledSubjects as $subject): ?>
                                    <div class="col-md-4 mb-3">
                                        <div class="schedule-subject-card fade-in-up">
                                            <h6 class="text-info"><?php echo htmlspecialchars($subject['subjectName']); ?></h6>
                                            <p class="mb-1"><?php echo htmlspecialchars($subject['subjectCode']); ?></p>
                                            <p class="mb-1">
                                                <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($subject['teacherName']); ?>
                                            </p>
                                            <small class="text-muted">
                                                <i class="fas fa-star me-1"></i><?php echo $subject['credits']; ?> credits
                                            </small>
                                            <?php if($subject['teacherEmail']): ?>
                                            <br><a href="mailto:<?php echo htmlspecialchars($subject['teacherEmail']); ?>" class="btn btn-sm btn-outline-info mt-2">
                                                <i class="fas fa-envelope me-1"></i>Email Teacher
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>