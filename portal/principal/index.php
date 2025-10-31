<?php
session_start();

// Check if user is logged in and is a principal
if (!isset($_SESSION['userID']) || $_SESSION['categoryID'] != 2) {
    header('Location: ../index.php');
    exit();
}

$principalID = $_SESSION['userID'];
$principalName = $_SESSION['firstName'] . ' ' . $_SESSION['surName'];

// Database connection
require_once('../../essentials/config.php');

// Initialize variables
$currentDate = date('Y-m-d');
$currentMonth = date('Y-m');
$schoolStats = [];
$attendanceStats = [];
$academicStats = [];
$alertStats = [];
$recentActivities = [];
$performanceMetrics = [];

try {
    // Get overall school statistics
    $sql = "SELECT 
            (SELECT COUNT(*) FROM usertable WHERE categoryID = 5) as totalStudents,
            (SELECT COUNT(*) FROM usertable WHERE categoryID IN (3,4)) as totalTeachers,
            (SELECT COUNT(*) FROM subjects) as totalSubjects,
            (SELECT COUNT(*) FROM usertable WHERE categoryID = 3) as totalParents,
            (SELECT COUNT(DISTINCT classID) FROM student) as totalClasses";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $schoolStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get school-wide attendance statistics
    $sql = "SELECT 
            COUNT(*) as totalRecords,
            COUNT(CASE WHEN status = 'present' THEN 1 END) as presentCount,
            COUNT(CASE WHEN status = 'absent' THEN 1 END) as absentCount,
            COUNT(CASE WHEN status = 'late' THEN 1 END) as lateCount
            FROM attendance 
            WHERE date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $attendanceStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Calculate attendance percentage
    $totalAttendance = $attendanceStats['totalRecords'] ?? 0;
    $presentCount = $attendanceStats['presentCount'] ?? 0;
    $attendancePercentage = $totalAttendance > 0 ? round(($presentCount / $totalAttendance) * 100, 1) : 0;

    // Get academic performance statistics
    $sql = "SELECT 
            AVG(percentage) as schoolGPA,
            COUNT(*) as totalGrades,
            COUNT(CASE WHEN percentage >= 90 THEN 1 END) as aGrades,
            COUNT(CASE WHEN percentage >= 80 AND percentage < 90 THEN 1 END) as bGrades,
            COUNT(CASE WHEN percentage >= 70 AND percentage < 80 THEN 1 END) as cGrades,
            COUNT(CASE WHEN percentage < 70 THEN 1 END) as lowGrades
            FROM student_grades";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $academicStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get alert statistics (students needing attention)
    $sql = "SELECT 
            COUNT(DISTINCT sg.studentID) as studentsWithGrades,
            COUNT(DISTINCT CASE WHEN avg_grade < 70 THEN sg.studentID END) as failingStudents,
            COUNT(DISTINCT a.studentID) as studentsWithAttendance
            FROM student_grades sg
            LEFT JOIN (
                SELECT studentID, AVG(percentage) as avg_grade 
                FROM student_grades 
                GROUP BY studentID
            ) avg_grades ON sg.studentID = avg_grades.studentID
            LEFT JOIN attendance a ON sg.studentID = a.studentID";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $alertStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get chronic absenteeism (students absent more than 20% of time)
    $sql = "SELECT COUNT(DISTINCT studentID) as chronicAbsent
            FROM (
                SELECT 
                    studentID,
                    COUNT(*) as totalDays,
                    COUNT(CASE WHEN status = 'absent' THEN 1 END) as absentDays,
                    (COUNT(CASE WHEN status = 'absent' THEN 1 END) / COUNT(*)) * 100 as absentRate
                FROM attendance 
                WHERE date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                GROUP BY studentID
                HAVING absentRate > 20
            ) chronic";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $chronicAbsentResult = $stmt->fetch(PDO::FETCH_ASSOC);
    $chronicAbsent = $chronicAbsentResult['chronicAbsent'] ?? 0;

    // Get recent activities (recent grades, attendance issues)
    $sql = "SELECT 
            'Grade Posted' as activityType,
            CONCAT(u.firstName, ' ', u.surName) as studentName,
            CONCAT(s.subjectName, ': ', sg.percentage, '%') as details,
            sg.gradedDate as activityDate
            FROM student_grades sg
            INNER JOIN usertable u ON sg.studentID = u.userID
            INNER JOIN assignments a ON sg.assignmentID = a.assignmentID
            INNER JOIN subjects s ON a.subjectID = s.subjectID
            WHERE sg.gradedDate >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            ORDER BY sg.gradedDate DESC
            LIMIT 5";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $recentActivities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get teacher performance metrics
    $sql = "SELECT 
            CONCAT(u.firstName, ' ', u.surName) as teacherName,
            s.subjectName,
            COUNT(DISTINCT ts.studentID) as studentCount,
            AVG(sg.percentage) as classAverage,
            COUNT(sg.gradeID) as gradesGiven
            FROM usertable u
            INNER JOIN subjects s ON u.userID = s.teacherID
            LEFT JOIN teacherstudenttable ts ON u.userID = ts.teacherID
            LEFT JOIN assignments a ON s.subjectID = a.subjectID
            LEFT JOIN student_grades sg ON a.assignmentID = sg.assignmentID
            WHERE u.categoryID IN (3,4)
            GROUP BY u.userID, s.subjectID
            HAVING studentCount > 0
            ORDER BY classAverage DESC
            LIMIT 5";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $performanceMetrics = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get today's attendance summary
    $sql = "SELECT 
            COUNT(*) as todayTotal,
            COUNT(CASE WHEN status = 'present' THEN 1 END) as todayPresent,
            COUNT(CASE WHEN status = 'absent' THEN 1 END) as todayAbsent,
            COUNT(CASE WHEN status = 'late' THEN 1 END) as todayLate
            FROM attendance 
            WHERE date = CURDATE()";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $todayAttendance = $stmt->fetch(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    error_log("Principal Dashboard DB Error: " . $e->getMessage());
    // Initialize empty arrays to prevent further errors
    $schoolStats = [];
    $attendanceStats = [];
    $academicStats = [];
    $alertStats = [];
    $recentActivities = [];
    $performanceMetrics = [];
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Principal Dashboard - Baltimore School</title>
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
            --principal-primary: #7c4dff;
            --principal-secondary: #9c27b0;
            --principal-dark: #512da8;
            --principal-light: #d1c4e9;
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
            background: linear-gradient(180deg, var(--principal-primary) 10%, var(--principal-dark) 100%);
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
            color: var(--principal-primary);
        }

        /* Stat Cards */
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--principal-primary);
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

        /* Executive Cards */
        .executive-card {
            background: linear-gradient(135deg, var(--principal-primary) 0%, var(--principal-secondary) 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            position: relative;
            overflow: hidden;
        }

        .executive-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }

        .executive-value {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .executive-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* Alert Cards */
        .alert-card {
            border-left: 5px solid;
            border-radius: 0.375rem;
            padding: 1rem;
            margin-bottom: 1rem;
            background: white;
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
        }

        .alert-card.critical {
            border-left-color: var(--danger-color);
        }

        .alert-card.warning {
            border-left-color: var(--warning-color);
        }

        .alert-card.info {
            border-left-color: var(--principal-primary);
        }

        /* Quick Actions */
        .quick-action-btn {
            background: linear-gradient(135deg, var(--principal-primary) 0%, var(--principal-secondary) 100%);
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
            box-shadow: 0 5px 15px rgba(124, 77, 255, 0.4);
            color: white;
            text-decoration: none;
        }

        .quick-action-btn i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: block;
        }

        /* Performance Meter */
        .performance-meter {
            position: relative;
            height: 80px;
            background: #e9ecef;
            border-radius: 40px;
            overflow: hidden;
        }

        .performance-fill {
            height: 100%;
            border-radius: 40px;
            transition: width 0.8s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        .performance-excellent {
            background: linear-gradient(90deg, var(--success-color), #28a745);
        }

        .performance-good {
            background: linear-gradient(90deg, #17a2b8, #007bff);
        }

        .performance-warning {
            background: linear-gradient(90deg, var(--warning-color), #fd7e14);
        }

        .performance-critical {
            background: linear-gradient(90deg, var(--danger-color), #dc3545);
        }

        .activity-item {
            display: flex;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e3e6f0;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            background: var(--principal-light);
            color: var(--principal-primary);
        }

        .today-summary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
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
                        <i class="fas fa-university"></i> Maryland Public School
                    </h5>
                    <p class="text-white text-center small">Principal Portal</p>
                    <hr class="bg-white">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="students.php">
                                <i class="fas fa-users"></i> Students
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="teachers.php">
                                <i class="fas fa-chalkboard-teacher"></i> Teachers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="parents.php">
                                <i class="fas fa-user-friends"></i> Parents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="schedule.php">
                                <i class="fas fa-calendar-alt"></i> Schedule
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="analytics.php">
                                <i class="fas fa-chart-line"></i> Analytics
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="attendance.php">
                                <i class="fas fa-calendar-check"></i> Attendance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="communications.php">
                                <i class="fas fa-comments"></i> Communications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reports.php">
                                <i class="fas fa-file-alt"></i> Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="administration.php">
                                <i class="fas fa-cogs"></i> Administration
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
                        <h2>Principal Dashboard</h2>
                        <p class="text-muted mb-0">School Overview & Management</p>
                    </div>
                    <div class="text-end">
                        <p class="mb-0"><strong><?php echo date('l, F j, Y'); ?></strong></p>
                        <p class="mb-0 text-muted">Current: <span class="badge" style="background-color: var(--principal-primary);"><?php echo $currentPeriod; ?></span></p>
                    </div>
                </div>

                <!-- Executive Summary Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="executive-card">
                            <div class="executive-value"><?php echo $schoolStats['totalStudents'] ?? 0; ?></div>
                            <div class="executive-label">Total Students</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="executive-card">
                            <div class="executive-value"><?php echo $attendancePercentage; ?>%</div>
                            <div class="executive-label">School Attendance</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="executive-card">
                            <div class="executive-value"><?php echo $academicStats['schoolGPA'] ? round($academicStats['schoolGPA'], 1) : '0.0'; ?>%</div>
                            <div class="executive-label">School GPA</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="executive-card">
                            <div class="executive-value"><?php echo $schoolStats['totalTeachers'] ?? 0; ?></div>
                            <div class="executive-label">Faculty Members</div>
                        </div>
                    </div>
                </div>

                <!-- School Statistics Row -->
                <div class="row mb-4">
                    <div class="col-md-2">
                        <div class="stat-card text-center">
                            <div class="stat-value text-primary"><?php echo $schoolStats['totalSubjects'] ?? 0; ?></div>
                            <div class="stat-label">Subjects</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card text-center">
                            <div class="stat-value text-success"><?php echo $schoolStats['totalClasses'] ?? 0; ?></div>
                            <div class="stat-label">Classes</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card text-center">
                            <div class="stat-value text-info"><?php echo $schoolStats['totalParents'] ?? 0; ?></div>
                            <div class="stat-label">Parents</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card text-center">
                            <div class="stat-value text-warning"><?php echo $alertStats['failingStudents'] ?? 0; ?></div>
                            <div class="stat-label">At Risk</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card text-center">
                            <div class="stat-value text-danger"><?php echo $chronicAbsent; ?></div>
                            <div class="stat-label">Chronic Absent</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card text-center">
                            <div class="stat-value" style="color: var(--principal-primary);"><?php echo $academicStats['totalGrades'] ?? 0; ?></div>
                            <div class="stat-label">Total Grades</div>
                        </div>
                    </div>
                </div>

                <!-- Alert Dashboard -->
                <?php if($chronicAbsent > 0 || ($alertStats['failingStudents'] ?? 0) > 0): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">
                                    <i class="fas fa-exclamation-triangle me-2"></i>Alerts & Attention Required
                                </h6>
                            </div>
                            <div class="card-body">
                                <?php if($chronicAbsent > 0): ?>
                                <div class="alert-card critical">
                                    <h6 class="text-danger"><i class="fas fa-calendar-times me-2"></i>Chronic Absenteeism Alert</h6>
                                    <p class="mb-0"><?php echo $chronicAbsent; ?> student(s) have been absent more than 20% of the time in the last 30 days.</p>
                                </div>
                                <?php endif; ?>
                                
                                <?php if(($alertStats['failingStudents'] ?? 0) > 0): ?>
                                <div class="alert-card warning">
                                    <h6 class="text-warning"><i class="fas fa-chart-line-down me-2"></i>Academic Performance Alert</h6>
                                    <p class="mb-0"><?php echo $alertStats['failingStudents']; ?> student(s) currently have grades below 70%.</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Performance Overview -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">Today's Attendance Summary</h6>
                            </div>
                            <div class="card-body">
                                <div class="today-summary">
                                    <div class="row text-center">
                                        <div class="col-3">
                                            <h4><?php echo $todayAttendance['todayPresent'] ?? 0; ?></h4>
                                            <small>Present</small>
                                        </div>
                                        <div class="col-3">
                                            <h4><?php echo $todayAttendance['todayAbsent'] ?? 0; ?></h4>
                                            <small>Absent</small>
                                        </div>
                                        <div class="col-3">
                                            <h4><?php echo $todayAttendance['todayLate'] ?? 0; ?></h4>
                                            <small>Late</small>
                                        </div>
                                        <div class="col-3">
                                            <h4><?php echo $todayAttendance['todayTotal'] ?? 0; ?></h4>
                                            <small>Total Records</small>
                                        </div>
                                    </div>
                                </div>

                                <!-- Grade Distribution -->
                                <h6 class="mt-4 mb-3">Academic Performance Distribution</h6>
                                <div class="row">
                                    <div class="col-3">
                                        <div class="text-center">
                                            <div class="performance-meter">
                                                <div class="performance-fill performance-excellent" style="width: <?php echo $academicStats['totalGrades'] > 0 ? round(($academicStats['aGrades'] / $academicStats['totalGrades']) * 100) : 0; ?>%">
                                                    A: <?php echo $academicStats['aGrades'] ?? 0; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-3">
                                        <div class="text-center">
                                            <div class="performance-meter">
                                                <div class="performance-fill performance-good" style="width: <?php echo $academicStats['totalGrades'] > 0 ? round(($academicStats['bGrades'] / $academicStats['totalGrades']) * 100) : 0; ?>%">
                                                    B: <?php echo $academicStats['bGrades'] ?? 0; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-3">
                                        <div class="text-center">
                                            <div class="performance-meter">
                                                <div class="performance-fill performance-warning" style="width: <?php echo $academicStats['totalGrades'] > 0 ? round(($academicStats['cGrades'] / $academicStats['totalGrades']) * 100) : 0; ?>%">
                                                    C: <?php echo $academicStats['cGrades'] ?? 0; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-3">
                                        <div class="text-center">
                                            <div class="performance-meter">
                                                <div class="performance-fill performance-critical" style="width: <?php echo $academicStats['totalGrades'] > 0 ? round(($academicStats['lowGrades'] / $academicStats['totalGrades']) * 100) : 0; ?>%">
                                                    D/F: <?php echo $academicStats['lowGrades'] ?? 0; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="col-md-4">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">Quick Actions</h6>
                            </div>
                            <div class="card-body">
                                <a href="students.php" class="quick-action-btn">
                                    <i class="fas fa-users"></i>
                                    <strong>Manage Students</strong>
                                    <small>View & oversee all students</small>
                                </a>
                                <a href="teachers.php" class="quick-action-btn">
                                    <i class="fas fa-chalkboard-teacher"></i>
                                    <strong>Teacher Overview</strong>
                                    <small>Monitor faculty performance</small>
                                </a>
                                <a href="reports.php" class="quick-action-btn">
                                    <i class="fas fa-chart-bar"></i>
                                    <strong>Generate Reports</strong>
                                    <small>Academic & attendance reports</small>
                                </a>
                                <a href="communications.php" class="quick-action-btn">
                                    <i class="fas fa-bullhorn"></i>
                                    <strong>Communications</strong>
                                    <small>SMS & parent notifications</small>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activities and Top Performers -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">Recent School Activities</h6>
                            </div>
                            <div class="card-body">
                                <?php if(count($recentActivities) > 0): ?>
                                    <?php foreach($recentActivities as $activity): ?>
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i class="fas fa-star"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($activity['activityType']); ?></h6>
                                                    <small class="text-muted"><?php echo htmlspecialchars($activity['studentName']); ?></small>
                                                </div>
                                                <div class="text-end">
                                                    <small><?php echo htmlspecialchars($activity['details']); ?></small><br>
                                                    <small class="text-muted"><?php echo date('M j', strtotime($activity['activityDate'])); ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center text-muted">
                                        <i class="fas fa-clock fa-2x mb-2"></i>
                                        <p>No recent activities to display.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Top Performing Classes -->
                    <div class="col-md-6">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">Top Performing Classes</h6>
                            </div>
                            <div class="card-body">
                                <?php if(count($performanceMetrics) > 0): ?>
                                    <?php foreach($performanceMetrics as $index => $metric): ?>
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($metric['teacherName']); ?></h6>
                                            <small class="text-muted"><?php echo htmlspecialchars($metric['subjectName']); ?> • <?php echo $metric['studentCount']; ?> students</small>
                                        </div>
                                        <div class="text-end">
                                            <span class="badge" style="background-color: var(--principal-primary);">
                                                <?php echo round($metric['classAverage'], 1); ?>%
                                            </span>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center text-muted">
                                        <i class="fas fa-trophy fa-2x mb-2"></i>
                                        <p>Performance data will appear here.</p>
                                    </div>
                                <?php endif; ?>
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