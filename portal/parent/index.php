<?php
session_start();

// Check if user is logged in and is a parent
if (!isset($_SESSION['userID']) || $_SESSION['categoryID'] != 4) {
    header('Location: ../index.php');
    exit();
}

$parentID = $_SESSION['userID'];
$parentName = $_SESSION['firstName'] . ' ' . $_SESSION['surName'];
$parentEmail = $_SESSION['login'];

// Database connection
require_once('../../essentials/config.php');

// Initialize variables
$studentData = [];
$attendanceStats = [];
$recentGrades = [];
$upcomingAssignments = [];
$todaySchedule = [];
$notifications = [];

try {
    // ═══════════════════════════════════════════════════════
    // GET CHILDREN COUNT - Enhanced for PhD Defense Project
    // ═══════════════════════════════════════════════════════

    error_log("========================================");
    error_log("PARENT DASHBOARD - LOADING CHILDREN");
    error_log("========================================");
    error_log("Parent ID: {$parentID}");
    error_log("Parent Name: {$parentName}");

    // Get all students associated with this parent
    // Updated query for PhD defense project - students are in usertable with categoryID = 5
    $sql = "SELECT
                u.userID as studentID,
                u.firstName,
                u.surName,
                u.middleName,
                u.email,
                u.phone as studentPhone,
                u.gender,
                u.title,
                sp.recordID
            FROM studentparenttable sp
            INNER JOIN usertable u ON sp.studentID = u.userID
            WHERE sp.parentid = :parentId
            AND u.categoryID = 5
            ORDER BY u.firstName ASC";

    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':parentId', $parentID, PDO::PARAM_INT);
    $stmt->execute();
    $studentData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    error_log("Query executed successfully");
    error_log("Children found: " . count($studentData));

    // Diagnostic query if no children found
    if (empty($studentData)) {
        error_log("⚠️ NO CHILDREN FOUND - Running diagnostic queries...");

        // Check if there are ANY links in studentparenttable for this parent
        $diagSQL = "SELECT COUNT(*) as linkCount FROM studentparenttable WHERE parentid = :parentId";
        $diagStmt = $dbh->prepare($diagSQL);
        $diagStmt->bindParam(':parentId', $parentID, PDO::PARAM_INT);
        $diagStmt->execute();
        $linkResult = $diagStmt->fetch(PDO::FETCH_ASSOC);
        error_log("  Links in studentparenttable: " . $linkResult['linkCount']);

        // Check the actual data in studentparenttable
        $diagSQL2 = "SELECT sp.*, u.userID, u.categoryID, u.firstName, u.surName
                     FROM studentparenttable sp
                     LEFT JOIN usertable u ON sp.studentID = u.userID
                     WHERE sp.parentid = :parentId";
        $diagStmt2 = $dbh->prepare($diagSQL2);
        $diagStmt2->bindParam(':parentId', $parentID, PDO::PARAM_INT);
        $diagStmt2->execute();
        $linkData = $diagStmt2->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($linkData)) {
            error_log("  Found " . count($linkData) . " links but they don't match criteria:");
            foreach ($linkData as $link) {
                error_log("    StudentID: {$link['studentID']}, CategoryID: " . ($link['categoryID'] ?? 'NULL') . ", Name: " . ($link['firstName'] ?? 'N/A'));
            }
        } else {
            error_log("  ❌ No links found at all for this parent!");
        }
    } else {
        error_log("✅ Parent Dashboard SUCCESS");
        error_log("   Parent ID: {$parentID}");
        error_log("   Children Count: " . count($studentData));
        foreach ($studentData as $student) {
            error_log("   - Student: {$student['firstName']} {$student['surName']} (ID: {$student['studentID']})");
        }
    }
    error_log("========================================");

    // Get attendance statistics for all children
    if (!empty($studentData)) {
        $studentIds = array_column($studentData, 'studentID');
        $placeholders = str_repeat('?,', count($studentIds) - 1) . '?';
        
        // Get recent attendance (last 7 days)
        $sql = "SELECT 
                COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present,
                COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent,
                COUNT(CASE WHEN a.status = 'late' THEN 1 END) as late,
                COUNT(*) as total
                FROM attendance a
                WHERE a.studentID IN ($placeholders) AND a.date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute($studentIds);
        $attendanceStats = $stmt->fetch(PDO::FETCH_ASSOC);

        // Get recent grades (if student_grades table exists)
        $sql = "SELECT sg.*, s.subjectName, s.subjectCode, a.assignmentName
                FROM student_grades sg
                LEFT JOIN assignments a ON sg.assignmentID = a.assignmentID
                LEFT JOIN subjects s ON a.subjectID = s.subjectID
                WHERE sg.studentID IN ($placeholders)
                ORDER BY sg.gradedDate DESC
                LIMIT 5";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute($studentIds);
        $recentGrades = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get recent assignments (last 90 days to include sample data)
        $sql = "SELECT a.*, s.subjectName, u.firstName as teacherFirstName, u.surName as teacherSurName,
                       ss.studentID, CONCAT(st.firstName, ' ', st.surName) as studentName
                FROM assignments a
                LEFT JOIN subjects s ON a.subjectID = s.subjectID
                LEFT JOIN usertable u ON s.teacherID = u.userID
                LEFT JOIN student_subjects ss ON a.subjectID = ss.subjectID AND ss.status = 'active'
                LEFT JOIN usertable st ON ss.studentID = st.userID
                WHERE ss.studentID IN ($placeholders)
                ORDER BY a.assignedDate DESC
                LIMIT 5";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute($studentIds);
        $upcomingAssignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get today's schedule using studentschedule table
        $sql = "SELECT DISTINCT s.subjectName, s.subjectCode, u.firstName as teacherFirstName, 
                       u.surName as teacherSurName, c.className, sch.dayOfWeek, sch.period, sch.startTime, sch.endTime,
                       sch.studentID, CONCAT(st.firstName, ' ', st.surName) as studentName
                FROM studentschedule sch
                LEFT JOIN subjects s ON sch.subjectID = s.subjectID
                LEFT JOIN usertable u ON s.teacherID = u.userID
                LEFT JOIN classtable c ON sch.classID = c.classID
                LEFT JOIN usertable st ON sch.studentID = st.userID
                WHERE sch.studentID IN ($placeholders) AND sch.dayOfWeek = :currentDay
                ORDER BY sch.startTime ASC";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':currentDay', $currentDay);
        $stmt->execute($studentIds);
        $todaySchedule = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get recent notifications/absences
        $sql = "SELECT a.*, s.subjectName, u.firstName, u.surName
                FROM attendance a
                LEFT JOIN student_subjects ss ON a.studentID = ss.studentID
                LEFT JOIN subjects s ON ss.subjectID = s.subjectID
                LEFT JOIN usertable u ON a.studentID = u.userID
                WHERE a.studentID IN ($placeholders) 
                AND a.status = 'absent' 
                AND a.date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                ORDER BY a.date DESC, a.period ASC
                LIMIT 3";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute($studentIds);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    error_log("========================================");
    error_log("❌ PARENT DASHBOARD DATABASE ERROR");
    error_log("========================================");
    error_log("Error Message: " . $e->getMessage());
    error_log("Error Code: " . $e->getCode());
    error_log("Parent ID: {$parentID}");
    error_log("Parent Name: {$parentName}");
    error_log("Stack Trace: " . $e->getTraceAsString());
    error_log("========================================");
    // Continue with empty data if there's an error
    $studentData = [];
}



// Calculate attendance percentage (recent 7 days)
$attendancePercentage = 0;
if (!empty($attendanceStats) && $attendanceStats['total'] > 0) {
    $attendancePercentage = round(($attendanceStats['present'] / $attendanceStats['total']) * 100, 1);
}

        // Calculate average GPA (simplified)
        $averageGPA = 0;
        if (!empty($recentGrades)) {
            $totalGrade = 0;
            $gradeCount = 0;
            foreach ($recentGrades as $grade) {
                if (isset($grade['percentage']) && is_numeric($grade['percentage'])) {
                    $totalGrade += $grade['percentage'];
                    $gradeCount++;
                }
            }
            if ($gradeCount > 0) {
                $averageGPA = round($totalGrade / $gradeCount, 1);
            }
        }

// Get current date and time
$currentDate = date('Y-m-d');
$currentDay = date('l');
$currentTime = date('H:i');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
                    <title>Parent Dashboard - Maryland Public School</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Modern Parent Portal CSS -->
    <link rel="stylesheet" href="assets/css/modern-parent-portal.css">
    <!-- Modern Parent Dashboard CSS -->
    <link rel="stylesheet" href="assets/css/modern-parent-dashboard.css">
    <!-- Custom CSS -->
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

        /* Sidebar Styles */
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

        .sidebar .nav-item {
            position: relative;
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

        /* Top Navigation Bar */
        .topbar {
            background-color: #fff;
            height: 70px;
            box-shadow: 0 .15rem 1.75rem 0 rgba(58,59,69,.15);
            display: flex;
            align-items: center;
            padding: 0 2rem;
        }

        .topbar .welcome-text {
            color: #5a5c69;
            font-size: 1.1rem;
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

        /* Attendance Status Badges */
        .attendance-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 0.35rem;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .attendance-present {
            background-color: #d1f2eb;
            color: #0e6251;
        }

        .attendance-absent {
            background-color: #f8d7da;
            color: #721c24;
        }

        .attendance-late {
            background-color: #fff3cd;
            color: #856404;
        }

        /* Grade Display */
        .grade-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            font-weight: bold;
            color: white;
        }

        .grade-a { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .grade-b { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .grade-c { background: linear-gradient(135deg, #feca57 0%, #ff9ff3 100%); }
        .grade-d { background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%); }
        .grade-f { background: linear-gradient(135deg, #a8a8a8 0%, #5f5f5f 100%); }

        /* Schedule Table */
        .schedule-table {
            background: white;
            border-radius: 0.5rem;
            overflow: hidden;
        }

        .schedule-table thead {
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .schedule-table th {
            border: none;
            padding: 1rem;
            font-weight: 600;
        }

        .schedule-table td {
            padding: 0.875rem 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #e3e6f0;
        }

        /* Notification Alert */
        .notification-alert {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from {
                transform: translateX(-100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .notification-alert i {
            font-size: 1.5rem;
            margin-right: 1rem;
        }

        /* Contact Teacher Button */
        .contact-teacher-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 0.35rem;
            transition: all 0.3s;
        }

        .contact-teacher-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        /* Student Card */
        .student-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            border-left: 4px solid var(--primary-color);
        }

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
            
            .main-content {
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
                                                    <i class="fas fa-school"></i> Maryland Public School
                    </h5>
                    <hr class="bg-white">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="index.php">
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
                <!-- Top Bar -->
                <div class="topbar mb-4">
                    <div class="d-flex justify-content-between align-items-center w-100">
                        <h4 class="welcome-text mb-0">Welcome back, <span><?php echo htmlspecialchars($parentName); ?></span>!</h4>
                        <div class="d-flex align-items-center">
                            <div class="dropdown">
                                <button class="btn btn-light dropdown-toggle" type="button" id="notificationDropdown" data-bs-toggle="dropdown">
                                    <i class="fas fa-bell"></i>
                                    <?php if (!empty($notifications)): ?>
                                        <span class="badge bg-danger"><?php echo count($notifications); ?></span>
                                    <?php endif; ?>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationDropdown">
                                    <li><h6 class="dropdown-header">Notifications</h6></li>
                                    <?php if (!empty($notifications)): ?>
                                        <?php foreach ($notifications as $notification): ?>
                                            <li>
                                                <a class="dropdown-item" href="#">
                                                    <i class="fas fa-exclamation-circle text-warning"></i> 
                                                    <?php echo htmlspecialchars($notification['firstName'] . ' ' . $notification['surName']); ?> 
                                                    was absent from <?php echo htmlspecialchars($notification['subjectName']); ?> 
                                                    on <?php echo date('M j', strtotime($notification['date'])); ?>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <li><a class="dropdown-item" href="#">No new notifications</a></li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notification Alert (for absent students) -->
                <?php if (!empty($notifications)): ?>
                <div class="modern-alert alert-danger mb-4">
                    <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                    <div class="flex-grow-1">
                        <strong>Attendance Alert!</strong><br>
                        <span>Your child was marked absent from <?php echo htmlspecialchars($notifications[0]['subjectName']); ?>
                        on <?php echo date('M j, Y', strtotime($notifications[0]['date'])); ?>.</span>
                        <div class="mt-2">
                            <button class="btn btn-light btn-sm me-2" onclick="contactTeacher()">Contact Teacher</button>
                            <button class="btn btn-light btn-sm me-2" onclick="contactSchool()">Contact School</button>
                            <button class="btn btn-light btn-sm" onclick="dismissAlert()">Dismiss</button>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Dashboard Overview -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="modern-stat-card attendance loaded delay-1" style="--progress: <?php echo $attendancePercentage; ?>">
                            <div class="circular-progress-container">
                                <svg class="circular-progress-svg" viewBox="0 0 160 160">
                                    <defs>
                                        <linearGradient id="attendanceGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                            <stop offset="0%" style="stop-color:#2dce89;stop-opacity:1" />
                                            <stop offset="100%" style="stop-color:#20c997;stop-opacity:1" />
                                        </linearGradient>
                                    </defs>
                                    <circle class="circle-bg" cx="80" cy="80" r="70"></circle>
                                    <circle class="circle-progress attendance" cx="80" cy="80" r="70"></circle>
                                </svg>
                                <div class="circular-progress-content">
                                    <div class="stat-value-large"><?php echo $attendancePercentage; ?>%</div>
                                    <div class="stat-label-small">Today</div>
                                </div>
                            </div>
                            <div class="stat-description">Attendance</div>
                            <div class="stat-icon-modern"><i class="fas fa-calendar-check"></i></div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="modern-stat-card gpa loaded delay-2" style="--progress: <?php echo ($averageGPA * 10); ?>">
                            <div class="circular-progress-container">
                                <svg class="circular-progress-svg" viewBox="0 0 160 160">
                                    <defs>
                                        <linearGradient id="gpaGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                            <stop offset="0%" style="stop-color:#5e72e4;stop-opacity:1" />
                                            <stop offset="100%" style="stop-color:#825ee4;stop-opacity:1" />
                                        </linearGradient>
                                    </defs>
                                    <circle class="circle-bg" cx="80" cy="80" r="70"></circle>
                                    <circle class="circle-progress gpa" cx="80" cy="80" r="70"></circle>
                                </svg>
                                <div class="circular-progress-content">
                                    <div class="stat-value-large"><?php echo $averageGPA; ?></div>
                                    <div class="stat-label-small">GPA</div>
                                </div>
                            </div>
                            <div class="stat-description">Average GPA</div>
                            <div class="stat-icon-modern"><i class="fas fa-chart-line"></i></div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="modern-stat-card assignments loaded delay-3" style="--progress: <?php echo min(100, count($upcomingAssignments) * 10); ?>">
                            <div class="circular-progress-container">
                                <svg class="circular-progress-svg" viewBox="0 0 160 160">
                                    <defs>
                                        <linearGradient id="assignmentsGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                            <stop offset="0%" style="stop-color:#fb6340;stop-opacity:1" />
                                            <stop offset="100%" style="stop-color:#ffdb4d;stop-opacity:1" />
                                        </linearGradient>
                                    </defs>
                                    <circle class="circle-bg" cx="80" cy="80" r="70"></circle>
                                    <circle class="circle-progress assignments" cx="80" cy="80" r="70"></circle>
                                </svg>
                                <div class="circular-progress-content">
                                    <div class="stat-value-large"><?php echo count($upcomingAssignments); ?></div>
                                    <div class="stat-label-small">Pending</div>
                                </div>
                            </div>
                            <div class="stat-description">Assignments</div>
                            <div class="stat-icon-modern"><i class="fas fa-tasks"></i></div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="modern-stat-card children loaded delay-4" style="--progress: <?php echo min(100, count($studentData) * 25); ?>">
                            <div class="circular-progress-container">
                                <svg class="circular-progress-svg" viewBox="0 0 160 160">
                                    <defs>
                                        <linearGradient id="childrenGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                            <stop offset="0%" style="stop-color:#11cdef;stop-opacity:1" />
                                            <stop offset="100%" style="stop-color:#36d1dc;stop-opacity:1" />
                                        </linearGradient>
                                    </defs>
                                    <circle class="circle-bg" cx="80" cy="80" r="70"></circle>
                                    <circle class="circle-progress children" cx="80" cy="80" r="70"></circle>
                                </svg>
                                <div class="circular-progress-content">
                                    <div class="stat-value-large"><?php echo count($studentData); ?></div>
                                    <div class="stat-label-small">Enrolled</div>
                                </div>
                            </div>
                            <div class="stat-description">Children</div>
                            <div class="stat-icon-modern"><i class="fas fa-users"></i></div>
                        </div>
                    </div>
                </div>

                <!-- Student Information Section -->
                <?php if (!empty($studentData)): ?>
                    <?php foreach ($studentData as $student): ?>
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="student-card">
                                <div class="row">
                                    <div class="col-md-2 text-center">
                                        <img src="https://via.placeholder.com/100" class="rounded-circle mb-2" alt="Student Photo">
                                    </div>
                                    <div class="col-md-5">
                                        <h5><?php echo htmlspecialchars($student['firstName'] . ' ' . $student['surName']); ?></h5>
                                        <p class="mb-1"><strong>Student ID:</strong> <?php echo $student['studentID']; ?></p>
                                        <p class="mb-1"><strong>Title:</strong> <?php echo htmlspecialchars($student['title'] ?? 'N/A'); ?></p>
                                        <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($student['email'] ?? 'N/A'); ?></p>
                                    </div>
                                    <div class="col-md-5">
                                        <p class="mb-1"><strong>School:</strong> Maryland Public School</p>
                                        <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($student['studentPhone'] ?? 'N/A'); ?></p>
                                        <p class="mb-1"><strong>Gender:</strong> <?php echo ($student['gender'] == 1 ? 'Male' : 'Female'); ?></p>
                                        <p class="mb-1"><strong>Academic Year:</strong> <?php echo date('Y'); ?>-<?php echo date('Y') + 1; ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="modern-alert alert-info">
                                <i class="fas fa-info-circle fa-2x me-3"></i>
                                <div class="flex-grow-1">
                                    No students are currently associated with your account. Please contact the school administration.
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Today's Schedule -->
                <?php if (!empty($todaySchedule)): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="modern-dashboard-card">
                            <div class="modern-card-header">
                                <i class="fas fa-clock"></i>
                                <span>Today's Schedule</span>
                                <span class="badge badge-modern bg-primary ms-auto"><?php echo $currentDay . ', ' . date('F j, Y'); ?></span>
                            </div>
                            <div class="modern-card-body">
                                <div class="table-responsive">
                                    <table class="modern-table">
                                        <thead>
                                            <tr>
                                                <th>Student</th>
                                                <th>Period</th>
                                                <th>Time</th>
                                                <th>Subject</th>
                                                <th>Teacher</th>
                                                <th>Class</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($todaySchedule as $subject): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($subject['studentName']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($subject['period']); ?></td>
                                                <td><?php echo date('g:i A', strtotime($subject['startTime'])) . ' - ' . date('g:i A', strtotime($subject['endTime'])); ?></td>
                                                <td><i class="fas fa-book text-primary"></i> <?php echo htmlspecialchars($subject['subjectName']); ?></td>
                                                <td><?php echo htmlspecialchars($subject['teacherFirstName'] . ' ' . $subject['teacherSurName']); ?></td>
                                                <td><?php echo htmlspecialchars($subject['className']); ?></td>
                                                <td><span class="attendance-badge attendance-present">Scheduled</span></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Grades & Assignments Row -->
                <div class="row mb-4">
                    <!-- Recent Grades -->
                    <div class="col-md-6">
                        <div class="modern-dashboard-card">
                            <div class="modern-card-header">
                                <i class="fas fa-chart-line"></i>
                                <span>Recent Grades</span>
                            </div>
                            <div class="modern-card-body">
                                <?php if (!empty($recentGrades)): ?>
                                <div class="table-responsive">
                                    <table class="modern-table">
                                        <thead>
                                            <tr>
                                                <th>Student</th>
                                                <th>Subject</th>
                                                <th>Assignment</th>
                                                <th>Grade</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentGrades as $grade): ?>
                                            <tr>
                                                <td>
                                                    <?php 
                                                    $studentName = '';
                                                    foreach ($studentData as $student) {
                                                        if ($student['studentID'] == $grade['studentID']) {
                                                            $studentName = $student['firstName'] . ' ' . $student['surName'];
                                                            break;
                                                        }
                                                    }
                                                    echo htmlspecialchars($studentName);
                                                    ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($grade['subjectName']); ?></td>
                                                <td><?php echo htmlspecialchars($grade['assignmentName'] ?? 'Assignment'); ?></td>
                                                <td>
                                                    <span class="badge badge-modern grade-<?php echo strtolower($grade['letterGrade'] ?? 'c'); ?>">
                                                        <?php echo htmlspecialchars($grade['letterGrade'] ?? 'N/A'); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M j', strtotime($grade['gradedDate'])); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php else: ?>
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-chart-line fa-3x mb-3"></i>
                                    <p>No recent grades available</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Upcoming Assignments -->
                    <div class="col-md-6">
                        <div class="modern-dashboard-card">
                            <div class="modern-card-header">
                                <i class="fas fa-tasks"></i>
                                <span>Upcoming Assignments</span>
                            </div>
                            <div class="modern-card-body">
                                <?php if (!empty($upcomingAssignments)): ?>
                                <div class="list-group">
                                    <?php foreach ($upcomingAssignments as $assignment): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($assignment['assignmentName']); ?></h6>
                                            <span class="badge badge-modern bg-warning">
                                                Due <?php echo date('M j', strtotime($assignment['dueDate'])); ?>
                                            </span>
                                        </div>
                                        <p class="mb-1"><?php echo htmlspecialchars($assignment['description'] ?? 'No description available'); ?></p>
                                        <small class="text-muted">
                                            <strong>Student:</strong> <?php echo htmlspecialchars($assignment['studentName']); ?> | 
                                            <?php echo htmlspecialchars($assignment['subjectName']); ?> - 
                                            <?php echo htmlspecialchars($assignment['teacherFirstName'] . ' ' . $assignment['teacherSurName']); ?>
                                        </small>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php else: ?>
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-tasks fa-3x mb-3"></i>
                                    <p>No upcoming assignments</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Emergency Contacts Section -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="modern-dashboard-card">
                            <div class="modern-card-header">
                                <i class="fas fa-phone-alt"></i>
                                <span>Emergency Contacts</span>
                                <button class="btn btn-sm btn-modern-primary ms-auto" data-bs-toggle="modal" data-bs-target="#editContactsModal">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                            </div>
                            <div class="modern-card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Primary Contact</h6>
                                        <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($parentName); ?></p>
                                        <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($_SESSION['phone'] ?? 'N/A'); ?></p>
                                        <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($parentEmail); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Secondary Contact</h6>
                                        <p class="mb-1"><strong>Name:</strong> Not specified</p>
                                        <p class="mb-1"><strong>Phone:</strong> Not specified</p>
                                        <p class="mb-1"><strong>Email:</strong> Not specified</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Edit Contacts Modal -->
    <div class="modal fade" id="editContactsModal" tabindex="-1" aria-labelledby="editContactsModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editContactsModalLabel">Edit Emergency Contacts</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form>
                        <h6>Primary Contact</h6>
                        <div class="mb-3">
                            <label for="primaryName" class="form-label">Name</label>
                            <input type="text" class="form-control" id="primaryName" value="<?php echo htmlspecialchars($parentName); ?>">
                        </div>
                        <div class="mb-3">
                            <label for="primaryPhone" class="form-label">Phone</label>
                            <input type="tel" class="form-control" id="primaryPhone" value="<?php echo htmlspecialchars($_SESSION['phone'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label for="primaryEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="primaryEmail" value="<?php echo htmlspecialchars($parentEmail); ?>">
                        </div>
                        <hr>
                        <h6>Secondary Contact</h6>
                        <div class="mb-3">
                            <label for="secondaryName" class="form-label">Name</label>
                            <input type="text" class="form-control" id="secondaryName" placeholder="Enter name">
                        </div>
                        <div class="mb-3">
                            <label for="secondaryPhone" class="form-label">Phone</label>
                            <input type="tel" class="form-control" id="secondaryPhone" placeholder="Enter phone">
                        </div>
                        <div class="mb-3">
                            <label for="secondaryEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="secondaryEmail" placeholder="Enter email">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JavaScript -->
    <script>
        // Contact functions
        function contactTeacher() {
            window.location.href = 'mailto:teacher@school.edu?subject=Regarding Student Attendance';
        }

        function contactSchool() {
            window.location.href = 'tel:+14431234567';
        }

        function dismissAlert() {
            document.querySelector('.notification-alert').style.display = 'none';
        }

        // Handle sidebar navigation
        document.querySelectorAll('.sidebar .nav-link').forEach(link => {
            link.addEventListener('click', function(e) {
                document.querySelectorAll('.sidebar .nav-link').forEach(l => l.classList.remove('active'));
                this.classList.add('active');
            });
        });

        // Auto-refresh data every 5 minutes
        setInterval(function() {
            location.reload();
        }, 300000);
    </script>
</body>
</html>