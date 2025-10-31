<?php
session_start();

// Check if user is logged in and is a parent
if (!isset($_SESSION['userID']) || $_SESSION['categoryID'] != 4) {
    header('Location: ../index.php');
    exit();
}

$parentName = $_SESSION['firstName'] . ' ' . $_SESSION['surName'];
$parentID = $_SESSION['userID'];

// Database connection
require_once('../../essentials/config.php');

// Get all students associated with this parent
$sql = "SELECT s.*, u.firstName, u.surName, c.className, g.gradeName 
        FROM student s 
        LEFT JOIN usertable u ON s.studentID = u.userID 
        LEFT JOIN classtable c ON s.classID = c.classID
        LEFT JOIN gradetable g ON s.gradeID = g.gradeID
        WHERE s.studentID IN (SELECT studentID FROM studentparenttable WHERE parentid = :parentId)";

$stmt = $dbh->prepare($sql);
$stmt->bindParam(':parentId', $parentID);
$stmt->execute();
$studentData = $stmt->fetchAll(PDO::FETCH_ASSOC);

// For now, use the first student (you can add student selection later)
$studentID = !empty($studentData) ? $studentData[0]['studentID'] : null;
$sql = "SELECT s.*, u.firstName, u.surName, c.className, g.gradeName 
        FROM student s 
        LEFT JOIN usertable u ON s.studentID = u.userID 
        LEFT JOIN classtable c ON s.classID = c.classID
        LEFT JOIN gradetable g ON s.gradeID = g.gradeID
        WHERE s.studentID = :studentID";

$stmt = $dbh->prepare($sql);
$stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
$stmt->execute();
$studentData = $stmt->fetch(PDO::FETCH_ASSOC);

// Get real schedule data from database
$weeklySchedule = [];
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

foreach($days as $day) {
    $sql = "SELECT sch.*, s.subjectName, s.subjectCode, 
                   CONCAT(u.firstName, ' ', u.surName) as teacherName,
                   c.className
            FROM studentschedule sch
            LEFT JOIN subjects s ON sch.subjectID = s.subjectID
            LEFT JOIN usertable u ON s.teacherID = u.userID
            LEFT JOIN classtable c ON sch.classID = c.classID
            WHERE sch.studentID = :studentID AND sch.dayOfWeek = :day
            ORDER BY sch.startTime ASC";
    
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->bindParam(':day', $day);
    $stmt->execute();
    $daySchedule = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $weeklySchedule[$day] = [];
    foreach($daySchedule as $class) {
        $weeklySchedule[$day][] = [
            'period' => $class['period'],
            'time' => date('g:i A', strtotime($class['startTime'])) . ' - ' . date('g:i A', strtotime($class['endTime'])),
            'subject' => $class['subjectName'],
            'teacher' => $class['teacherName'] ?: 'TBA',
            'room' => $class['className'] ?: 'TBA',
            'code' => $class['subjectCode']
        ];
    }
}

// Get today's schedule
$today = date('l'); // Gets day name like 'Monday'
$todaySchedule = isset($weeklySchedule[$today]) ? $weeklySchedule[$today] : [];

// Calculate next class
$nextClass = null;
$currentTime = date('H:i');
foreach($todaySchedule as $class) {
    if($class['period'] !== 'Lunch') {
        $classStartTime = date('H:i', strtotime(explode(' - ', $class['time'])[0]));
        if($classStartTime > $currentTime) {
            $nextClass = $class;
            break;
        }
    }
}

// Calculate schedule statistics
$totalClasses = 0;
$uniqueSubjects = [];
foreach($weeklySchedule as $day => $classes) {
    foreach($classes as $class) {
        if($class['period'] !== 'Lunch' && $class['subject'] !== 'Study Hall') {
            $totalClasses++;
            $uniqueSubjects[$class['subject']] = true;
        }
    }
}

function getSubjectIcon($subject) {
    $icons = [
        'Mathematics' => 'fa-calculator',
        'English Language Arts' => 'fa-book',
        'Science' => 'fa-flask',
        'History' => 'fa-globe-americas',
        'Physical Education' => 'fa-running',
        'Art' => 'fa-palette',
        'Music' => 'fa-music',
        'Computer Science' => 'fa-laptop-code',
        'Study Hall' => 'fa-book-reader',
        'Lunch Break' => 'fa-utensils'
    ];
    return isset($icons[$subject]) ? $icons[$subject] : 'fa-book';
}

function getSubjectColor($subject) {
    $colors = [
        'Mathematics' => 'primary',
        'English Language Arts' => 'success',
        'Science' => 'info',
        'History' => 'warning',
        'Physical Education' => 'danger',
        'Art' => 'purple',
        'Music' => 'pink',
        'Computer Science' => 'dark',
        'Study Hall' => 'secondary',
        'Lunch Break' => 'light'
    ];
    return isset($colors[$subject]) ? $colors[$subject] : 'secondary';
}

function getCurrentClass($schedule) {
    $currentTime = date('H:i');
    foreach($schedule as $class) {
        $timeRange = explode(' - ', $class['time']);
        if(count($timeRange) == 2) {
            $startTime = date('H:i', strtotime($timeRange[0]));
            $endTime = date('H:i', strtotime($timeRange[1]));
            if($currentTime >= $startTime && $currentTime <= $endTime) {
                return $class;
            }
        }
    }
    return null;
}

$currentClass = getCurrentClass($todaySchedule);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
                    <title>Schedule - Maryland Public School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/modern-parent-portal.css">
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
            color: var(--primary-color);
        }

        /* Schedule Cards */
        .schedule-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
            border-left: 5px solid transparent;
        }

        .schedule-card:hover {
            transform: translateY(-5px);
        }

        .schedule-card.current-class {
            border-left-color: #28a745;
            background: linear-gradient(135deg, #d4edda 0%, #ffffff 100%);
        }

        .schedule-card.next-class {
            border-left-color: #ffc107;
            background: linear-gradient(135deg, #fff3cd 0%, #ffffff 100%);
        }

        /* Subject Icons */
        .subject-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
            margin-right: 1rem;
        }

        .subject-icon.bg-purple {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .subject-icon.bg-pink {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        /* Weekly Schedule Grid */
        .weekly-schedule {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
        }

        .schedule-grid {
            display: grid;
            grid-template-columns: 120px repeat(5, 1fr);
            gap: 1px;
            background: #e3e6f0;
        }

        .schedule-header {
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem;
            text-align: center;
            font-weight: 600;
        }

        .schedule-time {
            background: #f8f9fc;
            padding: 1rem 0.5rem;
            text-align: center;
            font-weight: 600;
            color: #5a5c69;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.875rem;
        }

        .schedule-cell {
            background: white;
            padding: 0.75rem;
            min-height: 80px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            transition: all 0.3s;
            cursor: pointer;
        }

        .schedule-cell:hover {
            background: #f8f9fc;
            transform: scale(1.02);
        }

        .schedule-cell.lunch {
            background: #fff3cd;
            color: #856404;
        }

        .schedule-cell.current {
            background: #d4edda;
            border: 2px solid #28a745;
        }

        .schedule-subject {
            font-weight: 600;
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }

        .schedule-teacher {
            font-size: 0.75rem;
            color: #6c757d;
        }

        .schedule-room {
            font-size: 0.75rem;
            color: #495057;
        }

        /* Current/Next Class Display */
        .current-next-display {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .class-time {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .class-details {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* Statistics Cards */
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #858796;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        /* Contact Teacher Button */
        .contact-teacher-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.25rem 0.75rem;
            border-radius: 0.35rem;
            transition: all 0.3s;
            font-size: 0.75rem;
        }

        .contact-teacher-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        /* Time Display */
        .time-display {
            font-family: 'Courier New', monospace;
            font-weight: 600;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            
            .main-content {
                margin-left: 0 !important;
            }

            .schedule-grid {
                grid-template-columns: 80px repeat(5, 1fr);
                font-size: 0.75rem;
            }

            .schedule-cell {
                padding: 0.5rem;
                min-height: 60px;
            }
        }

        @media (max-width: 576px) {
            .schedule-grid {
                display: none;
            }
            
            .mobile-schedule-note {
                display: block !important;
            }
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
                    <hr class="bg-white">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="attendance.php">
                                <i class="fas fa-calendar-check"></i> Attendance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="grades.php">
                                <i class="fas fa-chart-line"></i> Grades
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
                            <a class="nav-link" href="documents.php">
                                <i class="fas fa-file-alt"></i> Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="messages.php">
                                <i class="fas fa-envelope"></i> Messages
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
                    <h2>Class Schedule</h2>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary">
                            <i class="fas fa-calendar-plus"></i> Add to Calendar
                        </button>
                        <button class="btn btn-primary">
                            <i class="fas fa-download"></i> Download Schedule
                        </button>
                    </div>
                </div>

                <!-- Student Info Bar -->
                <div class="alert alert-light d-flex justify-content-between align-items-center">
                    <div>
                        <strong>Student:</strong> <?php echo $studentData ? htmlspecialchars($studentData['firstName'] . ' ' . $studentData['surName']) : 'John Johnson'; ?>
                        <span class="ms-3"><strong>Grade:</strong> <?php echo $studentData ? htmlspecialchars($studentData['gradeName']) : '10th Grade'; ?></span>
                        <span class="ms-3"><strong>Today:</strong> <?php echo date('l, F j, Y'); ?></span>
                        <span class="ms-3 time-display"><strong>Current Time:</strong> <span id="currentTime"><?php echo date('g:i A'); ?></span></span>
                    </div>
                </div>

                <!-- Current/Next Class Display -->
                <div class="current-next-display">
                    <?php if($currentClass): ?>
                        <div class="class-time">Currently in Class</div>
                        <div class="class-details">
                            <i class="fas <?php echo getSubjectIcon($currentClass['subject']); ?> me-2"></i>
                            <?php echo htmlspecialchars($currentClass['subject']); ?> - <?php echo htmlspecialchars($currentClass['time']); ?>
                            <br>
                            <small><?php echo htmlspecialchars($currentClass['teacher']); ?> • <?php echo htmlspecialchars($currentClass['room']); ?></small>
                        </div>
                    <?php elseif($nextClass): ?>
                        <div class="class-time">Next Class</div>
                        <div class="class-details">
                            <i class="fas <?php echo getSubjectIcon($nextClass['subject']); ?> me-2"></i>
                            <?php echo htmlspecialchars($nextClass['subject']); ?> - <?php echo htmlspecialchars($nextClass['time']); ?>
                            <br>
                            <small><?php echo htmlspecialchars($nextClass['teacher']); ?> • <?php echo htmlspecialchars($nextClass['room']); ?></small>
                        </div>
                    <?php else: ?>
                        <div class="class-time">No More Classes Today</div>
                        <div class="class-details">
                            <i class="fas fa-check-circle me-2"></i>
                            School day is complete. Great job!
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Schedule Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo count($uniqueSubjects); ?></div>
                            <div class="stat-label">Subjects</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo $totalClasses; ?></div>
                            <div class="stat-label">Classes/Week</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo count($todaySchedule) - 1; ?></div>
                            <div class="stat-label">Classes Today</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number">45</div>
                            <div class="stat-label">Minutes/Class</div>
                        </div>
                    </div>
                </div>

                <!-- Today's Schedule -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">Today's Schedule - <?php echo $today; ?></h6>
                            </div>
                            <div class="card-body">
                                <?php if(count($todaySchedule) > 0): ?>
                                    <div class="row">
                                        <?php foreach($todaySchedule as $index => $class): ?>
                                            <div class="col-md-6 mb-3">
                                                <div class="schedule-card <?php echo ($currentClass && $currentClass['period'] == $class['period']) ? 'current-class' : ''; ?> <?php echo ($nextClass && $nextClass['period'] == $class['period']) ? 'next-class' : ''; ?>">
                                                    <div class="d-flex align-items-center">
                                                        <div class="subject-icon bg-<?php echo getSubjectColor($class['subject']); ?>">
                                                            <i class="fas <?php echo getSubjectIcon($class['subject']); ?>"></i>
                                                        </div>
                                                        <div class="flex-grow-1">
                                                            <h6 class="mb-1"><?php echo htmlspecialchars($class['subject']); ?></h6>
                                                            <p class="mb-0 text-muted">
                                                                <i class="fas fa-clock me-1"></i><?php echo htmlspecialchars($class['time']); ?>
                                                            </p>
                                                            <?php if($class['teacher']): ?>
                                                            <p class="mb-0 text-muted">
                                                                <i class="fas fa-user-tie me-1"></i><?php echo htmlspecialchars($class['teacher']); ?>
                                                                <?php if($class['teacher'] != '' && $class['period'] != 'Lunch'): ?>
                                                                <button class="btn contact-teacher-btn ms-2">
                                                                    <i class="fas fa-envelope"></i>
                                                                </button>
                                                                <?php endif; ?>
                                                            </p>
                                                            <?php endif; ?>
                                                            <p class="mb-0 text-muted">
                                                                <i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($class['room']); ?>
                                                            </p>
                                                        </div>
                                                        <div class="text-end">
                                                            <span class="badge bg-primary"><?php echo htmlspecialchars($class['period']); ?></span>
                                                            <?php if($class['code']): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars($class['code']); ?></small>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No classes scheduled for today</h5>
                                        <p class="text-muted">Enjoy your day off!</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Weekly Schedule Grid -->
                <div class="row">
                    <div class="col-12">
                        <div class="weekly-schedule">
                            <h5 class="p-3 mb-0 border-bottom">Weekly Schedule Overview</h5>
                            <div class="p-3">
                                <div class="mobile-schedule-note d-none text-center text-muted">
                                    <i class="fas fa-mobile-alt fa-2x mb-2"></i>
                                    <p>Weekly grid view is available on larger screens</p>
                                </div>
                                <div class="schedule-grid">
                                    <!-- Header -->
                                    <div class="schedule-header">Time</div>
                                    <div class="schedule-header">Monday</div>
                                    <div class="schedule-header">Tuesday</div>
                                    <div class="schedule-header">Wednesday</div>
                                    <div class="schedule-header">Thursday</div>
                                    <div class="schedule-header">Friday</div>

                                    <!-- Time slots -->
                                    <?php
                                    $timeSlots = [
                                        '8:00 - 9:00 AM' => '1st',
                                        '9:15 - 10:15 AM' => '2nd',
                                        '10:30 - 11:30 AM' => '3rd',
                                        '11:30 AM - 12:15 PM' => 'Lunch',
                                        '12:15 - 1:15 PM' => '4th',
                                        '1:30 - 2:30 PM' => '5th'
                                    ];

                                    foreach($timeSlots as $time => $period):
                                    ?>
                                    <div class="schedule-time">
                                        <div><?php echo $time; ?></div>
                                        <small class="text-muted"><?php echo $period; ?></small>
                                    </div>
                                    <?php
                                    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
                                    foreach($days as $day):
                                        $daySchedule = $weeklySchedule[$day];
                                        $classForPeriod = null;
                                        foreach($daySchedule as $class) {
                                            if($class['period'] == $period) {
                                                $classForPeriod = $class;
                                                break;
                                            }
                                        }
                                        
                                        $isCurrentClass = ($day == $today && $currentClass && $currentClass['period'] == $period);
                                        $cellClass = 'schedule-cell';
                                        if($period == 'Lunch') $cellClass .= ' lunch';
                                        if($isCurrentClass) $cellClass .= ' current';
                                    ?>
                                    <div class="<?php echo $cellClass; ?>" data-day="<?php echo $day; ?>" data-period="<?php echo $period; ?>">
                                        <?php if($classForPeriod): ?>
                                            <div class="schedule-subject"><?php echo htmlspecialchars($classForPeriod['subject']); ?></div>
                                            <?php if($classForPeriod['teacher']): ?>
                                            <div class="schedule-teacher"><?php echo htmlspecialchars($classForPeriod['teacher']); ?></div>
                                            <?php endif; ?>
                                            <div class="schedule-room"><?php echo htmlspecialchars($classForPeriod['room']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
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
    <script>
        // Update current time every minute
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour: 'numeric', 
                minute: '2-digit',
                hour12: true 
            });
            document.getElementById('currentTime').textContent = timeString;
        }

        // Update time immediately and then every minute
        updateTime();
        setInterval(updateTime, 60000);

        // Handle schedule cell clicks
        document.querySelectorAll('.schedule-cell').forEach(cell => {
            cell.addEventListener('click', function() {
                const day = this.dataset.day;
                const period = this.dataset.period;
                
                // In a real application, this could show more details or allow editing
                if(this.querySelector('.schedule-subject')) {
                    const subject = this.querySelector('.schedule-subject').textContent;
                    const teacher = this.querySelector('.schedule-teacher')?.textContent || 'N/A';
                    const room = this.querySelector('.schedule-room')?.textContent || 'N/A';
                    
                    alert(`${day} - ${period} Period\n\nSubject: ${subject}\nTeacher: ${teacher}\nRoom: ${room}`);
                }
            });
        });

        // Contact teacher functionality
        document.querySelectorAll('.contact-teacher-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                // In a real application, this would open messaging or email
                alert('Contact teacher functionality would be implemented here');
            });
        });

        // Highlight current time period
        function highlightCurrentPeriod() {
            const now = new Date();
            const currentTime = now.getHours() * 60 + now.getMinutes(); // Convert to minutes
            
            // Define time periods in minutes from midnight
            const periods = {
                '1st': { start: 8 * 60, end: 9 * 60 },
                '2nd': { start: 9 * 60 + 15, end: 10 * 60 + 15 },
                '3rd': { start: 10 * 60 + 30, end: 11 * 60 + 30 },
                'Lunch': { start: 11 * 60 + 30, end: 12 * 60 + 15 },
                '4th': { start: 12 * 60 + 15, end: 13 * 60 + 15 },
                '5th': { start: 13 * 60 + 30, end: 14 * 60 + 30 }
            };

            // Remove previous highlights
            document.querySelectorAll('.schedule-cell.current').forEach(cell => {
                if(!cell.classList.contains('current-class')) {
                    cell.classList.remove('current');
                }
            });

            // Add current period highlight
            const today = '<?php echo $today; ?>';
            Object.keys(periods).forEach(period => {
                const timeRange = periods[period];
                if(currentTime >= timeRange.start && currentTime <= timeRange.end) {
                    const cell = document.querySelector(`[data-day="${today}"][data-period="${period}"]`);
                    if(cell) {
                        cell.classList.add('current');
                    }
                }
            });
        }

        // Update period highlighting every minute
        highlightCurrentPeriod();
        setInterval(highlightCurrentPeriod, 60000);
    </script>
</body>
</html>