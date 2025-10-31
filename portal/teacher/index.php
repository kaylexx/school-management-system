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
$currentDate = date('Y-m-d');
$currentDay = date('l');
$totalStudents = 0;
$presentToday = 0;
$absentToday = 0;
$lateToday = 0;
$totalSubjects = 1;
$attendancePercentage = 0;
$studentsWithGrades = []; // Initialize to prevent undefined variable error
$recentAbsences = []; // Initialize to prevent undefined variable error

try {
    // Get total students for this teacher from teacherstudenttable
    $sql = "SELECT COUNT(*) as total FROM teacherstudenttable WHERE teacherID = :teacherID";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':teacherID', $teacherID, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalStudents = $result['total'] ?? 0;

    // Get today's attendance for students taught by this teacher
    $sql = "SELECT 
            COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present,
            COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent,
            COUNT(CASE WHEN a.status = 'late' THEN 1 END) as late,
            COUNT(*) as total_records
            FROM attendance a
            INNER JOIN teacherstudenttable ts ON a.studentID = ts.studentID
            WHERE ts.teacherID = :teacherID AND a.date = :currentDate";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':teacherID', $teacherID, PDO::PARAM_INT);
    $stmt->bindParam(':currentDate', $currentDate);
    $stmt->execute();
    $attendanceStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $presentToday = $attendanceStats['present'] ?? 0;
    $absentToday = $attendanceStats['absent'] ?? 0;
    $lateToday = $attendanceStats['late'] ?? 0;
    
    $totalAttendance = $presentToday + $absentToday + $lateToday;
    if ($totalAttendance > 0) {
        $attendancePercentage = round(($presentToday / $totalAttendance) * 100, 1);
    }

    // Get recent absences with detailed info
    $sql = "SELECT a.*, u.firstName, u.surName
            FROM attendance a
            INNER JOIN teacherstudenttable ts ON a.studentID = ts.studentID
            INNER JOIN usertable u ON a.studentID = u.userID
            WHERE ts.teacherID = :teacherID 
            AND a.date = :currentDate 
            AND a.status = 'absent'
            ORDER BY a.marked_at DESC
            LIMIT 5";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':teacherID', $teacherID, PDO::PARAM_INT);
    $stmt->bindParam(':currentDate', $currentDate);
    $stmt->execute();
    $recentAbsences = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get teacher's students with their current averages
    $sql = "SELECT DISTINCT u.userID, u.firstName, u.surName,
            AVG(sg.percentage) as currentAverage
            FROM teacherstudenttable ts
            INNER JOIN usertable u ON ts.studentID = u.userID
            LEFT JOIN student_grades sg ON ts.studentID = sg.studentID
            WHERE ts.teacherID = :teacherID
            GROUP BY u.userID, u.firstName, u.surName
            ORDER BY u.firstName, u.surName";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':teacherID', $teacherID, PDO::PARAM_INT);
    $stmt->execute();
    $studentsWithGrades = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    error_log("Dashboard DB Error: " . $e->getMessage());
    // Initialize empty arrays to prevent further errors
    $studentsWithGrades = [];
    $recentAbsences = [];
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
    <title>Teacher Dashboard - Baltimore School</title>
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

        .quick-action-btn i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: block;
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
                            <a class="nav-link active" href="index.php">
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
                        <h2>Teacher Dashboard</h2>
                        <p class="text-muted mb-0">Welcome back, <?php echo htmlspecialchars($teacherName); ?>!</p>
                    </div>
                    <div class="text-end">
                        <p class="mb-0"><strong><?php echo date('l, F j, Y'); ?></strong></p>
                        <p class="mb-0 text-muted">Current: <span class="badge bg-primary"><?php echo $currentPeriod; ?></span></p>
                    </div>
                </div>

                <!-- Database Connection Status -->
                <div class="alert alert-<?php echo ($totalStudents > 0) ? 'success' : 'warning'; ?> alert-dismissible fade show" role="alert">
                    <i class="fas fa-database me-2"></i>
                    <strong><?php echo ($totalStudents > 0) ? 'Database Connected Successfully!' : 'Database Connected but No Students Found'; ?></strong> 
                    Teacher ID: <?php echo $teacherID; ?> | 
                    Total Students: <?php echo $totalStudents; ?> | 
                    Subjects Teaching: <?php echo $totalSubjects; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>

                <!-- Statistics Row -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-value text-primary"><?php echo $totalStudents; ?></div>
                            <div class="stat-label">Total Students</div>
                            <small class="text-muted">From teacherstudenttable</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-value text-success"><?php echo $presentToday; ?></div>
                            <div class="stat-label">Present Today</div>
                            <small class="text-muted"><?php echo $attendancePercentage; ?>% attendance</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-value text-danger"><?php echo $absentToday; ?></div>
                            <div class="stat-label">Absent Today</div>
                            <small class="text-muted">SMS sent to parents</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-value text-warning"><?php echo $totalSubjects; ?></div>
                            <div class="stat-label">Subjects</div>
                            <small class="text-muted">Teaching this semester</small>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions Row -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h5 class="mb-3">Quick Actions</h5>
                    </div>
                    <div class="col-md-3">
                        <a href="attendance.php" class="quick-action-btn">
                            <i class="fas fa-user-check"></i>
                            <strong>Mark Attendance</strong>
                            <small>Current Period</small>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="grades.php" class="quick-action-btn">
                            <i class="fas fa-edit"></i>
                            <strong>Enter Grades</strong>
                            <small>Update scores</small>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="messages.php" class="quick-action-btn">
                            <i class="fas fa-paper-plane"></i>
                            <strong>Send Message</strong>
                            <small>Contact parents</small>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="assignments.php" class="quick-action-btn">
                            <i class="fas fa-plus-circle"></i>
                            <strong>Create Assignment</strong>
                            <small>New homework</small>
                        </a>
                    </div>
                </div>

                <!-- Students List -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">My Students (Found: <?php echo count($studentsWithGrades); ?>)</h6>
                            </div>
                            <div class="card-body">
                                <?php if(count($studentsWithGrades) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>Student Name</th>
                                                    <th>Student ID</th>
                                                    <th>Current Average</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($studentsWithGrades as $student): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($student['firstName'] . ' ' . $student['surName']); ?></td>
                                                    <td><?php echo $student['userID']; ?></td>
                                                    <td>
                                                        <?php 
                                                        $avg = $student['currentAverage'] ? round($student['currentAverage'], 1) : 'No grades';
                                                        echo $avg;
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-success">Active</span>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning">
                                        <h6>⚠️ No Students Found</h6>
                                        <p>No students found in teacherstudenttable for Teacher ID <?php echo $teacherID; ?>.</p>
                                        
                                        <?php if($totalStudents == 0): ?>
                                        <div class="mt-3">
                                            <h6>Troubleshooting Tips:</h6>
                                            <ul>
                                                <li>Verify Teacher ID <?php echo $teacherID; ?> exists in teacherstudenttable</li>
                                                <li>Check if there are any records in teacherstudenttable</li>
                                                <li>Ensure the database connection is working properly</li>
                                            </ul>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Absences -->
                <?php if(count($recentAbsences) > 0): ?>
                <div class="row">
                    <div class="col-md-12">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">Today's Absences</h6>
                            </div>
                            <div class="card-body">
                                <?php foreach($recentAbsences as $absence): ?>
                                <div class="alert alert-warning">
                                    <strong><?php echo htmlspecialchars($absence['firstName'] . ' ' . $absence['surName']); ?></strong>
                                    was marked absent during <?php echo $absence['period']; ?> period.
                                    <small class="text-muted">(<?php echo $absence['notes']; ?>)</small>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>