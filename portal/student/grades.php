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
$subjectGrades = [];
$overallGPA = 0;
$totalCredits = 0;
$selectedSubject = isset($_GET['subject']) ? $_GET['subject'] : 'all';

try {
    // Get overall GPA
    $sql = "SELECT AVG(sg.percentage) as gpa 
            FROM student_grades sg 
            WHERE sg.studentID = :studentID";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $overallGPA = $result['gpa'] ? round($result['gpa'], 1) : 0;

    // Get grades by subject
    $sql = "SELECT 
            s.subjectID,
            s.subjectName,
            s.subjectCode,
            s.credits,
            AVG(sg.percentage) as subjectAverage,
            COUNT(sg.gradeID) as totalAssignments,
            CONCAT(u.firstName, ' ', u.surName) as teacherName
            FROM student_subjects ss
            INNER JOIN subjects s ON ss.subjectID = s.subjectID
            LEFT JOIN student_grades sg ON sg.studentID = ss.studentID AND sg.assignmentID IN (
                SELECT assignmentID FROM assignments WHERE subjectID = s.subjectID
            )
            LEFT JOIN usertable u ON s.teacherID = u.userID
            WHERE ss.studentID = :studentID AND ss.status = 'active'
            GROUP BY s.subjectID, s.subjectName, s.subjectCode, s.credits, u.firstName, u.surName
            ORDER BY s.subjectName";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $subjectGrades = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get detailed grades for selected subject or all subjects
    if ($selectedSubject !== 'all') {
        $detailSql = "SELECT 
                sg.*,
                a.assignmentName,
                a.assignmentType,
                a.totalPoints,
                a.dueDate,
                s.subjectName
                FROM student_grades sg
                INNER JOIN assignments a ON sg.assignmentID = a.assignmentID
                INNER JOIN subjects s ON a.subjectID = s.subjectID
                WHERE sg.studentID = :studentID AND s.subjectID = :subjectID
                ORDER BY sg.gradedDate DESC";
        $stmt = $dbh->prepare($detailSql);
        $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
        $stmt->bindParam(':subjectID', $selectedSubject, PDO::PARAM_INT);
        $stmt->execute();
        $detailedGrades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $detailSql = "SELECT 
                sg.*,
                a.assignmentName,
                a.assignmentType,
                a.totalPoints,
                a.dueDate,
                s.subjectName
                FROM student_grades sg
                INNER JOIN assignments a ON sg.assignmentID = a.assignmentID
                INNER JOIN subjects s ON a.subjectID = s.subjectID
                WHERE sg.studentID = :studentID
                ORDER BY sg.gradedDate DESC
                LIMIT 20";
        $stmt = $dbh->prepare($detailSql);
        $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
        $stmt->execute();
        $detailedGrades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch(PDOException $e) {
    error_log("Student Grades DB Error: " . $e->getMessage());
    $subjectGrades = [];
    $detailedGrades = [];
}

// Helper function to get letter grade from percentage
function getLetterGrade($percentage) {
    if ($percentage >= 93) return 'A';
    elseif ($percentage >= 90) return 'A-';
    elseif ($percentage >= 87) return 'B+';
    elseif ($percentage >= 83) return 'B';
    elseif ($percentage >= 80) return 'B-';
    elseif ($percentage >= 77) return 'C+';
    elseif ($percentage >= 73) return 'C';
    elseif ($percentage >= 70) return 'C-';
    elseif ($percentage >= 67) return 'D+';
    elseif ($percentage >= 65) return 'D';
    else return 'F';
}

// Helper function to get grade color class
function getGradeColorClass($letterGrade) {
    $firstLetter = strtoupper(substr($letterGrade, 0, 1));
    switch($firstLetter) {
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
    <title>My Grades - Baltimore School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/modern-dashboard.css" rel="stylesheet">
    <link href="assets/css/modern-grades.css" rel="stylesheet">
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

        /* Grade Badges */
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

        /* Subject Cards */
        .subject-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1rem;
            transition: transform 0.3s;
            cursor: pointer;
        }

        .subject-card:hover {
            transform: translateY(-2px);
        }

        .gpa-display {
            font-size: 3rem;
            font-weight: bold;
            color: var(--student-primary);
        }

        .table-responsive {
            border-radius: 0.375rem;
            overflow: hidden;
        }

        .table th {
            background-color: var(--student-primary);
            color: white;
            border: none;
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
                            <a class="nav-link active" href="grades.php">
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
                <div class="grades-page-header fade-in-up">
                    <div class="page-title-section">
                        <h1>
                            <span>📊</span>
                            My Grades
                        </h1>
                        <p>Track your academic performance</p>
                    </div>

                    <div class="circular-gpa-container">
                        <div class="circular-gpa">
                            <div class="circular-gpa-content">
                                <div class="gpa-number"><?php echo number_format($overallGPA, 1); ?>%</div>
                                <div class="gpa-label">Overall GPA</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Subject Filter -->
                <div class="filter-section fade-in-up">
                    <label class="filter-label" for="subjectFilter">Filter by Subject:</label>
                    <select id="subjectFilter" class="modern-select" onchange="filterBySubject()">
                        <option value="all" <?php echo $selectedSubject === 'all' ? 'selected' : ''; ?>>All Subjects</option>
                        <?php foreach($subjectGrades as $subject): ?>
                            <option value="<?php echo $subject['subjectID']; ?>"
                                    <?php echo $selectedSubject == $subject['subjectID'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subject['subjectName']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Subject Summary Cards -->
                <div class="subject-cards-grid">
                    <?php
                    $index = 1;
                    foreach($subjectGrades as $subject):
                        $avg = $subject['subjectAverage'] ? round($subject['subjectAverage'], 1) : 0;
                        $letterGrade = getLetterGrade($avg);
                        $colorClass = getGradeColorClass($letterGrade);
                        $subjectSlug = strtolower(str_replace(' ', '-', $subject['subjectName']));

                        // Icon mapping
                        $icons = [
                            'English' => '📖',
                            'History' => '📜',
                            'Mathematics' => '🧮',
                            'Science' => '🔬',
                            'Math' => '🧮'
                        ];

                        $icon = '📚'; // Default icon
                        foreach($icons as $name => $emoji) {
                            if (stripos($subject['subjectName'], $name) !== false) {
                                $icon = $emoji;
                                break;
                            }
                        }
                    ?>
                    <div class="modern-subject-card <?php echo $subjectSlug; ?> fade-in-up delay-<?php echo min($index, 4); ?>" onclick="filterBySubject(<?php echo $subject['subjectID']; ?>)">
                        <div class="subject-card-header">
                            <div class="subject-info">
                                <div class="subject-icon"><?php echo $icon; ?></div>
                                <h3><?php echo htmlspecialchars($subject['subjectName']); ?></h3>
                                <div class="subject-code"><?php echo htmlspecialchars($subject['subjectCode']); ?></div>
                            </div>
                            <div class="subject-grade-badge grade-<?php echo strtolower($letterGrade[0]); ?>">
                                <?php echo $letterGrade; ?>
                            </div>
                        </div>

                        <div class="subject-progress">
                            <div class="progress-label">
                                <span>Current Average</span>
                                <span><?php echo number_format($avg, 1); ?>%</span>
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar-fill <?php echo $subjectSlug; ?>"
                                     style="width: <?php echo $avg; ?>%"></div>
                            </div>
                        </div>

                        <div class="subject-meta">
                            <div class="subject-teacher"><?php echo htmlspecialchars($subject['teacherName']); ?></div>
                            <div class="subject-stats">
                                <?php echo $subject['totalAssignments']; ?> assignments • <?php echo $subject['credits']; ?> credits
                            </div>
                        </div>
                    </div>
                    <?php
                    $index++;
                    endforeach;
                    ?>
                </div>

                <!-- Detailed Grades Table -->
                <div class="grades-table-section fade-in-up">
                    <div class="table-header">
                        <h2 class="table-title">
                            <span>📋</span>
                            <?php echo $selectedSubject === 'all' ? 'Recent Grades (All Subjects)' : 'Subject Details'; ?>
                        </h2>
                    </div>

                    <?php if(count($detailedGrades) > 0): ?>
                        <table class="modern-grades-table">
                            <thead>
                                <tr>
                                    <th>Assignment</th>
                                    <th>Subject</th>
                                    <th>Type</th>
                                    <th>Points Earned</th>
                                    <th>Total Points</th>
                                    <th>Percentage</th>
                                    <th>Letter Grade</th>
                                    <th>Graded Date</th>
                                    <th>Comments</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($detailedGrades as $grade):
                                    $colorClass = getGradeColorClass($grade['letterGrade']);
                                    $percentageClass = $grade['percentage'] >= 90 ? 'high' : ($grade['percentage'] >= 80 ? 'medium' : 'low');
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($grade['assignmentName']); ?></td>
                                    <td><?php echo htmlspecialchars($grade['subjectName']); ?></td>
                                    <td>
                                        <span class="type-badge <?php echo strtolower($grade['assignmentType']); ?>">
                                            <?php echo ucfirst($grade['assignmentType']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo number_format($grade['pointsEarned'], 2); ?></td>
                                    <td><?php echo number_format($grade['totalPoints'], 2); ?></td>
                                    <td class="percentage-cell <?php echo $percentageClass; ?>">
                                        <?php echo number_format($grade['percentage'], 2); ?>%
                                    </td>
                                    <td>
                                        <span class="table-grade-badge grade-<?php echo strtolower($grade['letterGrade'][0]); ?>">
                                            <?php echo $grade['letterGrade']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($grade['gradedDate'])); ?></td>
                                    <td><?php echo htmlspecialchars($grade['comments']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <?php if($selectedSubject === 'all' && count($detailedGrades) === 20): ?>
                            <div class="text-center mt-4">
                                <small class="text-muted">Showing most recent 20 grades. Select a specific subject to see all grades for that course.</small>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <?php echo $selectedSubject === 'all' ? 'No grades available yet.' : 'No grades available for this subject yet.'; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function filterBySubject(subjectId = null) {
            const select = document.getElementById('subjectFilter');
            const selectedValue = subjectId || select.value;
            
            if (selectedValue === 'all') {
                window.location.href = 'grades.php';
            } else {
                window.location.href = 'grades.php?subject=' + selectedValue;
            }
        }
    </script>
</body>
</html>