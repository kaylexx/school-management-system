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

// Handle AJAX requests for parent management
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['success' => false, 'message' => 'Invalid security token']);
        exit();
    }
    
    $action = $_POST['action'] ?? '';
    
    switch($action) {
        case 'add_parent':
            echo handleAddParent($dbh, $_POST);
            exit();
        case 'edit_parent':
            echo handleEditParent($dbh, $_POST);
            exit();
        case 'delete_parent':
            echo handleDeleteParent($dbh, $_POST);
            exit();
        case 'get_parent_details':
            echo getParentDetails($dbh, $_POST['parent_id']);
            exit();
        case 'assign_student':
            echo assignStudentToParent($dbh, $_POST);
            exit();
        case 'remove_student_assignment':
            echo removeStudentAssignment($dbh, $_POST);
            exit();
        case 'get_available_students':
            echo getAvailableStudents($dbh, $_POST['search'] ?? '');
            exit();
        case 'send_bulk_message':
            echo sendBulkMessage($dbh, $_POST);
            exit();
    }
}

// Initialize variables and filters
$currentDate = date('Y-m-d');
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;
$sortBy = isset($_GET['sort']) ? $_GET['sort'] : 'firstName';
$sortOrder = isset($_GET['order']) && $_GET['order'] === 'desc' ? 'DESC' : 'ASC';

$parents = [];
$parentStats = [];
$totalParents = 0;

try {
    error_log("DEBUG: Starting parent data fetch with corrected database structure");
    
    // Get parent statistics using your actual database structure
    $sql = "SELECT 
            COUNT(DISTINCT u.userID) as totalParents,
            COUNT(DISTINCT spt.parentID) as parentsWithStudents,
            COUNT(DISTINCT spt.studentID) as totalStudents
            FROM usertable u
            LEFT JOIN studentparenttable spt ON u.userID = spt.parentID
            WHERE u.categoryID = 4";
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $parentStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    error_log("DEBUG: Parent stats: " . print_r($parentStats, true));

    // Count total parents for pagination
    $countSql = "SELECT COUNT(DISTINCT u.userID) as total
                FROM usertable u
                LEFT JOIN parent p ON u.userID = p.parentID
                WHERE u.categoryID = 4";
    $countParams = [];
    
    if (!empty($searchQuery)) {
        $countSql .= " AND (u.firstName LIKE :search OR u.surName LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)";
        $countParams[':search'] = '%' . $searchQuery . '%';
    }
    
    $stmt = $dbh->prepare($countSql);
    foreach ($countParams as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $totalParents = $stmt->fetchColumn();

    // Build main parents query with your actual database structure
    $parentsSql = "SELECT 
            u.userID,
            u.firstName,
            u.surName,
            u.email,
            u.phone,
            u.gender,
            u.title,
            CONCAT_WS(', ', 
                NULLIF(p.apartment, ''), 
                NULLIF(p.street, ''), 
                NULLIF(p.city, ''), 
                NULLIF(p.zip, '')
            ) as full_address,
            p.apartment,
            p.street,
            p.city,
            p.zip,
            COUNT(DISTINCT spt.studentID) as totalStudents,
            GROUP_CONCAT(
                DISTINCT CONCAT(s_user.firstName, ' ', s_user.surName) 
                SEPARATOR ', '
            ) as studentNames,
            AVG(CASE 
                WHEN att.status = 'present' THEN 100
                WHEN att.status = 'late' THEN 75  
                WHEN att.status = 'absent' THEN 0
                ELSE NULL 
            END) as avgAttendance,
            AVG(sg.percentage) as avgGPA
            FROM usertable u
            LEFT JOIN parent p ON u.userID = p.parentID
            LEFT JOIN studentparenttable spt ON u.userID = spt.parentID
            LEFT JOIN usertable s_user ON spt.studentID = s_user.userID
            LEFT JOIN attendance att ON spt.studentID = att.studentID 
                AND att.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            LEFT JOIN student_grades sg ON spt.studentID = sg.studentID
            WHERE u.categoryID = 4";
    
    $params = [];
    
    // Apply search filter
    if (!empty($searchQuery)) {
        $parentsSql .= " AND (u.firstName LIKE :search OR u.surName LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)";
        $params[':search'] = '%' . $searchQuery . '%';
    }
    
    // Group by parent
    $parentsSql .= " GROUP BY u.userID";
    
    // Add sorting
    $validSortColumns = ['firstName', 'surName', 'email', 'totalStudents', 'avgGPA'];
    if (in_array($sortBy, $validSortColumns)) {
        $parentsSql .= " ORDER BY " . ($sortBy == 'totalStudents' ? 'COUNT(DISTINCT spt.studentID)' : 
                       ($sortBy == 'avgGPA' ? 'AVG(sg.percentage)' : "u.{$sortBy}")) . " {$sortOrder}";
    } else {
        $parentsSql .= " ORDER BY u.firstName ASC";
    }
    
    // Add pagination
    $parentsSql .= " LIMIT :limit OFFSET :offset";
    
    $stmt = $dbh->prepare($parentsSql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $parents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    error_log("DEBUG: Found " . count($parents) . " parents in main query");
    
    // Process parents to add status and flags
    foreach ($parents as &$parent) {
        $parent['status'] = $parent['totalStudents'] > 0 ? 'active' : 'inactive';
        $parent['hasStudents'] = $parent['totalStudents'] > 0;
        $parent['hasAcademicData'] = ($parent['avgAttendance'] > 0 || $parent['avgGPA'] > 0);
        
        // Clean up address display
        if (empty($parent['full_address'])) {
            $parent['full_address'] = 'No address provided';
        }
        
        // Format attendance and GPA
        $parent['avgAttendance'] = $parent['avgAttendance'] ? round($parent['avgAttendance'], 1) : 0;
        $parent['avgGPA'] = $parent['avgGPA'] ? round($parent['avgGPA'], 1) : 0;
    }

} catch(PDOException $e) {
    error_log("Principal Parents DB Error: " . $e->getMessage());
    echo "<div class='alert alert-danger'>Database Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    $parents = [];
    $parentStats = ['totalParents' => 0, 'parentsWithStudents' => 0, 'totalStudents' => 0];
    $totalParents = 0;
}

// AJAX Handler Functions
function handleAddParent($dbh, $data) {
    try {
        $dbh->beginTransaction();
        
        // Validate required fields
        $required = ['firstName', 'surName', 'email', 'phone'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception("Field {$field} is required");
            }
        }
        
        // Check if email already exists
        $stmt = $dbh->prepare("SELECT userID FROM usertable WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetchColumn()) {
            throw new Exception("Email already exists in the system");
        }
        
        // Insert into usertable first
        $sql = "INSERT INTO usertable (firstName, surName, email, phone, gender, title, categoryID, password) 
                VALUES (?, ?, ?, ?, ?, ?, 4, ?)";
        $defaultPassword = password_hash('parent123', PASSWORD_DEFAULT);
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            $data['firstName'],
            $data['surName'],
            $data['email'],
            $data['phone'],
            $data['gender'] ?? '1',
            $data['title'] ?? 'Mr',
            $defaultPassword
        ]);
        
        $parentID = $dbh->lastInsertId();
        
        // Insert into parent table with your actual column structure
        $sql = "INSERT INTO parent (parentID, apartment, street, city, zip) 
                VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            $parentID,
            $data['apartment'] ?? '',
            $data['street'] ?? '',
            $data['city'] ?? '',
            $data['zip'] ?? ''
        ]);
        
        $dbh->commit();
        return json_encode(['success' => true, 'message' => 'Parent added successfully! Default password: parent123', 'parent_id' => $parentID]);
        
    } catch (Exception $e) {
        $dbh->rollBack();
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleEditParent($dbh, $data) {
    try {
        $dbh->beginTransaction();
        
        if (empty($data['parent_id'])) {
            throw new Exception("Parent ID is required");
        }
        
        // Update usertable
        $sql = "UPDATE usertable SET 
                firstName = ?, surName = ?, email = ?, phone = ?, 
                gender = ?, title = ?
                WHERE userID = ? AND categoryID = 4";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            $data['firstName'],
            $data['surName'],
            $data['email'],
            $data['phone'],
            $data['gender'] ?? '1',
            $data['title'] ?? 'Mr',
            $data['parent_id']
        ]);
        
        // Update parent table with your actual column structure
        $sql = "UPDATE parent SET 
                apartment = ?, street = ?, city = ?, zip = ?
                WHERE parentID = ?";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            $data['apartment'] ?? '',
            $data['street'] ?? '',
            $data['city'] ?? '',
            $data['zip'] ?? '',
            $data['parent_id']
        ]);
        
        $dbh->commit();
        return json_encode(['success' => true, 'message' => 'Parent updated successfully']);
        
    } catch (Exception $e) {
        $dbh->rollBack();
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleDeleteParent($dbh, $data) {
    try {
        $dbh->beginTransaction();
        
        if (empty($data['parent_id'])) {
            throw new Exception("Parent ID is required");
        }
        
        // Check if parent has assigned students
        $stmt = $dbh->prepare("SELECT COUNT(*) FROM studentparenttable WHERE parentID = ?");
        $stmt->execute([$data['parent_id']]);
        $hasStudents = $stmt->fetchColumn();
        
        if ($hasStudents > 0 && !isset($data['force_delete'])) {
            return json_encode(['success' => false, 'message' => 'Parent has assigned students. Reassign or force delete if necessary.', 'has_dependencies' => true]);
        }
        
        // Delete related records
        $stmt = $dbh->prepare("DELETE FROM studentparenttable WHERE parentID = ?");
        $stmt->execute([$data['parent_id']]);
        
        $stmt = $dbh->prepare("DELETE FROM parent WHERE parentID = ?");
        $stmt->execute([$data['parent_id']]);
        
        $stmt = $dbh->prepare("DELETE FROM usertable WHERE userID = ? AND categoryID = 4");
        $stmt->execute([$data['parent_id']]);
        
        $dbh->commit();
        return json_encode(['success' => true, 'message' => 'Parent deleted successfully']);
        
    } catch (Exception $e) {
        $dbh->rollBack();
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getParentDetails($dbh, $parentId) {
    try {
        // Get parent details with your actual database structure
        $sql = "SELECT 
                u.*,
                p.apartment,
                p.street, 
                p.city,
                p.zip,
                CONCAT_WS(', ', 
                    NULLIF(p.apartment, ''), 
                    NULLIF(p.street, ''), 
                    NULLIF(p.city, ''), 
                    NULLIF(p.zip, '')
                ) as full_address,
                COUNT(DISTINCT spt.studentID) as totalStudents,
                AVG(CASE 
                    WHEN att.status = 'present' THEN 100
                    WHEN att.status = 'late' THEN 75  
                    WHEN att.status = 'absent' THEN 0
                    ELSE NULL 
                END) as avgAttendance,
                AVG(sg.percentage) as avgGPA
                FROM usertable u
                LEFT JOIN parent p ON u.userID = p.parentID
                LEFT JOIN studentparenttable spt ON u.userID = spt.parentID
                LEFT JOIN attendance att ON spt.studentID = att.studentID 
                    AND att.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                LEFT JOIN student_grades sg ON spt.studentID = sg.studentID
                WHERE u.userID = ? AND u.categoryID = 4
                GROUP BY u.userID";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([$parentId]);
        $parent = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$parent) {
            throw new Exception("Parent not found");
        }
        
        // Clean up the data
        $parent['avgAttendance'] = $parent['avgAttendance'] ? round($parent['avgAttendance'], 1) : 0;
        $parent['avgGPA'] = $parent['avgGPA'] ? round($parent['avgGPA'], 1) : 0;
        $parent['full_address'] = $parent['full_address'] ?: 'No address provided';
        
        // Get assigned students with your actual database structure
        $studentsSql = "SELECT 
                       s.studentID,
                       u.firstName,
                       u.surName,
                       u.email,
                       AVG(CASE 
                           WHEN att.status = 'present' THEN 100
                           WHEN att.status = 'late' THEN 75  
                           WHEN att.status = 'absent' THEN 0
                           ELSE NULL 
                       END) as attendanceRate,
                       AVG(sg.percentage) as gpa
                       FROM studentparenttable spt
                       INNER JOIN student s ON spt.studentID = s.studentID
                       INNER JOIN usertable u ON s.studentID = u.userID
                       LEFT JOIN attendance att ON s.studentID = att.studentID
                           AND att.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                       LEFT JOIN student_grades sg ON s.studentID = sg.studentID
                       WHERE spt.parentID = ?
                       GROUP BY s.studentID";
        
        $stmt = $dbh->prepare($studentsSql);
        $stmt->execute([$parentId]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Clean up student data
        foreach ($students as &$student) {
            $student['attendanceRate'] = $student['attendanceRate'] ? round($student['attendanceRate'], 1) : 0;
            $student['gpa'] = $student['gpa'] ? round($student['gpa'], 1) : 0;
        }
        
        $parent['assignedStudents'] = $students;
        
        return json_encode(['success' => true, 'parent' => $parent]);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function assignStudentToParent($dbh, $data) {
    try {
        if (empty($data['parent_id']) || empty($data['student_id'])) {
            throw new Exception("Parent ID and Student ID are required");
        }
        
        // Check if assignment already exists
        $stmt = $dbh->prepare("SELECT COUNT(*) FROM studentparenttable WHERE parentID = ? AND studentID = ?");
        $stmt->execute([$data['parent_id'], $data['student_id']]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Student is already assigned to this parent");
        }
        
        // Insert assignment using your actual table structure
        $sql = "INSERT INTO studentparenttable (parentID, studentID) VALUES (?, ?)";
        $stmt = $dbh->prepare($sql);
        $stmt->execute([$data['parent_id'], $data['student_id']]);
        
        return json_encode(['success' => true, 'message' => 'Student assigned to parent successfully']);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function removeStudentAssignment($dbh, $data) {
    try {
        if (empty($data['parent_id']) || empty($data['student_id'])) {
            throw new Exception("Parent ID and Student ID are required");
        }
        
        // Remove assignment
        $sql = "DELETE FROM studentparenttable WHERE parentID = ? AND studentID = ?";
        $stmt = $dbh->prepare($sql);
        $stmt->execute([$data['parent_id'], $data['student_id']]);
        
        return json_encode(['success' => true, 'message' => 'Student assignment removed successfully']);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getAvailableStudents($dbh, $searchTerm = '') {
    try {
        $sql = "SELECT 
                s.studentID,
                u.firstName,
                u.surName,
                u.email,
                CASE 
                    WHEN spt.parentID IS NOT NULL THEN 'assigned'
                    ELSE 'available'
                END as status,
                COALESCE(parent_u.firstName, '') as parentFirstName,
                COALESCE(parent_u.surName, '') as parentLastName
                FROM student s
                INNER JOIN usertable u ON s.studentID = u.userID
                LEFT JOIN studentparenttable spt ON s.studentID = spt.studentID
                LEFT JOIN usertable parent_u ON spt.parentID = parent_u.userID
                WHERE u.categoryID = 5";
        
        $params = [];
        if (!empty($searchTerm)) {
            $sql .= " AND (u.firstName LIKE :search OR u.surName LIKE :search OR u.email LIKE :search)";
            $params[':search'] = '%' . $searchTerm . '%';
        }
        
        $sql .= " ORDER BY u.firstName ASC, u.surName ASC";
        
        $stmt = $dbh->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return json_encode(['success' => true, 'students' => $students]);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function sendBulkMessage($dbh, $data) {
    try {
        if (empty($data['parent_ids']) || empty($data['message'])) {
            throw new Exception("Parent IDs and message are required");
        }
        
        $parentIds = explode(',', $data['parent_ids']);
        $subject = $data['subject'] ?? 'School Notification';
        $message = $data['message'];
        $successCount = count($parentIds);
        
        // For now, we'll just log the bulk message
        // In a real implementation, you'd send emails/SMS here
        error_log("Bulk message sent to " . count($parentIds) . " parents: " . $subject);
        
        return json_encode(['success' => true, 'message' => "Successfully prepared message for {$successCount} parent(s).", 'sent_count' => $successCount]);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// Helper functions
function getStatusBadgeClass($status) {
    switch($status) {
        case 'active': return 'bg-success';
        case 'inactive': return 'bg-secondary';
        default: return 'bg-secondary';
    }
}

// Calculate pagination
$totalPages = ceil($totalParents / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Parent Management - Maryland Public School</title>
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

        .parent-card {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
            transition: all 0.3s;
            border-left: 4px solid #e3e6f0;
        }

        .parent-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15);
        }

        .parent-card.active {
            border-left-color: var(--success-color);
        }

        .parent-card.inactive {
            border-left-color: var(--secondary-color);
        }

        .parent-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--principal-light);
            color: var(--principal-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
        }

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

        .modal-content {
            border-radius: 10px;
        }

        .modal-header {
            background: linear-gradient(135deg, var(--principal-primary) 0%, var(--principal-secondary) 100%);
            color: white;
            border-radius: 10px 10px 0 0;
        }

        .pagination .page-link {
            color: var(--principal-primary);
            border: 1px solid #dee2e6;
        }

        .pagination .page-item.active .page-link {
            background-color: var(--principal-primary);
            border-color: var(--principal-primary);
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
                            <a class="nav-link" href="teachers.php">
                                <i class="fas fa-chalkboard-teacher"></i> Teachers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="parents.php">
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
                        <h2><i class="fas fa-user-friends me-2"></i>Parent Management</h2>
                        <p class="text-muted mb-0">Manage parent accounts and student relationships</p>
                    </div>
                    <div class="text-end">
                        <button class="btn btn-info me-2" onclick="exportParentData()">
                            <i class="fas fa-download me-2"></i>Export Data
                        </button>
                        <button class="btn btn-success" onclick="showAddParentModal()">
                            <i class="fas fa-plus me-2"></i>Add Parent
                        </button>
                    </div>
                </div>

                <!-- Parent Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-value" style="color: var(--principal-primary);"><?php echo $parentStats['totalParents'] ?? 0; ?></div>
                            <div class="stat-label">Total Parents</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-value text-success"><?php echo $parentStats['parentsWithStudents'] ?? 0; ?></div>
                            <div class="stat-label">Active Parents</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-value text-info"><?php echo $parentStats['totalStudents'] ?? 0; ?></div>
                            <div class="stat-label">Total Students</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="stat-value text-warning"><?php echo ($parentStats['totalParents'] ?? 0) - ($parentStats['parentsWithStudents'] ?? 0); ?></div>
                            <div class="stat-label">Unassigned Parents</div>
                        </div>
                    </div>
                </div>

                <!-- Filters and Search -->
                <div class="filter-card">
                    <form method="GET" class="row g-3" id="filterForm">
                        <div class="col-md-4">
                            <label class="form-label">Search Parents</label>
                            <input type="text" class="form-control" name="search" placeholder="Name, email, or phone..." 
                                   value="<?php echo htmlspecialchars($searchQuery); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="all">All Status</option>
                                <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Sort By</label>
                            <select class="form-select" name="sort">
                                <option value="firstName" <?php echo $sortBy === 'firstName' ? 'selected' : ''; ?>>First Name</option>
                                <option value="surName" <?php echo $sortBy === 'surName' ? 'selected' : ''; ?>>Last Name</option>
                                <option value="totalStudents" <?php echo $sortBy === 'totalStudents' ? 'selected' : ''; ?>>Students</option>
                                <option value="avgGPA" <?php echo $sortBy === 'avgGPA' ? 'selected' : ''; ?>>Performance</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-filter w-100">
                                <i class="fas fa-search"></i> Filter
                            </button>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="button" class="btn btn-filter w-100" onclick="showBulkMessageModal()" id="bulkActionBtn" style="display: none;">
                                <i class="fas fa-envelope"></i> Bulk Message
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Parents List -->
                <div class="row">
                    <div class="col-12">
                        <div class="dashboard-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="m-0 font-weight-bold">
                                    <input type="checkbox" id="selectAllParents" class="form-check-input me-2">
                                    Parents Directory (<?php echo count($parents); ?> of <?php echo $totalParents; ?> found)
                                </h6>
                                <div>
                                    Page <?php echo $page; ?> of <?php echo $totalPages; ?>
                                </div>
                            </div>
                            <div class="card-body">
                                <?php if(count($parents) > 0): ?>
                                    <?php foreach($parents as $parent): ?>
                                        <?php 
                                        $initials = strtoupper(substr($parent['firstName'], 0, 1) . substr($parent['surName'], 0, 1));
                                        $status = $parent['status'];
                                        $hasStudents = $parent['hasStudents'];
                                        ?>
                                        <div class="parent-card <?php echo $status; ?>" id="parent-<?php echo $parent['userID']; ?>">
                                            <div class="row align-items-center">
                                                <div class="col-md-5">
                                                    <div class="d-flex align-items-center">
                                                        <input type="checkbox" class="form-check-input parent-selector me-3" 
                                                               data-parent-id="<?php echo $parent['userID']; ?>">
                                                        <div class="parent-avatar me-3">
                                                            <?php echo $initials; ?>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-1">
                                                                <?php echo htmlspecialchars($parent['firstName'] . ' ' . $parent['surName']); ?>
                                                                <span class="badge <?php echo getStatusBadgeClass($status); ?> ms-2">
                                                                    <?php echo ucfirst($status); ?>
                                                                </span>
                                                            </h6>
                                                            <p class="text-muted mb-1 small">
                                                                <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($parent['email']); ?>
                                                            </p>
                                                            <p class="text-muted mb-1 small">
                                                                <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($parent['phone']); ?>
                                                            </p>
                                                            <small class="text-muted">
                                                                <i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($parent['full_address']); ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-3">
                                                    <div class="mb-2">
                                                        <small class="text-muted">Student Overview</small>
                                                        <div class="d-flex align-items-center">
                                                            <i class="fas fa-users me-2 text-primary"></i>
                                                            <span class="fw-bold"><?php echo $parent['totalStudents']; ?> students</span>
                                                        </div>
                                                        <?php if ($parent['studentNames']): ?>
                                                        <small class="text-muted d-block">
                                                            <?php echo htmlspecialchars($parent['studentNames']); ?>
                                                        </small>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if($parent['hasAcademicData']): ?>
                                                    <div>
                                                        <small class="text-muted">Academic Performance</small>
                                                        <div class="d-flex align-items-center">
                                                            <i class="fas fa-chart-line me-2 text-success"></i>
                                                            <span>GPA: <?php echo $parent['avgGPA'] . '%'; ?></span>
                                                        </div>
                                                        <div class="d-flex align-items-center">
                                                            <i class="fas fa-calendar-check me-2 text-info"></i>
                                                            <span>Attendance: <?php echo $parent['avgAttendance'] . '%'; ?></span>
                                                        </div>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <div class="col-md-4">
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" 
                                                                data-bs-toggle="dropdown">
                                                            <i class="fas fa-ellipsis-v"></i> Actions
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="viewParentProfile(<?php echo $parent['userID']; ?>)">
                                                                <i class="fas fa-user me-2"></i>View Profile
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="editParent(<?php echo $parent['userID']; ?>)">
                                                                <i class="fas fa-edit me-2"></i>Edit Details
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="manageStudents(<?php echo $parent['userID']; ?>)">
                                                                <i class="fas fa-users me-2"></i>Manage Students
                                                            </a></li>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li><a class="dropdown-item text-danger" href="javascript:void(0)" onclick="deleteParent(<?php echo $parent['userID']; ?>)">
                                                                <i class="fas fa-trash me-2"></i>Delete Parent
                                                            </a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    
                                    <!-- Pagination -->
                                    <?php if ($totalPages > 1): ?>
                                    <nav aria-label="Parent pagination" class="mt-4">
                                        <ul class="pagination justify-content-center">
                                            <?php if ($page > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Previous</a>
                                                </li>
                                            <?php endif; ?>
                                            
                                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($page < $totalPages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Next</a>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </nav>
                                    <?php endif; ?>
                                    
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-user-friends fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No parents found</h5>
                                        <p class="text-muted">Try adjusting your search criteria or filters.</p>
                                        <button class="btn btn-primary" onclick="showAddParentModal()">
                                            <i class="fas fa-plus me-2"></i>Add First Parent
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

    <!-- Add/Edit Parent Modal -->
    <div class="modal fade" id="parentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="parentModalTitle">
                        <i class="fas fa-user-plus me-2"></i>Add New Parent
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="parentForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="ajax" value="1">
                        <input type="hidden" name="action" id="formAction" value="add_parent">
                        <input type="hidden" name="parent_id" id="parentId">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Personal Information</h6>
                                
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
                                            <label class="form-label">Phone Number *</label>
                                            <input type="tel" class="form-control" name="phone" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Gender</label>
                                            <select class="form-select" name="gender">
                                                <option value="1">Male</option>
                                                <option value="2">Female</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Title</label>
                                            <select class="form-select" name="title">
                                                <option value="Mr">Mr</option>
                                                <option value="Mrs">Mrs</option>
                                                <option value="Miss">Miss</option>
                                                <option value="Dr">Dr</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Address Information</h6>
                                
                                <div class="mb-3">
                                    <label class="form-label">Apartment/Unit</label>
                                    <input type="text" class="form-control" name="apartment" placeholder="Apt 123">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Street Address</label>
                                    <input type="text" class="form-control" name="street" placeholder="123 Main Street">
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="mb-3">
                                            <label class="form-label">City</label>
                                            <input type="text" class="form-control" name="city" placeholder="Baltimore">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label">ZIP Code</label>
                                            <input type="text" class="form-control" name="zip" placeholder="21201">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Note:</strong> Parent will be assigned default password: <code>parent123</code>
                                    <br>They should change this upon first login.
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="saveParent()">
                        <span id="saveButtonText">
                            <i class="fas fa-save me-2"></i>Add Parent
                        </span>
                        <span id="saveButtonLoading" style="display: none;">
                            <i class="fas fa-spinner fa-spin me-2"></i>Adding...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Parent Profile Modal -->
    <div class="modal fade" id="profileModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user me-2"></i>Parent Profile
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="profileContent">
                    <!-- Profile content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Manage Students Modal -->
    <div class="modal fade" id="studentsModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-users me-2"></i>Manage Student Assignments
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary border-bottom pb-2">Current Assignments</h6>
                            <div id="currentAssignments">
                                <!-- Current assignments will be loaded here -->
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary border-bottom pb-2">Available Students</h6>
                            <div class="mb-3">
                                <input type="text" class="form-control" id="studentSearchInput" 
                                       placeholder="Search students by name or email...">
                            </div>
                            <div id="availableStudents" style="max-height: 400px; overflow-y: auto;">
                                <!-- Available students will be loaded here -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bulk Message Modal -->
    <div class="modal fade" id="bulkMessageModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-bullhorn me-2"></i>Send Bulk Message
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="bulkMessageForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="ajax" value="1">
                        <input type="hidden" name="action" value="send_bulk_message">
                        <input type="hidden" name="parent_ids" id="bulkParentIds">
                        
                        <div class="mb-3">
                            <label class="form-label">Recipients</label>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <span id="recipientCount">0</span> parent(s) selected
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Subject</label>
                            <input type="text" class="form-control" name="subject" required value="School Notification">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" name="message" rows="6" required 
                                      placeholder="Type your message here..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="sendBulkMessage()">
                        <i class="fas fa-paper-plane me-2"></i>Send Messages
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let selectedParents = new Set();
        let currentParentId = null;

        // Show success/error toast messages
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 350px;';
            toast.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(toast);
            
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 6000);
        }

        // Parent selection functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Individual parent checkboxes
            document.querySelectorAll('.parent-selector').forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    const parentId = this.dataset.parentId;
                    if (this.checked) {
                        selectedParents.add(parentId);
                    } else {
                        selectedParents.delete(parentId);
                    }
                    updateBulkActionButton();
                });
            });

            // Select all checkbox
            document.getElementById('selectAllParents').addEventListener('change', function() {
                const checkboxes = document.querySelectorAll('.parent-selector');
                checkboxes.forEach(cb => {
                    cb.checked = this.checked;
                    const parentId = cb.dataset.parentId;
                    if (this.checked) {
                        selectedParents.add(parentId);
                    } else {
                        selectedParents.delete(parentId);
                    }
                });
                updateBulkActionButton();
            });

            // Student search functionality
            const searchInput = document.getElementById('studentSearchInput');
            if (searchInput) {
                let searchTimeout;
                searchInput.addEventListener('input', function() {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => {
                        loadAvailableStudents(this.value);
                    }, 300);
                });
            }
        });

        function updateBulkActionButton() {
            const bulkBtn = document.getElementById('bulkActionBtn');
            if (selectedParents.size > 0) {
                bulkBtn.style.display = 'block';
                bulkBtn.innerHTML = `<i class="fas fa-envelope"></i> Message (${selectedParents.size})`;
            } else {
                bulkBtn.style.display = 'none';
            }
        }

        // Show Add Parent Modal
        function showAddParentModal() {
            document.getElementById('parentModalTitle').innerHTML = '<i class="fas fa-user-plus me-2"></i>Add New Parent';
            document.getElementById('formAction').value = 'add_parent';
            document.getElementById('parentId').value = '';
            document.getElementById('parentForm').reset();
            document.querySelector('#saveButtonText').innerHTML = '<i class="fas fa-save me-2"></i>Add Parent';
            
            const modal = new bootstrap.Modal(document.getElementById('parentModal'));
            modal.show();
        }

        // Save Parent
        function saveParent() {
            const form = document.getElementById('parentForm');
            const formData = new FormData(form);
            
            // Show loading state
            document.getElementById('saveButtonText').style.display = 'none';
            document.getElementById('saveButtonLoading').style.display = 'inline';
            
            const saveButton = document.querySelector('#parentModal .btn-primary');
            saveButton.disabled = true;
            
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
                document.getElementById('saveButtonText').style.display = 'inline';
                document.getElementById('saveButtonLoading').style.display = 'none';
                saveButton.disabled = false;
                
                if (result.success) {
                    showToast(result.message, 'success');
                    bootstrap.Modal.getInstance(document.getElementById('parentModal')).hide();
                    
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    showToast(result.message || 'Failed to save parent', 'danger');
                }
            })
            .catch(error => {
                document.getElementById('saveButtonText').style.display = 'inline';
                document.getElementById('saveButtonLoading').style.display = 'none';
                saveButton.disabled = false;
                
                console.error('Error:', error);
                showToast('An error occurred. Please try again.', 'danger');
            });
        }

        // Edit Parent
        function editParent(parentId) {
            showToast('Loading parent details...', 'info');
            
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_parent_details');
            params.append('parent_id', parentId);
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
                    const parent = result.parent;
                    
                    // Update modal title and form action
                    document.getElementById('parentModalTitle').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Parent Details';
                    document.getElementById('formAction').value = 'edit_parent';
                    document.getElementById('parentId').value = parentId;
                    document.querySelector('#saveButtonText').innerHTML = '<i class="fas fa-save me-2"></i>Update Parent';
                    
                    // Fill form fields with current data
                    document.querySelector('input[name="firstName"]').value = parent.firstName || '';
                    document.querySelector('input[name="surName"]').value = parent.surName || '';
                    document.querySelector('input[name="email"]').value = parent.email || '';
                    document.querySelector('input[name="phone"]').value = parent.phone || '';
                    document.querySelector('select[name="gender"]').value = parent.gender || '1';
                    document.querySelector('select[name="title"]').value = parent.title || 'Mr';
                    document.querySelector('input[name="apartment"]').value = parent.apartment || '';
                    document.querySelector('input[name="street"]').value = parent.street || '';
                    document.querySelector('input[name="city"]').value = parent.city || '';
                    document.querySelector('input[name="zip"]').value = parent.zip || '';
                    
                    // Show the modal
                    const modal = new bootstrap.Modal(document.getElementById('parentModal'));
                    modal.show();
                } else {
                    showToast(result.message || 'Failed to load parent details', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while loading parent details', 'danger');
            });
        }

        // View Parent Profile
        function viewParentProfile(parentId) {
            showToast('Loading parent profile...', 'info');
            
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_parent_details');
            params.append('parent_id', parentId);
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
                    const parent = result.parent;
                    
                    const profileHtml = `
                        <div class="row">
                            <div class="col-md-4 text-center">
                                <div class="parent-avatar mx-auto mb-3" style="width: 120px; height: 120px; font-size: 3rem; background: linear-gradient(135deg, var(--principal-primary), var(--principal-secondary));">
                                    ${parent.firstName.charAt(0) + parent.surName.charAt(0)}
                                </div>
                                <h4 class="mb-2">${parent.firstName} ${parent.surName}</h4>
                                <p class="text-muted mb-2">${parent.email}</p>
                                <span class="badge bg-primary fs-6">Parent ID: ${parent.userID}</span>
                                <div class="mt-3">
                                    <span class="badge bg-success me-2">Parent</span>
                                    <span class="badge ${parent.totalStudents > 0 ? 'bg-success' : 'bg-secondary'}">${parent.totalStudents > 0 ? 'Active' : 'Inactive'}</span>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="mb-4">
                                    <h6 class="text-primary border-bottom pb-2">📋 Personal Information</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <table class="table table-borderless table-sm">
                                                <tr><td><strong><i class="fas fa-phone me-2"></i>Phone:</strong></td><td>${parent.phone || 'Not provided'}</td></tr>
                                                <tr><td><strong><i class="fas fa-venus-mars me-2"></i>Gender:</strong></td><td>${parent.gender == '1' ? 'Male' : parent.gender == '2' ? 'Female' : 'Not specified'}</td></tr>
                                                <tr><td><strong><i class="fas fa-user me-2"></i>Title:</strong></td><td>${parent.title || 'Not provided'}</td></tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <table class="table table-borderless table-sm">
                                                <tr><td><strong><i class="fas fa-home me-2"></i>Address:</strong></td><td>${parent.full_address || 'Not provided'}</td></tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <h6 class="text-primary border-bottom pb-2">📊 Academic Overview</h6>
                                    <div class="row text-center mb-3">
                                        <div class="col-md-3">
                                            <div class="metric-box" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1.2rem; border-radius: 10px;">
                                                <div class="metric-value" style="font-size: 1.8rem; font-weight: bold;">${parent.totalStudents || 0}</div>
                                                <div class="metric-label" style="font-size: 0.8rem;">Students Assigned</div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="metric-box" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; padding: 1.2rem; border-radius: 10px;">
                                                <div class="metric-value" style="font-size: 1.8rem; font-weight: bold;">${parent.avgGPA ? parent.avgGPA + '%' : 'No data'}</div>
                                                <div class="metric-label" style="font-size: 0.8rem;">Average GPA</div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="metric-box" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; padding: 1.2rem; border-radius: 10px;">
                                                <div class="metric-value" style="font-size: 1.8rem; font-weight: bold;">${parent.avgAttendance ? parent.avgAttendance + '%' : 'No data'}</div>
                                                <div class="metric-label" style="font-size: 0.8rem;">Attendance Rate</div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="metric-box" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; padding: 1.2rem; border-radius: 10px;">
                                                <div class="metric-value" style="font-size: 1.8rem; font-weight: bold;">0</div>
                                                <div class="metric-label" style="font-size: 0.8rem;">Messages</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                ${parent.assignedStudents && parent.assignedStudents.length > 0 ? `
                                <div class="mb-4">
                                    <h6 class="text-primary border-bottom pb-2">🎓 Assigned Students</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Student Name</th>
                                                    <th>Email</th>
                                                    <th>GPA</th>
                                                    <th>Attendance</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                ${parent.assignedStudents.map(student => `
                                                    <tr>
                                                        <td>${student.firstName} ${student.surName}</td>
                                                        <td>${student.email}</td>
                                                        <td>${student.gpa ? student.gpa + '%' : 'No data'}</td>
                                                        <td>${student.attendanceRate ? student.attendanceRate + '%' : 'No data'}</td>
                                                    </tr>
                                                `).join('')}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                ` : '<div class="alert alert-info">No students currently assigned to this parent.</div>'}
                            </div>
                        </div>
                    `;
                    
                    document.getElementById('profileContent').innerHTML = profileHtml;
                    const modal = new bootstrap.Modal(document.getElementById('profileModal'));
                    modal.show();
                } else {
                    showToast(result.message || 'Failed to load parent profile', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while loading the profile', 'danger');
            });
        }

        // Manage Students
        function manageStudents(parentId) {
            currentParentId = parentId;
            loadCurrentAssignments(parentId);
            loadAvailableStudents('');
            
            const modal = new bootstrap.Modal(document.getElementById('studentsModal'));
            modal.show();
        }

        function loadCurrentAssignments(parentId) {
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_parent_details');
            params.append('parent_id', parentId);
            params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success && result.parent.assignedStudents) {
                    let html = '';
                    result.parent.assignedStudents.forEach(student => {
                        html += `
                            <div class="border rounded p-3 mb-2 bg-light">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1">${student.firstName} ${student.surName}</h6>
                                        <small class="text-muted">${student.email}</small>
                                        <div class="mt-1">
                                            <span class="badge bg-success">GPA: ${student.gpa ? Math.round(student.gpa) + '%' : 'No data'}</span>
                                            <span class="badge bg-info">Attendance: ${student.attendanceRate ? Math.round(student.attendanceRate) + '%' : 'No data'}</span>
                                        </div>
                                    </div>
                                    <button class="btn btn-sm btn-outline-danger" onclick="removeStudentAssignment(${parentId}, ${student.studentID})">
                                        <i class="fas fa-unlink"></i>
                                    </button>
                                </div>
                            </div>
                        `;
                    });
                    document.getElementById('currentAssignments').innerHTML = html || '<p class="text-muted">No students currently assigned.</p>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('currentAssignments').innerHTML = '<p class="text-danger">Failed to load assignments.</p>';
            });
        }

        function loadAvailableStudents(searchTerm = '') {
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_available_students');
            params.append('search', searchTerm);
            params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    let html = '';
                    result.students.forEach(student => {
                        const isAssigned = student.status === 'assigned';
                        const badgeClass = isAssigned ? 'bg-warning' : 'bg-success';
                        const badgeText = isAssigned ? `Assigned to ${student.parentFirstName} ${student.parentLastName}` : 'Available';
                        
                        html += `
                            <div class="border rounded p-2 mb-2 ${isAssigned ? 'bg-light' : ''}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1">${student.firstName} ${student.surName}</h6>
                                        <small class="text-muted">${student.email}</small>
                                        <div class="mt-1">
                                            <span class="badge ${badgeClass} small">${badgeText}</span>
                                        </div>
                                    </div>
                                    ${!isAssigned ? `
                                        <button class="btn btn-sm btn-primary" onclick="assignStudentToParent(${currentParentId}, ${student.studentID})">
                                            <i class="fas fa-link me-1"></i>Assign
                                        </button>
                                    ` : ''}
                                </div>
                            </div>
                        `;
                    });
                    document.getElementById('availableStudents').innerHTML = html || '<p class="text-muted">No students found.</p>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('availableStudents').innerHTML = '<p class="text-danger">Failed to load students.</p>';
            });
        }

        function assignStudentToParent(parentId, studentId) {
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'assign_student');
            params.append('parent_id', parentId);
            params.append('student_id', studentId);
            params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    showToast(result.message, 'success');
                    loadCurrentAssignments(parentId);
                    loadAvailableStudents(document.getElementById('studentSearchInput').value);
                } else {
                    showToast(result.message || 'Failed to assign student', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while assigning student', 'danger');
            });
        }

        function removeStudentAssignment(parentId, studentId) {
            if (confirm('Are you sure you want to remove this student assignment?')) {
                const params = new URLSearchParams();
                params.append('ajax', '1');
                params.append('action', 'remove_student_assignment');
                params.append('parent_id', parentId);
                params.append('student_id', studentId);
                params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
                
                fetch(window.location.href, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: params
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        showToast(result.message, 'success');
                        loadCurrentAssignments(parentId);
                        loadAvailableStudents(document.getElementById('studentSearchInput').value);
                    } else {
                        showToast(result.message || 'Failed to remove assignment', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('An error occurred while removing the assignment', 'danger');
                });
            }
        }

        function showBulkMessageModal() {
            if (selectedParents.size === 0) {
                showToast('Please select at least one parent to send bulk messages.', 'warning');
                return;
            }
            
            document.getElementById('recipientCount').textContent = selectedParents.size;
            document.getElementById('bulkParentIds').value = Array.from(selectedParents).join(',');
            
            const modal = new bootstrap.Modal(document.getElementById('bulkMessageModal'));
            modal.show();
        }

        function sendBulkMessage() {
            const form = document.getElementById('bulkMessageForm');
            const formData = new FormData(form);
            
            if (selectedParents.size === 0) {
                showToast('No parents selected', 'warning');
                return;
            }
            
            const params = new URLSearchParams();
            for (let [key, value] of formData.entries()) {
                params.append(key, value);
            }
            
            showToast('Preparing bulk message...', 'info');
            
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    showToast(result.message, 'success');
                    bootstrap.Modal.getInstance(document.getElementById('bulkMessageModal')).hide();
                    selectedParents.clear();
                    document.querySelectorAll('.parent-selector').forEach(cb => cb.checked = false);
                    document.getElementById('selectAllParents').checked = false;
                    updateBulkActionButton();
                } else {
                    showToast(result.message || 'Failed to send bulk message', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while sending messages', 'danger');
            });
        }

        // Delete Parent
        function deleteParent(parentId) {
            if (confirm('Are you sure you want to delete this parent? This action cannot be undone.')) {
                const params = new URLSearchParams();
                params.append('ajax', '1');
                params.append('action', 'delete_parent');
                params.append('parent_id', parentId);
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
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    } else {
                        if (result.has_dependencies) {
                            if (confirm('Parent has assigned students. Do you want to force delete anyway?')) {
                                params.append('force_delete', '1');
                                fetch(window.location.href, {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/x-www-form-urlencoded',
                                    },
                                    body: params
                                })
                                .then(response => response.json())
                                .then(forceResult => {
                                    if (forceResult.success) {
                                        showToast(forceResult.message, 'success');
                                        setTimeout(() => {
                                            window.location.reload();
                                        }, 1500);
                                    } else {
                                        showToast(forceResult.message || 'Failed to delete parent', 'danger');
                                    }
                                });
                            }
                        } else {
                            showToast(result.message || 'Failed to delete parent', 'danger');
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('An error occurred while deleting the parent', 'danger');
                });
            }
        }

        // Export Parent Data
        function exportParentData() {
            showToast('Export functionality will be implemented next!', 'info');
        }

        // Auto-submit filter form on change
        document.getElementById('filterForm').addEventListener('change', function() {
            this.submit();
        });
    </script>
</body>
</html>