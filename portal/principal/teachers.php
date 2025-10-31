<?php
session_start();

// Check if user is logged in and is a principal
if (!isset($_SESSION['userID']) || $_SESSION['categoryID'] != 2) {
    header('Location: ../index.php');
    exit();
}

$principalID = $_SESSION['userID'];
$principalName = $_SESSION['firstName'] . ' ' . $_SESSION['surName'];

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Database connection
require_once('../../essentials/config.php');

// Handle AJAX requests for adding teachers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['success' => false, 'message' => 'Invalid security token']);
        exit();
    }
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_teacher') {
        try {
            $dbh->beginTransaction();
            
            // Validate required fields
            $required = ['firstName', 'surName', 'email'];
            foreach ($required as $field) {
                if (empty($_POST[$field])) {
                    throw new Exception("Field {$field} is required");
                }
            }
            
            // Check if email already exists
            $stmt = $dbh->prepare("SELECT userID FROM usertable WHERE email = ?");
            $stmt->execute([$_POST['email']]);
            if ($stmt->fetchColumn()) {
                throw new Exception("Email already exists in the system");
            }
            
            // Insert new teacher
            $sql = "INSERT INTO usertable (firstName, surName, email, phone, gender, title, dateOfBirth, address, categoryID, password) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 3, ?)";
            $defaultPassword = password_hash('teacher123', PASSWORD_DEFAULT);
            
            $stmt = $dbh->prepare($sql);
            $stmt->execute([
                $_POST['firstName'],
                $_POST['surName'],
                $_POST['email'],
                $_POST['phone'] ?? '',
                $_POST['gender'] ?? '',
                $_POST['title'] ?? '',
                $_POST['dateOfBirth'] ?? null,
                $_POST['address'] ?? '',
                $defaultPassword
            ]);
            
            $teacherID = $dbh->lastInsertId();
            
            $dbh->commit();
            echo json_encode(['success' => true, 'message' => 'Teacher added successfully! Default password: teacher123', 'teacher_id' => $teacherID]);
            
        } catch (Exception $e) {
            $dbh->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }
    
    if ($action === 'get_teacher_schedule') {
        try {
            $teacherId = $_POST['teacher_id'] ?? '';
            if (empty($teacherId)) {
                throw new Exception("Teacher ID is required");
            }
            
            $sql = "SELECT 
                    ts.*,
                    s.subjectName,
                    c.className
                    FROM teacherschedule ts
                    LEFT JOIN subjects s ON ts.subjectID = s.subjectID
                    LEFT JOIN classtable c ON ts.classID = c.classID
                    WHERE ts.teacherID = ?
                    ORDER BY 
                        FIELD(ts.dayOfWeek, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
                        ts.period";
            
            $stmt = $dbh->prepare($sql);
            $stmt->execute([$teacherId]);
            $schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'schedule' => $schedule]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }
    
    if ($action === 'add_schedule_slot') {
        try {
            $dbh->beginTransaction();
            
            if (empty($_POST['teacher_id']) || empty($_POST['dayOfWeek']) || empty($_POST['period'])) {
                throw new Exception("Teacher ID, day, and period are required");
            }
            
            // Check for conflicts
            $stmt = $dbh->prepare("SELECT scheduleID FROM teacherschedule WHERE teacherID = ? AND dayOfWeek = ? AND period = ?");
            $stmt->execute([$_POST['teacher_id'], $_POST['dayOfWeek'], $_POST['period']]);
            
            if ($stmt->fetchColumn()) {
                throw new Exception("Teacher already has a class scheduled at this time");
            }
            
            // Insert new schedule slot
            $sql = "INSERT INTO teacherschedule (teacherID, dayOfWeek, period, subjectID, classID, startTime, endTime) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $dbh->prepare($sql);
            $stmt->execute([
                $_POST['teacher_id'],
                $_POST['dayOfWeek'],
                $_POST['period'],
                $_POST['subject_id'] ?? null,
                $_POST['class_id'] ?? null,
                $_POST['startTime'] ?? null,
                $_POST['endTime'] ?? null
            ]);
            
            $dbh->commit();
            echo json_encode(['success' => true, 'message' => 'Schedule slot added successfully']);
            
        } catch (Exception $e) {
            $dbh->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }
    
    if ($action === 'delete_schedule_slot') {
        try {
            if (empty($_POST['schedule_id'])) {
                throw new Exception("Schedule ID is required");
            }
            
            $stmt = $dbh->prepare("DELETE FROM teacherschedule WHERE scheduleID = ?");
            $stmt->execute([$_POST['schedule_id']]);
            
            echo json_encode(['success' => true, 'message' => 'Schedule slot deleted successfully']);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }
    
    if ($action === 'get_teacher_details') {
        try {
            $teacherId = $_POST['teacher_id'] ?? '';
            if (empty($teacherId)) {
                throw new Exception("Teacher ID is required");
            }
            
            $sql = "SELECT 
                    u.*,
                    COUNT(DISTINCT ts.studentID) as totalStudents,
                    COUNT(DISTINCT s.subjectID) as totalSubjects,
                    GROUP_CONCAT(DISTINCT s.subjectName SEPARATOR ', ') as subjectNames,
                    AVG(sg.percentage) as classAverage,
                    COUNT(DISTINCT a.assignmentID) as totalAssignments
                    FROM usertable u
                    LEFT JOIN subjects s ON u.userID = s.teacherID
                    LEFT JOIN teacherstudenttable ts ON u.userID = ts.teacherID
                    LEFT JOIN assignments a ON s.subjectID = a.subjectID
                    LEFT JOIN student_grades sg ON a.assignmentID = sg.assignmentID
                    WHERE u.userID = ? AND u.categoryID IN (3,4)
                    GROUP BY u.userID";
            
            $stmt = $dbh->prepare($sql);
            $stmt->execute([$teacherId]);
            $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$teacher) {
                throw new Exception("Teacher not found");
            }
            
            echo json_encode(['success' => true, 'teacher' => $teacher]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }
    
    if ($action === 'edit_teacher') {
        try {
            $dbh->beginTransaction();
            
            if (empty($_POST['teacher_id'])) {
                throw new Exception("Teacher ID is required");
            }
            
            // Update teacher information
            $sql = "UPDATE usertable SET 
                    firstName = ?, surName = ?, email = ?, phone = ?, 
                    gender = ?, title = ?, dateOfBirth = ?, address = ?
                    WHERE userID = ? AND categoryID IN (3,4)";
            
            $stmt = $dbh->prepare($sql);
            $stmt->execute([
                $_POST['firstName'],
                $_POST['surName'],
                $_POST['email'],
                $_POST['phone'] ?? '',
                $_POST['gender'] ?? '',
                $_POST['title'] ?? '',
                $_POST['dateOfBirth'] ?? null,
                $_POST['address'] ?? '',
                $_POST['teacher_id']
            ]);
            
            $dbh->commit();
            echo json_encode(['success' => true, 'message' => 'Teacher updated successfully']);
            
        } catch (Exception $e) {
            $dbh->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }
    
    if ($action === 'get_class_performance') {
        try {
            $teacherId = $_POST['teacher_id'] ?? '';
            if (empty($teacherId)) {
                throw new Exception("Teacher ID is required");
            }
            
            $sql = "SELECT 
                    s.subjectName,
                    COUNT(DISTINCT ts.studentID) as studentCount,
                    AVG(sg.percentage) as averageGrade,
                    COUNT(DISTINCT a.assignmentID) as assignmentCount,
                    COUNT(sg.gradeID) as totalGrades
                    FROM subjects s
                    LEFT JOIN teacherstudenttable ts ON s.teacherID = ts.teacherID
                    LEFT JOIN assignments a ON s.subjectID = a.subjectID
                    LEFT JOIN student_grades sg ON a.assignmentID = sg.assignmentID
                    WHERE s.teacherID = ?
                    GROUP BY s.subjectID, s.subjectName";
            
            $stmt = $dbh->prepare($sql);
            $stmt->execute([$teacherId]);
            $performance = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'performance' => $performance]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }
}

// Initialize variables and filters
$currentDate = date('Y-m-d');
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';
$subjectFilter = isset($_GET['subject']) ? $_GET['subject'] : 'all';
$performanceFilter = isset($_GET['performance']) ? $_GET['performance'] : 'all';

$teachers = [];
$teacherStats = [];
$subjectOptions = [];
$classOptions = [];

try {
    // Get teacher statistics
    $sql = "SELECT 
            COUNT(*) as totalTeachers,
            COUNT(CASE WHEN u.categoryID IN (3,4) THEN 1 END) as activeTeachers,
            COUNT(DISTINCT s.subjectID) as subjectsTaught,
            AVG(class_averages.classAverage) as schoolWideAverage
            FROM usertable u
            LEFT JOIN subjects s ON u.userID = s.teacherID
            LEFT JOIN (
                SELECT 
                    s.teacherID,
                    AVG(sg.percentage) as classAverage
                FROM subjects s
                INNER JOIN assignments a ON s.subjectID = a.subjectID
                INNER JOIN student_grades sg ON a.assignmentID = sg.assignmentID
                GROUP BY s.teacherID
            ) class_averages ON u.userID = class_averages.teacherID
            WHERE u.categoryID IN (3,4)";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $teacherStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get subject options for filters
    $sql = "SELECT subjectID, subjectName FROM subjects ORDER BY subjectName";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $subjectOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get class options
    $sql = "SELECT DISTINCT classID, className FROM classtable ORDER BY className";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $classOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Build main teachers query with filters
    $teachersSql = "SELECT 
            u.userID,
            u.firstName,
            u.surName,
            u.email,
            u.phone,
            u.gender,
            u.title,
            COUNT(DISTINCT s.subjectID) as subjectsTaught,
            GROUP_CONCAT(DISTINCT s.subjectName SEPARATOR ', ') as subjectNames,
            COUNT(DISTINCT ts.studentID) as totalStudents,
            AVG(sg.percentage) as classAverage,
            COUNT(sg.gradeID) as totalGradesGiven,
            COUNT(DISTINCT a.assignmentID) as assignmentsCreated,
            attendance_summary.attendanceTracked,
            CASE 
                WHEN AVG(sg.percentage) >= 85 THEN 'excellent'
                WHEN AVG(sg.percentage) >= 75 THEN 'good'
                WHEN AVG(sg.percentage) >= 65 THEN 'satisfactory'
                WHEN AVG(sg.percentage) < 65 THEN 'needs_improvement'
                ELSE 'no_data'
            END as performanceRating
            FROM usertable u
            LEFT JOIN subjects s ON u.userID = s.teacherID
            LEFT JOIN teacherstudenttable ts ON u.userID = ts.teacherID
            LEFT JOIN assignments a ON s.subjectID = a.subjectID
            LEFT JOIN student_grades sg ON a.assignmentID = sg.assignmentID
            LEFT JOIN (
                SELECT 
                    s.teacherID,
                    COUNT(DISTINCT att.attendanceID) as attendanceTracked
                FROM subjects s
                LEFT JOIN attendance att ON s.subjectID = att.classID
                GROUP BY s.teacherID
            ) attendance_summary ON u.userID = attendance_summary.teacherID
            WHERE u.categoryID IN (3,4)";
    
    $params = [];
    
    // Apply search filter
    if (!empty($searchQuery)) {
        $teachersSql .= " AND (u.firstName LIKE :search OR u.surName LIKE :search OR u.email LIKE :search)";
        $params[':search'] = '%' . $searchQuery . '%';
    }
    
    // Apply subject filter
    if ($subjectFilter !== 'all') {
        $teachersSql .= " AND s.subjectID = :subjectFilter";
        $params[':subjectFilter'] = $subjectFilter;
    }
    
    $teachersSql .= " GROUP BY u.userID, u.firstName, u.surName, u.email, u.phone, u.gender, u.title";
    
    // Apply performance filter after GROUP BY
    if ($performanceFilter !== 'all') {
        $teachersSql .= " HAVING performanceRating = :performanceFilter";
        $params[':performanceFilter'] = $performanceFilter;
    }
    
    // Order by assignment status first (teachers with students/subjects first), then by name
    $teachersSql .= " ORDER BY 
                      (CASE WHEN COUNT(DISTINCT ts.studentID) > 0 AND COUNT(DISTINCT s.subjectID) > 0 THEN 0 ELSE 1 END),
                      u.firstName, u.surName";
    
    $stmt = $dbh->prepare($teachersSql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get teacher workload distribution
    $sql = "SELECT 
            COUNT(CASE WHEN student_count <= 10 THEN 1 END) as light_load,
            COUNT(CASE WHEN student_count BETWEEN 11 AND 25 THEN 1 END) as moderate_load,
            COUNT(CASE WHEN student_count > 25 THEN 1 END) as heavy_load
            FROM (
                SELECT 
                    u.userID,
                    COUNT(DISTINCT ts.studentID) as student_count
                FROM usertable u
                LEFT JOIN teacherstudenttable ts ON u.userID = ts.teacherID
                WHERE u.categoryID IN (3,4)
                GROUP BY u.userID
            ) workloads";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $workloadStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get top performing teachers
    $sql = "SELECT 
            CONCAT(u.firstName, ' ', u.surName) as teacherName,
            s.subjectName,
            AVG(sg.percentage) as classAverage,
            COUNT(DISTINCT ts.studentID) as studentCount
            FROM usertable u
            INNER JOIN subjects s ON u.userID = s.teacherID
            INNER JOIN teacherstudenttable ts ON u.userID = ts.teacherID
            INNER JOIN assignments a ON s.subjectID = a.subjectID
            INNER JOIN student_grades sg ON a.assignmentID = sg.assignmentID
            WHERE u.categoryID IN (3,4)
            GROUP BY u.userID, s.subjectID
            HAVING classAverage IS NOT NULL AND studentCount > 0
            ORDER BY classAverage DESC
            LIMIT 5";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $topPerformers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get teachers needing support
    $sql = "SELECT 
            CONCAT(u.firstName, ' ', u.surName) as teacherName,
            s.subjectName,
            AVG(sg.percentage) as classAverage,
            COUNT(DISTINCT ts.studentID) as studentCount
            FROM usertable u
            INNER JOIN subjects s ON u.userID = s.teacherID
            INNER JOIN teacherstudenttable ts ON u.userID = ts.teacherID
            INNER JOIN assignments a ON s.subjectID = a.subjectID
            INNER JOIN student_grades sg ON a.assignmentID = sg.assignmentID
            WHERE u.categoryID IN (3,4)
            GROUP BY u.userID, s.subjectID
            HAVING classAverage < 70 AND studentCount > 0
            ORDER BY classAverage ASC";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $needsSupport = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    error_log("Principal Teachers DB Error: " . $e->getMessage());
    $teachers = [];
    $teacherStats = [];
    $subjectOptions = [];
    $classOptions = [];
    $workloadStats = [];
    $topPerformers = [];
    $needsSupport = [];
}

// Helper functions
function getPerformanceBadgeClass($rating) {
    switch($rating) {
        case 'excellent': return 'bg-success';
        case 'good': return 'bg-info';
        case 'satisfactory': return 'bg-warning';
        case 'needs_improvement': return 'bg-danger';
        default: return 'bg-secondary';
    }
}

function getPerformanceLabel($rating) {
    switch($rating) {
        case 'excellent': return 'Excellent (85%+)';
        case 'good': return 'Good (75-84%)';
        case 'satisfactory': return 'Satisfactory (65-74%)';
        case 'needs_improvement': return 'Needs Support (<65%)';
        default: return 'No Data';
    }
}

function getWorkloadStatus($studentCount) {
    if ($studentCount <= 10) return ['light', 'Light Load'];
    elseif ($studentCount <= 25) return ['moderate', 'Moderate Load'];
    else return ['heavy', 'Heavy Load'];
}

function getInitials($firstName, $lastName) {
    return strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Teachers Management - Maryland Public School</title>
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
            cursor: pointer;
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
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #858796;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        /* Teacher Cards */
        .teacher-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
            transition: all 0.3s;
            border-left: 4px solid #e3e6f0;
        }

        .teacher-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15);
        }

        .teacher-card.excellent {
            border-left-color: var(--success-color);
        }

        .teacher-card.good {
            border-left-color: #17a2b8;
        }

        .teacher-card.satisfactory {
            border-left-color: var(--warning-color);
        }

        .teacher-card.needs_improvement {
            border-left-color: var(--danger-color);
        }

        .teacher-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--principal-light);
            color: var(--principal-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.5rem;
        }

        .performance-meter {
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
            width: 100%;
        }

        .performance-fill {
            height: 100%;
            transition: width 0.5s ease;
        }

        .performance-excellent { background: var(--success-color); }
        .performance-good { background: #17a2b8; }
        .performance-satisfactory { background: var(--warning-color); }
        .performance-needs_improvement { background: var(--danger-color); }

        .filter-card {
            background: linear-gradient(135deg, var(--principal-primary) 0%, var(--principal-secondary) 100%);
            color: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .filter-card .form-control,
        .filter-card .form-select {
            background: rgba(255,255,255,0.9);
            border: none;
            border-radius: 0.375rem;
        }

        .btn-filter {
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            border-radius: 0.375rem;
            padding: 0.5rem 1rem;
        }

        .btn-filter:hover {
            background: rgba(255,255,255,0.3);
            color: white;
        }

        .workload-indicator {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 1rem;
        }

        .workload-light { background: #d4edda; color: #155724; }
        .workload-moderate { background: #fff3cd; color: #856404; }
        .workload-heavy { background: #f8d7da; color: #721c24; }

        .top-performer-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 0.5rem;
        }

        .support-needed-card {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            color: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 0.5rem;
        }

        .metric-box {
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            padding: 1rem;
            text-align: center;
            margin-bottom: 1rem;
        }

        .metric-value {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 0.25rem;
        }

        .metric-label {
            font-size: 0.8rem;
            opacity: 0.8;
        }

        /* Modal enhancements */
        .modal-content {
            border-radius: 10px;
        }

        .modal-header {
            background: linear-gradient(135deg, var(--principal-primary) 0%, var(--principal-secondary) 100%);
            color: white;
            border-radius: 10px 10px 0 0;
        }

        /* Pagination */
        .pagination .page-link {
            color: var(--principal-primary);
            border: 1px solid #dee2e6;
        }

        .pagination .page-item.active .page-link {
            background-color: var(--principal-primary);
            border-color: var(--principal-primary);
        }

        /* Schedule grid */
        .schedule-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .schedule-slot {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 0.5rem;
            text-align: center;
            border-radius: 4px;
            font-size: 0.8rem;
        }

        .schedule-slot.occupied {
            background: var(--principal-light);
            color: var(--principal-dark);
        }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 2rem;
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
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="students.php">
                                <i class="fas fa-users"></i> Students
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="teachers.php">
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
                        <h2><i class="fas fa-chalkboard-teacher me-2"></i>Teachers Management</h2>
                        <p class="text-muted mb-0">Monitor faculty performance and support professional development</p>
                    </div>
                    <div class="text-end">
                        <button class="btn btn-info me-2" onclick="exportTeacherData()">
                            <i class="fas fa-download me-2"></i>Export Data
                        </button>
                        <button class="btn btn-success" onclick="showAddTeacherModal()">
                            <i class="fas fa-plus me-2"></i>Add Teacher
                        </button>
                    </div>
                </div>

                <!-- Teacher Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-value" style="color: var(--principal-primary);"><?php echo $teacherStats['totalTeachers'] ?? 0; ?></div>
                            <div class="stat-label">Total Faculty</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-value text-success"><?php echo $teacherStats['activeTeachers'] ?? 0; ?></div>
                            <div class="stat-label">Active Teachers</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-value text-info"><?php echo $teacherStats['subjectsTaught'] ?? 0; ?></div>
                            <div class="stat-label">Subjects Covered</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-value text-warning"><?php echo $teacherStats['schoolWideAverage'] ? round($teacherStats['schoolWideAverage'], 1) : '0.0'; ?>%</div>
                            <div class="stat-label">Avg Class Performance</div>
                        </div>
                    </div>
                </div>

                <!-- Workload Distribution -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stat-card text-center">
                            <div class="stat-value text-success"><?php echo $workloadStats['light_load'] ?? 0; ?></div>
                            <div class="stat-label">Light Workload (≤10 students)</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card text-center">
                            <div class="stat-value text-warning"><?php echo $workloadStats['moderate_load'] ?? 0; ?></div>
                            <div class="stat-label">Moderate Workload (11-25 students)</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card text-center">
                            <div class="stat-value text-danger"><?php echo $workloadStats['heavy_load'] ?? 0; ?></div>
                            <div class="stat-label">Heavy Workload (>25 students)</div>
                        </div>
                    </div>
                </div>

                <!-- Top Performers and Support Needed -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">
                                    <i class="fas fa-trophy me-2"></i>Top Performing Teachers
                                </h6>
                            </div>
                            <div class="card-body">
                                <?php if(count($topPerformers) > 0): ?>
                                    <?php foreach($topPerformers as $index => $performer): ?>
                                    <div class="top-performer-card">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-0">#<?php echo $index + 1; ?> <?php echo htmlspecialchars($performer['teacherName']); ?></h6>
                                                <small><?php echo htmlspecialchars($performer['subjectName']); ?></small>
                                            </div>
                                            <div class="text-end">
                                                <strong><?php echo round($performer['classAverage'], 1); ?>%</strong><br>
                                                <small><?php echo $performer['studentCount']; ?> students</small>
                                            </div>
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

                    <div class="col-md-6">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">
                                    <i class="fas fa-exclamation-triangle me-2"></i>Teachers Needing Support
                                </h6>
                            </div>
                            <div class="card-body">
                                <?php if(count($needsSupport) > 0): ?>
                                    <?php foreach($needsSupport as $supportTeacher): ?>
                                    <div class="support-needed-card">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($supportTeacher['teacherName']); ?></h6>
                                                <small><?php echo htmlspecialchars($supportTeacher['subjectName']); ?></small>
                                            </div>
                                            <div class="text-end">
                                                <strong><?php echo round($supportTeacher['classAverage'], 1); ?>%</strong><br>
                                                <small><?php echo $supportTeacher['studentCount']; ?> students</small>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center text-muted">
                                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                                        <p>All teachers performing well!</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters and Search -->
                <div class="filter-card">
                    <form method="GET" class="row g-3" id="filterForm">
                        <div class="col-md-3">
                            <label class="form-label">Search Teachers</label>
                            <input type="text" class="form-control" name="search" placeholder="Name or email..." 
                                   value="<?php echo htmlspecialchars($searchQuery); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Subject</label>
                            <select class="form-select" name="subject">
                                <option value="all" <?php echo $subjectFilter === 'all' ? 'selected' : ''; ?>>All Subjects</option>
                                <?php foreach($subjectOptions as $subject): ?>
                                    <option value="<?php echo $subject['subjectID']; ?>" 
                                            <?php echo $subjectFilter == $subject['subjectID'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($subject['subjectName']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Performance</label>
                            <select class="form-select" name="performance">
                                <option value="all" <?php echo $performanceFilter === 'all' ? 'selected' : ''; ?>>All Levels</option>
                                <option value="excellent" <?php echo $performanceFilter === 'excellent' ? 'selected' : ''; ?>>Excellent</option>
                                <option value="good" <?php echo $performanceFilter === 'good' ? 'selected' : ''; ?>>Good</option>
                                <option value="satisfactory" <?php echo $performanceFilter === 'satisfactory' ? 'selected' : ''; ?>>Satisfactory</option>
                                <option value="needs_improvement" <?php echo $performanceFilter === 'needs_improvement' ? 'selected' : ''; ?>>Needs Support</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Sort By</label>
                            <select class="form-select" name="sort">
                                <option value="firstName">First Name</option>
                                <option value="surName">Last Name</option>
                                <option value="email">Email</option>
                                <option value="totalStudents">Student Count</option>
                                <option value="classAverage">Performance</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Order</label>
                            <select class="form-select" name="order">
                                <option value="asc">Ascending</option>
                                <option value="desc">Descending</option>
                            </select>
                        </div>
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="submit" class="btn btn-filter w-100">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Teachers List -->
                <div class="row">
                    <div class="col-12">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">
                                    Faculty Directory (<?php echo count($teachers); ?> found)
                                </h6>
                            </div>
                            <div class="card-body">
                                <?php if(count($teachers) > 0): ?>
                                    <?php foreach($teachers as $teacher): ?>
                                        <?php 
                                        try {
                                            $initials = getInitials($teacher['firstName'] ?? '', $teacher['surName'] ?? '');
                                            $performanceRating = $teacher['performanceRating'] ?? 'no_data';
                                            $workloadInfo = getWorkloadStatus($teacher['totalStudents'] ?? 0);
                                        } catch (Exception $e) {
                                            $initials = 'TE';
                                            $performanceRating = 'no_data';
                                            $workloadInfo = ['light', 'Light Load'];
                                        }
                                        ?>
                                        <div class="teacher-card <?php echo $performanceRating; ?>" id="teacher-<?php echo $teacher['userID']; ?>">
                                            <div class="row align-items-center">
                                                <div class="col-md-6">
                                                    <div class="d-flex align-items-center">
                                                        <div class="teacher-avatar me-3">
                                                            <?php echo $initials; ?>
                                                        </div>
                                                        <div>
                                                            <h5 class="mb-1">
                                                                <?php echo htmlspecialchars(($teacher['title'] ?? '') . ' ' . $teacher['firstName'] . ' ' . $teacher['surName']); ?>
                                                                <span class="badge <?php echo getPerformanceBadgeClass($performanceRating); ?> ms-2">
                                                                    <?php echo getPerformanceLabel($performanceRating); ?>
                                                                </span>
                                                            </h5>
                                                            <p class="text-muted mb-1">
                                                                <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($teacher['email']); ?> • 
                                                                <i class="fas fa-id-card me-1"></i>ID: <?php echo $teacher['userID']; ?>
                                                            </p>
                                                            <small class="text-muted">
                                                                <i class="fas fa-book me-1"></i>
                                                                <?php 
                                                                if (!empty($teacher['subjectNames'])) {
                                                                    $subjectNames = explode(', ', $teacher['subjectNames']);
                                                                    echo htmlspecialchars(implode(', ', array_slice($subjectNames, 0, 3)));
                                                                    if (count($subjectNames) > 3) echo ' +' . (count($subjectNames) - 3) . ' more';
                                                                } else {
                                                                    echo 'No subjects assigned';
                                                                }
                                                                ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-3">
                                                    <div class="row text-center">
                                                        <div class="col-4">
                                                            <div class="metric-box">
                                                                <div class="metric-value"><?php echo $teacher['totalStudents'] ?? 0; ?></div>
                                                                <div class="metric-label">Students</div>
                                                            </div>
                                                        </div>
                                                        <div class="col-4">
                                                            <div class="metric-box">
                                                                <div class="metric-value"><?php echo $teacher['subjectsTaught'] ?? 0; ?></div>
                                                                <div class="metric-label">Subjects</div>
                                                            </div>
                                                        </div>
                                                        <div class="col-4">
                                                            <div class="metric-box">
                                                                <div class="metric-value"><?php echo $teacher['assignmentsCreated'] ?? 0; ?></div>
                                                                <div class="metric-label">Assignments</div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-2">
                                                    <div class="text-center">
                                                        <div class="mb-2">
                                                            <small class="text-muted">Class Average</small>
                                                            <div class="performance-meter">
                                                                <div class="performance-fill performance-<?php echo $performanceRating; ?>" 
                                                                     style="width: <?php echo min(100, $teacher['classAverage'] ?? 0); ?>%"></div>
                                                            </div>
                                                            <strong><?php echo $teacher['classAverage'] ? round($teacher['classAverage'], 1) . '%' : 'No data'; ?></strong>
                                                        </div>
                                                        <span class="workload-indicator workload-<?php echo $workloadInfo[0]; ?>">
                                                            <?php echo $workloadInfo[1]; ?>
                                                        </span>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-1">
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" 
                                                                data-bs-toggle="dropdown">
                                                            <i class="fas fa-ellipsis-v"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li><a class="dropdown-item" href="#" onclick="viewTeacher(<?php echo $teacher['userID']; ?>)">
                                                                <i class="fas fa-eye me-2"></i>View Profile
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="#" onclick="editTeacher(<?php echo $teacher['userID']; ?>)">
                                                                <i class="fas fa-edit me-2"></i>Edit Details
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="#" onclick="viewClassPerformance(<?php echo $teacher['userID']; ?>)">
                                                                <i class="fas fa-chart-bar me-2"></i>Class Performance
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="#" onclick="manageSchedule(<?php echo $teacher['userID']; ?>)">
                                                                <i class="fas fa-calendar me-2"></i>Manage Schedule
                                                            </a></li>
                                                            <?php if($performanceRating === 'needs_improvement'): ?>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li><a class="dropdown-item text-warning" href="#" onclick="provideProfessionalDevelopment(<?php echo $teacher['userID']; ?>)">
                                                                <i class="fas fa-graduation-cap me-2"></i>Professional Development
                                                            </a></li>
                                                            <?php endif; ?>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-chalkboard-teacher fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No teachers found</h5>
                                        <p class="text-muted">Try adjusting your search criteria or filters.</p>
                                        <button class="btn btn-primary" onclick="showAddTeacherModal()">
                                            <i class="fas fa-plus me-2"></i>Add First Teacher
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- View Teacher Profile Modal -->
    <div class="modal fade" id="profileModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user me-2"></i>Teacher Profile
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="profileContent">
                    <!-- Profile content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Teacher Modal -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-edit me-2"></i>Edit Teacher Details
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editTeacherForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="ajax" value="1">
                        <input type="hidden" name="action" value="edit_teacher">
                        <input type="hidden" name="teacher_id" id="editTeacherId">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Title</label>
                                    <select class="form-select" name="title" id="editTitle">
                                        <option value="">Select Title</option>
                                        <option value="Mr.">Mr.</option>
                                        <option value="Mrs.">Mrs.</option>
                                        <option value="Ms.">Ms.</option>
                                        <option value="Dr.">Dr.</option>
                                        <option value="Prof.">Prof.</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Gender</label>
                                    <select class="form-select" name="gender" id="editGender">
                                        <option value="">Select Gender</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">First Name *</label>
                                    <input type="text" class="form-control" name="firstName" id="editFirstName" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Last Name *</label>
                                    <input type="text" class="form-control" name="surName" id="editSurName" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Email Address *</label>
                                    <input type="email" class="form-control" name="email" id="editEmail" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" name="phone" id="editPhone">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Date of Birth</label>
                                    <input type="date" class="form-control" name="dateOfBirth" id="editDateOfBirth">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Address</label>
                                    <input type="text" class="form-control" name="address" id="editAddress">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="updateTeacher()">
                        <span id="updateButtonText">
                            <i class="fas fa-save me-2"></i>Update Teacher
                        </span>
                        <span id="updateButtonLoading" style="display: none;">
                            <i class="fas fa-spinner fa-spin me-2"></i>Updating...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Class Performance Modal -->
    <div class="modal fade" id="performanceModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-chart-bar me-2"></i>Class Performance Analytics
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="performanceContent">
                    <!-- Performance content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Schedule Management Modal -->
    <div class="modal fade" id="scheduleModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-calendar me-2"></i>Schedule Management
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="scheduleContent">
                        <!-- Schedule content will be loaded here -->
                    </div>
                    
                    <!-- Add New Schedule Slot Form -->
                    <hr>
                    <h6 class="text-primary">Add New Schedule Slot</h6>
                    <form id="scheduleForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="ajax" value="1">
                        <input type="hidden" name="action" value="add_schedule_slot">
                        <input type="hidden" name="teacher_id" id="scheduleTeacherId">
                        
                        <div class="row">
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label class="form-label">Day</label>
                                    <select class="form-select" name="dayOfWeek" required>
                                        <option value="">Select Day</option>
                                        <option value="Monday">Monday</option>
                                        <option value="Tuesday">Tuesday</option>
                                        <option value="Wednesday">Wednesday</option>
                                        <option value="Thursday">Thursday</option>
                                        <option value="Friday">Friday</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label class="form-label">Period</label>
                                    <select class="form-select" name="period" required>
                                        <option value="">Period</option>
                                        <option value="1st">1st Period</option>
                                        <option value="2nd">2nd Period</option>
                                        <option value="3rd">3rd Period</option>
                                        <option value="4th">4th Period</option>
                                        <option value="5th">5th Period</option>
                                        <option value="6th">6th Period</option>
                                        <option value="7th">7th Period</option>
                                        <option value="8th">8th Period</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label class="form-label">Start Time</label>
                                    <input type="time" class="form-control" name="startTime">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label class="form-label">End Time</label>
                                    <input type="time" class="form-control" name="endTime">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label class="form-label">Subject</label>
                                    <select class="form-select" name="subject_id">
                                        <option value="">Select Subject</option>
                                        <?php foreach($subjectOptions as $subject): ?>
                                            <option value="<?php echo $subject['subjectID']; ?>">
                                                <?php echo htmlspecialchars($subject['subjectName']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label class="form-label">Class</label>
                                    <select class="form-select" name="class_id">
                                        <option value="">Select Class</option>
                                        <?php foreach($classOptions as $class): ?>
                                            <option value="<?php echo $class['classID']; ?>">
                                                <?php echo htmlspecialchars($class['className']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 text-end">
                                <button type="button" class="btn btn-primary" onclick="addScheduleSlot()">
                                    <i class="fas fa-plus me-2"></i>Add Schedule Slot
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Teacher Modal -->
    <div class="modal fade" id="teacherModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user-plus me-2"></i>Add New Teacher
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="teacherForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="ajax" value="1">
                        <input type="hidden" name="action" value="add_teacher">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Title</label>
                                    <select class="form-select" name="title">
                                        <option value="">Select Title</option>
                                        <option value="Mr.">Mr.</option>
                                        <option value="Mrs.">Mrs.</option>
                                        <option value="Ms.">Ms.</option>
                                        <option value="Dr.">Dr.</option>
                                        <option value="Prof.">Prof.</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Gender</label>
                                    <select class="form-select" name="gender">
                                        <option value="">Select Gender</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">First Name *</label>
                                    <input type="text" class="form-control" name="firstName" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Last Name *</label>
                                    <input type="text" class="form-control" name="surName" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Email Address *</label>
                                    <input type="email" class="form-control" name="email" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" name="phone">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Date of Birth</label>
                                    <input type="date" class="form-control" name="dateOfBirth">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Address</label>
                                    <input type="text" class="form-control" name="address" placeholder="Enter full address">
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> The new teacher will be assigned a default password: <code>teacher123</code>
                            <br>They should change this password upon first login.
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="saveTeacher()">
                        <span id="saveButtonText">
                            <i class="fas fa-save me-2"></i>Add Teacher
                        </span>
                        <span id="saveButtonLoading" style="display: none;">
                            <i class="fas fa-spinner fa-spin me-2"></i>Adding...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Show success/error toast messages
        function showToast(message, type = 'success') {
            // Create toast element
            const toast = document.createElement('div');
            toast.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 350px; max-width: 500px;';
            toast.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(toast);
            
            // Auto remove after 6 seconds
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 6000);
        }
        
        // Show Add Teacher Modal
        function showAddTeacherModal() {
            // Reset form
            document.getElementById('teacherForm').reset();
            
            // Show modal
            const modal = new bootstrap.Modal(document.getElementById('teacherModal'));
            modal.show();
        }
        
        // Save Teacher
        function saveTeacher() {
            const form = document.getElementById('teacherForm');
            const formData = new FormData(form);
            
            // Show loading state
            document.getElementById('saveButtonText').style.display = 'none';
            document.getElementById('saveButtonLoading').style.display = 'inline';
            
            // Disable button to prevent double submission
            const saveButton = document.querySelector('#teacherModal .btn-primary');
            saveButton.disabled = true;
            
            // Convert FormData to URLSearchParams
            const params = new URLSearchParams();
            for (let [key, value] of formData.entries()) {
                params.append(key, value);
            }
            
            // Send AJAX request
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                // Reset button state
                document.getElementById('saveButtonText').style.display = 'inline';
                document.getElementById('saveButtonLoading').style.display = 'none';
                saveButton.disabled = false;
                
                if (result.success) {
                    showToast(result.message, 'success');
                    
                    // Hide modal
                    bootstrap.Modal.getInstance(document.getElementById('teacherModal')).hide();
                    
                    // Reload page to show new teacher
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    showToast(result.message || 'Failed to add teacher', 'danger');
                }
            })
            .catch(error => {
                // Reset button state
                document.getElementById('saveButtonText').style.display = 'inline';
                document.getElementById('saveButtonLoading').style.display = 'none';
                saveButton.disabled = false;
                
                console.error('Error:', error);
                showToast('An error occurred. Please try again.', 'danger');
            });
        }
        
        // View Teacher Profile (Full functionality for teachers with assignments)
        function viewTeacherProfile(teacherId) {
            // Make AJAX request to get teacher details
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_teacher_details');
            params.append('teacher_id', teacherId);
            params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    const teacher = result.teacher;
                    
                    // Build comprehensive profile HTML
                    const profileHtml = `
                        <div class="row">
                            <div class="col-md-4 text-center">
                                <div class="teacher-avatar mx-auto mb-3" style="width: 120px; height: 120px; font-size: 3rem; background: var(--principal-light); color: var(--principal-primary);">
                                    ${teacher.firstName.charAt(0) + teacher.surName.charAt(0)}
                                </div>
                                <h4>${teacher.title || ''} ${teacher.firstName} ${teacher.surName}</h4>
                                <p class="text-muted">${teacher.email}</p>
                                <span class="badge bg-success">Active Teacher</span>
                            </div>
                            <div class="col-md-8">
                                <h6 class="text-primary">Personal Information</h6>
                                <table class="table table-borderless">
                                    <tr><td><strong>Phone:</strong></td><td>${teacher.phone || 'Not provided'}</td></tr>
                                    <tr><td><strong>Gender:</strong></td><td>${teacher.gender || 'Not specified'}</td></tr>
                                    <tr><td><strong>Date of Birth:</strong></td><td>${teacher.dateOfBirth || 'Not provided'}</td></tr>
                                    <tr><td><strong>Address:</strong></td><td>${teacher.address || 'Not provided'}</td></tr>
                                </table>
                                
                                <h6 class="text-primary">Professional Information</h6>
                                <div class="row text-center mb-3">
                                    <div class="col-md-3">
                                        <div class="metric-box" style="background: rgba(124, 77, 255, 0.1); padding: 1rem; border-radius: 8px;">
                                            <div class="metric-value" style="font-size: 1.5rem; font-weight: bold; color: var(--principal-primary);">${teacher.totalStudents || 0}</div>
                                            <div class="metric-label" style="font-size: 0.8rem; color: #666;">Students</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="metric-box" style="background: rgba(28, 200, 138, 0.1); padding: 1rem; border-radius: 8px;">
                                            <div class="metric-value" style="font-size: 1.5rem; font-weight: bold; color: #1cc88a;">${teacher.totalSubjects || 0}</div>
                                            <div class="metric-label" style="font-size: 0.8rem; color: #666;">Subjects</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="metric-box" style="background: rgba(246, 194, 62, 0.1); padding: 1rem; border-radius: 8px;">
                                            <div class="metric-value" style="font-size: 1.5rem; font-weight: bold; color: #f6c23e;">${teacher.totalAssignments || 0}</div>
                                            <div class="metric-label" style="font-size: 0.8rem; color: #666;">Assignments</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="metric-box" style="background: rgba(231, 74, 59, 0.1); padding: 1rem; border-radius: 8px;">
                                            <div class="metric-value" style="font-size: 1.5rem; font-weight: bold; color: #e74a3b;">${teacher.classAverage ? Math.round(teacher.classAverage * 10) / 10 + '%' : 'No data'}</div>
                                            <div class="metric-label" style="font-size: 0.8rem; color: #666;">Class Average</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <table class="table table-borderless">
                                    <tr><td><strong>Subjects Teaching:</strong></td><td>${teacher.subjectNames || 'No subjects assigned'}</td></tr>
                                    <tr><td><strong>Employee ID:</strong></td><td>${teacher.userID}</td></tr>
                                    <tr><td><strong>Category:</strong></td><td>Teaching Staff</td></tr>
                                </table>
                            </div>
                        </div>
                    `;
                    
                    document.getElementById('profileContent').innerHTML = profileHtml;
                    const modal = new bootstrap.Modal(document.getElementById('profileModal'));
                    modal.show();
                } else {
                    showToast(result.message || 'Failed to load teacher profile', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while loading the profile', 'danger');
            });
        }
        
        // Basic profile view for teachers without assignments
        function viewBasicProfile(teacherId) {
            showToast('Basic profile view - Full features available once teacher is assigned students and subjects', 'info');
        }
        
        // Edit Teacher Details
        function editTeacher(teacherId) {
            // Get teacher details first
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_teacher_details');
            params.append('teacher_id', teacherId);
            params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    const teacher = result.teacher;
                    
                    // Populate edit form
                    document.getElementById('editTeacherId').value = teacherId;
                    document.getElementById('editTitle').value = teacher.title || '';
                    document.getElementById('editFirstName').value = teacher.firstName || '';
                    document.getElementById('editSurName').value = teacher.surName || '';
                    document.getElementById('editEmail').value = teacher.email || '';
                    document.getElementById('editPhone').value = teacher.phone || '';
                    document.getElementById('editGender').value = teacher.gender || '';
                    document.getElementById('editDateOfBirth').value = teacher.dateOfBirth || '';
                    document.getElementById('editAddress').value = teacher.address || '';
                    
                    // Show modal
                    const modal = new bootstrap.Modal(document.getElementById('editModal'));
                    modal.show();
                } else {
                    showToast(result.message || 'Failed to load teacher details', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while loading teacher details', 'danger');
            });
        }
        
        // Update Teacher
        function updateTeacher() {
            const form = document.getElementById('editTeacherForm');
            const formData = new FormData(form);
            
            // Show loading state
            document.getElementById('updateButtonText').style.display = 'none';
            document.getElementById('updateButtonLoading').style.display = 'inline';
            
            // Disable button
            const updateButton = document.querySelector('#editModal .btn-primary');
            updateButton.disabled = true;
            
            // Convert FormData to URLSearchParams
            const params = new URLSearchParams();
            for (let [key, value] of formData.entries()) {
                params.append(key, value);
            }
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                // Reset button state
                document.getElementById('updateButtonText').style.display = 'inline';
                document.getElementById('updateButtonLoading').style.display = 'none';
                updateButton.disabled = false;
                
                if (result.success) {
                    showToast(result.message, 'success');
                    bootstrap.Modal.getInstance(document.getElementById('editModal')).hide();
                    
                    // Reload page to show updated teacher
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    showToast(result.message || 'Failed to update teacher', 'danger');
                }
            })
            .catch(error => {
                // Reset button state
                document.getElementById('updateButtonText').style.display = 'inline';
                document.getElementById('updateButtonLoading').style.display = 'none';
                updateButton.disabled = false;
                
                console.error('Error:', error);
                showToast('An error occurred while updating teacher', 'danger');
            });
        }
        
        // View Class Performance
        function viewClassPerformance(teacherId) {
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_class_performance');
            params.append('teacher_id', teacherId);
            params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    const performance = result.performance;
                    
                    let performanceHtml = '<div class="row">';
                    
                    if (performance.length > 0) {
                        performance.forEach(subject => {
                            const gradeColor = subject.averageGrade >= 85 ? '#1cc88a' : 
                                             subject.averageGrade >= 75 ? '#17a2b8' : 
                                             subject.averageGrade >= 65 ? '#f6c23e' : '#e74a3b';
                            
                            performanceHtml += `
                                <div class="col-md-6 mb-3">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6 class="card-title text-primary">${subject.subjectName}</h6>
                                            <div class="row text-center">
                                                <div class="col-6">
                                                    <div style="color: ${gradeColor}; font-size: 2rem; font-weight: bold;">${subject.averageGrade ? Math.round(subject.averageGrade * 10) / 10 + '%' : 'N/A'}</div>
                                                    <small class="text-muted">Class Average</small>
                                                </div>
                                                <div class="col-6">
                                                    <div style="color: var(--principal-primary); font-size: 2rem; font-weight: bold;">${subject.studentCount || 0}</div>
                                                    <small class="text-muted">Students</small>
                                                </div>
                                            </div>
                                            <hr>
                                            <div class="row">
                                                <div class="col-6">
                                                    <small><strong>Assignments:</strong> ${subject.assignmentCount || 0}</small>
                                                </div>
                                                <div class="col-6">
                                                    <small><strong>Total Grades:</strong> ${subject.totalGrades || 0}</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;
                        });
                    } else {
                        performanceHtml += `
                            <div class="col-12 text-center py-4">
                                <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No Performance Data</h5>
                                <p class="text-muted">No subjects assigned or no grades available yet.</p>
                            </div>
                        `;
                    }
                    
                    performanceHtml += '</div>';
                    
                    document.getElementById('performanceContent').innerHTML = performanceHtml;
                    const modal = new bootstrap.Modal(document.getElementById('performanceModal'));
                    modal.show();
                } else {
                    showToast(result.message || 'Failed to load performance data', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while loading performance data', 'danger');
            });
        }
        
        // Schedule Management
        function manageSchedule(teacherId) {
            // Set teacher ID for the form
            document.getElementById('scheduleTeacherId').value = teacherId;
            
            // Load current schedule
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_teacher_schedule');
            params.append('teacher_id', teacherId);
            params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    displayScheduleGrid(result.schedule);
                    
                    // Show modal
                    const modal = new bootstrap.Modal(document.getElementById('scheduleModal'));
                    modal.show();
                } else {
                    // Show modal even if no schedule data
                    displayScheduleGrid([]);
                    const modal = new bootstrap.Modal(document.getElementById('scheduleModal'));
                    modal.show();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while loading the schedule', 'danger');
            });
        }
        
        // Display Schedule Grid
        function displayScheduleGrid(schedule) {
            const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
            const periods = ['1st', '2nd', '3rd', '4th', '5th', '6th', '7th', '8th'];
            
            let gridHtml = `
                <h6 class="text-primary mb-3">Weekly Teaching Schedule</h6>
                <div style="overflow-x: auto;">
                    <table class="table table-bordered schedule-table">
                        <thead style="background: var(--principal-primary); color: white;">
                            <tr>
                                <th style="min-width: 100px;">Period / Day</th>
                                ${days.map(day => `<th style="min-width: 180px;">${day}</th>`).join('')}
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            periods.forEach(period => {
                gridHtml += `<tr><td style="font-weight: bold; background: #f8f9fc; text-align: center;">${period}</td>`;
                
                days.forEach(day => {
                    const slot = schedule.find(s => s.dayOfWeek === day && s.period === period);
                    
                    if (slot) {
                        gridHtml += `
                            <td style="background: var(--principal-light); color: var(--principal-dark); padding: 0.75rem; position: relative;">
                                <div style="font-size: 0.9rem;">
                                    <strong>${slot.subjectName || 'No Subject'}</strong><br>
                                    <small style="color: #666;">${slot.className || 'No Class'}</small><br>
                                    <small style="color: #888;">${slot.startTime ? slot.startTime.substring(0,5) : ''} - ${slot.endTime ? slot.endTime.substring(0,5) : ''}</small>
                                    <button class="btn btn-sm btn-outline-danger position-absolute top-0 end-0 m-1" 
                                            onclick="deleteScheduleSlot(${slot.scheduleID})" 
                                            title="Delete this slot"
                                            style="font-size: 0.7rem; padding: 0.2rem 0.4rem;">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </td>
                        `;
                    } else {
                        gridHtml += `<td style="background: #f8f9fa; color: #6c757d; text-align: center; padding: 1rem; font-style: italic;">Free Period</td>`;
                    }
                });
                
                gridHtml += '</tr>';
            });
            
            gridHtml += `
                        </tbody>
                    </table>
                </div>
                
                <style>
                    .schedule-table td, .schedule-table th {
                        vertical-align: middle;
                    }
                    .schedule-table {
                        font-size: 0.9rem;
                    }
                    .schedule-table td {
                        height: 80px;
                    }
                </style>
            `;
            
            if (schedule.length === 0) {
                gridHtml += `
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>No schedule found for this teacher.</strong> Use the form below to add schedule slots.
                    </div>
                `;
            }
            
            document.getElementById('scheduleContent').innerHTML = gridHtml;
        }
        
        // Add Schedule Slot
        function addScheduleSlot() {
            const form = document.getElementById('scheduleForm');
            const formData = new FormData(form);
            
            // Convert to URLSearchParams
            const params = new URLSearchParams();
            for (let [key, value] of formData.entries()) {
                params.append(key, value);
            }
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    showToast(result.message, 'success');
                    
                    // Reset form
                    form.reset();
                    document.getElementById('scheduleTeacherId').value = formData.get('teacher_id');
                    
                    // Reload schedule
                    manageSchedule(formData.get('teacher_id'));
                } else {
                    showToast(result.message || 'Failed to add schedule slot', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while adding the schedule slot', 'danger');
            });
        }
        
        // Delete Schedule Slot
        function deleteScheduleSlot(scheduleId) {
            if (!confirm('Are you sure you want to delete this schedule slot?')) {
                return;
            }
            
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'delete_schedule_slot');
            params.append('schedule_id', scheduleId);
            params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    showToast(result.message, 'success');
                    
                    // Reload schedule
                    const teacherId = document.getElementById('scheduleTeacherId').value;
                    manageSchedule(teacherId);
                } else {
                    showToast(result.message || 'Failed to delete schedule slot', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while deleting the schedule slot', 'danger');
            });
        }
        
        function viewTeacher(teacherId) {
            // Fallback function - redirect to profile
            viewTeacherProfile(teacherId);
        }
        
        function provideProfessionalDevelopment(teacherId) {
            if(confirm('Initiate professional development support for this teacher?')) {
                showToast('Professional development plan initiated. Teacher will be contacted soon.', 'info');
            }
        }
        
        function exportTeacherData() {
            showToast('Export functionality will be implemented next!', 'info');
        }
    </script>
</body>
</html>