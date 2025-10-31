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
$students = [];
$totalStudents = 0;
$averageGrade = 0;
$averageAttendance = 0;
$studentsNeedingAttention = 0;

try {
    // Get students enrolled with this teacher using teacherstudenttable
    $sql = "SELECT DISTINCT u.userID, u.firstName, u.surName, u.email, u.phone, ts.studentID
            FROM teacherstudenttable ts
            INNER JOIN usertable u ON ts.studentID = u.userID
            WHERE ts.teacherID = :teacherID
            ORDER BY u.firstName, u.surName";
    
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':teacherID', $teacherID);
    $stmt->execute();
    $dbStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Process each student and calculate their statistics
    foreach ($dbStudents as $student) {
        $studentID = $student['studentID'];
        
        // Calculate current average from grades
        $sql = "SELECT AVG(percentage) as average FROM student_grades WHERE studentID = :studentID";
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':studentID', $studentID);
        $stmt->execute();
        $gradeResult = $stmt->fetch(PDO::FETCH_ASSOC);
        $currentAverage = $gradeResult['average'] ? round($gradeResult['average'], 1) : 0;

        // Calculate attendance rate
        $sql = "SELECT 
                COUNT(*) as total_records,
                COUNT(CASE WHEN status = 'present' THEN 1 END) as present_count
                FROM attendance 
                WHERE studentID = :studentID";
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':studentID', $studentID);
        $stmt->execute();
        $attendanceResult = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $totalRecords = $attendanceResult['total_records'];
        $presentCount = $attendanceResult['present_count'];
        $attendanceRate = $totalRecords > 0 ? round(($presentCount / $totalRecords) * 100, 1) : 100;

        // Count total absences
        $sql = "SELECT COUNT(*) as absences FROM attendance WHERE studentID = :studentID AND status = 'absent'";
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':studentID', $studentID);
        $stmt->execute();
        $absenceResult = $stmt->fetch(PDO::FETCH_ASSOC);
        $totalAbsences = $absenceResult['absences'];

        // Get last attendance date
        $sql = "SELECT MAX(date) as last_attendance FROM attendance WHERE studentID = :studentID";
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':studentID', $studentID);
        $stmt->execute();
        $lastAttendanceResult = $stmt->fetch(PDO::FETCH_ASSOC);
        $lastAttendance = $lastAttendanceResult['last_attendance'] ?? date('Y-m-d');

        // Determine status based on performance
        $status = 'active';
        if ($currentAverage >= 90 && $attendanceRate >= 95) {
            $status = 'excellent';
        } elseif ($currentAverage < 70 || $attendanceRate < 85 || $totalAbsences > 10) {
            $status = 'at_risk';
        } elseif ($currentAverage < 80 || $attendanceRate < 90 || $totalAbsences > 5) {
            $status = 'needs_attention';
        }

        // Try to get parent info (assuming parent has categoryID = 1 and similar naming)
        $parentName = 'Contact Admin';
        $parentPhone = 'N/A';
        $parentEmail = 'admin@school.edu';
        
        // Look for parent with similar name pattern
        $sql = "SELECT firstName, surName, phone, email FROM usertable 
                WHERE categoryID = 1 AND (firstName LIKE :firstName OR surName LIKE :surName) 
                LIMIT 1";
        $stmt = $dbh->prepare($sql);
        $firstNamePattern = '%' . $student['firstName'] . '%';
        $surNamePattern = '%' . $student['surName'] . '%';
        $stmt->bindParam(':firstName', $firstNamePattern);
        $stmt->bindParam(':surName', $surNamePattern);
        $stmt->execute();
        $parentResult = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($parentResult) {
            $parentName = $parentResult['firstName'] . ' ' . $parentResult['surName'];
            $parentPhone = $parentResult['phone'] ?? $parentPhone;
            $parentEmail = $parentResult['email'] ?? $parentEmail;
        }

        // Add student to array
        $students[] = [
            'id' => $student['userID'],
            'firstName' => $student['firstName'],
            'surName' => $student['surName'],
            'studentID' => 'STU' . str_pad($studentID, 7, '0', STR_PAD_LEFT),
            'email' => $student['email'] ?? $student['firstName'] . '.' . $student['surName'] . '@baltschool.edu',
            'phone' => $student['phone'] ?? '(410) 555-0000',
            'grade' => '10th', // Default grade - you might want to add this to your database
            'class' => 'A',
            'currentAverage' => $currentAverage,
            'attendanceRate' => $attendanceRate,
            'totalAbsences' => $totalAbsences,
            'parentName' => $parentName,
            'parentPhone' => $parentPhone,
            'parentEmail' => $parentEmail,
            'emergencyContact' => $parentName . ' - ' . $parentPhone,
            'subjects' => ['Mathematics'], // Default - you might want to add this to your database
            'status' => $status,
            'lastAttendance' => $lastAttendance,
            'enrollmentDate' => '2024-09-01', // Default
            'address' => 'Baltimore, MD' // Default
        ];
    }

    // Calculate class statistics
    $totalStudents = count($students);
    if ($totalStudents > 0) {
        $averageGrade = array_sum(array_column($students, 'currentAverage')) / $totalStudents;
        $averageAttendance = array_sum(array_column($students, 'attendanceRate')) / $totalStudents;
        $studentsNeedingAttention = count(array_filter($students, function($s) { 
            return in_array($s['status'], ['needs_attention', 'at_risk']); 
        }));
    }

} catch (PDOException $e) {
    error_log("Students page error: " . $e->getMessage());
    // Continue with empty array if there's an error
    $students = [];
    $totalStudents = 0;
    $averageGrade = 0;
    $averageAttendance = 0;
    $studentsNeedingAttention = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>My Students - Maryland Public School</title>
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

        /* Student Cards */
        .student-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
        }

        .student-card:hover {
            transform: translateY(-5px);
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

        /* Student Photo */
        .student-photo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #e3e6f0;
        }

        /* Status Badges */
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .status-excellent {
            background: #d1f2eb;
            color: #0e6251;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-needs-attention {
            background: #fff3cd;
            color: #856404;
        }

        .status-at-risk {
            background: #f8d7da;
            color: #721c24;
        }

        /* Performance Indicators */
        .performance-indicator {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
            margin: 0 auto;
        }

        .performance-excellent { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .performance-good { background: linear-gradient(135deg, #36d1dc 0%, #5b86e5 100%); }
        .performance-average { background: linear-gradient(135deg, #feca57 0%, #ff9ff3 100%); }
        .performance-poor { background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%); }

        /* Quick Action Buttons */
        .quick-action-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            transition: all 0.3s;
            margin: 0.25rem;
        }

        .quick-action-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .quick-action-btn.btn-message {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .quick-action-btn.btn-call {
            background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
            color: #333;
        }

        /* Search and Filter */
        .search-filter-bar {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
        }

        /* Student Detail Modal */
        .student-detail-card {
            border: none;
            border-radius: 15px;
        }

        /* Attendance Progress */
        .attendance-progress {
            height: 8px;
            border-radius: 4px;
            background: #e3e6f0;
            overflow: hidden;
        }

        .attendance-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #1cc88a 0%, #36d1dc 100%);
            transition: width 0.3s;
        }

        /* Contact Info */
        .contact-info {
            background: #f8f9fc;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
        }

        /* View Toggle */
        .view-toggle {
            background: white;
            border-radius: 25px;
            padding: 0.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
        }

        .view-toggle .btn {
            border-radius: 20px;
            border: none;
            padding: 0.75rem 1.5rem;
            margin: 0.25rem;
        }

        .view-toggle .btn.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .stat-number {
                font-size: 2rem;
            }
            
            .student-photo {
                width: 60px;
                height: 60px;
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
                            <a class="nav-link active" href="students.php">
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
                        <h2>My Students</h2>
                        <p class="text-muted mb-0">Manage and monitor your students' progress</p>
                    </div>
                    <div class="text-end">
                        <p class="mb-0"><strong><?php echo date('l, F j, Y'); ?></strong></p>
                        <p class="mb-0 text-muted">Total Students: <span class="badge bg-primary"><?php echo $totalStudents; ?></span></p>
                    </div>
                </div>

                <!-- Database Connection Status -->
                <div class="alert alert-<?php echo ($totalStudents > 0) ? 'success' : 'warning'; ?> alert-dismissible fade show" role="alert">
                    <i class="fas fa-database me-2"></i>
                    <strong><?php echo ($totalStudents > 0) ? 'Students Loaded Successfully!' : 'Database Connected but No Students Found'; ?></strong> 
                    Teacher ID: <?php echo $teacherID; ?> | 
                    Students Found: <?php echo $totalStudents; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>

                <!-- Class Overview Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $totalStudents; ?></div>
                            <div class="stat-label">Total Students</div>
                            <small class="text-muted">From teacherstudenttable</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo round($averageGrade, 1); ?>%</div>
                            <div class="stat-label">Class Average</div>
                            <small class="text-muted">Current semester</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo round($averageAttendance, 1); ?>%</div>
                            <div class="stat-label">Attendance Rate</div>
                            <small class="text-muted">This month</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $studentsNeedingAttention; ?></div>
                            <div class="stat-label">Need Attention</div>
                            <small class="text-muted">At-risk students</small>
                        </div>
                    </div>
                </div>

                <!-- Search and Filter Bar -->
                <div class="search-filter-bar">
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control" placeholder="Search students..." id="searchStudent">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="filterGrade">
                                <option value="">All Grades</option>
                                <option value="10th">10th Grade</option>
                                <option value="11th">11th Grade</option>
                                <option value="12th">12th Grade</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="filterStatus">
                                <option value="">All Status</option>
                                <option value="excellent">Excellent</option>
                                <option value="active">Active</option>
                                <option value="needs_attention">Needs Attention</option>
                                <option value="at_risk">At Risk</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <div class="view-toggle">
                                <button class="btn active" onclick="toggleView('card')"><i class="fas fa-th"></i></button>
                                <button class="btn" onclick="toggleView('list')"><i class="fas fa-list"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Students Grid View -->
                <div id="cardView" class="row">
                    <?php if (!empty($students)): ?>
                        <?php foreach($students as $student): ?>
                        <div class="col-md-6 col-xl-4 student-item" data-grade="<?php echo $student['grade']; ?>" data-status="<?php echo $student['status']; ?>">
                            <div class="student-card">
                                <div class="d-flex align-items-start mb-3">
                                    <img src="https://via.placeholder.com/80" class="student-photo me-3" alt="Student Photo">
                                    <div class="flex-grow-1">
                                        <h5 class="mb-1"><?php echo htmlspecialchars($student['firstName'] . ' ' . $student['surName']); ?></h5>
                                        <p class="text-muted mb-1"><?php echo htmlspecialchars($student['studentID']); ?></p>
                                        <span class="status-badge status-<?php echo str_replace('_', '-', $student['status']); ?>">
                                            <?php echo ucwords(str_replace('_', ' ', $student['status'])); ?>
                                        </span>
                                    </div>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><a class="dropdown-item" href="#" onclick="viewStudent(<?php echo $student['id']; ?>)">
                                                <i class="fas fa-eye"></i> View Details</a></li>
                                            <li><a class="dropdown-item" href="#" onclick="messageParent(<?php echo $student['id']; ?>)">
                                                <i class="fas fa-envelope"></i> Message Parent</a></li>
                                            <li><a class="dropdown-item" href="#" onclick="viewAttendance(<?php echo $student['id']; ?>)">
                                                <i class="fas fa-calendar"></i> Attendance</a></li>
                                            <li><a class="dropdown-item" href="#" onclick="viewGrades(<?php echo $student['id']; ?>)">
                                                <i class="fas fa-chart-line"></i> Grades</a></li>
                                        </ul>
                                    </div>
                                </div>

                                <!-- Performance Indicators -->
                                <div class="row text-center mb-3">
                                    <div class="col-4">
                                        <div class="performance-indicator performance-<?php 
                                            echo $student['currentAverage'] >= 90 ? 'excellent' : 
                                                 ($student['currentAverage'] >= 80 ? 'good' : 
                                                  ($student['currentAverage'] >= 70 ? 'average' : 'poor')); 
                                        ?>">
                                            <?php echo round($student['currentAverage']); ?>%
                                        </div>
                                        <small class="text-muted">Grade</small>
                                    </div>
                                    <div class="col-4">
                                        <div class="performance-indicator performance-<?php 
                                            echo $student['attendanceRate'] >= 95 ? 'excellent' : 
                                                 ($student['attendanceRate'] >= 90 ? 'good' : 
                                                  ($student['attendanceRate'] >= 85 ? 'average' : 'poor')); 
                                        ?>">
                                            <?php echo round($student['attendanceRate']); ?>%
                                        </div>
                                        <small class="text-muted">Attendance</small>
                                    </div>
                                    <div class="col-4">
                                        <div class="performance-indicator performance-<?php 
                                            echo $student['totalAbsences'] <= 2 ? 'excellent' : 
                                                 ($student['totalAbsences'] <= 5 ? 'good' : 
                                                  ($student['totalAbsences'] <= 10 ? 'average' : 'poor')); 
                                        ?>">
                                            <?php echo $student['totalAbsences']; ?>
                                        </div>
                                        <small class="text-muted">Absences</small>
                                    </div>
                                </div>

                                <!-- Contact Information -->
                                <div class="contact-info">
                                    <h6><i class="fas fa-user-friends"></i> Parent Contact</h6>
                                    <p class="mb-1"><strong><?php echo htmlspecialchars($student['parentName']); ?></strong></p>
                                    <p class="mb-1"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($student['parentPhone']); ?></p>
                                    <p class="mb-0"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($student['parentEmail']); ?></p>
                                </div>

                                <!-- Quick Actions -->
                                <div class="text-center mt-3">
                                    <button class="quick-action-btn" onclick="callParent('<?php echo $student['parentPhone']; ?>')">
                                        <i class="fas fa-phone"></i> Call
                                    </button>
                                    <button class="quick-action-btn btn-message" onclick="messageParent(<?php echo $student['id']; ?>)">
                                        <i class="fas fa-sms"></i> Message
                                    </button>
                                    <button class="quick-action-btn" onclick="viewStudent(<?php echo $student['id']; ?>)">
                                        <i class="fas fa-eye"></i> Details
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="alert alert-info text-center">
                                <i class="fas fa-info-circle"></i>
                                <h5>No Students Found</h5>
                                <p>No students are currently assigned to Teacher ID <?php echo $teacherID; ?> in the teacherstudenttable.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Students List View (Hidden by default) -->
                <div id="listView" class="student-card" style="display: none;">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Grade</th>
                                    <th>Status</th>
                                    <th>Current Average</th>
                                    <th>Attendance</th>
                                    <th>Absences</th>
                                    <th>Parent Contact</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($students as $student): ?>
                                <tr class="student-item" data-grade="<?php echo $student['grade']; ?>" data-status="<?php echo $student['status']; ?>">
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="https://via.placeholder.com/40" class="rounded-circle me-2" alt="Student Photo">
                                            <div>
                                                <strong><?php echo htmlspecialchars($student['firstName'] . ' ' . $student['surName']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($student['studentID']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($student['grade']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo str_replace('_', '-', $student['status']); ?>">
                                            <?php echo ucwords(str_replace('_', ' ', $student['status'])); ?>
                                        </span>
                                    </td>
                                    <td><strong><?php echo $student['currentAverage']; ?>%</strong></td>
                                    <td>
                                        <div class="attendance-progress">
                                            <div class="attendance-progress-bar" style="width: <?php echo $student['attendanceRate']; ?>%"></div>
                                        </div>
                                        <small><?php echo $student['attendanceRate']; ?>%</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $student['totalAbsences'] <= 3 ? 'success' : ($student['totalAbsences'] <= 7 ? 'warning' : 'danger'); ?>">
                                            <?php echo $student['totalAbsences']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($student['parentName']); ?></strong>
                                        <br><small><?php echo htmlspecialchars($student['parentPhone']); ?></small>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn btn-sm btn-outline-primary" onclick="viewStudent(<?php echo $student['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-success" onclick="messageParent(<?php echo $student['id']; ?>)">
                                                <i class="fas fa-envelope"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-info" onclick="callParent('<?php echo $student['parentPhone']; ?>')">
                                                <i class="fas fa-phone"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Student Detail Modal -->
    <div class="modal fade" id="studentDetailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content student-detail-card">
                <div class="modal-header">
                    <h5 class="modal-title">Student Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="studentDetailContent">
                    <!-- Content will be loaded dynamically -->
                </div>
            </div>
        </div>
    </div>

    <!-- Message Parent Modal -->
    <div class="modal fade" id="messageParentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-sms"></i> Send SMS to Parent</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="messageParentContent">
                        <!-- Content will be loaded dynamically -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Modal -->
    <div class="modal fade" id="attendanceModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-calendar-check"></i> Student Attendance</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="attendanceContent">
                        <!-- Content will be loaded dynamically -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Grades Modal -->
    <div class="modal fade" id="gradesModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-chart-line"></i> Student Grades</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="gradesContent">
                        <!-- Content will be loaded dynamically -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Store students data for easy access
        const studentsData = <?php echo json_encode($students); ?>;

        // Search functionality
        document.getElementById('searchStudent').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            filterStudents();
        });

        // Filter functionality
        document.getElementById('filterGrade').addEventListener('change', filterStudents);
        document.getElementById('filterStatus').addEventListener('change', filterStudents);

        function filterStudents() {
            const searchTerm = document.getElementById('searchStudent').value.toLowerCase();
            const gradeFilter = document.getElementById('filterGrade').value;
            const statusFilter = document.getElementById('filterStatus').value;

            document.querySelectorAll('.student-item').forEach(item => {
                const studentText = item.textContent.toLowerCase();
                const grade = item.dataset.grade;
                const status = item.dataset.status;

                const matchesSearch = studentText.includes(searchTerm);
                const matchesGrade = !gradeFilter || grade === gradeFilter;
                const matchesStatus = !statusFilter || status === statusFilter;

                if (matchesSearch && matchesGrade && matchesStatus) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });
        }

        // Toggle between card and list view
        function toggleView(view) {
            const cardView = document.getElementById('cardView');
            const listView = document.getElementById('listView');
            const buttons = document.querySelectorAll('.view-toggle .btn');

            buttons.forEach(btn => btn.classList.remove('active'));

            if (view === 'card') {
                cardView.style.display = '';
                listView.style.display = 'none';
                buttons[0].classList.add('active');
            } else {
                cardView.style.display = 'none';
                listView.style.display = '';
                buttons[1].classList.add('active');
            }
        }

        // Get student data by ID
        function getStudentById(studentId) {
            return studentsData.find(student => student.id == studentId);
        }

        // 1. VIEW STUDENT DETAILS
        function viewStudent(studentId) {
            const student = getStudentById(studentId);
            if (!student) {
                alert('Student not found');
                return;
            }

            const modal = new bootstrap.Modal(document.getElementById('studentDetailModal'));
            
            document.getElementById('studentDetailContent').innerHTML = 
                '<div class="row">' +
                    '<div class="col-md-4 text-center">' +
                        '<img src="https://via.placeholder.com/150" class="img-fluid rounded-circle mb-3" alt="Student Photo">' +
                        '<h5>' + student.firstName + ' ' + student.surName + '</h5>' +
                        '<p class="text-muted">' + student.studentID + '</p>' +
                        '<span class="status-badge status-' + student.status.replace('_', '-') + '">' + student.status.replace('_', ' ').toUpperCase() + '</span>' +
                    '</div>' +
                    '<div class="col-md-8">' +
                        '<div class="row mb-3">' +
                            '<div class="col-12">' +
                                '<h6><i class="fas fa-graduation-cap"></i> Academic Information</h6>' +
                                '<table class="table table-sm">' +
                                    '<tr><td><strong>Current Average:</strong></td><td>' + student.currentAverage + '%</td></tr>' +
                                    '<tr><td><strong>Grade Level:</strong></td><td>' + student.grade + '</td></tr>' +
                                    '<tr><td><strong>Class:</strong></td><td>' + student.class + '</td></tr>' +
                                    '<tr><td><strong>Subjects:</strong></td><td>' + student.subjects.join(', ') + '</td></tr>' +
                                '</table>' +
                            '</div>' +
                        '</div>' +
                        
                        '<div class="row mb-3">' +
                            '<div class="col-12">' +
                                '<h6><i class="fas fa-calendar-check"></i> Attendance Information</h6>' +
                                '<table class="table table-sm">' +
                                    '<tr><td><strong>Attendance Rate:</strong></td><td>' + student.attendanceRate + '%</td></tr>' +
                                    '<tr><td><strong>Total Absences:</strong></td><td>' + student.totalAbsences + '</td></tr>' +
                                    '<tr><td><strong>Last Attendance:</strong></td><td>' + student.lastAttendance + '</td></tr>' +
                                '</table>' +
                            '</div>' +
                        '</div>' +
                        
                        '<div class="row mb-3">' +
                            '<div class="col-12">' +
                                '<h6><i class="fas fa-user-friends"></i> Contact Information</h6>' +
                                '<table class="table table-sm">' +
                                    '<tr><td><strong>Student Email:</strong></td><td>' + student.email + '</td></tr>' +
                                    '<tr><td><strong>Student Phone:</strong></td><td>' + student.phone + '</td></tr>' +
                                    '<tr><td><strong>Parent Name:</strong></td><td>' + student.parentName + '</td></tr>' +
                                    '<tr><td><strong>Parent Phone:</strong></td><td>' + student.parentPhone + '</td></tr>' +
                                    '<tr><td><strong>Parent Email:</strong></td><td>' + student.parentEmail + '</td></tr>' +
                                    '<tr><td><strong>Emergency Contact:</strong></td><td>' + student.emergencyContact + '</td></tr>' +
                                '</table>' +
                            '</div>' +
                        '</div>' +
                        
                        '<div class="row">' +
                            '<div class="col-12">' +
                                '<h6><i class="fas fa-info-circle"></i> Additional Information</h6>' +
                                '<table class="table table-sm">' +
                                    '<tr><td><strong>Enrollment Date:</strong></td><td>' + student.enrollmentDate + '</td></tr>' +
                                    '<tr><td><strong>Address:</strong></td><td>' + student.address + '</td></tr>' +
                                '</table>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                
                '<div class="row mt-3">' +
                    '<div class="col-12 text-center">' +
                        '<button class="btn btn-primary me-2" onclick="messageParent(' + student.id + ')">' +
                            '<i class="fas fa-sms"></i> Message Parent' +
                        '</button>' +
                        '<button class="btn btn-info me-2" onclick="viewAttendance(' + student.id + ')">' +
                            '<i class="fas fa-calendar"></i> View Attendance' +
                        '</button>' +
                        '<button class="btn btn-success" onclick="viewGrades(' + student.id + ')">' +
                            '<i class="fas fa-chart-line"></i> View Grades' +
                        '</button>' +
                    '</div>' +
                '</div>';
            
            modal.show();
        }

        // 2. MESSAGE PARENT (CORE FEATURE)
        function messageParent(studentId) {
            const student = getStudentById(studentId);
            if (!student) {
                alert('Student not found');
                return;
            }

            const modal = new bootstrap.Modal(document.getElementById('messageParentModal'));
            
            // SMS Templates for different scenarios
            const templates = {
                absence: `Hello, this is to inform you that ${student.firstName} ${student.surName} was marked absent from class today. If this absence was unexpected, please contact us. If you have any questions, please reply to this message.`,
                tardiness: `Hello, this is to inform you that ${student.firstName} ${student.surName} was late to class today. Please ensure your child arrives on time. If you have any questions, please contact us.`,
                academic: `Hello, we wanted to update you on ${student.firstName} ${student.surName}'s academic progress. Current grade average is ${student.currentAverage}%. Please contact us if you have any questions.`,
                behavior: `Hello, we need to discuss ${student.firstName} ${student.surName}'s behavior in class today. Please contact us at your earliest convenience to discuss this matter.`,
                positive: `Hello, we wanted to share some positive news about ${student.firstName} ${student.surName}! They have shown excellent progress and participation in class. Great job!`,
                custom: ''
            };

            document.getElementById('messageParentContent').innerHTML = 
                '<div class="row mb-3">' +
                    '<div class="col-md-4">' +
                        '<div class="text-center">' +
                            '<img src="https://via.placeholder.com/100" class="rounded-circle mb-2">' +
                            '<h6>' + student.firstName + ' ' + student.surName + '</h6>' +
                            '<small class="text-muted">' + student.studentID + '</small>' +
                        '</div>' +
                    '</div>' +
                    '<div class="col-md-8">' +
                        '<h6><i class="fas fa-user-friends"></i> Parent Information</h6>' +
                        '<p><strong>Name:</strong> ' + student.parentName + '</p>' +
                        '<p><strong>Phone:</strong> ' + student.parentPhone + '</p>' +
                        '<p><strong>Email:</strong> ' + student.parentEmail + '</p>' +
                    '</div>' +
                '</div>' +
                
                '<hr>' +
                
                '<div class="row">' +
                    '<div class="col-12">' +
                        '<h6><i class="fas fa-comment-alt"></i> Message Type</h6>' +
                        '<div class="mb-3">' +
                            '<select class="form-select" id="messageType" onchange="updateMessageTemplate()">' +
                                '<option value="absence">Absence Notification</option>' +
                                '<option value="tardiness">Tardiness Notice</option>' +
                                '<option value="academic">Academic Update</option>' +
                                '<option value="behavior">Behavior Concern</option>' +
                                '<option value="positive">Positive Feedback</option>' +
                                '<option value="custom">Custom Message</option>' +
                            '</select>' +
                        '</div>' +
                        
                        '<h6><i class="fas fa-edit"></i> Message Content</h6>' +
                        '<textarea class="form-control" id="messageContent" rows="6" placeholder="Type your message here...">' + templates.absence + '</textarea>' +
                        '<small class="text-muted">Characters: <span id="charCount">0</span>/160 (SMS limit)</small>' +
                        
                        '<div class="mt-3">' +
                            '<div class="form-check">' +
                                '<input class="form-check-input" type="checkbox" id="sendCopy" checked>' +
                                '<label class="form-check-label" for="sendCopy">' +
                                    'Send copy to school administration' +
                                '</label>' +
                            '</div>' +
                            '<div class="form-check">' +
                                '<input class="form-check-input" type="checkbox" id="saveRecord" checked>' +
                                '<label class="form-check-label" for="saveRecord">' +
                                    'Save message to student record' +
                                '</label>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                
                '<hr>' +
                
                '<div class="row">' +
                    '<div class="col-12">' +
                        '<div class="alert alert-info">' +
                            '<i class="fas fa-info-circle"></i>' +
                            '<strong>SMS Preview:</strong> This message will be sent to ' + student.parentPhone +
                        '</div>' +
                        
                        '<div class="text-end">' +
                            '<button class="btn btn-secondary me-2" data-bs-dismiss="modal">Cancel</button>' +
                            '<button class="btn btn-primary" onclick="sendSMSMessage(' + student.id + ')">' +
                                '<i class="fas fa-paper-plane"></i> Send SMS' +
                            '</button>' +
                        '</div>' +
                    '</div>' +
                '</div>';
                
            // Add the script after the HTML is inserted
            setTimeout(() => {
                // Update character count
                document.getElementById('messageContent').addEventListener('input', function() {
                    document.getElementById('charCount').textContent = this.value.length;
                });
                
                // Set initial count
                document.getElementById('charCount').textContent = templates.absence.length;
                
                // Update template based on selection
                window.updateMessageTemplate = function() {
                    const type = document.getElementById('messageType').value;
                    document.getElementById('messageContent').value = templates[type];
                    document.getElementById('charCount').textContent = templates[type].length;
                };
            }, 100);
            
            modal.show();
        }

        // Send SMS Message Function
        function sendSMSMessage(studentId) {
            const student = getStudentById(studentId);
            const messageContent = document.getElementById('messageContent').value;
            const messageType = document.getElementById('messageType').value;
            const sendCopy = document.getElementById('sendCopy').checked;
            const saveRecord = document.getElementById('saveRecord').checked;

            if (!messageContent.trim()) {
                alert('Please enter a message');
                return;
            }

            // Simulate SMS sending (in real implementation, this would call your SMS API)
            const confirmSend = confirm('Send SMS to ' + student.parentName + ' (' + student.parentPhone + ')?\n\nMessage: ' + messageContent);
            
            if (confirmSend) {
                // Show loading state
                document.querySelector('#messageParentModal .btn-primary').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
                
                // Simulate API call delay
                setTimeout(() => {
                    alert('SMS sent successfully to ' + student.parentName + '!\n\nMessage: ' + messageContent);
                    bootstrap.Modal.getInstance(document.getElementById('messageParentModal')).hide();
                    
                    // Reset button
                    document.querySelector('#messageParentModal .btn-primary').innerHTML = '<i class="fas fa-paper-plane"></i> Send SMS';
                    
                    // In real implementation, you would make AJAX call to your PHP SMS handler
                    // fetch('send_sms.php', { method: 'POST', body: formData })
                }, 2000);
            }
        }

        // 3. VIEW ATTENDANCE
        function viewAttendance(studentId) {
            const student = getStudentById(studentId);
            if (!student) {
                alert('Student not found');
                return;
            }

            const modal = new bootstrap.Modal(document.getElementById('attendanceModal'));
            
            // Sample attendance data (in real implementation, fetch from database)
            const attendanceHistory = [
                { date: '2025-08-20', period: '1st', status: 'present', notes: 'On time' },
                { date: '2025-08-19', period: '1st', status: 'absent', notes: 'Sick' },
                { date: '2025-08-18', period: '1st', status: 'present', notes: 'On time' },
                { date: '2025-08-17', period: '1st', status: 'late', notes: 'Traffic' },
                { date: '2025-08-16', period: '1st', status: 'present', notes: 'On time' }
            ];

            let attendanceRows = '';
            attendanceHistory.forEach(record => {
                const badgeClass = record.status === 'present' ? 'success' : record.status === 'absent' ? 'danger' : 'warning';
                const notifyButton = record.status === 'absent' ? '<button class="btn btn-sm btn-outline-primary" onclick="messageParent(' + student.id + ')">Notify Parent</button>' : '';
                
                attendanceRows += '<tr>';
                attendanceRows += '<td>' + record.date + '</td>';
                attendanceRows += '<td>' + record.period + ' Period</td>';
                attendanceRows += '<td><span class="badge bg-' + badgeClass + '">' + record.status.toUpperCase() + '</span></td>';
                attendanceRows += '<td>' + record.notes + '</td>';
                attendanceRows += '<td>' + notifyButton + '</td>';
                attendanceRows += '</tr>';
            });

            document.getElementById('attendanceContent').innerHTML = 
                '<div class="row mb-3">' +
                    '<div class="col-md-3 text-center">' +
                        '<img src="https://via.placeholder.com/100" class="rounded-circle mb-2">' +
                        '<h6>' + student.firstName + ' ' + student.surName + '</h6>' +
                        '<small class="text-muted">' + student.studentID + '</small>' +
                    '</div>' +
                    '<div class="col-md-9">' +
                        '<div class="row">' +
                            '<div class="col-md-3">' +
                                '<div class="stat-card">' +
                                    '<div class="stat-number text-success">' + student.attendanceRate + '%</div>' +
                                    '<div class="stat-label">Attendance Rate</div>' +
                                '</div>' +
                            '</div>' +
                            '<div class="col-md-3">' +
                                '<div class="stat-card">' +
                                    '<div class="stat-number text-danger">' + student.totalAbsences + '</div>' +
                                    '<div class="stat-label">Total Absences</div>' +
                                '</div>' +
                            '</div>' +
                            '<div class="col-md-3">' +
                                '<div class="stat-card">' +
                                    '<div class="stat-number text-warning">2</div>' +
                                    '<div class="stat-label">Late Arrivals</div>' +
                                '</div>' +
                            '</div>' +
                            '<div class="col-md-3">' +
                                '<div class="stat-card">' +
                                    '<div class="stat-number text-info">20</div>' +
                                    '<div class="stat-label">Days Present</div>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                
                '<hr>' +
                
                '<h6><i class="fas fa-calendar-alt"></i> Recent Attendance History</h6>' +
                '<div class="table-responsive">' +
                    '<table class="table">' +
                        '<thead>' +
                            '<tr>' +
                                '<th>Date</th>' +
                                '<th>Period</th>' +
                                '<th>Status</th>' +
                                '<th>Notes</th>' +
                                '<th>Actions</th>' +
                            '</tr>' +
                        '</thead>' +
                        '<tbody>' +
                            attendanceRows +
                        '</tbody>' +
                    '</table>' +
                '</div>' +
                
                '<div class="text-center mt-3">' +
                    '<button class="btn btn-primary" onclick="messageParent(' + student.id + ')">' +
                        '<i class="fas fa-sms"></i> Send Attendance Update to Parent' +
                    '</button>' +
                '</div>';
            
            modal.show();
        }

        // 4. VIEW GRADES
        function viewGrades(studentId) {
            const student = getStudentById(studentId);
            if (!student) {
                alert('Student not found');
                return;
            }

            const modal = new bootstrap.Modal(document.getElementById('gradesModal'));
            
            // Sample grades data (in real implementation, fetch from database)
            const gradesHistory = [
                { assignment: 'Quiz #1', type: 'Quiz', date: '2025-08-15', points: '85/100', percentage: 85, letter: 'B' },
                { assignment: 'Homework #1', type: 'Homework', date: '2025-08-10', points: '95/100', percentage: 95, letter: 'A' },
                { assignment: 'Mid-Term', type: 'Exam', date: '2025-08-05', points: '78/100', percentage: 78, letter: 'C+' },
                { assignment: 'Quiz #2', type: 'Quiz', date: '2025-08-01', points: '92/100', percentage: 92, letter: 'A-' }
            ];

            let gradesRows = '';
            gradesHistory.forEach(grade => {
                gradesRows += '<tr>';
                gradesRows += '<td>' + grade.assignment + '</td>';
                gradesRows += '<td><span class="badge bg-secondary">' + grade.type + '</span></td>';
                gradesRows += '<td>' + grade.date + '</td>';
                gradesRows += '<td>' + grade.points + '</td>';
                gradesRows += '<td><strong>' + grade.percentage + '%</strong></td>';
                gradesRows += '<td><span class="grade-badge grade-' + grade.letter.toLowerCase().charAt(0) + '">' + grade.letter + '</span></td>';
                gradesRows += '</tr>';
            });

            document.getElementById('gradesContent').innerHTML = 
                '<div class="row mb-3">' +
                    '<div class="col-md-3 text-center">' +
                        '<img src="https://via.placeholder.com/100" class="rounded-circle mb-2">' +
                        '<h6>' + student.firstName + ' ' + student.surName + '</h6>' +
                        '<small class="text-muted">' + student.studentID + '</small>' +
                    '</div>' +
                    '<div class="col-md-9">' +
                        '<div class="row">' +
                            '<div class="col-md-3">' +
                                '<div class="stat-card">' +
                                    '<div class="stat-number text-primary">' + student.currentAverage + '%</div>' +
                                    '<div class="stat-label">Current Average</div>' +
                                '</div>' +
                            '</div>' +
                            '<div class="col-md-3">' +
                                '<div class="stat-card">' +
                                    '<div class="stat-number text-success">A-</div>' +
                                    '<div class="stat-label">Current Grade</div>' +
                                '</div>' +
                            '</div>' +
                            '<div class="col-md-3">' +
                                '<div class="stat-card">' +
                                    '<div class="stat-number text-info">4</div>' +
                                    '<div class="stat-label">Assignments</div>' +
                                '</div>' +
                            '</div>' +
                            '<div class="col-md-3">' +
                                '<div class="stat-card">' +
                                    '<div class="stat-number text-warning">1</div>' +
                                    '<div class="stat-label">Missing</div>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                
                '<hr>' +
                
                '<h6><i class="fas fa-chart-line"></i> Grade History</h6>' +
                '<div class="table-responsive">' +
                    '<table class="table">' +
                        '<thead>' +
                            '<tr>' +
                                '<th>Assignment</th>' +
                                '<th>Type</th>' +
                                '<th>Date</th>' +
                                '<th>Points</th>' +
                                '<th>Percentage</th>' +
                                '<th>Letter Grade</th>' +
                            '</tr>' +
                        '</thead>' +
                        '<tbody>' +
                            gradesRows +
                        '</tbody>' +
                    '</table>' +
                '</div>' +
                
                '<div class="text-center mt-3">' +
                    '<button class="btn btn-success me-2" onclick="messageParent(' + student.id + ')">' +
                        '<i class="fas fa-sms"></i> Send Grade Report to Parent' +
                    '</button>' +
                    '<button class="btn btn-outline-primary">' +
                        '<i class="fas fa-download"></i> Download Grade Report' +
                    '</button>' +
                '</div>';
            
            modal.show();
        }

        // Call parent
        function callParent(phoneNumber) {
            if (confirm('Call ' + phoneNumber + '?')) {
                window.open('tel:' + phoneNumber);
            }
        }
    </script>
</body>
</html>