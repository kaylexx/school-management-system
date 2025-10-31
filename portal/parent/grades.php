<?php
session_start();

// Check if user is logged in and is a parent
if (!isset($_SESSION['userID']) || $_SESSION['categoryID'] != 4) {
    header('Location: ../index.php');
    exit();
}

$parentName = $_SESSION['firstName'] . ' ' . $_SESSION['surName'];
$parentID = $_SESSION['userID'];

// Database connection
require_once('../../essentials/config.php');

// Get all students associated with this parent
$sql = "SELECT s.*, u.firstName, u.surName, c.className, g.gradeName 
        FROM student s 
        LEFT JOIN usertable u ON s.studentID = u.userID 
        LEFT JOIN classtable c ON s.classID = c.classID
        LEFT JOIN gradetable g ON s.gradeID = g.gradeID
        WHERE s.studentID IN (SELECT studentID FROM studentparenttable WHERE parentid = :parentId)";

$stmt = $dbh->prepare($sql);
$stmt->bindParam(':parentId', $parentID);
$stmt->execute();
$studentData = $stmt->fetchAll(PDO::FETCH_ASSOC);

// For now, use the first student (you can add student selection later)
$studentID = !empty($studentData) ? $studentData[0]['studentID'] : null;
$sql = "SELECT s.*, u.firstName, u.surName, c.className, g.gradeName 
        FROM student s 
        LEFT JOIN usertable u ON s.studentID = u.userID 
        LEFT JOIN classtable c ON s.classID = c.classID
        LEFT JOIN gradetable g ON s.gradeID = g.gradeID
        WHERE s.studentID = :studentID";

$stmt = $dbh->prepare($sql);
$stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
$stmt->execute();
$studentData = $stmt->fetch(PDO::FETCH_ASSOC);

// Get student's subjects and grades from database
$gradesData = [];
if($studentID) {
    // Get all subjects for the student
    $sql = "SELECT DISTINCT s.subjectID, s.subjectName, s.subjectCode, 
                   CONCAT(u.firstName, ' ', u.surName) as teacherName,
                   u.userID as teacherID
            FROM subjects s
            JOIN student_subjects ss ON s.subjectID = ss.subjectID
            LEFT JOIN usertable u ON s.teacherID = u.userID
            WHERE ss.studentID = :studentID 
            AND ss.status = 'active'
            ORDER BY s.subjectName";
    
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach($subjects as $subject) {
        // Get assignments and grades for each subject
        $assignmentSql = "SELECT a.assignmentName, a.assignmentType, a.totalPoints, 
                                 a.weightPercentage, a.dueDate, a.assignedDate,
                                 sg.pointsEarned, sg.letterGrade, sg.percentage, 
                                 sg.submittedDate, sg.gradedDate
                          FROM assignments a
                          LEFT JOIN student_grades sg ON a.assignmentID = sg.assignmentID 
                                   AND sg.studentID = :studentID
                          WHERE a.subjectID = :subjectID
                          ORDER BY a.dueDate DESC";
        
        $assignmentStmt = $dbh->prepare($assignmentSql);
        $assignmentStmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
        $assignmentStmt->bindParam(':subjectID', $subject['subjectID'], PDO::PARAM_INT);
        $assignmentStmt->execute();
        $assignments = $assignmentStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate weighted average for the subject
        $totalWeightedPoints = 0;
        $totalWeights = 0;
        $gradedAssignments = [];
        
        foreach($assignments as $assignment) {
            if($assignment['percentage'] !== null) {
                $totalWeightedPoints += ($assignment['percentage'] * $assignment['weightPercentage']);
                $totalWeights += $assignment['weightPercentage'];
                
                $gradedAssignments[] = [
                    'name' => $assignment['assignmentName'],
                    'grade' => $assignment['letterGrade'] ?: 'N/A',
                    'percentage' => $assignment['percentage'] ?: 0,
                    'date' => $assignment['dueDate'],
                    'weight' => $assignment['weightPercentage'],
                    'type' => $assignment['assignmentType']
                ];
            }
        }
        
        $subjectPercentage = $totalWeights > 0 ? round($totalWeightedPoints / $totalWeights, 1) : 0;
        
        // Determine current letter grade
        $currentGrade = 'N/A';
        if($subjectPercentage >= 97) $currentGrade = 'A+';
        elseif($subjectPercentage >= 93) $currentGrade = 'A';
        elseif($subjectPercentage >= 90) $currentGrade = 'A-';
        elseif($subjectPercentage >= 87) $currentGrade = 'B+';
        elseif($subjectPercentage >= 83) $currentGrade = 'B';
        elseif($subjectPercentage >= 80) $currentGrade = 'B-';
        elseif($subjectPercentage >= 77) $currentGrade = 'C+';
        elseif($subjectPercentage >= 73) $currentGrade = 'C';
        elseif($subjectPercentage >= 70) $currentGrade = 'C-';
        elseif($subjectPercentage >= 67) $currentGrade = 'D+';
        elseif($subjectPercentage >= 65) $currentGrade = 'D';
        elseif($subjectPercentage > 0) $currentGrade = 'F';
        
        $gradesData[] = [
            'subject' => $subject['subjectName'],
            'teacher' => $subject['teacherName'] ?: 'TBA',
            'teacherID' => $subject['teacherID'],
            'currentGrade' => $currentGrade,
            'percentage' => $subjectPercentage,
            'assignments' => $gradedAssignments
        ];
    }
}

// Calculate overall GPA
$totalPoints = 0;
$totalCredits = 0;
$gradeStats = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];

foreach($gradesData as $subject) {
    if($subject['currentGrade'] !== 'N/A') {
        $gradePoints = 0;
        $gradeLetter = substr($subject['currentGrade'], 0, 1);
        
        switch($gradeLetter) {
            case 'A': $gradePoints = 4.0; $gradeStats['A']++; break;
            case 'B': $gradePoints = 3.0; $gradeStats['B']++; break;
            case 'C': $gradePoints = 2.0; $gradeStats['C']++; break;
            case 'D': $gradePoints = 1.0; $gradeStats['D']++; break;
            default: $gradePoints = 0.0; $gradeStats['F']++;
        }
        
        // Adjust for + and - grades
        if(strpos($subject['currentGrade'], '+') !== false) $gradePoints += 0.3;
        if(strpos($subject['currentGrade'], '-') !== false) $gradePoints -= 0.3;
        
        $totalPoints += $gradePoints;
        $totalCredits += 1; // Assuming each subject is worth 1 credit
    }
}

$overallGPA = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0;
$averagePercentage = count($gradesData) > 0 ? 
    round(array_sum(array_column($gradesData, 'percentage')) / count($gradesData), 1) : 0;

function getGradeColor($grade) {
    switch(substr($grade, 0, 1)) {
        case 'A': return 'success';
        case 'B': return 'primary';
        case 'C': return 'warning';
        case 'D': return 'orange';
        default: return 'danger';
    }
}

function getGradeCircleClass($grade) {
    switch(substr($grade, 0, 1)) {
        case 'A': return 'grade-a';
        case 'B': return 'grade-b';
        case 'C': return 'grade-c';
        case 'D': return 'grade-d';
        default: return 'grade-f';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
                    <title>Grades - Maryland Public School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/modern-parent-portal.css">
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
            margin: 0 auto;
        }

        .grade-circle-sm {
            width: 40px;
            height: 40px;
            font-size: 0.9rem;
        }

        .grade-a { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .grade-b { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .grade-c { background: linear-gradient(135deg, #feca57 0%, #ff9ff3 100%); }
        .grade-d { background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%); }
        .grade-f { background: linear-gradient(135deg, #a8a8a8 0%, #5f5f5f 100%); }

        /* Subject Cards */
        .subject-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
        }

        .subject-card:hover {
            transform: translateY(-5px);
        }

        .subject-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .subject-name {
            font-size: 1.3rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .teacher-name {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        /* Progress Bars */
        .grade-progress {
            height: 10px;
            border-radius: 5px;
            margin: 0.5rem 0;
        }

        .progress-excellent { background: linear-gradient(90deg, #667eea 0%, #764ba2 100%); }
        .progress-good { background: linear-gradient(90deg, #f093fb 0%, #f5576c 100%); }
        .progress-average { background: linear-gradient(90deg, #feca57 0%, #ff9ff3 100%); }
        .progress-below { background: linear-gradient(90deg, #ff9a9e 0%, #fecfef 100%); }

        /* Assignment Table */
        .assignment-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
        }

        .assignment-table thead {
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .assignment-table th {
            border: none;
            padding: 1rem;
            font-weight: 600;
        }

        .assignment-table td {
            padding: 0.875rem 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #e3e6f0;
        }

        /* GPA Display */
        .gpa-display {
            text-align: center;
            padding: 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            margin-bottom: 1.5rem;
        }

        .gpa-value {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .gpa-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* Grade Trend Chart */
        .grade-trend {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
        }

        /* Filter Buttons */
        .filter-btn {
            background: white;
            border: 2px solid #e3e6f0;
            color: #5a5c69;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            transition: all 0.3s;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }

        .filter-btn:hover, .filter-btn.active {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        /* Contact Teacher Button */
        .contact-teacher-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 0.35rem;
            transition: all 0.3s;
            font-size: 0.875rem;
        }

        .contact-teacher-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        /* Grade Statistics */
        .grade-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .stat-item {
            text-align: center;
            padding: 1rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #858796;
            font-size: 0.875rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                display: none;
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
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="attendance.php">
                                <i class="fas fa-calendar-check"></i> Attendance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="grades.php">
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
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h2>Grade Overview</h2>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary">
                            <i class="fas fa-chart-bar"></i> Progress Report
                        </button>
                        <button class="btn btn-primary">
                            <i class="fas fa-download"></i> Download Report Card
                        </button>
                    </div>
                </div>

                <!-- Student Info Bar -->
                <div class="alert alert-light d-flex justify-content-between align-items-center">
                    <div>
                        <strong>Student:</strong> <?php echo $studentData ? htmlspecialchars($studentData['firstName'] . ' ' . $studentData['surName']) : 'John Johnson'; ?>
                        <span class="ms-3"><strong>Grade:</strong> <?php echo $studentData ? htmlspecialchars($studentData['gradeName']) : '10th Grade'; ?></span>
                        <span class="ms-3"><strong>Academic Year:</strong> 2024-2025</span>
                        <span class="ms-3"><strong>Semester:</strong> Spring</span>
                    </div>
                </div>

                <!-- GPA and Statistics Row -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="gpa-display">
                            <div class="gpa-value"><?php echo $overallGPA; ?></div>
                            <div class="gpa-label">Overall GPA</div>
                            <div class="mt-2">
                                <small>Class Rank: 15/150</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="grade-stats">
                            <div class="stat-item">
                                <div class="stat-value text-success"><?php echo $gradeStats['A']; ?></div>
                                <div class="stat-label">A Grades</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value text-primary"><?php echo $gradeStats['B']; ?></div>
                                <div class="stat-label">B Grades</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value text-warning"><?php echo $gradeStats['C']; ?></div>
                                <div class="stat-label">C Grades</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $averagePercentage; ?>%</div>
                                <div class="stat-label">Average</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Subject Cards -->
                <div class="row mb-4">
                    <?php if(count($gradesData) > 0): ?>
                        <?php foreach($gradesData as $subject): ?>
                        <div class="col-md-6 col-lg-6">
                            <div class="subject-card">
                                <div class="row align-items-center">
                                    <div class="col-3 text-center">
                                        <div class="grade-circle <?php echo getGradeCircleClass($subject['currentGrade']); ?>">
                                            <?php echo htmlspecialchars($subject['currentGrade']); ?>
                                        </div>
                                    </div>
                                    <div class="col-9">
                                        <div class="subject-name"><?php echo htmlspecialchars($subject['subject']); ?></div>
                                        <div class="teacher-name">
                                            <i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($subject['teacher']); ?>
                                            <button class="btn btn-sm contact-teacher-btn ms-2" data-teacher-id="<?php echo $subject['teacherID']; ?>">
                                                <i class="fas fa-envelope"></i>
                                            </button>
                                        </div>
                                        <div class="mt-2">
                                            <div class="d-flex justify-content-between">
                                                <span>Grade: <strong><?php echo $subject['percentage']; ?>%</strong></span>
                                                <span class="text-muted"><?php echo count($subject['assignments']); ?> assignments</span>
                                            </div>
                                            <div class="progress mt-1" style="height: 6px;">
                                                <div class="progress-bar bg-<?php echo getGradeColor($subject['currentGrade']); ?>" 
                                                     style="width: <?php echo min($subject['percentage'], 100); ?>%"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="text-center py-5">
                                <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No grades available yet</h5>
                                <p class="text-muted">Grades will appear here once assignments are completed and graded.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Filter Buttons -->
                <div class="mb-3">
                    <h5>Assignment Details</h5>
                    <?php if(count($gradesData) > 0): ?>
                    <div class="filter-buttons">
                        <button class="filter-btn active" data-filter="all">All Subjects</button>
                        <?php foreach($gradesData as $subject): ?>
                        <button class="filter-btn" data-filter="<?php echo strtolower(str_replace(' ', '-', $subject['subject'])); ?>">
                            <?php echo htmlspecialchars($subject['subject']); ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Assignments Table -->
                <div class="assignment-table">
                    <?php if(count($gradesData) > 0): ?>
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Assignment</th>
                                <th>Subject</th>
                                <th>Type</th>
                                <th>Grade</th>
                                <th>Percentage</th>
                                <th>Weight</th>
                                <th>Date</th>
                                <th>Teacher</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($gradesData as $subject): ?>
                                <?php foreach($subject['assignments'] as $assignment): ?>
                                <tr class="assignment-row" data-subject="<?php echo strtolower(str_replace(' ', '-', $subject['subject'])); ?>">
                                    <td>
                                        <div class="fw-bold"><?php echo htmlspecialchars($assignment['name']); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark"><?php echo htmlspecialchars($subject['subject']); ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?php echo ucfirst($assignment['type'] ?? 'assignment'); ?></span>
                                    </td>
                                    <td>
                                        <div class="grade-circle grade-circle-sm <?php echo getGradeCircleClass($assignment['grade']); ?>">
                                            <?php echo htmlspecialchars($assignment['grade']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?php echo $assignment['percentage']; ?>%</strong>
                                    </td>
                                    <td><?php echo $assignment['weight']; ?>%</td>
                                    <td><?php echo date('M j, Y', strtotime($assignment['date'])); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($subject['teacher']); ?>
                                        <button class="btn btn-sm contact-teacher-btn ms-1" data-teacher-id="<?php echo $subject['teacherID']; ?>">
                                            <i class="fas fa-envelope"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-tasks fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No assignments found</h5>
                        <p class="text-muted">Assignment details will appear here once they are added and graded.</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Grade Trend Analysis -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="grade-trend">
                            <h5 class="mb-3">Grade Trends & Analysis</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Strongest Subjects</h6>
                                    <div class="list-group list-group-flush">
                                        <?php 
                                        if(count($gradesData) > 0) {
                                            $sortedGrades = $gradesData;
                                            usort($sortedGrades, function($a, $b) { return $b['percentage'] - $a['percentage']; });
                                            foreach(array_slice($sortedGrades, 0, 2) as $subject): 
                                                if($subject['percentage'] > 0):
                                        ?>
                                        <div class="list-group-item border-0 px-0">
                                            <div class="d-flex justify-content-between">
                                                <span><strong><?php echo htmlspecialchars($subject['subject']); ?></strong></span>
                                                <span class="text-success"><?php echo $subject['percentage']; ?>%</span>
                                            </div>
                                        </div>
                                        <?php 
                                                endif;
                                            endforeach; 
                                        } else {
                                            echo '<p class="text-muted">No grade data available yet.</p>';
                                        }
                                        ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6>Areas for Improvement</h6>
                                    <div class="list-group list-group-flush">
                                        <?php 
                                        if(count($gradesData) > 0) {
                                            $sortedGrades = $gradesData;
                                            usort($sortedGrades, function($a, $b) { return $a['percentage'] - $b['percentage']; });
                                            foreach(array_slice($sortedGrades, 0, 2) as $subject): 
                                                if($subject['percentage'] > 0):
                                        ?>
                                        <div class="list-group-item border-0 px-0">
                                            <div class="d-flex justify-content-between">
                                                <span><strong><?php echo htmlspecialchars($subject['subject']); ?></strong></span>
                                                <span class="text-warning"><?php echo $subject['percentage']; ?>%</span>
                                            </div>
                                        </div>
                                        <?php 
                                                endif;
                                            endforeach; 
                                        } else {
                                            echo '<p class="text-muted">No grade data available yet.</p>';
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Progress Summary -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">Progress Summary</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <p><strong>Overall Performance:</strong> Your child is performing excellently with a <?php echo $overallGPA; ?> GPA. They show strong understanding across all subjects.</p>
                                        <p><strong>Recommendations:</strong></p>
                                        <ul>
                                            <li>Continue excellent work in Mathematics and Science</li>
                                            <li>Focus on improving History performance through additional reading</li>
                                            <li>Maintain consistent study schedule for English literature</li>
                                        </ul>
                                    </div>
                                    <div class="col-md-4 text-center">
                                        <div class="grade-circle" style="width: 80px; height: 80px; font-size: 1.5rem; margin: 0 auto;">
                                            <?php 
                                            if($overallGPA >= 3.7) echo 'A';
                                            elseif($overallGPA >= 3.0) echo 'B';
                                            elseif($overallGPA >= 2.0) echo 'C';
                                            elseif($overallGPA >= 1.0) echo 'D';
                                            else echo 'F';
                                            ?>
                                        </div>
                                        <div class="mt-2">
                                            <small class="text-muted">Overall Grade</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Filter functionality
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Remove active class from all buttons
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const filter = this.dataset.filter;
                const rows = document.querySelectorAll('.assignment-row');
                
                rows.forEach(row => {
                    if(filter === 'all' || row.dataset.subject === filter) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        });

        // Contact teacher functionality
        document.querySelectorAll('.contact-teacher-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const teacherId = this.dataset.teacherId;
                // In a real application, this would open a modal or redirect to messaging
                if(teacherId) {
                    // Could redirect to a messaging page with teacher ID
                    alert('Contact teacher functionality would redirect to messaging with teacher ID: ' + teacherId);
                } else {
                    alert('Teacher contact information not available');
                }
            });
        });

        // Initialize tooltips if Bootstrap tooltips are needed
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    </script>
</body>
</html>