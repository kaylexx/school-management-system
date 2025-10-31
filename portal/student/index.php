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
$totalSubjects = 0;
$currentGPA = 0;
$totalAssignments = 0;
$pendingAssignments = 0;
$attendancePercentage = 0;
$recentGrades = [];
$upcomingAssignments = [];
$todayClasses = [];

try {
    // Get student's enrolled subjects
    $sql = "SELECT COUNT(*) as total FROM student_subjects WHERE studentID = :studentID AND status = 'active'";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalSubjects = $result['total'] ?? 0;

    // Get current GPA (average of all grades)
    $sql = "SELECT AVG(sg.percentage) as gpa 
            FROM student_grades sg 
            WHERE sg.studentID = :studentID";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $currentGPA = $result['gpa'] ? round($result['gpa'], 1) : 0;

    // Get attendance percentage
    $sql = "SELECT 
            COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present,
            COUNT(*) as total_records
            FROM attendance a
            WHERE a.studentID = :studentID";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $attendanceStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $totalAttendance = $attendanceStats['total_records'] ?? 0;
    $presentCount = $attendanceStats['present'] ?? 0;
    if ($totalAttendance > 0) {
        $attendancePercentage = round(($presentCount / $totalAttendance) * 100, 1);
    }

    // Get assignment counts
    $sql = "SELECT 
            COUNT(*) as total,
            COUNT(CASE WHEN a.dueDate >= CURDATE() THEN 1 END) as pending
            FROM assignments a
            INNER JOIN student_subjects ss ON a.subjectID = ss.subjectID
            WHERE ss.studentID = :studentID AND ss.status = 'active'";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $assignmentStats = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalAssignments = $assignmentStats['total'] ?? 0;
    $pendingAssignments = $assignmentStats['pending'] ?? 0;

    // Get recent grades
    $sql = "SELECT sg.*, s.subjectName, a.assignmentName
            FROM student_grades sg
            INNER JOIN assignments a ON sg.assignmentID = a.assignmentID
            INNER JOIN subjects s ON a.subjectID = s.subjectID
            WHERE sg.studentID = :studentID
            ORDER BY sg.gradedDate DESC
            LIMIT 5";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $recentGrades = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get upcoming assignments
    $sql = "SELECT a.*, s.subjectName
            FROM assignments a
            INNER JOIN subjects s ON a.subjectID = s.subjectID
            INNER JOIN student_subjects ss ON a.subjectID = ss.subjectID
            WHERE ss.studentID = :studentID 
            AND ss.status = 'active'
            AND a.dueDate >= CURDATE()
            ORDER BY a.dueDate ASC
            LIMIT 5";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $upcomingAssignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get today's classes (subjects enrolled)
    $sql = "SELECT s.subjectName, s.subjectCode, u.firstName, u.surName
            FROM student_subjects ss
            INNER JOIN subjects s ON ss.subjectID = s.subjectID
            LEFT JOIN usertable u ON s.teacherID = u.userID
            WHERE ss.studentID = :studentID AND ss.status = 'active'
            ORDER BY s.subjectName";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $todayClasses = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    error_log("Student Dashboard DB Error: " . $e->getMessage());
    // Initialize empty arrays to prevent further errors
    $recentGrades = [];
    $upcomingAssignments = [];
    $todayClasses = [];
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
    else return 'No Class';
}

$currentPeriod = getCurrentPeriod();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Student Dashboard - Baltimore School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/modern-dashboard.css" rel="stylesheet">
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

        /* Stat Cards */
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #858796;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        /* Quick Actions */
        .quick-action-btn {
            background: linear-gradient(135deg, var(--student-primary) 0%, var(--student-secondary) 100%);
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
            box-shadow: 0 5px 15px rgba(54, 185, 204, 0.4);
            color: white;
            text-decoration: none;
        }

        .quick-action-btn i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: block;
        }

        .grade-badge {
            font-weight: bold;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
        }

        .grade-a { background-color: #d4edda; color: #155724; }
        .grade-b { background-color: #d1ecf1; color: #0c5460; }
        .grade-c { background-color: #fff3cd; color: #856404; }
        .grade-d { background-color: #f8d7da; color: #721c24; }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }
            main {
                margin-left: 0 !important;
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
                        <i class="fas fa-graduation-cap"></i> Maryland Public School
                    </h5>
                    <p class="text-white text-center small">Student Portal</p>
                    <hr class="bg-white">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="index.php">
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
                            <a class="nav-link" href="schedule.php">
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
                <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <div>
                        <h2>Student Dashboard</h2>
                        <p class="text-muted mb-0">Welcome back, <?php echo htmlspecialchars($studentName); ?>!</p>
                    </div>
                    <div class="text-end">
                        <p class="mb-0"><strong><?php echo date('l, F j, Y'); ?></strong></p>
                        <p class="mb-0 text-muted">Current: <span class="badge bg-info"><?php echo $currentPeriod; ?></span></p>
                    </div>
                </div>

                <!-- Database Connection Status -->
                <div class="alert alert-<?php echo ($totalSubjects > 0) ? 'success' : 'warning'; ?> alert-dismissible fade show" role="alert">
                    <i class="fas fa-database me-2"></i>
                    <strong><?php echo ($totalSubjects > 0) ? 'Dashboard Loaded Successfully!' : 'Dashboard Connected but No Subjects Found'; ?></strong> 
                    Student ID: <?php echo $studentID; ?> | 
                    Enrolled Subjects: <?php echo $totalSubjects; ?> | 
                    Current GPA: <?php echo $currentGPA; ?>%
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>

                <!-- Statistics Row -->
                <div class="stats-card-container fade-in-up">
                    <div class="modern-stats-card stat-gpa">
                        <div class="stat-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo $currentGPA; ?>%</div>
                            <div class="stat-label">Current GPA</div>
                            <small class="stat-subtitle">Overall Average</small>
                        </div>
                    </div>

                    <div class="modern-stats-card stat-attendance delay-1">
                        <div class="stat-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo $attendancePercentage; ?>%</div>
                            <div class="stat-label">Attendance Rate</div>
                            <small class="stat-subtitle"><?php echo $presentCount; ?> of <?php echo $totalAttendance; ?> classes</small>
                        </div>
                    </div>

                    <div class="modern-stats-card stat-assignments delay-2">
                        <div class="stat-icon">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo $pendingAssignments; ?></div>
                            <div class="stat-label">Pending Assignments</div>
                            <small class="stat-subtitle">Due soon</small>
                        </div>
                    </div>

                    <div class="modern-stats-card stat-courses delay-3">
                        <div class="stat-icon">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value"><?php echo $totalSubjects; ?></div>
                            <div class="stat-label">Enrolled Courses</div>
                            <small class="stat-subtitle">This semester</small>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions Row -->
                <div class="section-container fade-in-up delay-1">
                    <h5 class="section-title mb-4">
                        <i class="fas fa-bolt"></i> Quick Actions
                    </h5>
                    <div class="quick-actions-grid">
                        <a href="grades.php" class="modern-action-btn">
                            <div class="action-icon">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <div class="action-content">
                                <strong>View Grades</strong>
                                <small>Check recent scores</small>
                            </div>
                        </a>

                        <a href="assignments.php" class="modern-action-btn">
                            <div class="action-icon">
                                <i class="fas fa-tasks"></i>
                            </div>
                            <div class="action-content">
                                <strong>Assignments</strong>
                                <small>See what's due</small>
                            </div>
                        </a>

                        <a href="attendance.php" class="modern-action-btn">
                            <div class="action-icon">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                            <div class="action-content">
                                <strong>Attendance</strong>
                                <small>View history</small>
                            </div>
                        </a>

                        <a href="schedule.php" class="modern-action-btn">
                            <div class="action-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="action-content">
                                <strong>My Schedule</strong>
                                <small>Today's classes</small>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Content Row -->
                <div class="row">
                    <!-- Recent Grades -->
                    <div class="col-md-6">
                        <div class="section-container fade-in-up delay-2">
                            <div class="section-header">
                                <h5 class="section-title">
                                    <i class="fas fa-chart-line"></i> Recent Grades
                                </h5>
                            </div>
                            <div class="grades-list">
                                <?php if(count($recentGrades) > 0): ?>
                                    <?php foreach($recentGrades as $grade): ?>
                                    <div class="modern-grade-item">
                                        <div class="grade-info">
                                            <strong class="assignment-name"><?php echo htmlspecialchars($grade['assignmentName']); ?></strong>
                                            <small class="subject-name"><?php echo htmlspecialchars($grade['subjectName']); ?></small>
                                        </div>
                                        <div class="grade-details">
                                            <span class="grade-badge grade-<?php echo strtolower(substr($grade['letterGrade'], 0, 1)); ?>">
                                                <?php echo $grade['percentage']; ?>% (<?php echo $grade['letterGrade']; ?>)
                                            </span>
                                            <small class="grade-date"><?php echo date('M j', strtotime($grade['gradedDate'])); ?></small>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                    <div class="text-center mt-4">
                                        <a href="grades.php" class="modern-link-btn">
                                            View All Grades <i class="fas fa-arrow-right ms-2"></i>
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="empty-state">
                                        <i class="fas fa-chart-line"></i>
                                        <p>No recent grades available</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Upcoming Assignments -->
                    <div class="col-md-6">
                        <div class="section-container fade-in-up delay-3">
                            <div class="section-header">
                                <h5 class="section-title">
                                    <i class="fas fa-tasks"></i> Upcoming Assignments
                                </h5>
                            </div>
                            <div class="assignments-list">
                                <?php if(count($upcomingAssignments) > 0): ?>
                                    <?php foreach($upcomingAssignments as $assignment): ?>
                                    <div class="modern-assignment-item">
                                        <div class="assignment-info">
                                            <strong class="assignment-name"><?php echo htmlspecialchars($assignment['assignmentName']); ?></strong>
                                            <small class="subject-name"><?php echo htmlspecialchars($assignment['subjectName']); ?></small>
                                        </div>
                                        <div class="assignment-details">
                                            <span class="due-badge">
                                                <i class="fas fa-calendar-alt"></i>
                                                <?php echo date('M j', strtotime($assignment['dueDate'])); ?>
                                            </span>
                                            <small class="points-text"><?php echo $assignment['totalPoints']; ?> pts</small>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                    <div class="text-center mt-4">
                                        <a href="assignments.php" class="modern-link-btn">
                                            View All Assignments <i class="fas fa-arrow-right ms-2"></i>
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="empty-state success">
                                        <i class="fas fa-check-circle"></i>
                                        <p>No upcoming assignments!</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Current Courses -->
                <div class="section-container fade-in-up delay-4">
                    <div class="section-header">
                        <h5 class="section-title">
                            <i class="fas fa-book-open"></i> My Current Courses
                            <span class="course-count"><?php echo count($todayClasses); ?> Enrolled</span>
                        </h5>
                    </div>
                    <?php if(count($todayClasses) > 0): ?>
                        <div class="courses-grid">
                            <?php foreach($todayClasses as $class): ?>
                            <div class="modern-course-card">
                                <div class="course-header">
                                    <div class="course-icon">
                                        <i class="fas fa-book"></i>
                                    </div>
                                    <h6 class="course-name"><?php echo htmlspecialchars($class['subjectName']); ?></h6>
                                </div>
                                <div class="course-details">
                                    <div class="detail-item">
                                        <i class="fas fa-code"></i>
                                        <span><?php echo $class['subjectCode']; ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-user-tie"></i>
                                        <span><?php echo htmlspecialchars($class['firstName'] . ' ' . $class['surName']); ?></span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <h6>No Courses Found</h6>
                            <p>No enrolled courses found for Student ID <?php echo $studentID; ?>.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>