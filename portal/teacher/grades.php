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

// Handle AJAX grade submission
if ($_POST && isset($_POST['action']) && $_POST['action'] == 'save_grade') {
    header('Content-Type: application/json');
    
    try {
        $studentID = $_POST['student_id'];
        $assignmentID = $_POST['assignment_id'];
        $pointsEarned = floatval($_POST['points_earned']);
        $totalPoints = floatval($_POST['total_points']);
        
        // Calculate percentage and letter grade
        $percentage = round(($pointsEarned / $totalPoints) * 100, 2);
        
        // Determine letter grade
        if ($percentage >= 93) $letterGrade = 'A';
        elseif ($percentage >= 90) $letterGrade = 'A-';
        elseif ($percentage >= 87) $letterGrade = 'B+';
        elseif ($percentage >= 83) $letterGrade = 'B';
        elseif ($percentage >= 80) $letterGrade = 'B-';
        elseif ($percentage >= 77) $letterGrade = 'C+';
        elseif ($percentage >= 73) $letterGrade = 'C';
        elseif ($percentage >= 70) $letterGrade = 'C-';
        elseif ($percentage >= 67) $letterGrade = 'D+';
        elseif ($percentage >= 65) $letterGrade = 'D';
        else $letterGrade = 'F';
        
        // Check if grade already exists
        $sql = "SELECT gradeID FROM student_grades WHERE studentID = :studentID AND assignmentID = :assignmentID";
        $stmt = $dbh->prepare($sql);
        $stmt->execute([':studentID' => $studentID, ':assignmentID' => $assignmentID]);
        $existingGrade = $stmt->fetch();
        
        if ($existingGrade) {
            // Update existing grade
            $sql = "UPDATE student_grades SET 
                    pointsEarned = :pointsEarned, 
                    percentage = :percentage, 
                    letterGrade = :letterGrade, 
                    gradedDate = NOW(),
                    updated_at = NOW()
                    WHERE studentID = :studentID AND assignmentID = :assignmentID";
        } else {
            // Insert new grade
            $sql = "INSERT INTO student_grades (studentID, assignmentID, pointsEarned, percentage, letterGrade, submittedDate, gradedDate, created_at, updated_at) 
                    VALUES (:studentID, :assignmentID, :pointsEarned, :percentage, :letterGrade, NOW(), NOW(), NOW(), NOW())";
        }
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            ':studentID' => $studentID,
            ':assignmentID' => $assignmentID,
            ':pointsEarned' => $pointsEarned,
            ':percentage' => $percentage,
            ':letterGrade' => $letterGrade
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Grade saved successfully',
            'percentage' => $percentage,
            'letterGrade' => $letterGrade
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error saving grade: ' . $e->getMessage()
        ]);
    }
    exit;
}

try {
    // Create simplified assignment structure based on your database
    $assignments = [
        ['id' => 1, 'name' => 'Quiz #1', 'points' => 100, 'type' => 'Quiz'],
        ['id' => 2, 'name' => 'Homework #1', 'points' => 50, 'type' => 'Homework'],
        ['id' => 3, 'name' => 'Mid-Term Exam', 'points' => 200, 'type' => 'Exam'],
        ['id' => 4, 'name' => 'Quiz #2', 'points' => 100, 'type' => 'Quiz'],
        ['id' => 5, 'name' => 'Chapter Test', 'points' => 150, 'type' => 'Test'],
        ['id' => 6, 'name' => 'Homework #2', 'points' => 50, 'type' => 'Homework'],
        ['id' => 7, 'name' => 'Project', 'points' => 200, 'type' => 'Project'],
        ['id' => 8, 'name' => 'Final Exam', 'points' => 300, 'type' => 'Exam']
    ];

    // Get students enrolled with this teacher using teacherstudenttable
    $sql = "SELECT DISTINCT u.userID, u.firstName, u.surName, ts.studentID
            FROM teacherstudenttable ts
            INNER JOIN usertable u ON ts.studentID = u.userID
            WHERE ts.teacherID = :teacherID
            ORDER BY u.firstName, u.surName";
    
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':teacherID', $teacherID);
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get grades for each student
    foreach ($students as &$student) {
        $student['grades'] = [];
        $student['totalPoints'] = 0;
        $student['earnedPoints'] = 0;
        
        foreach ($assignments as $assignment) {
            $sql = "SELECT * FROM student_grades 
                    WHERE studentID = :studentID AND assignmentID = :assignmentID";
            
            $stmt = $dbh->prepare($sql);
            $stmt->bindParam(':studentID', $student['studentID']);
            $stmt->bindParam(':assignmentID', $assignment['id']);
            $stmt->execute();
            $grade = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($grade) {
                $student['grades'][$assignment['id']] = [
                    'earned' => $grade['pointsEarned'],
                    'percentage' => $grade['percentage'],
                    'letter' => $grade['letterGrade'],
                    'submitted' => $grade['submittedDate'],
                    'graded' => true
                ];
                $student['totalPoints'] += $assignment['points'];
                $student['earnedPoints'] += $grade['pointsEarned'];
            } else {
                $student['grades'][$assignment['id']] = [
                    'earned' => null,
                    'percentage' => null,
                    'letter' => null,
                    'submitted' => null,
                    'graded' => false
                ];
                $student['totalPoints'] += $assignment['points'];
            }
        }
        
        // Calculate student average
        if ($student['totalPoints'] > 0) {
            $student['average'] = round(($student['earnedPoints'] / $student['totalPoints']) * 100, 1);
        } else {
            $student['average'] = 0;
        }
    }

    // Calculate class statistics
    if (!empty($students)) {
        $totalAverages = array_sum(array_column($students, 'average'));
        $classAverage = round($totalAverages / count($students), 1);
        $highestGrade = max(array_column($students, 'average'));
        $lowestGrade = min(array_column($students, 'average'));
        
        // Calculate grade distribution
        $gradeDistribution = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
        foreach ($students as $student) {
            if ($student['average'] >= 90) $gradeDistribution['A']++;
            elseif ($student['average'] >= 80) $gradeDistribution['B']++;
            elseif ($student['average'] >= 70) $gradeDistribution['C']++;
            elseif ($student['average'] >= 60) $gradeDistribution['D']++;
            else $gradeDistribution['F']++;
        }
    } else {
        $classAverage = 0;
        $highestGrade = 0;
        $lowestGrade = 0;
        $gradeDistribution = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
    }

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    // Continue with empty data if there's an error
    $assignments = [];
    $students = [];
    $classAverage = 0;
    $highestGrade = 0;
    $lowestGrade = 0;
    $gradeDistribution = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Manage Grades - Maryland Public School</title>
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

        /* Grade Cards */
        .grade-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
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

        /* Grade Table */
        .grade-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
        }

        .grade-table thead {
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .grade-table th {
            border: none;
            padding: 1rem;
            font-weight: 600;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .grade-table td {
            padding: 0.875rem 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #e3e6f0;
        }

        /* Grade Input */
        .grade-input {
            width: 80px;
            padding: 0.375rem 0.5rem;
            border: 2px solid #e3e6f0;
            border-radius: 8px;
            text-align: center;
            font-weight: 600;
        }

        .grade-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
        }

        .grade-input.graded {
            background: #e8f5e9;
            border-color: #4caf50;
        }

        /* Grade Display Badge */
        .grade-badge {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1rem;
            color: white;
        }

        .grade-a { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .grade-b { background: linear-gradient(135deg, #36d1dc 0%, #5b86e5 100%); }
        .grade-c { background: linear-gradient(135deg, #feca57 0%, #ff9ff3 100%); }
        .grade-d { background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%); }
        .grade-f { background: linear-gradient(135deg, #a8a8a8 0%, #5f5f5f 100%); }

        /* Assignment Pills */
        .assignment-pill {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            margin: 0.25rem;
            display: inline-block;
            cursor: pointer;
            transition: all 0.3s;
        }

        .assignment-pill:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .assignment-pill.active {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        /* Quick Actions */
        .quick-action-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            transition: all 0.3s;
            font-weight: 600;
        }

        .quick-action-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        /* Student Row Hover */
        .grade-table tbody tr:hover {
            background: #f8f9fc;
        }

        /* Tab Pills */
        .nav-pills .nav-link {
            border-radius: 25px;
            padding: 0.75rem 1.5rem;
            margin-right: 0.5rem;
            background: #e3e6f0;
            color: #5a5c69;
            font-weight: 600;
        }

        .nav-pills .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        /* Missing Grade */
        .missing-grade {
            background: #fff3cd;
            color: #856404;
            padding: 0.25rem 0.5rem;
            border-radius: 5px;
            font-size: 0.875rem;
        }

        /* Grade Chart */
        .grade-distribution {
            display: flex;
            justify-content: space-around;
            align-items: flex-end;
            height: 150px;
            margin-top: 1rem;
        }

        .grade-bar {
            width: 40px;
            background: linear-gradient(to top, #667eea, #764ba2);
            border-radius: 5px 5px 0 0;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            min-height: 30px;
        }

        .grade-bar-label {
            position: absolute;
            bottom: -25px;
            font-weight: bold;
        }

        .grade-bar-count {
            position: absolute;
            top: -20px;
            font-weight: bold;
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
                            <a class="nav-link active" href="grades.php">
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
                        <h2>Manage Grades</h2>
                        <p class="text-muted mb-0">Enter and manage student grades for your classes</p>
                    </div>
                    <div>
                        <button class="quick-action-btn me-2">
                            <i class="fas fa-plus"></i> New Assignment
                        </button>
                        <button class="quick-action-btn">
                            <i class="fas fa-download"></i> Export Grades
                        </button>
                    </div>
                </div>

                <!-- Class Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $classAverage; ?>%</div>
                            <div class="stat-label">Class Average</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo $highestGrade; ?>%</div>
                            <div class="stat-label">Highest Grade</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $lowestGrade; ?>%</div>
                            <div class="stat-label">Lowest Grade</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo count($students); ?></div>
                            <div class="stat-label">Total Students</div>
                        </div>
                    </div>
                </div>

                <!-- Grade Distribution Chart -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="grade-card">
                            <h5 class="mb-3">Grade Distribution</h5>
                            <div class="grade-distribution">
                                <?php foreach($gradeDistribution as $grade => $count): ?>
                                <div class="grade-bar" style="height: <?php echo max(30, $count * 30); ?>px;">
                                    <span class="grade-bar-count"><?php echo $count; ?></span>
                                    <span class="grade-bar-label"><?php echo $grade; ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- View Selector Tabs -->
                <ul class="nav nav-pills mb-4" id="gradeViewTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="assignment-tab" data-bs-toggle="tab" data-bs-target="#assignment-view" type="button">
                            <i class="fas fa-tasks"></i> By Assignment
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="student-tab" data-bs-toggle="tab" data-bs-target="#student-view" type="button">
                            <i class="fas fa-users"></i> By Student
                        </button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="gradeViewContent">
                    <!-- By Assignment View -->
                    <div class="tab-pane fade show active" id="assignment-view">
                        <div class="grade-card">
                            <h5 class="mb-3">Select Assignment</h5>
                            <div class="mb-3">
                                <?php foreach($assignments as $assignment): ?>
                                <span class="assignment-pill" data-assignment-id="<?php echo $assignment['id']; ?>" data-assignment-points="<?php echo $assignment['points']; ?>">
                                    <?php echo htmlspecialchars($assignment['name']); ?> 
                                    <small>(<?php echo $assignment['points']; ?> pts)</small>
                                </span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="grade-table" id="gradeTable">
                            <div class="p-3 bg-light">
                                <h6 class="mb-0" id="assignmentTitle"><i class="fas fa-edit"></i> Enter Grades: Select an assignment</h6>
                            </div>
                            <table class="table mb-0">
                                <thead>
                                    <tr>
                                        <th width="50">#</th>
                                        <th>Student Name</th>
                                        <th>Student ID</th>
                                        <th>Points Earned</th>
                                        <th>Percentage</th>
                                        <th>Letter Grade</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="studentGradesList">
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">
                                            <i class="fas fa-info-circle"></i> Please select an assignment above
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <div class="p-3 bg-light text-center" id="saveAllSection" style="display: none;">
                                <button class="quick-action-btn" onclick="saveAllGrades()">
                                    <i class="fas fa-save"></i> Save All Grades
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- By Student View -->
                    <div class="tab-pane fade" id="student-view">
                        <div class="grade-table">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <?php foreach(array_slice($assignments, 0, 5) as $assignment): ?>
                                        <th><?php echo htmlspecialchars($assignment['name']); ?></th>
                                        <?php endforeach; ?>
                                        <th>Average</th>
                                        <th>Grade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($students as $student): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($student['firstName'] . ' ' . $student['surName']); ?></strong>
                                            <br><small class="text-muted">ID: <?php echo htmlspecialchars($student['studentID']); ?></small>
                                        </td>
                                        <?php foreach(array_slice($assignments, 0, 5) as $assignment): ?>
                                        <td>
                                            <?php 
                                            $grade = isset($student['grades'][$assignment['id']]) ? $student['grades'][$assignment['id']] : null;
                                            if($grade && $grade['percentage'] !== null): 
                                            ?>
                                                <strong><?php echo $grade['percentage']; ?>%</strong>
                                                <br><small><?php echo htmlspecialchars($grade['letter']); ?></small>
                                            <?php else: ?>
                                                <span class="missing-grade">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <?php endforeach; ?>
                                        <td>
                                            <strong><?php echo $student['average']; ?>%</strong>
                                        </td>
                                        <td>
                                            <?php 
                                            $avg = $student['average'];
                                            $gradeClass = $avg >= 90 ? 'a' : ($avg >= 80 ? 'b' : ($avg >= 70 ? 'c' : ($avg >= 60 ? 'd' : 'f')));
                                            $gradeLetter = $avg >= 90 ? 'A' : ($avg >= 80 ? 'B' : ($avg >= 70 ? 'C' : ($avg >= 60 ? 'D' : 'F')));
                                            ?>
                                            <span class="grade-badge grade-<?php echo $gradeClass; ?>">
                                                <?php echo $gradeLetter; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentAssignmentId = null;
        let currentAssignmentPoints = null;
        let studentsData = <?php echo json_encode($students); ?>;

        // Calculate grade when points are entered
        function calculateGrade(input, maxPoints) {
            const earned = parseFloat(input.value);
            const row = input.closest('tr');
            const percentageDisplay = row.querySelector('.percentage-display');
            const gradeDisplay = row.querySelector('.grade-display');
            
            if (earned >= 0 && earned <= maxPoints) {
                const percentage = (earned / maxPoints * 100).toFixed(1);
                percentageDisplay.textContent = percentage + '%';
                
                // Calculate letter grade
                let letter = '';
                let gradeClass = '';
                if (percentage >= 93) { letter = 'A'; gradeClass = 'a'; }
                else if (percentage >= 90) { letter = 'A-'; gradeClass = 'a'; }
                else if (percentage >= 87) { letter = 'B+'; gradeClass = 'b'; }
                else if (percentage >= 83) { letter = 'B'; gradeClass = 'b'; }
                else if (percentage >= 80) { letter = 'B-'; gradeClass = 'b'; }
                else if (percentage >= 77) { letter = 'C+'; gradeClass = 'c'; }
                else if (percentage >= 73) { letter = 'C'; gradeClass = 'c'; }
                else if (percentage >= 70) { letter = 'C-'; gradeClass = 'c'; }
                else if (percentage >= 67) { letter = 'D+'; gradeClass = 'd'; }
                else if (percentage >= 65) { letter = 'D'; gradeClass = 'd'; }
                else { letter = 'F'; gradeClass = 'f'; }
                
                gradeDisplay.innerHTML = `<span class="grade-badge grade-${gradeClass}">${letter}</span>`;
                
                // Mark as modified
                input.classList.add('graded');
                row.style.background = '#e8f5e9';
            } else {
                percentageDisplay.textContent = '-';
                gradeDisplay.innerHTML = '<span class="missing-grade">Not Graded</span>';
                input.classList.remove('graded');
                row.style.background = '';
            }
        }

        // Save individual grade
        function saveGrade(studentId, assignmentId) {
            const row = event.target.closest('tr');
            const pointsInput = row.querySelector('.grade-input');
            const pointsEarned = parseFloat(pointsInput.value);
            
            if (isNaN(pointsEarned) || pointsEarned < 0) {
                alert('Please enter a valid points value');
                return;
            }
            
            const btn = event.target.closest('button');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            btn.disabled = true;
            
            const formData = new FormData();
            formData.append('action', 'save_grade');
            formData.append('student_id', studentId);
            formData.append('assignment_id', assignmentId);
            formData.append('points_earned', pointsEarned);
            formData.append('total_points', currentAssignmentPoints);
            
            fetch('grades.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    btn.innerHTML = '<i class="fas fa-check"></i>';
                    btn.classList.remove('btn-outline-primary');
                    btn.classList.add('btn-success');
                    
                    // Update the display
                    row.querySelector('.percentage-display').textContent = data.percentage + '%';
                    row.querySelector('.grade-display').innerHTML = `<span class="grade-badge grade-${data.letterGrade.toLowerCase().charAt(0)}">${data.letterGrade}</span>`;
                    
                    setTimeout(() => {
                        btn.innerHTML = '<i class="fas fa-save"></i>';
                        btn.classList.remove('btn-success');
                        btn.classList.add('btn-outline-primary');
                        btn.disabled = false;
                    }, 2000);
                } else {
                    alert('Error: ' + data.message);
                    btn.innerHTML = '<i class="fas fa-save"></i>';
                    btn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error saving grade');
                btn.innerHTML = '<i class="fas fa-save"></i>';
                btn.disabled = false;
            });
        }

        // Load assignment grades
        function loadAssignmentGrades(assignmentId, assignmentName, assignmentPoints) {
            currentAssignmentId = assignmentId;
            currentAssignmentPoints = assignmentPoints;
            
            document.getElementById('assignmentTitle').innerHTML = `<i class="fas fa-edit"></i> Enter Grades: ${assignmentName} (${assignmentPoints} points)`;
            
            let tbody = '';
            studentsData.forEach((student, index) => {
                const grade = student.grades[assignmentId];
                const isGraded = grade && grade.graded;
                const earnedPoints = grade && grade.earned !== null ? grade.earned : '';
                const percentage = grade && grade.percentage !== null ? grade.percentage + '%' : '-';
                const letterGrade = grade && grade.letter ? grade.letter : 'Not Graded';
                const gradeClass = grade && grade.letter ? grade.letter.toLowerCase().charAt(0) : '';
                
                tbody += `
                    <tr>
                        <td>${index + 1}</td>
                        <td><strong>${student.firstName} ${student.surName}</strong></td>
                        <td>${student.studentID}</td>
                        <td>
                            <input type="number" 
                                   class="grade-input ${isGraded ? 'graded' : ''}" 
                                   value="${earnedPoints}" 
                                   max="${assignmentPoints}" min="0" 
                                   onchange="calculateGrade(this, ${assignmentPoints})">
                        </td>
                        <td><span class="percentage-display">${percentage}</span></td>
                        <td class="grade-display">
                            ${grade && grade.letter ? 
                                `<span class="grade-badge grade-${gradeClass}">${letterGrade}</span>` : 
                                '<span class="missing-grade">Not Graded</span>'
                            }
                        </td>
                        <td>
                            ${isGraded ? 
                                '<span class="badge bg-success">Graded</span>' : 
                                '<span class="badge bg-warning">Pending</span>'
                            }
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" onclick="saveGrade(${student.studentID}, ${assignmentId})">
                                <i class="fas fa-save"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
            
            document.getElementById('studentGradesList').innerHTML = tbody;
            document.getElementById('saveAllSection').style.display = 'block';
        }

        // Assignment pill selection
        document.querySelectorAll('.assignment-pill').forEach(pill => {
            pill.addEventListener('click', function() {
                document.querySelectorAll('.assignment-pill').forEach(p => p.classList.remove('active'));
                this.classList.add('active');
                
                const assignmentId = parseInt(this.dataset.assignmentId);
                const assignmentPoints = parseInt(this.dataset.assignmentPoints);
                const assignmentName = this.textContent.split('(')[0].trim();
                
                loadAssignmentGrades(assignmentId, assignmentName, assignmentPoints);
            });
        });

        // Save all grades function
        function saveAllGrades() {
            alert('Save All Grades functionality would be implemented here');
        }

        // Select first assignment by default
        if(document.querySelector('.assignment-pill')) {
            document.querySelector('.assignment-pill').click();
        }
    </script>
</body>
</html>