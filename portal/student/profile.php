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

// Debug: Test basic connection and data retrieval - Commented out for production
/*
try {
    echo "<div style='background: #f0f0f0; padding: 10px; margin: 10px; border: 1px solid #ccc;'>";
    echo "<h4>DEBUG OUTPUT - Student ID: $studentID</h4>";
    
    // Test 1: Basic user data
    $sql = "SELECT * FROM usertable WHERE userID = :studentID";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $testUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<h5>1. User Data from usertable:</h5>";
    if ($testUser) {
        echo "<pre>" . print_r($testUser, true) . "</pre>";
    } else {
        echo "<p style='color: red;'>❌ No user found with ID $studentID in usertable</p>";
    }
    
    // Test 2: Student details
    $sql2 = "SELECT * FROM student WHERE studentID = :studentID";
    $stmt2 = $dbh->prepare($sql2);
    $stmt2->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt2->execute();
    $testStudent = $stmt2->fetch(PDO::FETCH_ASSOC);
    
    echo "<h5>2. Student Data from student table:</h5>";
    if ($testStudent) {
        echo "<pre>" . print_r($testStudent, true) . "</pre>";
    } else {
        echo "<p style='color: red;'>❌ No student found with ID $studentID in student table</p>";
    }
    
    // Test 3: Enrollment data
    $sql3 = "SELECT * FROM student_subjects WHERE studentID = :studentID";
    $stmt3 = $dbh->prepare($sql3);
    $stmt3->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt3->execute();
    $testEnrollment = $stmt3->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h5>3. Enrollment Data from student_subjects:</h5>";
    if (count($testEnrollment) > 0) {
        echo "<pre>" . print_r($testEnrollment, true) . "</pre>";
    } else {
        echo "<p style='color: red;'>❌ No enrollment records found for student ID $studentID</p>";
    }
    
    // Test 4: Grades data
    $sql4 = "SELECT * FROM student_grades WHERE studentID = :studentID LIMIT 5";
    $stmt4 = $dbh->prepare($sql4);
    $stmt4->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt4->execute();
    $testGrades = $stmt4->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h5>4. Grades Data from student_grades:</h5>";
    if (count($testGrades) > 0) {
        echo "<pre>" . print_r($testGrades, true) . "</pre>";
    } else {
        echo "<p style='color: red;'>❌ No grades found for student ID $studentID</p>";
    }
    
    // Test 5: Attendance data
    $sql5 = "SELECT * FROM attendance WHERE studentID = :studentID LIMIT 5";
    $stmt5 = $dbh->prepare($sql5);
    $stmt5->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt5->execute();
    $testAttendance = $stmt5->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h5>5. Attendance Data from attendance table:</h5>";
    if (count($testAttendance) > 0) {
        echo "<pre>" . print_r($testAttendance, true) . "</pre>";
    } else {
        echo "<p style='color: red;'>❌ No attendance records found for student ID $studentID</p>";
    }
    
    echo "</div>";
    
} catch(PDOException $e) {
    echo "<div style='background: #ffe6e6; padding: 10px; margin: 10px; border: 1px solid #ff9999;'>";
    echo "<h4 style='color: red;'>DEBUG ERROR:</h4>";
    echo "<p style='color: red;'>" . $e->getMessage() . "</p>";
    echo "</div>";
}
*/

// Initialize variables
$studentInfo = [];
$studentDetails = [];
$academicSummary = [];
$parentInfo = [];
$updateMessage = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    try {
        $sql = "UPDATE usertable SET 
                firstName = :firstName,
                surName = :surName,
                email = :email,
                phone = :phone
                WHERE userID = :userID";
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':firstName', $_POST['firstName']);
        $stmt->bindParam(':surName', $_POST['surName']);
        $stmt->bindParam(':email', $_POST['email']);
        $stmt->bindParam(':phone', $_POST['phone']);
        $stmt->bindParam(':userID', $studentID, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $updateMessage = 'success';
            $_SESSION['firstName'] = $_POST['firstName'];
            $_SESSION['surName'] = $_POST['surName'];
        } else {
            $updateMessage = 'error';
        }
    } catch(PDOException $e) {
        $updateMessage = 'error';
        error_log("Profile Update Error: " . $e->getMessage());
    }
}

try {
    // Get student's basic information - Simplified without problematic JOINs
    $sql = "SELECT * FROM usertable WHERE userID = :studentID";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $studentInfo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get student's detailed information from student table - Simplified without problematic JOINs
    $sql = "SELECT * FROM student WHERE studentID = :studentID";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $studentDetails = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get academic summary - Simplified query to avoid complex JOINs
    $sql = "SELECT 
            (SELECT COUNT(DISTINCT subjectID) FROM student_subjects WHERE studentID = :studentID AND status = 'active') as totalCourses,
            (SELECT AVG(percentage) FROM student_grades WHERE studentID = :studentID) as overallGPA,
            (SELECT COUNT(*) FROM student_grades WHERE studentID = :studentID) as totalAssignments,
            (SELECT COUNT(*) FROM attendance WHERE studentID = :studentID) as totalClasses,
            (SELECT COUNT(*) FROM attendance WHERE studentID = :studentID AND status = 'present') as presentClasses,
            (SELECT academicYear FROM student_subjects WHERE studentID = :studentID AND status = 'active' LIMIT 1) as academicYear,
            (SELECT semester FROM student_subjects WHERE studentID = :studentID AND status = 'active' LIMIT 1) as semester";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $academicSummary = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get parent/guardian information - Simplified query without JOINs
    $sql = "SELECT 
            sp.parentID,
            sp.studentID
            FROM studentparenttable sp
            WHERE sp.studentID = :studentID";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $parentInfo = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get recent grades for profile summary - Simplified query without JOINs
    $sql = "SELECT * FROM student_grades 
            WHERE studentID = :studentID
            ORDER BY gradedDate DESC
            LIMIT 5";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $recentGrades = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    echo "<div style='background: #ffe6e6; padding: 10px; margin: 10px; border: 1px solid #ff9999;'>";
    echo "<h4 style='color: red;'>MAIN QUERY ERROR:</h4>";
    echo "<p style='color: red;'>" . $e->getMessage() . "</p>";
    echo "</div>";
    error_log("Student Profile DB Error: " . $e->getMessage());
    $studentInfo = [];
    $studentDetails = [];
    $academicSummary = [];
    $parentInfo = [];
    $recentGrades = [];
}

// Debug: Show what the main queries returned - Commented out for production
/*
echo "<div style='background: #e6f3ff; padding: 10px; margin: 10px; border: 1px solid #99ccff;'>";
echo "<h4>MAIN QUERY RESULTS:</h4>";

echo "<h5>Student Info:</h5>";
echo "<pre>" . print_r($studentInfo, true) . "</pre>";

echo "<h5>Student Details:</h5>";
echo "<pre>" . print_r($studentDetails, true) . "</pre>";

echo "<h5>Academic Summary:</h5>";
echo "<pre>" . print_r($academicSummary, true) . "</pre>";

echo "<h5>Parent Info:</h5>";
echo "<pre>" . print_r($parentInfo, true) . "</pre>";

echo "<h5>Recent Grades:</h5>";
echo "<pre>" . print_r($recentGrades, true) . "</pre>";

echo "</div>";
*/

// Test individual queries to see which ones are failing - Commented out for production
/*
echo "<div style='background: #fff3cd; padding: 10px; margin: 10px; border: 1px solid #ffc107;'>";
echo "<h4>INDIVIDUAL QUERY TESTING:</h4>";

// Test 1: Basic user info with category
try {
    $sql = "SELECT u.*, c.categoryName FROM usertable u LEFT JOIN categorytable c ON u.categoryID = c.categoryID WHERE u.userID = 25";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $test = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Test 1 - User + Category:</strong> " . ($test ? "✅ SUCCESS" : "❌ FAILED") . "</p>";
    if ($test) {
        echo "<small>Category: " . ($test['categoryName'] ?? 'NULL') . "</small><br>";
    }
} catch(Exception $e) {
    echo "<p><strong>Test 1 - User + Category:</strong> ❌ ERROR: " . $e->getMessage() . "</p>";
}

// Test 2: Student details with grade and class
try {
    $sql = "SELECT s.*, g.gradeName, c.className FROM student s LEFT JOIN gradetable g ON s.gradeID = g.gradeID LEFT JOIN classtable c ON s.classID = c.classID WHERE s.studentID = :studentID";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $test = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Test 2 - Student + Grade + Class:</strong> " . ($test ? "✅ SUCCESS" : "❌ FAILED") . "</p>";
    if ($test) {
        echo "<small>Grade: " . ($test['gradeName'] ?? 'NULL') . ", Class: " . ($test['className'] ?? 'NULL') . "</small><br>";
    }
} catch(Exception $e) {
    echo "<p><strong>Test 2 - Student + Grade + Class:</strong> ❌ ERROR: " . $e->getMessage() . "</p>";
}

// Test 3: Parent info
try {
    $sql = "SELECT sp.parentID, CONCAT(u.firstName, ' ', u.surName) as parentName FROM studentparenttable sp INNER JOIN usertable u ON sp.parentID = u.userID WHERE sp.studentID = :studentID";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $test = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<p><strong>Test 3 - Parent Info:</strong> " . (count($test) > 0 ? "✅ SUCCESS (" . count($test) . " parents)" : "❌ FAILED") . "</p>";
} catch(Exception $e) {
    echo "<p><strong>Test 3 - Parent Info:</strong> ❌ ERROR: " . $e->getMessage() . "</p>";
}

// Test 4: Recent grades with assignment and subject names
try {
    $sql = "SELECT sg.*, a.assignmentName, s.subjectName FROM student_grades sg LEFT JOIN assignments a ON sg.assignmentID = a.assignmentID LEFT JOIN subjects s ON a.subjectID = s.subjectID WHERE sg.studentID = :studentID ORDER BY sg.gradedDate DESC LIMIT 1";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $test = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Test 4 - Recent Grades + Assignment + Subject:</strong> " . ($test ? "✅ SUCCESS" : "❌ FAILED") . "</p>";
    if ($test) {
        echo "<small>Assignment: " . ($test['assignmentName'] ?? 'NULL') . ", Subject: " . ($test['subjectName'] ?? 'NULL') . "</small><br>";
    }
} catch(Exception $e) {
    echo "<p><strong>Test 4 - Recent Grades + Assignment + Subject:</strong> ❌ ERROR: " . $e->getMessage() . "</p>";
}

echo "</div>";
*/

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

function getInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $word) {
        $initials .= strtoupper(substr($word, 0, 1));
    }
    return substr($initials, 0, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>My Profile - Baltimore School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/modern-dashboard.css" rel="stylesheet">
    <link href="assets/css/modern-pages.css" rel="stylesheet">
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

        /* Profile Header */
        .profile-header {
            background: linear-gradient(135deg, var(--student-primary) 0%, var(--student-secondary) 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .profile-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            background: rgba(255,255,255,0.2);
            border: 4px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 1rem;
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

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: var(--student-primary);
        }

        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e3e6f0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #5a5c69;
        }

        .info-value {
            color: #3a3b45;
        }

        .edit-btn {
            background: var(--student-primary);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 0.5rem 1.5rem;
            transition: all 0.3s;
        }

        .edit-btn:hover {
            background: #2c9faf;
            color: white;
            transform: translateY(-2px);
        }

        .parent-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }

        .parent-avatar {
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .form-floating {
            margin-bottom: 1rem;
        }

        .recent-activity {
            max-height: 300px;
            overflow-y: auto;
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
            font-size: 0.9rem;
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
                            <a class="nav-link" href="courses.php">
                                <i class="fas fa-book"></i> My Courses
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="profile.php">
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
                <!-- Success/Error Messages -->
                <?php if($updateMessage === 'success'): ?>
                <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    Profile updated successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php elseif($updateMessage === 'error'): ?>
                <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Error updating profile. Please try again.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Profile Header -->
                <div class="profile-header-banner fade-in-up">
                    <div class="profile-content-wrapper">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <div class="d-flex align-items-center">
                                    <div class="profile-avatar-large">
                                        <?php echo getInitials($studentName); ?>
                                    </div>
                                    <div class="ms-4">
                                        <h2 class="mb-1">👤 <?php echo htmlspecialchars($studentName); ?></h2>
                                        <p class="mb-1">Student ID: <?php echo $studentID; ?></p>
                                        <p class="mb-0">Student • Grade 10</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-end">
                                <button class="edit-btn-modern" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                                    <i class="fas fa-edit me-2"></i>Edit Profile
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Academic Summary Stats -->
                <div class="profile-stats-grid fade-in-up delay-1">
                    <div class="profile-stat-card">
                        <div class="stat-value"><?php echo isset($academicSummary['overallGPA']) && $academicSummary['overallGPA'] ? round($academicSummary['overallGPA'], 1) : '0.0'; ?>%</div>
                        <div class="stat-label">Overall GPA</div>
                    </div>
                    <div class="profile-stat-card">
                        <div class="stat-value"><?php echo getAttendancePercentage($academicSummary['presentClasses'] ?? 0, $academicSummary['totalClasses'] ?? 0); ?>%</div>
                        <div class="stat-label">Attendance Rate</div>
                    </div>
                    <div class="profile-stat-card">
                        <div class="stat-value"><?php echo $academicSummary['totalCourses'] ?? 0; ?></div>
                        <div class="stat-label">Enrolled Courses</div>
                    </div>
                    <div class="profile-stat-card">
                        <div class="stat-value"><?php echo $academicSummary['totalAssignments'] ?? 0; ?></div>
                        <div class="stat-label">Total Assignments</div>
                    </div>
                </div>

                <div class="row">
                    <!-- Personal Information -->
                    <div class="col-md-6 fade-in-up delay-2">
                        <div class="info-section-enhanced">
                            <h3 class="section-title-enhanced">
                                <i class="fas fa-user"></i> Personal Information
                            </h3>
                            <?php if($studentInfo && count($studentInfo) > 0): ?>
                                <div class="info-grid-two-col">
                                    <div class="info-item">
                                        <div class="info-label">Full Name</div>
                                        <div class="info-value"><?php echo htmlspecialchars(($studentInfo['firstName'] ?? '') . ' ' . ($studentInfo['middleName'] ?? '') . ' ' . ($studentInfo['surName'] ?? '')); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Student ID</div>
                                        <div class="info-value"><?php echo $studentID; ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Email</div>
                                        <div class="info-value"><?php echo htmlspecialchars($studentInfo['email'] ?? 'Not provided'); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Phone</div>
                                        <div class="info-value"><?php echo htmlspecialchars($studentInfo['phone'] ?: 'Not provided'); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Gender</div>
                                        <div class="info-value"><?php echo ($studentInfo['gender'] == 1) ? 'Male' : (($studentInfo['gender'] == 2) ? 'Female' : 'Not specified'); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">User Type</div>
                                        <div class="info-value">Student</div>
                                    </div>
                                    <?php if($studentDetails && count($studentDetails) > 0): ?>
                                    <div class="info-item">
                                        <div class="info-label">Address</div>
                                        <div class="info-value"><?php echo htmlspecialchars($studentDetails['address'] ?: 'Not provided'); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">School Year</div>
                                        <div class="info-value"><?php echo htmlspecialchars($studentDetails['schoolyear'] ?? 'N/A'); ?></div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No personal information available.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Academic Information -->
                    <div class="col-md-6 fade-in-up delay-2">
                        <div class="info-section-enhanced">
                            <h3 class="section-title-enhanced">
                                <i class="fas fa-graduation-cap"></i> Academic Information
                            </h3>
                            <?php if($academicSummary): ?>
                                <div class="info-grid-two-col">
                                    <div class="info-item">
                                        <div class="info-label">Academic Year</div>
                                        <div class="info-value"><?php echo htmlspecialchars($academicSummary['academicYear'] ?? 'N/A'); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Current Semester</div>
                                        <div class="info-value"><?php echo htmlspecialchars($academicSummary['semester'] ?? 'N/A'); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Enrolled Courses</div>
                                        <div class="info-value"><?php echo $academicSummary['totalCourses'] ?? 0; ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Current GPA</div>
                                        <div class="info-value">
                                            <?php
                                            $gpa = isset($academicSummary['overallGPA']) && $academicSummary['overallGPA'] ? round($academicSummary['overallGPA'], 1) : 0;
                                            $gradeClass = $gpa >= 90 ? 'grade-a' : ($gpa >= 80 ? 'grade-b' : ($gpa >= 70 ? 'grade-c' : 'grade-d'));
                                            ?>
                                            <span class="grade-badge <?php echo $gradeClass; ?>">
                                                <?php echo $gpa; ?>%
                                            </span>
                                        </div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Total Classes Attended</div>
                                        <div class="info-value"><?php echo ($academicSummary['presentClasses'] ?? 0); ?> / <?php echo ($academicSummary['totalClasses'] ?? 0); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Assignments Completed</div>
                                        <div class="info-value"><?php echo $academicSummary['totalAssignments'] ?? 0; ?></div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No academic information available.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Parent/Guardian Information -->
                    <div class="col-md-6 fade-in-up delay-3">
                        <div class="info-section-enhanced">
                            <h3 class="section-title-enhanced">
                                <i class="fas fa-users"></i> Parent/Guardian Information
                            </h3>
                                                                 <?php if(count($parentInfo) > 0): ?>
                                     <?php foreach($parentInfo as $parent): ?>
                                     <div class="parent-card">
                                         <div class="d-flex align-items-center">
                                             <div class="parent-avatar">
                                                 P
                                             </div>
                                             <div class="ms-3">
                                                 <h6 class="mb-1">Parent ID: <?php echo htmlspecialchars($parent['parentID']); ?></h6>
                                                 <p class="mb-1">
                                                     <i class="fas fa-info-circle me-2"></i>
                                                     Parent information available
                                                 </p>
                                                 <p class="mb-0">
                                                     <i class="fas fa-link me-2"></i>
                                                     Linked to Student ID: <?php echo htmlspecialchars($parent['studentID']); ?>
                                                 </p>
                                             </div>
                                         </div>
                                     </div>
                                     <?php endforeach; ?>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> No parent/guardian information available.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="col-md-6 fade-in-up delay-3">
                        <div class="info-section-enhanced">
                            <h3 class="section-title-enhanced">
                                <i class="fas fa-clock"></i> Recent Grades
                            </h3>
                                <div class="recent-activity">
                                    <?php if(count($recentGrades) > 0): ?>
                                                                                 <?php foreach($recentGrades as $grade): ?>
                                         <div class="activity-item">
                                             <div class="activity-icon" style="background-color: var(--student-primary); color: white;">
                                                 <i class="fas fa-chart-line"></i>
                                             </div>
                                             <div class="flex-grow-1">
                                                 <div class="d-flex justify-content-between align-items-center">
                                                     <div>
                                                         <h6 class="mb-1">Assignment #<?php echo htmlspecialchars($grade['assignmentID']); ?></h6>
                                                         <small class="text-muted">Grade Record</small>
                                                     </div>
                                                     <div class="text-end">
                                                         <span class="grade-badge <?php echo getGradeColorClass($grade['letterGrade']); ?>">
                                                             <?php echo $grade['percentage']; ?>% (<?php echo $grade['letterGrade']; ?>)
                                                         </span>
                                                         <br><small class="text-muted"><?php echo date('M j', strtotime($grade['gradedDate'])); ?></small>
                                                     </div>
                                                 </div>
                                             </div>
                                         </div>
                                         <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> No recent grades available.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Edit Profile Modal -->
    <div class="modal fade" id="editProfileModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-edit me-2"></i>Edit Profile
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="form-floating">
                            <input type="text" class="form-control" id="firstName" name="firstName" 
                                   value="<?php echo htmlspecialchars($studentInfo['firstName'] ?? ''); ?>" required>
                            <label for="firstName">First Name</label>
                        </div>
                        <div class="form-floating">
                            <input type="text" class="form-control" id="surName" name="surName" 
                                   value="<?php echo htmlspecialchars($studentInfo['surName'] ?? ''); ?>" required>
                            <label for="surName">Last Name</label>
                        </div>
                        <div class="form-floating">
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($studentInfo['email'] ?? ''); ?>" required>
                            <label for="email">Email Address</label>
                        </div>
                        <div class="form-floating">
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($studentInfo['phone'] ?? ''); ?>">
                            <label for="phone">Phone Number</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>