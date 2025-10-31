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
$enrolledCourses = [];
$selectedCourse = isset($_GET['course']) ? $_GET['course'] : null;
$courseDetails = null;

try {
    // Get enrolled courses with comprehensive details
    $sql = "SELECT 
            s.subjectID,
            s.subjectName,
            s.subjectCode,
            s.credits,
            CONCAT(u.firstName, ' ', u.surName) as teacherName,
            u.email as teacherEmail,
            u.phone as teacherPhone,
            ss.enrollmentDate,
            ss.semester,
            ss.academicYear,
            ss.status,
            AVG(sg.percentage) as currentGrade,
            COUNT(sg.gradeID) as totalGrades,
            COUNT(CASE WHEN a.dueDate >= CURDATE() THEN 1 END) as upcomingAssignments,
            COUNT(CASE WHEN a.dueDate < CURDATE() AND sg.gradeID IS NULL THEN 1 END) as overdueAssignments,
            (SELECT COUNT(*) FROM attendance att WHERE att.studentID = ss.studentID AND att.classID = s.subjectID) as totalClasses,
            (SELECT COUNT(*) FROM attendance att WHERE att.studentID = ss.studentID AND att.classID = s.subjectID AND att.status = 'present') as presentClasses
            FROM student_subjects ss
            INNER JOIN subjects s ON ss.subjectID = s.subjectID
            LEFT JOIN usertable u ON s.teacherID = u.userID
            LEFT JOIN assignments a ON a.subjectID = s.subjectID
            LEFT JOIN student_grades sg ON sg.assignmentID = a.assignmentID AND sg.studentID = ss.studentID
            WHERE ss.studentID = :studentID AND ss.status = 'active'
            GROUP BY s.subjectID, s.subjectName, s.subjectCode, s.credits, u.firstName, u.surName, u.email, u.phone, ss.enrollmentDate, ss.semester, ss.academicYear, ss.status
            ORDER BY s.subjectName";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $enrolledCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get detailed course information if a specific course is selected
    if ($selectedCourse) {
        // Get course details
        foreach ($enrolledCourses as $course) {
            if ($course['subjectID'] == $selectedCourse) {
                $courseDetails = $course;
                break;
            }
        }

        if ($courseDetails) {
            // Get recent assignments for this course
            $sql = "SELECT a.*, sg.percentage, sg.letterGrade, sg.gradedDate, sg.comments
                    FROM assignments a
                    LEFT JOIN student_grades sg ON a.assignmentID = sg.assignmentID AND sg.studentID = :studentID
                    WHERE a.subjectID = :courseID
                    ORDER BY a.dueDate DESC
                    LIMIT 10";
            $stmt = $dbh->prepare($sql);
            $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
            $stmt->bindParam(':courseID', $selectedCourse, PDO::PARAM_INT);
            $stmt->execute();
            $courseDetails['assignments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Get recent attendance for this course
            $sql = "SELECT a.*, s.subjectName
                    FROM attendance a
                    LEFT JOIN subjects s ON a.classID = s.subjectID
                    WHERE a.studentID = :studentID AND a.classID = :courseID
                    ORDER BY a.date DESC, a.period DESC
                    LIMIT 10";
            $stmt = $dbh->prepare($sql);
            $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
            $stmt->bindParam(':courseID', $selectedCourse, PDO::PARAM_INT);
            $stmt->execute();
            $courseDetails['attendance'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Get grade distribution for this course
            $sql = "SELECT 
                    COUNT(CASE WHEN sg.letterGrade LIKE 'A%' THEN 1 END) as aGrades,
                    COUNT(CASE WHEN sg.letterGrade LIKE 'B%' THEN 1 END) as bGrades,
                    COUNT(CASE WHEN sg.letterGrade LIKE 'C%' THEN 1 END) as cGrades,
                    COUNT(CASE WHEN sg.letterGrade LIKE 'D%' THEN 1 END) as dGrades,
                    COUNT(CASE WHEN sg.letterGrade = 'F' THEN 1 END) as fGrades
                    FROM student_grades sg
                    INNER JOIN assignments a ON sg.assignmentID = a.assignmentID
                    WHERE sg.studentID = :studentID AND a.subjectID = :courseID";
            $stmt = $dbh->prepare($sql);
            $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
            $stmt->bindParam(':courseID', $selectedCourse, PDO::PARAM_INT);
            $stmt->execute();
            $courseDetails['gradeDistribution'] = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }

} catch(PDOException $e) {
    error_log("Student Courses DB Error: " . $e->getMessage());
    $enrolledCourses = [];
    $courseDetails = null;
}

// Helper functions
function getGradeColorClass($letterGrade) {
    if (!$letterGrade) return 'grade-incomplete';
    $firstLetter = strtoupper(substr($letterGrade, 0, 1));
    switch($firstLetter) {
        case 'A': return 'grade-a';
        case 'B': return 'grade-b';
        case 'C': return 'grade-c';
        case 'D': return 'grade-d';
        default: return 'grade-f';
    }
}

function getAttendancePercentage($present, $total) {
    return $total > 0 ? round(($present / $total) * 100, 1) : 0;
}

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
    <title>My Courses - Baltimore School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/modern-dashboard.css" rel="stylesheet">
    <link href="assets/css/modern-pages.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        /* Course Cards */
        .course-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: all 0.3s;
            cursor: pointer;
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 2rem 0 rgba(58,59,69,.25);
        }

        .course-card.selected {
            border: 2px solid var(--student-primary);
            transform: translateY(-5px);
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
        .grade-f { background-color: #f5c6cb; color: #721c24; }
        .grade-incomplete { background-color: #e2e3e5; color: #495057; }

        .progress-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
            font-size: 0.9rem;
        }

        .teacher-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .stat-item {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--student-primary);
        }

        .stat-label {
            font-size: 0.8rem;
            color: #6c757d;
            text-transform: uppercase;
        }

        .table th {
            background-color: var(--student-primary);
            color: white;
            border: none;
        }

        .course-header {
            background: linear-gradient(135deg, var(--student-primary) 0%, var(--student-secondary) 100%);
            color: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .back-btn {
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            border-radius: 50px;
            padding: 0.5rem 1rem;
            transition: all 0.3s;
        }

        .back-btn:hover {
            background: rgba(255,255,255,0.3);
            color: white;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 1.5rem;
        }

        .no-courses {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }

        .no-courses i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #dee2e6;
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
                            <a class="nav-link active" href="courses.php">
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
                <?php if (!$selectedCourse): ?>
                <!-- Course Overview -->
                <div class="page-header-enhanced fade-in-up">
                    <div>
                        <h2 class="page-title-large">📚 My Courses</h2>
                        <p class="page-subtitle">Manage and track your enrolled courses</p>
                    </div>
                    <div class="text-end">
                        <div class="progress-circle" style="background-color: var(--student-primary);">
                            <?php echo count($enrolledCourses); ?>
                        </div>
                        <small class="text-muted">Enrolled Courses</small>
                    </div>
                </div>

                <!-- Courses Grid -->
                <?php if(count($enrolledCourses) > 0): ?>
                    <div class="courses-grid-enhanced fade-in-up delay-1">
                        <?php
                        $gradientClasses = ['math', 'english', 'science', 'history'];
                        $courseIndex = 0;
                        foreach($enrolledCourses as $course):
                            $attendanceRate = getAttendancePercentage($course['presentClasses'], $course['totalClasses']);
                            $currentGrade = $course['currentGrade'] ? round($course['currentGrade'], 1) : 0;
                            $gradientClass = $gradientClasses[$courseIndex % count($gradientClasses)];
                            $courseIndex++;
                            ?>
                            <div class="course-card-enhanced" onclick="viewCourse(<?php echo $course['subjectID']; ?>)" style="cursor: pointer;">
                                <div class="course-header-gradient <?php echo $gradientClass; ?>">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h3 class="course-title-large"><?php echo htmlspecialchars($course['subjectName']); ?></h3>
                                            <span class="course-code-badge"><?php echo htmlspecialchars($course['subjectCode']); ?> • <?php echo $course['credits']; ?> Credits</span>
                                        </div>
                                        <div class="text-end">
                                            <?php if($currentGrade > 0): ?>
                                                <div class="grade-badge <?php echo getGradeColorClass($currentGrade >= 90 ? 'A' : ($currentGrade >= 80 ? 'B' : ($currentGrade >= 70 ? 'C' : 'D'))); ?>">
                                                    <?php echo $currentGrade; ?>%
                                                </div>
                                            <?php else: ?>
                                                <span class="grade-badge grade-incomplete">No grades</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="course-body-enhanced">
                                    <div class="d-flex align-items-center mb-3">
                                        <i class="fas fa-user-tie fa-2x me-3 text-primary"></i>
                                        <div>
                                            <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($course['teacherName']); ?></h6>
                                            <small class="text-muted">Instructor</small>
                                        </div>
                                    </div>

                                    <div class="course-stats-mini-grid">
                                        <div class="mini-stat">
                                            <div class="mini-stat-number"><?php echo $attendanceRate; ?>%</div>
                                            <div class="mini-stat-label">Attendance</div>
                                        </div>
                                        <div class="mini-stat">
                                            <div class="mini-stat-number"><?php echo $course['totalGrades']; ?></div>
                                            <div class="mini-stat-label">Grades</div>
                                        </div>
                                        <div class="mini-stat">
                                            <div class="mini-stat-number text-warning"><?php echo $course['upcomingAssignments'] ?? 0; ?></div>
                                            <div class="mini-stat-label">Upcoming</div>
                                        </div>
                                        <div class="mini-stat">
                                            <div class="mini-stat-number text-danger"><?php echo $course['overdueAssignments'] ?? 0; ?></div>
                                            <div class="mini-stat-label">Overdue</div>
                                        </div>
                                    </div>

                                    <div class="text-center mt-3">
                                        <small class="text-muted">
                                            Enrolled: <?php echo date('M j, Y', strtotime($course['enrollmentDate'])); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-courses">
                        <i class="fas fa-book-open"></i>
                        <h4>No Courses Found</h4>
                        <p>You are not currently enrolled in any courses.</p>
                    </div>
                <?php endif; ?>

                <?php else: ?>
                <!-- Course Detail View -->
                <?php if($courseDetails): ?>
                <div class="course-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <button class="back-btn" onclick="window.location.href='courses.php'">
                                <i class="fas fa-arrow-left me-2"></i>Back to Courses
                            </button>
                            <h2 class="mt-3 mb-1"><?php echo htmlspecialchars($courseDetails['subjectName']); ?></h2>
                            <p class="mb-0"><?php echo htmlspecialchars($courseDetails['subjectCode']); ?> • <?php echo $courseDetails['credits']; ?> Credits</p>
                        </div>
                        <div class="text-end">
                            <?php 
                            $currentGrade = $courseDetails['currentGrade'] ? round($courseDetails['currentGrade'], 1) : 0;
                            $attendanceRate = getAttendancePercentage($courseDetails['presentClasses'], $courseDetails['totalClasses']);
                            ?>
                            <div class="d-flex gap-3">
                                <div class="text-center">
                                    <div class="progress-circle" style="background-color: rgba(255,255,255,0.2);">
                                        <?php echo $currentGrade; ?>%
                                    </div>
                                    <small>Current Grade</small>
                                </div>
                                <div class="text-center">
                                    <div class="progress-circle" style="background-color: rgba(255,255,255,0.2);">
                                        <?php echo $attendanceRate; ?>%
                                    </div>
                                    <small>Attendance</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Teacher Information -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">
                                    <i class="fas fa-user-tie me-2"></i>Instructor Information
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h5><?php echo htmlspecialchars($courseDetails['teacherName']); ?></h5>
                                        <p class="text-muted">Course Instructor</p>
                                        
                                        <?php if($courseDetails['teacherEmail']): ?>
                                        <p>
                                            <i class="fas fa-envelope me-2"></i>
                                            <a href="mailto:<?php echo htmlspecialchars($courseDetails['teacherEmail']); ?>">
                                                <?php echo htmlspecialchars($courseDetails['teacherEmail']); ?>
                                            </a>
                                        </p>
                                        <?php endif; ?>
                                        
                                        <?php if($courseDetails['teacherPhone']): ?>
                                        <p>
                                            <i class="fas fa-phone me-2"></i>
                                            <?php echo htmlspecialchars($courseDetails['teacherPhone']); ?>
                                        </p>
                                        <?php endif; ?>
                                        
                                        <a href="mailto:<?php echo htmlspecialchars($courseDetails['teacherEmail']); ?>" class="btn btn-primary">
                                            <i class="fas fa-envelope me-2"></i>Send Email
                                        </a>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Course Information</h6>
                                        <ul class="list-unstyled">
                                            <li><strong>Semester:</strong> <?php echo $courseDetails['semester']; ?> <?php echo $courseDetails['academicYear']; ?></li>
                                            <li><strong>Enrolled:</strong> <?php echo date('M j, Y', strtotime($courseDetails['enrollmentDate'])); ?></li>
                                            <li><strong>Status:</strong> <span class="badge bg-success"><?php echo ucfirst($courseDetails['status']); ?></span></li>
                                            <li><strong>Credits:</strong> <?php echo $courseDetails['credits']; ?></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Grade Distribution Chart -->
                    <div class="col-md-4">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">Grade Distribution</h6>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="gradeChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Assignments and Attendance -->
                <div class="row">
                    <!-- Recent Assignments -->
                    <div class="col-md-6">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">Recent Assignments</h6>
                            </div>
                            <div class="card-body">
                                <?php if(count($courseDetails['assignments']) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Assignment</th>
                                                    <th>Due Date</th>
                                                    <th>Grade</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($courseDetails['assignments'] as $assignment): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($assignment['assignmentName']); ?></strong><br>
                                                        <small class="text-muted"><?php echo ucfirst($assignment['assignmentType']); ?></small>
                                                    </td>
                                                    <td><?php echo date('M j', strtotime($assignment['dueDate'])); ?></td>
                                                    <td>
                                                        <?php if($assignment['percentage']): ?>
                                                            <span class="grade-badge <?php echo getGradeColorClass($assignment['letterGrade']); ?>">
                                                                <?php echo $assignment['percentage']; ?>% (<?php echo $assignment['letterGrade']; ?>)
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-muted">Pending</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No assignments found for this course.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Attendance -->
                    <div class="col-md-6">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">Recent Attendance</h6>
                            </div>
                            <div class="card-body">
                                <?php if(count($courseDetails['attendance']) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Period</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($courseDetails['attendance'] as $attendance): ?>
                                                <tr>
                                                    <td><?php echo date('M j', strtotime($attendance['date'])); ?></td>
                                                    <td><?php echo $attendance['period']; ?></td>
                                                    <td>
                                                        <span class="badge <?php echo getStatusBadgeClass($attendance['status']); ?>">
                                                            <?php echo ucfirst($attendance['status']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No attendance records found for this course.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> Course not found or you do not have access to this course.
                    <a href="courses.php" class="btn btn-warning ms-2">Back to Courses</a>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewCourse(courseId) {
            window.location.href = 'courses.php?course=' + courseId;
        }

        <?php if($selectedCourse && $courseDetails): ?>
        // Create grade distribution chart
        const gradeData = <?php echo json_encode($courseDetails['gradeDistribution']); ?>;
        const ctx = document.getElementById('gradeChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['A Grades', 'B Grades', 'C Grades', 'D Grades', 'F Grades'],
                datasets: [{
                    data: [
                        gradeData.aGrades || 0,
                        gradeData.bGrades || 0,
                        gradeData.cGrades || 0,
                        gradeData.dGrades || 0,
                        gradeData.fGrades || 0
                    ],
                    backgroundColor: [
                        '#28a745',
                        '#17a2b8',
                        '#ffc107',
                        '#fd7e14',
                        '#dc3545'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>