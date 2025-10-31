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

// Handle AJAX requests for student management
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['success' => false, 'message' => 'Invalid security token']);
        exit();
    }
    
    $action = $_POST['action'] ?? '';
    
    switch($action) {
        case 'add_student':
            echo handleAddStudent($dbh, $_POST);
            exit();
        case 'edit_student':
            echo handleEditStudent($dbh, $_POST);
            exit();
        case 'delete_student':
            echo handleDeleteStudent($dbh, $_POST);
            exit();
        case 'get_student_details':
            echo getStudentDetails($dbh, $_POST['student_id']);
            exit();
        case 'get_student_grades':
            echo getStudentGrades($dbh, $_POST['student_id']);
            exit();
        case 'get_student_attendance':
            echo getStudentAttendance($dbh, $_POST['student_id']);
            exit();
        case 'send_parent_message':
            echo sendParentMessage($dbh, $_POST);
            exit();
        case 'flag_intervention':
            echo flagForIntervention($dbh, $_POST);
            exit();
    }
}

// Initialize variables and filters
$currentDate = date('Y-m-d');
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';
$gradeFilter = isset($_GET['grade']) ? $_GET['grade'] : 'all';
$classFilter = isset($_GET['class']) ? $_GET['class'] : 'all';
$performanceFilter = isset($_GET['performance']) ? $_GET['performance'] : 'all';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 15;
$offset = ($page - 1) * $limit;
$sortBy = isset($_GET['sort']) ? $_GET['sort'] : 'firstName';
$sortOrder = isset($_GET['order']) && $_GET['order'] === 'desc' ? 'DESC' : 'ASC';

$students = [];
$studentStats = [];
$gradeOptions = [];
$classOptions = [];
$totalStudents = 0;
$atRiskCount = 0;
$chronicAbsent = 0;

try {
    // Get student statistics - FIXED VERSION
    $sql = "SELECT 
            COUNT(DISTINCT u.userID) as totalStudents,
            COUNT(DISTINCT CASE WHEN u.categoryID = 5 THEN u.userID END) as activeStudents,
            COUNT(DISTINCT ss.studentID) as enrolledStudents,
            ROUND(AVG(avg_grades.avgGrade), 2) as overallGPA
            FROM usertable u
            LEFT JOIN student_subjects ss ON u.userID = ss.studentID AND ss.status = 'active'
            LEFT JOIN (
                SELECT sg.studentID, AVG(sg.percentage) as avgGrade
                FROM student_grades sg 
                GROUP BY sg.studentID
            ) avg_grades ON u.userID = avg_grades.studentID
            WHERE u.categoryID = 5";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $studentStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get grade options for filter
    $sql = "SELECT gradeID, gradeName FROM gradetable ORDER BY gradeID";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $gradeOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get class options for filter
    $sql = "SELECT classID, className FROM classtable ORDER BY className";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $classOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Count total students for pagination - UPDATED VERSION
    $countSql = "SELECT COUNT(DISTINCT u.userID) as total
                FROM usertable u
                LEFT JOIN student s ON u.userID = s.studentID
                LEFT JOIN gradetable g ON s.gradeID = g.gradeID
                LEFT JOIN classtable c ON s.classID = c.classID
                LEFT JOIN (
                    SELECT 
                        sg.studentID,
                        COUNT(sg.gradeID) as totalGrades,
                        ROUND(AVG(sg.percentage), 2) as currentGPA
                    FROM student_grades sg 
                    GROUP BY sg.studentID
                ) grade_stats ON u.userID = grade_stats.studentID
                LEFT JOIN (
                    SELECT 
                        ss.studentID,
                        COUNT(DISTINCT ss.subjectID) as enrolledSubjects
                    FROM student_subjects ss 
                    WHERE ss.status = 'active'
                    GROUP BY ss.studentID
                ) subject_stats ON u.userID = subject_stats.studentID
                LEFT JOIN (
                    SELECT 
                        att.studentID,
                        COUNT(*) as totalClasses,
                        COUNT(CASE WHEN att.status = 'present' THEN 1 END) as presentClasses,
                        COUNT(CASE WHEN att.status = 'absent' THEN 1 END) as absentClasses,
                        COUNT(CASE WHEN att.status = 'late' THEN 1 END) as lateClasses
                    FROM attendance att 
                    GROUP BY att.studentID
                ) attendance_stats ON u.userID = attendance_stats.studentID
                WHERE u.categoryID = 5";
    $countParams = [];
    
    if (!empty($searchQuery)) {
        $countSql .= " AND (u.firstName LIKE :search OR u.surName LIKE :search OR u.email LIKE :search)";
        $countParams[':search'] = '%' . $searchQuery . '%';
    }
    
    if ($gradeFilter !== 'all') {
        $countSql .= " AND s.gradeID = :gradeFilter";
        $countParams[':gradeFilter'] = $gradeFilter;
    }
    
    if ($classFilter !== 'all') {
        $countSql .= " AND s.classID = :classFilter";
        $countParams[':classFilter'] = $classFilter;
    }
    
    $stmt = $dbh->prepare($countSql);
    foreach ($countParams as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $totalStudents = $stmt->fetchColumn();

    // DEBUG: Let's start with the most basic query first
    $debugSql = "SELECT COUNT(*) as total FROM usertable WHERE categoryID = 5";
    $stmt = $dbh->prepare($debugSql);
    $stmt->execute();
    $debugCount = $stmt->fetchColumn();
    echo "<!-- DEBUG: Basic count from usertable: " . $debugCount . " -->";
    
    // DEBUG: Check if student table exists and has data
    $debugSql2 = "SELECT COUNT(*) as total FROM student";
    $stmt = $dbh->prepare($debugSql2);
    $stmt->execute();
    $studentTableCount = $stmt->fetchColumn();
    echo "<!-- DEBUG: Records in student table: " . $studentTableCount . " -->";
    
    // Build main students query with pagination - COMPLETE VERSION WITH ACADEMIC DATA
    $studentsSql = "SELECT 
            u.userID,
            u.firstName,
            u.surName,
            u.email,
            u.phone,
            u.gender,
            s.address,
            s.schoolyear,
            g.gradeName,
            c.className,
            s.gradeID,
            s.classID,
            COALESCE(grade_stats.currentGPA, 0) as currentGPA,
            COALESCE(grade_stats.totalGrades, 0) as totalGrades,
            COALESCE(subject_stats.enrolledSubjects, 0) as enrolledSubjects,
            COALESCE(attendance_stats.totalClasses, 0) as totalClasses,
            COALESCE(attendance_stats.presentClasses, 0) as presentClasses,
            COALESCE(attendance_stats.absentClasses, 0) as absentClasses,
            COALESCE(attendance_stats.lateClasses, 0) as lateClasses
            FROM usertable u
            LEFT JOIN student s ON u.userID = s.studentID
            LEFT JOIN gradetable g ON s.gradeID = g.gradeID
            LEFT JOIN classtable c ON s.classID = c.classID
            LEFT JOIN (
                SELECT 
                    sg.studentID,
                    COUNT(sg.gradeID) as totalGrades,
                    ROUND(AVG(sg.percentage), 2) as currentGPA
                FROM student_grades sg 
                GROUP BY sg.studentID
            ) grade_stats ON u.userID = grade_stats.studentID
            LEFT JOIN (
                SELECT 
                    ss.studentID,
                    COUNT(DISTINCT ss.subjectID) as enrolledSubjects
                FROM student_subjects ss 
                WHERE ss.status = 'active'
                GROUP BY ss.studentID
            ) subject_stats ON u.userID = subject_stats.studentID
            LEFT JOIN (
                SELECT 
                    att.studentID,
                    COUNT(*) as totalClasses,
                    COUNT(CASE WHEN att.status = 'present' THEN 1 END) as presentClasses,
                    COUNT(CASE WHEN att.status = 'absent' THEN 1 END) as absentClasses,
                    COUNT(CASE WHEN att.status = 'late' THEN 1 END) as lateClasses
                FROM attendance att 
                GROUP BY att.studentID
            ) attendance_stats ON u.userID = attendance_stats.studentID
            WHERE u.categoryID = 5";
    
    $params = [];
    
    // Apply search filter
    if (!empty($searchQuery)) {
        $studentsSql .= " AND (u.firstName LIKE :search OR u.surName LIKE :search OR u.email LIKE :search)";
        $params[':search'] = '%' . $searchQuery . '%';
    }
    
    // Apply grade filter
    if ($gradeFilter !== 'all') {
        $studentsSql .= " AND s.gradeID = :gradeFilter";
        $params[':gradeFilter'] = $gradeFilter;
    }
    
    // Apply class filter
    if ($classFilter !== 'all') {
        $studentsSql .= " AND s.classID = :classFilter";
        $params[':classFilter'] = $classFilter;
    }
    
    if ($classFilter !== 'all') {
        // Skip class filter for now since we're not joining student table
        // $studentsSql .= " AND s.classID = :classFilter";
        // $params[':classFilter'] = $classFilter;
    }
    
    // Add sorting with priority for students with data
    $studentsSql .= " ORDER BY 
        CASE
            WHEN grade_stats.totalGrades > 0 THEN 1
            WHEN subject_stats.enrolledSubjects > 0 THEN 2
            WHEN attendance_stats.totalClasses > 0 THEN 3
            ELSE 4
        END ASC,
        grade_stats.currentGPA DESC,
        u.{$sortBy} {$sortOrder}";
    
    // Add pagination
    $studentsSql .= " LIMIT :limit OFFSET :offset";
    
    echo "<!-- DEBUG: Final SQL: " . $studentsSql . " -->";
    
    $stmt = $dbh->prepare($studentsSql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // DEBUG: Check if we got students
    echo "<!-- DEBUG: Found " . count($students) . " students with academic data -->";
    
    // Process students to add performance levels and academic data flags
    foreach ($students as &$student) {
        // Set default values for missing fields
        $student['address'] = $student['address'] ?? '';
        $student['schoolyear'] = $student['schoolyear'] ?? '2025';
        $student['gradeName'] = $student['gradeName'] ?? 'Not assigned';
        $student['className'] = $student['className'] ?? 'Not assigned';
        $student['gradeID'] = $student['gradeID'] ?? null;
        $student['classID'] = $student['classID'] ?? null;
        $student['currentGPA'] = $student['currentGPA'] ?? 0;
        $student['totalGrades'] = $student['totalGrades'] ?? 0;
        $student['enrolledSubjects'] = $student['enrolledSubjects'] ?? 0;
        $student['totalClasses'] = $student['totalClasses'] ?? 0;
        $student['presentClasses'] = $student['presentClasses'] ?? 0;
        $student['absentClasses'] = $student['absentClasses'] ?? 0;
        $student['lateClasses'] = $student['lateClasses'] ?? 0;
        
        // Determine performance level
        if ($student['currentGPA'] >= 90) {
            $student['performanceLevel'] = 'excellent';
        } elseif ($student['currentGPA'] >= 80) {
            $student['performanceLevel'] = 'good';
        } elseif ($student['currentGPA'] >= 70) {
            $student['performanceLevel'] = 'satisfactory';
        } elseif ($student['currentGPA'] > 0) {
            $student['performanceLevel'] = 'at_risk';
        } else {
            $student['performanceLevel'] = 'no_grades';
        }
        
        // Set academic data flag
        $student['hasAcademicData'] = ($student['totalGrades'] > 0 || $student['totalClasses'] > 0) ? 1 : 0;
    }
    
    // DEBUG: Final count
    echo "<!-- DEBUG: Final students count: " . count($students) . " -->";
    
    // DEBUG: Show first student data if available
    if (count($students) > 0) {
        echo "<!-- DEBUG: First student: " . json_encode($students[0]) . " -->";
    }

    // Get at-risk students count - FIXED VERSION
    $sql = "SELECT COUNT(DISTINCT sg.studentID) as atRiskCount
            FROM student_grades sg 
            INNER JOIN usertable u ON sg.studentID = u.userID
            WHERE u.categoryID = 5
            GROUP BY sg.studentID
            HAVING AVG(sg.percentage) < 70";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $atRiskCount = $stmt->rowCount();

    // Get chronic absenteeism count - FIXED VERSION
    $sql = "SELECT COUNT(*) as chronicAbsent
            FROM (
                SELECT 
                    att.studentID,
                    COUNT(*) as totalDays,
                    COUNT(CASE WHEN att.status = 'absent' THEN 1 END) as absentDays,
                    (COUNT(CASE WHEN att.status = 'absent' THEN 1 END) / COUNT(*)) * 100 as absentRate
                FROM attendance att 
                INNER JOIN usertable u ON att.studentID = u.userID
                WHERE u.categoryID = 5
                GROUP BY att.studentID
                HAVING absentRate > 20
            ) chronic";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $chronicAbsentResult = $stmt->fetch(PDO::FETCH_ASSOC);
    $chronicAbsent = $chronicAbsentResult['chronicAbsent'] ?? 0;

} catch(PDOException $e) {
    error_log("Principal Students DB Error: " . $e->getMessage());
    echo "<!-- DEBUG: Database Error: " . $e->getMessage() . " -->";
    $students = [];
    $studentStats = [];
    $gradeOptions = [];
    $classOptions = [];
    $atRiskCount = 0;
    $chronicAbsent = 0;
}

// AJAX Handler Functions - UPDATED
function handleAddStudent($dbh, $data) {
    try {
        $dbh->beginTransaction();
        
        // Validate required fields
        $required = ['firstName', 'surName', 'email'];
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
        $sql = "INSERT INTO usertable (firstName, surName, email, phone, gender, categoryID, password) 
                VALUES (?, ?, ?, ?, ?, 5, ?)";
        $defaultPassword = password_hash('student123', PASSWORD_DEFAULT);
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            $data['firstName'],
            $data['surName'],
            $data['email'],
            $data['phone'] ?? '',
            $data['gender'] ?? '',
            $defaultPassword
        ]);
        
        $studentID = $dbh->lastInsertId();
        
        // Insert into student table (FIXED - removed parentID)
        $sql = "INSERT INTO student (studentID, gradeID, classID, address, schoolyear) 
                VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            $studentID,
            $data['gradeID'] ?? null,
            $data['classID'] ?? null,
            $data['address'] ?? '',
            $data['schoolyear'] ?? date('Y')
        ]);
        
        $dbh->commit();
        return json_encode(['success' => true, 'message' => 'Student added successfully! Default password: student123', 'student_id' => $studentID]);
        
    } catch (Exception $e) {
        $dbh->rollBack();
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleEditStudent($dbh, $data) {
    try {
        $dbh->beginTransaction();
        
        if (empty($data['student_id'])) {
            throw new Exception("Student ID is required");
        }
        
        // Update usertable
        $sql = "UPDATE usertable SET 
                firstName = ?, surName = ?, email = ?, phone = ?, 
                gender = ?
                WHERE userID = ? AND categoryID = 5";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            $data['firstName'],
            $data['surName'],
            $data['email'],
            $data['phone'] ?? '',
            $data['gender'] ?? '',
            $data['student_id']
        ]);
        
        // Update student table
        $sql = "UPDATE student SET 
                gradeID = ?, classID = ?, address = ?, schoolyear = ?
                WHERE studentID = ?";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            $data['gradeID'] ?? null,
            $data['classID'] ?? null,
            $data['address'] ?? '',
            $data['schoolyear'] ?? date('Y'),
            $data['student_id']
        ]);
        
        $dbh->commit();
        return json_encode(['success' => true, 'message' => 'Student updated successfully']);
        
    } catch (Exception $e) {
        $dbh->rollBack();
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleDeleteStudent($dbh, $data) {
    try {
        $dbh->beginTransaction();
        
        if (empty($data['student_id'])) {
            throw new Exception("Student ID is required");
        }
        
        // Check if student has grades or attendance
        $stmt = $dbh->prepare("SELECT COUNT(*) FROM student_grades WHERE studentID = ?");
        $stmt->execute([$data['student_id']]);
        $hasGrades = $stmt->fetchColumn();
        
        $stmt = $dbh->prepare("SELECT COUNT(*) FROM attendance WHERE studentID = ?");
        $stmt->execute([$data['student_id']]);
        $hasAttendance = $stmt->fetchColumn();
        
        if (($hasGrades > 0 || $hasAttendance > 0) && !isset($data['force_delete'])) {
            return json_encode(['success' => false, 'message' => 'Student has academic records. Use force delete if necessary.', 'has_dependencies' => true]);
        }
        
        // Delete related records
        $stmt = $dbh->prepare("DELETE FROM student_grades WHERE studentID = ?");
        $stmt->execute([$data['student_id']]);
        
        $stmt = $dbh->prepare("DELETE FROM attendance WHERE studentID = ?");
        $stmt->execute([$data['student_id']]);
        
        $stmt = $dbh->prepare("DELETE FROM student_subjects WHERE studentID = ?");
        $stmt->execute([$data['student_id']]);
        
        $stmt = $dbh->prepare("DELETE FROM student WHERE studentID = ?");
        $stmt->execute([$data['student_id']]);
        
        $stmt = $dbh->prepare("DELETE FROM usertable WHERE userID = ? AND categoryID = 5");
        $stmt->execute([$data['student_id']]);
        
        $dbh->commit();
        return json_encode(['success' => true, 'message' => 'Student deleted successfully']);
        
    } catch (Exception $e) {
        $dbh->rollBack();
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getStudentDetails($dbh, $studentId) {
    try {
        $sql = "SELECT 
                u.*,
                s.*,
                g.gradeName,
                c.className,
                COUNT(DISTINCT ss.subjectID) as enrolledSubjects,
                ROUND(AVG(sg.percentage), 2) as currentGPA,
                COUNT(sg.gradeID) as totalGrades,
                COALESCE(attendance_stats.totalClasses, 0) as totalClasses,
                COALESCE(attendance_stats.presentClasses, 0) as presentClasses,
                COALESCE(attendance_stats.absentClasses, 0) as absentClasses,
                COALESCE(attendance_stats.lateClasses, 0) as lateClasses
                FROM usertable u
                LEFT JOIN student s ON u.userID = s.studentID
                LEFT JOIN gradetable g ON s.gradeID = g.gradeID
                LEFT JOIN classtable c ON s.classID = c.classID
                LEFT JOIN student_subjects ss ON u.userID = ss.studentID AND ss.status = 'active'
                LEFT JOIN assignments a ON ss.subjectID = a.subjectID
                LEFT JOIN student_grades sg ON a.assignmentID = sg.assignmentID AND sg.studentID = u.userID
                LEFT JOIN (
                    SELECT 
                        att.studentID,
                        COUNT(*) as totalClasses,
                        COUNT(CASE WHEN att.status = 'present' THEN 1 END) as presentClasses,
                        COUNT(CASE WHEN att.status = 'absent' THEN 1 END) as absentClasses,
                        COUNT(CASE WHEN att.status = 'late' THEN 1 END) as lateClasses
                    FROM attendance att 
                    GROUP BY att.studentID
                ) attendance_stats ON u.userID = attendance_stats.studentID
                WHERE u.userID = ? AND u.categoryID = 5
                GROUP BY u.userID";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([$studentId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) {
            throw new Exception("Student not found");
        }
        
        // Get enrolled subjects list
        $subjectsSql = "SELECT DISTINCT s.subjectName 
                       FROM student_subjects ss 
                       INNER JOIN subjects s ON ss.subjectID = s.subjectID 
                       WHERE ss.studentID = ? AND ss.status = 'active'";
        $stmt = $dbh->prepare($subjectsSql);
        $stmt->execute([$studentId]);
        $subjects = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $student['subjectsList'] = $subjects;
        
        return json_encode(['success' => true, 'student' => $student]);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getStudentGrades($dbh, $studentId) {
    try {
        $sql = "SELECT 
                sg.*,
                a.assignmentName,
                a.totalPoints,
                s.subjectName,
                CONCAT(u.firstName, ' ', u.surName) as teacherName
                FROM student_grades sg
                INNER JOIN assignments a ON sg.assignmentID = a.assignmentID
                INNER JOIN subjects s ON a.subjectID = s.subjectID
                LEFT JOIN usertable u ON s.teacherID = u.userID
                WHERE sg.studentID = ?
                ORDER BY sg.gradedDate DESC";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([$studentId]);
        $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return json_encode(['success' => true, 'grades' => $grades]);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getStudentAttendance($dbh, $studentId) {
    try {
        $sql = "SELECT 
                att.*,
                s.subjectName,
                c.className
                FROM attendance att
                LEFT JOIN subjects s ON att.classID = s.subjectID
                LEFT JOIN classtable c ON att.classID = c.classID
                WHERE att.studentID = ?
                ORDER BY att.date DESC
                LIMIT 50";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([$studentId]);
        $attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return json_encode(['success' => true, 'attendance' => $attendance]);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function sendParentMessage($dbh, $data) {
    try {
        if (empty($data['student_id']) || empty($data['message'])) {
            throw new Exception("Student ID and message are required");
        }
        
        // For now, just log the message since we don't have a parent system yet
        error_log("Message for student {$data['student_id']}: {$data['message']}");
        
        return json_encode(['success' => true, 'message' => 'Message logged successfully (parent system not implemented yet)']);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function flagForIntervention($dbh, $data) {
    try {
        if (empty($data['student_id'])) {
            throw new Exception("Student ID is required");
        }
        
        // For now, just log the intervention flag
        error_log("Student {$data['student_id']} flagged for intervention: {$data['reason']}");
        
        return json_encode(['success' => true, 'message' => 'Student flagged for intervention successfully']);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// Helper functions
function getPerformanceBadgeClass($level) {
    switch($level) {
        case 'excellent': return 'bg-success';
        case 'good': return 'bg-info';
        case 'satisfactory': return 'bg-warning';
        case 'at_risk': return 'bg-danger';
        default: return 'bg-secondary';
    }
}

function getPerformanceLabel($level) {
    switch($level) {
        case 'excellent': return 'Excellent (90%+)';
        case 'good': return 'Good (80-89%)';
        case 'satisfactory': return 'Satisfactory (70-79%)';
        case 'at_risk': return 'At Risk (<70%)';
        default: return 'No Grades';
    }
}

function getAttendancePercentage($present, $total) {
    return $total > 0 ? round(($present / $total) * 100, 1) : 0;
}

function getAttendanceStatus($percentage) {
    if ($percentage >= 95) return 'excellent';
    elseif ($percentage >= 90) return 'good';
    elseif ($percentage >= 80) return 'warning';
    else return 'critical';
}

// Calculate pagination
$totalPages = ceil($totalStudents / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Students Management - Maryland Public School</title>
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

        /* Student Cards */
        .student-card {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
            transition: all 0.3s;
            border-left: 4px solid #e3e6f0;
        }

        .student-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15);
        }

        .student-card.excellent {
            border-left-color: var(--success-color);
        }

        .student-card.good {
            border-left-color: #17a2b8;
        }

        .student-card.satisfactory {
            border-left-color: var(--warning-color);
        }

        .student-card.at_risk {
            border-left-color: var(--danger-color);
        }

        .student-avatar {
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

        .performance-indicator {
            width: 100%;
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }

        .performance-fill {
            height: 100%;
            transition: width 0.5s ease;
        }

        .performance-excellent { background: var(--success-color); }
        .performance-good { background: #17a2b8; }
        .performance-satisfactory { background: var(--warning-color); }
        .performance-at_risk { background: var(--danger-color); }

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

        .attendance-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 1rem;
        }

        .attendance-excellent { background: #d4edda; color: #155724; }
        .attendance-good { background: #d1ecf1; color: #0c5460; }
        .attendance-warning { background: #fff3cd; color: #856404; }
        .attendance-critical { background: #f8d7da; color: #721c24; }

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
                            <a class="nav-link active" href="students.php">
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

    <!-- Student Profile Modal -->
    <div class="modal fade" id="profileModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user me-2"></i>Student Profile
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="profileContent">
                    <!-- Profile content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Grades Modal -->
    <div class="modal fade" id="gradesModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-chart-line me-2"></i>Student Grades
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="gradesContent">
                    <!-- Grades content will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Modal -->
    <div class="modal fade" id="attendanceModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-calendar-check me-2"></i>Attendance Record
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="attendanceContent">
                    <!-- Attendance content will be loaded here -->
                </div>
            </div>
        </div>
    </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4" style="margin-left: 16.666667%;">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <div>
                        <h2><i class="fas fa-users me-2"></i>Students Management</h2>
                        <p class="text-muted mb-0">Monitor and manage all students in the school</p>
                    </div>
                    <div class="text-end">
                        <button class="btn btn-info me-2" onclick="exportStudentData()">
                            <i class="fas fa-download me-2"></i>Export Data
                        </button>
                        <button class="btn btn-success" onclick="showAddStudentModal()">
                            <i class="fas fa-plus me-2"></i>Add Student
                        </button>
                    </div>
                </div>

                <!-- Student Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card text-center" onclick="filterByStatus('all')">
                            <div class="stat-value" style="color: var(--principal-primary);"><?php echo $studentStats['totalStudents'] ?? 0; ?></div>
                            <div class="stat-label">Total Students</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center" onclick="filterByStatus('enrolled')">
                            <div class="stat-value text-success"><?php echo $studentStats['enrolledStudents'] ?? 0; ?></div>
                            <div class="stat-label">Actively Enrolled</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center" onclick="filterByPerformance('at_risk')">
                            <div class="stat-value text-danger"><?php echo $atRiskCount; ?></div>
                            <div class="stat-label">At Risk Students</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card text-center" onclick="filterByStatus('chronic_absent')">
                            <div class="stat-value text-warning"><?php echo $chronicAbsent; ?></div>
                            <div class="stat-label">Chronic Absenteeism</div>
                        </div>
                    </div>
                </div>

                <!-- Filters and Search -->
                <div class="filter-card">
                    <form method="GET" class="row g-3" id="filterForm">
                        <div class="col-md-3">
                            <label class="form-label">Search Students</label>
                            <input type="text" class="form-control" name="search" placeholder="Name or email..." 
                                   value="<?php echo htmlspecialchars($searchQuery); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Grade Level</label>
                            <select class="form-select" name="grade">
                                <option value="all" <?php echo $gradeFilter === 'all' ? 'selected' : ''; ?>>All Grades</option>
                                <?php foreach($gradeOptions as $grade): ?>
                                    <option value="<?php echo $grade['gradeID']; ?>" 
                                            <?php echo $gradeFilter == $grade['gradeID'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($grade['gradeName']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Class</label>
                            <select class="form-select" name="class">
                                <option value="all" <?php echo $classFilter === 'all' ? 'selected' : ''; ?>>All Classes</option>
                                <?php foreach($classOptions as $class): ?>
                                    <option value="<?php echo $class['classID']; ?>" 
                                            <?php echo $classFilter == $class['classID'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($class['className']); ?>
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
                                <option value="at_risk" <?php echo $performanceFilter === 'at_risk' ? 'selected' : ''; ?>>At Risk</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Sort By</label>
                            <select class="form-select" name="sort">
                                <option value="firstName">First Name</option>
                                <option value="surName">Last Name</option>
                                <option value="currentGPA">Performance</option>
                                <option value="enrolledSubjects">Subjects</option>
                            </select>
                        </div>
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="submit" class="btn btn-filter w-100">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Students List -->
                <div class="row">
                    <div class="col-12">
                        <div class="dashboard-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="m-0 font-weight-bold">
                                    Students Directory (<?php echo count($students); ?> of <?php echo $totalStudents; ?> found)
                                </h6>
                                <div>
                                    Page <?php echo $page; ?> of <?php echo $totalPages; ?>
                                </div>
                            </div>
                            <div class="card-body">
                                <?php if(count($students) > 0): ?>
                                    <?php foreach($students as $student): ?>
                                        <?php 
                                        $initials = strtoupper(substr($student['firstName'], 0, 1) . substr($student['surName'], 0, 1));
                                        $attendanceRate = getAttendancePercentage($student['presentClasses'] ?? 0, $student['totalClasses'] ?? 0);
                                        $attendanceStatus = getAttendanceStatus($attendanceRate);
                                        $performanceLevel = $student['performanceLevel'] ?? 'no_grades';
                                        $hasAcademicData = ($student['totalGrades'] > 0 || $student['totalClasses'] > 0);
                                        ?>
                                        <div class="student-card <?php echo $performanceLevel; ?>" id="student-<?php echo $student['userID']; ?>">
                                            <div class="row align-items-center">
                                                <div class="col-md-5">
                                                    <div class="d-flex align-items-center">
                                                        <div class="student-avatar me-3">
                                                            <?php echo $initials; ?>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-1">
                                                                <?php echo htmlspecialchars($student['firstName'] . ' ' . $student['surName']); ?>
                                                                <span class="badge <?php echo getPerformanceBadgeClass($performanceLevel); ?> ms-2">
                                                                    <?php echo getPerformanceLabel($performanceLevel); ?>
                                                                </span>
                                                                <?php if($hasAcademicData): ?>
                                                                    <i class="fas fa-star text-warning ms-1" title="Has academic data"></i>
                                                                <?php endif; ?>
                                                            </h6>
                                                            <p class="text-muted mb-1 small">
                                                                <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($student['email']); ?> • 
                                                                <i class="fas fa-id-card me-1"></i>ID: <?php echo $student['userID']; ?>
                                                            </p>
                                                            <small class="text-muted">
                                                                <i class="fas fa-graduation-cap me-1"></i><?php echo htmlspecialchars($student['gradeName'] ?? 'No Grade'); ?> • 
                                                                <i class="fas fa-users me-1"></i><?php echo htmlspecialchars($student['className'] ?? 'No Class'); ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-3">
                                                    <div class="mb-2">
                                                        <small class="text-muted">Academic Performance</small>
                                                        <div class="performance-indicator">
                                                            <div class="performance-fill performance-<?php echo $performanceLevel; ?>" 
                                                                 style="width: <?php echo min(100, $student['currentGPA'] ?? 0); ?>%"></div>
                                                        </div>
                                                        <small>
                                                            <?php echo $student['currentGPA'] ? round($student['currentGPA'], 1) . '%' : 'No grades'; ?>
                                                            (<?php echo $student['totalGrades'] ?? 0; ?> assignments)
                                                        </small>
                                                    </div>
                                                    <div>
                                                        <small class="text-muted">Subjects: <?php echo $student['enrolledSubjects'] ?? 0; ?></small>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-2">
                                                    <div class="text-center">
                                                        <div class="attendance-badge attendance-<?php echo $attendanceStatus; ?>">
                                                            <?php echo $attendanceRate; ?>% Attendance
                                                        </div>
                                                        <small class="text-muted d-block mt-1">
                                                            <?php echo $student['presentClasses'] ?? 0; ?>/<?php echo $student['totalClasses'] ?? 0; ?> classes
                                                        </small>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-2">
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" 
                                                                data-bs-toggle="dropdown">
                                                            <i class="fas fa-ellipsis-v"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="viewStudentProfile(<?php echo $student['userID']; ?>)">
                                                                <i class="fas fa-user me-2"></i>View Profile
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="editStudent(<?php echo $student['userID']; ?>)">
                                                                <i class="fas fa-edit me-2"></i>Edit Details
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="viewGrades(<?php echo $student['userID']; ?>)">
                                                                <i class="fas fa-chart-line me-2"></i>View Grades
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="viewAttendance(<?php echo $student['userID']; ?>)">
                                                                <i class="fas fa-calendar-check me-2"></i>Attendance
                                                            </a></li>
                                                            <?php if($hasAcademicData && $performanceLevel === 'at_risk'): ?>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li><a class="dropdown-item text-warning" href="javascript:void(0)" onclick="flagForIntervention(<?php echo $student['userID']; ?>)">
                                                                <i class="fas fa-flag me-2"></i>Flag for Intervention
                                                            </a></li>
                                                            <?php endif; ?>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li><a class="dropdown-item text-danger" href="javascript:void(0)" onclick="deleteStudent(<?php echo $student['userID']; ?>)">
                                                                <i class="fas fa-trash me-2"></i>Delete Student
                                                            </a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    
                                    <!-- Pagination -->
                                    <?php if ($totalPages > 1): ?>
                                    <nav aria-label="Student pagination" class="mt-4">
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
                                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No students found</h5>
                                        <p class="text-muted">Try adjusting your search criteria or filters.</p>
                                        <button class="btn btn-primary" onclick="showAddStudentModal()">
                                            <i class="fas fa-plus me-2"></i>Add First Student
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

    <!-- Add/Edit Student Modal -->
    <div class="modal fade" id="studentModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="studentModalTitle">
                        <i class="fas fa-user-plus me-2"></i>Add New Student
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="studentForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="ajax" value="1">
                        <input type="hidden" name="action" id="formAction" value="add_student">
                        <input type="hidden" name="student_id" id="studentId">
                        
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
                                            <label class="form-label">Phone Number</label>
                                            <input type="tel" class="form-control" name="phone">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Gender</label>
                                            <select class="form-select" name="gender">
                                                <option value="">Select Gender</option>
                                                <option value="1">Male</option>
                                                <option value="2">Female</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">School Year</label>
                                            <input type="text" class="form-control" name="schoolyear" value="<?php echo date('Y'); ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Address</label>
                                    <textarea class="form-control" name="address" rows="2" placeholder="Full home address"></textarea>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Academic Information</h6>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Grade Level</label>
                                            <select class="form-select" name="gradeID">
                                                <option value="">Select Grade</option>
                                                <?php foreach($gradeOptions as $grade): ?>
                                                    <option value="<?php echo $grade['gradeID']; ?>">
                                                        <?php echo htmlspecialchars($grade['gradeName']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Class</label>
                                            <select class="form-select" name="classID">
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
                                
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Note:</strong> Student will be assigned default password: <code>student123</code>
                                    <br>They should change this upon first login.
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="saveStudent()">
                        <span id="saveButtonText">
                            <i class="fas fa-save me-2"></i>Add Student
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
            const toast = document.createElement('div');
            toast.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 350px; max-width: 500px;';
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

        // Filter functions
        function filterByStatus(status) {
            window.location.href = 'students.php?status=' + status;
        }
        
        function filterByPerformance(performance) {
            window.location.href = 'students.php?performance=' + performance;
        }

        // Show Add Student Modal
        function showAddStudentModal() {
            document.getElementById('studentModalTitle').innerHTML = '<i class="fas fa-user-plus me-2"></i>Add New Student';
            document.getElementById('formAction').value = 'add_student';
            document.getElementById('studentId').value = '';
            document.getElementById('studentForm').reset();
            document.querySelector('#saveButtonText').innerHTML = '<i class="fas fa-save me-2"></i>Add Student';
            
            const modal = new bootstrap.Modal(document.getElementById('studentModal'));
            modal.show();
        }

        // Save Student
        function saveStudent() {
            const form = document.getElementById('studentForm');
            const formData = new FormData(form);
            
            // Show loading state
            document.getElementById('saveButtonText').style.display = 'none';
            document.getElementById('saveButtonLoading').style.display = 'inline';
            
            const saveButton = document.querySelector('#studentModal .btn-primary');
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
                    bootstrap.Modal.getInstance(document.getElementById('studentModal')).hide();
                    
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    showToast(result.message || 'Failed to save student', 'danger');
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

        function exportStudentData() {
            showToast('Export functionality will be implemented next!', 'info');
        }

        // Enhanced Edit Student function
        function editStudent(studentId) {
            console.log('Edit student clicked for ID:', studentId);
            showToast('Loading student details...', 'info');
            
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_student_details');
            params.append('student_id', studentId);
            params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            console.log('Sending request with params:', params.toString());
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: params
            })
            .then(response => {
                console.log('Response received:', response);
                return response.json();
            })
            .then(result => {
                console.log('Result:', result);
                if (result.success) {
                    const student = result.student;
                    
                    // Update modal title and form action
                    document.getElementById('studentModalTitle').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Student Details';
                    document.getElementById('formAction').value = 'edit_student';
                    document.getElementById('studentId').value = studentId;
                    document.querySelector('#saveButtonText').innerHTML = '<i class="fas fa-save me-2"></i>Update Student';
                    
                    // Fill form fields with current data
                    document.querySelector('input[name="firstName"]').value = student.firstName || '';
                    document.querySelector('input[name="surName"]').value = student.surName || '';
                    document.querySelector('input[name="email"]').value = student.email || '';
                    document.querySelector('input[name="phone"]').value = student.phone || '';
                    document.querySelector('select[name="gender"]').value = student.gender || '';
                    document.querySelector('textarea[name="address"]').value = student.address || '';
                    document.querySelector('select[name="gradeID"]').value = student.gradeID || '';
                    document.querySelector('select[name="classID"]').value = student.classID || '';
                    document.querySelector('input[name="schoolyear"]').value = student.schoolyear || '';
                    
                    // Show the modal
                    const modal = new bootstrap.Modal(document.getElementById('studentModal'));
                    modal.show();
                } else {
                    showToast(result.message || 'Failed to load student details', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while loading student details', 'danger');
            });
        }

        // Enhanced View Student Profile function
        function viewStudentProfile(studentId) {
            console.log('View profile clicked for ID:', studentId);
            showToast('Loading student profile...', 'info');
            
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_student_details');
            params.append('student_id', studentId);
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
                console.log('Profile result:', result);
                if (result.success) {
                    const student = result.student;
                    const attendanceRate = student.totalClasses > 0 ? ((student.presentClasses / student.totalClasses) * 100).toFixed(1) : 0;
                    
                    // Determine performance level and color
                    let performanceColor = '#6c757d'; // default gray
                    let performanceText = 'No Data';
                    if (student.currentGPA >= 90) {
                        performanceColor = '#28a745';
                        performanceText = 'Excellent';
                    } else if (student.currentGPA >= 80) {
                        performanceColor = '#17a2b8';
                        performanceText = 'Good';
                    } else if (student.currentGPA >= 70) {
                        performanceColor = '#ffc107';
                        performanceText = 'Satisfactory';
                    } else if (student.currentGPA > 0) {
                        performanceColor = '#dc3545';
                        performanceText = 'At Risk';
                    }
                    
                    const profileHtml = `
                        <div class="row">
                            <div class="col-md-4 text-center">
                                <div class="student-avatar mx-auto mb-3" style="width: 120px; height: 120px; font-size: 3rem; background: linear-gradient(135deg, var(--principal-primary), var(--principal-secondary));">
                                    ${student.firstName.charAt(0) + student.surName.charAt(0)}
                                </div>
                                <h4 class="mb-2">${student.firstName} ${student.surName}</h4>
                                <p class="text-muted mb-2">${student.email}</p>
                                <span class="badge bg-primary fs-6">Student ID: ${student.userID}</span>
                                <div class="mt-3">
                                    <span class="badge" style="background-color: ${performanceColor}; font-size: 0.9rem;">${performanceText}</span>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="mb-4">
                                    <h6 class="text-primary border-bottom pb-2">📋 Personal Information</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <table class="table table-borderless table-sm">
                                                <tr><td><strong><i class="fas fa-phone me-2"></i>Phone:</strong></td><td>${student.phone || 'Not provided'}</td></tr>
                                                <tr><td><strong><i class="fas fa-venus-mars me-2"></i>Gender:</strong></td><td>${student.gender == '1' ? 'Male' : student.gender == '2' ? 'Female' : 'Not specified'}</td></tr>
                                                <tr><td><strong><i class="fas fa-birthday-cake me-2"></i>Date of Birth:</strong></td><td>${student.dateOfBirth || 'Not provided'}</td></tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <table class="table table-borderless table-sm">
                                                <tr><td><strong><i class="fas fa-home me-2"></i>Address:</strong></td><td>${student.address || 'Not provided'}</td></tr>
                                                <tr><td><strong><i class="fas fa-calendar me-2"></i>School Year:</strong></td><td>${student.schoolyear || 'N/A'}</td></tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <h6 class="text-primary border-bottom pb-2">📊 Academic Overview</h6>
                                    <div class="row text-center mb-3">
                                        <div class="col-md-3">
                                            <div class="metric-box" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1.2rem; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
                                                <div class="metric-value" style="font-size: 1.8rem; font-weight: bold;">${student.currentGPA ? Math.round(student.currentGPA * 10) / 10 + '%' : 'No data'}</div>
                                                <div class="metric-label" style="font-size: 0.8rem; opacity: 0.9;">Current GPA</div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="metric-box" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; padding: 1.2rem; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
                                                <div class="metric-value" style="font-size: 1.8rem; font-weight: bold;">${student.enrolledSubjects || 0}</div>
                                                <div class="metric-label" style="font-size: 0.8rem; opacity: 0.9;">Subjects</div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="metric-box" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; padding: 1.2rem; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
                                                <div class="metric-value" style="font-size: 1.8rem; font-weight: bold;">${student.totalGrades || 0}</div>
                                                <div class="metric-label" style="font-size: 0.8rem; opacity: 0.9;">Assignments</div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="metric-box" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; padding: 1.2rem; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
                                                <div class="metric-value" style="font-size: 1.8rem; font-weight: bold;">${attendanceRate}%</div>
                                                <div class="metric-label" style="font-size: 0.8rem; opacity: 0.9;">Attendance</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <h6 class="text-primary border-bottom pb-2">🎓 Academic Details</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <table class="table table-borderless table-sm">
                                                <tr><td><strong><i class="fas fa-layer-group me-2"></i>Grade Level:</strong></td><td>${student.gradeName || 'Not assigned'}</td></tr>
                                                <tr><td><strong><i class="fas fa-users me-2"></i>Class:</strong></td><td>${student.className || 'Not assigned'}</td></tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <table class="table table-borderless table-sm">
                                                <tr><td><strong><i class="fas fa-book me-2"></i>Enrolled Subjects:</strong></td><td>${student.subjectsList ? student.subjectsList.join(', ') : 'None assigned'}</td></tr>
                                                <tr><td><strong><i class="fas fa-chart-line me-2"></i>Academic Status:</strong></td><td><span class="badge" style="background-color: ${performanceColor};">${performanceText}</span></td></tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                
                                ${student.totalClasses > 0 ? `
                                <div class="mb-3">
                                    <h6 class="text-primary border-bottom pb-2">📅 Attendance Summary</h6>
                                    <div class="row text-center">
                                        <div class="col-3">
                                            <div class="text-success">
                                                <i class="fas fa-check-circle fa-2x"></i>
                                                <div class="fw-bold">${student.presentClasses || 0}</div>
                                                <small>Present</small>
                                            </div>
                                        </div>
                                        <div class="col-3">
                                            <div class="text-danger">
                                                <i class="fas fa-times-circle fa-2x"></i>
                                                <div class="fw-bold">${student.absentClasses || 0}</div>
                                                <small>Absent</small>
                                            </div>
                                        </div>
                                        <div class="col-3">
                                            <div class="text-warning">
                                                <i class="fas fa-clock fa-2x"></i>
                                                <div class="fw-bold">${student.lateClasses || 0}</div>
                                                <small>Late</small>
                                            </div>
                                        </div>
                                        <div class="col-3">
                                            <div class="text-info">
                                                <i class="fas fa-calendar-alt fa-2x"></i>
                                                <div class="fw-bold">${student.totalClasses || 0}</div>
                                                <small>Total</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                ` : ''}
                            </div>
                        </div>
                    `;
                    
                    document.getElementById('profileContent').innerHTML = profileHtml;
                    const modal = new bootstrap.Modal(document.getElementById('profileModal'));
                    modal.show();
                } else {
                    showToast(result.message || 'Failed to load student profile', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while loading the profile', 'danger');
            });
        }

        // Enhanced View Grades function
        function viewGrades(studentId) {
            showToast('Loading student grades...', 'info');
            
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_student_grades');
            params.append('student_id', studentId);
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
                    const grades = result.grades;
                    
                    let gradesHtml = '';
                    
                    if (grades.length > 0) {
                        // Calculate summary statistics
                        const totalGrades = grades.length;
                        const averageGrade = grades.reduce((sum, grade) => sum + parseFloat(grade.percentage), 0) / totalGrades;
                        const highestGrade = Math.max(...grades.map(grade => parseFloat(grade.percentage)));
                        const lowestGrade = Math.min(...grades.map(grade => parseFloat(grade.percentage)));
                        
                        // Group grades by subject
                        const gradesBySubject = {};
                        grades.forEach(grade => {
                            if (!gradesBySubject[grade.subjectName]) {
                                gradesBySubject[grade.subjectName] = [];
                            }
                            gradesBySubject[grade.subjectName].push(grade);
                        });
                        
                        gradesHtml = `
                            <div class="mb-4">
                                <h6 class="text-primary border-bottom pb-2">📊 Grade Summary</h6>
                                <div class="row text-center">
                                    <div class="col-md-3">
                                        <div class="metric-box" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem; border-radius: 8px;">
                                            <div style="font-size: 1.5rem; font-weight: bold;">${averageGrade.toFixed(1)}%</div>
                                            <div style="font-size: 0.8rem; opacity: 0.9;">Average</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="metric-box" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; padding: 1rem; border-radius: 8px;">
                                            <div style="font-size: 1.5rem; font-weight: bold;">${totalGrades}</div>
                                            <div style="font-size: 0.8rem; opacity: 0.9;">Total Assignments</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="metric-box" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; padding: 1rem; border-radius: 8px;">
                                            <div style="font-size: 1.5rem; font-weight: bold;">${highestGrade}%</div>
                                            <div style="font-size: 0.8rem; opacity: 0.9;">Highest</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="metric-box" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; padding: 1rem; border-radius: 8px;">
                                            <div style="font-size: 1.5rem; font-weight: bold;">${lowestGrade}%</div>
                                            <div style="font-size: 0.8rem; opacity: 0.9;">Lowest</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <h6 class="text-primary border-bottom pb-2">📚 Grades by Subject</h6>
                                <div class="accordion" id="gradesAccordion">
                        `;
                        
                        Object.keys(gradesBySubject).forEach((subject, index) => {
                            const subjectGrades = gradesBySubject[subject];
                            const subjectAverage = subjectGrades.reduce((sum, grade) => sum + parseFloat(grade.percentage), 0) / subjectGrades.length;
                            
                            gradesHtml += `
                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="heading${index}">
                                        <button class="accordion-button ${index === 0 ? '' : 'collapsed'}" type="button" data-bs-toggle="collapse" data-bs-target="#collapse${index}">
                                            <div class="d-flex justify-content-between w-100 me-3">
                                                <span><strong>${subject}</strong></span>
                                                <span class="badge bg-primary">${subjectAverage.toFixed(1)}% Average</span>
                                            </div>
                                        </button>
                                    </h2>
                                    <div id="collapse${index}" class="accordion-collapse collapse ${index === 0 ? 'show' : ''}" data-bs-parent="#gradesAccordion">
                                        <div class="accordion-body">
                                            <div class="table-responsive">
                                                <table class="table table-sm">
                                                    <thead>
                                                        <tr>
                                                            <th>Assignment</th>
                                                            <th>Score</th>
                                                            <th>Percentage</th>
                                                            <th>Letter Grade</th>
                                                            <th>Date</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                            `;
                            
                            subjectGrades.forEach(grade => {
                                const gradeColor = grade.percentage >= 90 ? 'success' : 
                                                 grade.percentage >= 80 ? 'info' : 
                                                 grade.percentage >= 70 ? 'warning' : 'danger';
                                
                                gradesHtml += `
                                    <tr>
                                        <td>${grade.assignmentName}</td>
                                        <td>${grade.pointsEarned}/${grade.totalPoints}</td>
                                        <td><span class="badge bg-${gradeColor}">${grade.percentage}%</span></td>
                                        <td><span class="badge bg-secondary">${grade.letterGrade}</span></td>
                                        <td>${grade.gradedDate}</td>
                                    </tr>
                                `;
                            });
                            
                            gradesHtml += `
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;
                        });
                        
                        gradesHtml += '</div></div>';
                        
                    } else {
                        gradesHtml = `
                            <div class="text-center py-5">
                                <i class="fas fa-chart-line fa-4x text-muted mb-3"></i>
                                <h5 class="text-muted">No Grades Available</h5>
                                <p class="text-muted">This student has not been graded on any assignments yet.</p>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Grades will appear here once assignments are graded by teachers.
                                </div>
                            </div>
                        `;
                    }
                    
                    document.getElementById('gradesContent').innerHTML = gradesHtml;
                    const modal = new bootstrap.Modal(document.getElementById('gradesModal'));
                    modal.show();
                } else {
                    showToast(result.message || 'Failed to load grades', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while loading grades', 'danger');
            });
        }

        // Enhanced View Attendance function
        function viewAttendance(studentId) {
            showToast('Loading attendance records...', 'info');
            
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_student_attendance');
            params.append('student_id', studentId);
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
                    const attendance = result.attendance;
                    
                    let attendanceHtml = '';
                    
                    if (attendance.length > 0) {
                        // Calculate attendance statistics
                        const totalRecords = attendance.length;
                        const presentCount = attendance.filter(record => record.status === 'present').length;
                        const absentCount = attendance.filter(record => record.status === 'absent').length;
                        const lateCount = attendance.filter(record => record.status === 'late').length;
                        const attendanceRate = ((presentCount / totalRecords) * 100).toFixed(1);
                        
                        // Group by month for better organization
                        const attendanceByMonth = {};
                        attendance.forEach(record => {
                            const month = new Date(record.date).toLocaleDateString('en-US', { year: 'numeric', month: 'long' });
                            if (!attendanceByMonth[month]) {
                                attendanceByMonth[month] = [];
                            }
                            attendanceByMonth[month].push(record);
                        });
                        
                        attendanceHtml = `
                            <div class="mb-4">
                                <h6 class="text-primary border-bottom pb-2">📊 Attendance Summary</h6>
                                <div class="row text-center">
                                    <div class="col-md-3">
                                        <div class="metric-box" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 1rem; border-radius: 8px;">
                                            <div style="font-size: 1.5rem; font-weight: bold;">${presentCount}</div>
                                            <div style="font-size: 0.8rem; opacity: 0.9;">Present</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="metric-box" style="background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%); color: white; padding: 1rem; border-radius: 8px;">
                                            <div style="font-size: 1.5rem; font-weight: bold;">${absentCount}</div>
                                            <div style="font-size: 0.8rem; opacity: 0.9;">Absent</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="metric-box" style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); color: white; padding: 1rem; border-radius: 8px;">
                                            <div style="font-size: 1.5rem; font-weight: bold;">${lateCount}</div>
                                            <div style="font-size: 0.8rem; opacity: 0.9;">Late</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="metric-box" style="background: linear-gradient(135deg, #6f42c1 0%, #6610f2 100%); color: white; padding: 1rem; border-radius: 8px;">
                                            <div style="font-size: 1.5rem; font-weight: bold;">${attendanceRate}%</div>
                                            <div style="font-size: 0.8rem; opacity: 0.9;">Attendance Rate</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <h6 class="text-primary border-bottom pb-2">📅 Attendance Records</h6>
                                <div class="accordion" id="attendanceAccordion">
                        `;
                        
                        Object.keys(attendanceByMonth).reverse().forEach((month, index) => {
                            const monthRecords = attendanceByMonth[month];
                            const monthPresent = monthRecords.filter(r => r.status === 'present').length;
                            const monthRate = ((monthPresent / monthRecords.length) * 100).toFixed(1);
                            
                            attendanceHtml += `
                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="attendanceHeading${index}">
                                        <button class="accordion-button ${index === 0 ? '' : 'collapsed'}" type="button" data-bs-toggle="collapse" data-bs-target="#attendanceCollapse${index}">
                                            <div class="d-flex justify-content-between w-100 me-3">
                                                <span><strong>${month}</strong></span>
                                                <span class="badge bg-info">${monthRate}% (${monthRecords.length} records)</span>
                                            </div>
                                        </button>
                                    </h2>
                                    <div id="attendanceCollapse${index}" class="accordion-collapse collapse ${index === 0 ? 'show' : ''}" data-bs-parent="#attendanceAccordion">
                                        <div class="accordion-body">
                                            <div class="table-responsive">
                                                <table class="table table-sm table-striped">
                                                    <thead>
                                                        <tr>
                                                            <th>Date</th>
                                                            <th>Period</th>
                                                            <th>Status</th>
                                                            <th>Notes</th>
                                                            <th>Marked At</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                            `;
                            
                            monthRecords.reverse().forEach(record => {
                                const statusColor = record.status === 'present' ? 'success' : 
                                                  record.status === 'late' ? 'warning' : 'danger';
                                const statusIcon = record.status === 'present' ? 'check-circle' : 
                                                 record.status === 'late' ? 'clock' : 'times-circle';
                                
                                attendanceHtml += `
                                    <tr>
                                        <td>${new Date(record.date).toLocaleDateString()}</td>
                                        <td>${record.period || 'N/A'}</td>
                                        <td>
                                            <span class="badge bg-${statusColor}">
                                                <i class="fas fa-${statusIcon} me-1"></i>${record.status.charAt(0).toUpperCase() + record.status.slice(1)}
                                            </span>
                                        </td>
                                        <td>${record.notes || '-'}</td>
                                        <td>${record.marked_at ? new Date(record.marked_at).toLocaleString() : '-'}</td>
                                    </tr>
                                `;
                            });
                            
                            attendanceHtml += `
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;
                        });
                        
                        attendanceHtml += '</div></div>';
                        
                    } else {
                        attendanceHtml = `
                            <div class="text-center py-5">
                                <i class="fas fa-calendar-check fa-4x text-muted mb-3"></i>
                                <h5 class="text-muted">No Attendance Records</h5>
                                <p class="text-muted">No attendance data has been recorded for this student yet.</p>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Attendance records will appear here once teachers start marking attendance.
                                </div>
                            </div>
                        `;
                    }
                    
                    document.getElementById('attendanceContent').innerHTML = attendanceHtml;
                    const modal = new bootstrap.Modal(document.getElementById('attendanceModal'));
                    modal.show();
                } else {
                    showToast(result.message || 'Failed to load attendance', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while loading attendance', 'danger');
            });
        }

        function flagForIntervention(studentId) {
            if (confirm('Flag this student for academic intervention?')) {
                showToast('Student flagged for intervention!', 'warning');
            }
        }

        function deleteStudent(studentId) {
            if (confirm('Are you sure you want to delete this student?')) {
                showToast('Delete functionality will be implemented next!', 'info');
            }
        }

        // Auto-submit filter form on change
        document.getElementById('filterForm').addEventListener('change', function() {
            this.submit();
        });
    </script>
</body>
</html>