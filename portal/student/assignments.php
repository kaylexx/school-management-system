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
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';
$subjectFilter = isset($_GET['subject']) ? $_GET['subject'] : 'all';
$typeFilter = isset($_GET['type']) ? $_GET['type'] : 'all';

$assignments = [];
$assignmentStats = [];
$upcomingAssignments = [];
$overdueAssignments = [];

try {
    // Get assignment statistics
    $sql = "SELECT 
            COUNT(*) as totalAssignments,
            COUNT(CASE WHEN a.dueDate >= CURDATE() THEN 1 END) as upcomingCount,
            COUNT(CASE WHEN a.dueDate < CURDATE() THEN 1 END) as pastCount,
            COUNT(CASE WHEN a.dueDate < CURDATE() AND sg.gradeID IS NULL THEN 1 END) as overdueCount,
            COUNT(CASE WHEN sg.gradeID IS NOT NULL THEN 1 END) as completedCount
            FROM assignments a
            INNER JOIN student_subjects ss ON a.subjectID = ss.subjectID
            LEFT JOIN student_grades sg ON a.assignmentID = sg.assignmentID AND sg.studentID = ss.studentID
            WHERE ss.studentID = :studentID AND ss.status = 'active'";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $assignmentStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Build main assignments query with filters
    $assignmentsSql = "SELECT 
            a.*,
            s.subjectName,
            s.subjectCode,
            sg.gradeID,
            sg.percentage,
            sg.letterGrade,
            sg.pointsEarned,
            sg.gradedDate,
            sg.comments,
            CASE 
                WHEN sg.gradeID IS NOT NULL THEN 'completed'
                WHEN a.dueDate < CURDATE() THEN 'overdue'
                WHEN a.dueDate = CURDATE() THEN 'due_today'
                ELSE 'upcoming'
            END as status
            FROM assignments a
            INNER JOIN student_subjects ss ON a.subjectID = ss.subjectID
            INNER JOIN subjects s ON a.subjectID = s.subjectID
            LEFT JOIN student_grades sg ON a.assignmentID = sg.assignmentID AND sg.studentID = ss.studentID
            WHERE ss.studentID = :studentID AND ss.status = 'active'";
    
    $params = [':studentID' => $studentID];
    
    // Apply filters
    if ($statusFilter !== 'all') {
        switch ($statusFilter) {
            case 'upcoming':
                $assignmentsSql .= " AND a.dueDate >= CURDATE() AND sg.gradeID IS NULL";
                break;
            case 'overdue':
                $assignmentsSql .= " AND a.dueDate < CURDATE() AND sg.gradeID IS NULL";
                break;
            case 'completed':
                $assignmentsSql .= " AND sg.gradeID IS NOT NULL";
                break;
            case 'due_today':
                $assignmentsSql .= " AND a.dueDate = CURDATE() AND sg.gradeID IS NULL";
                break;
        }
    }
    
    if ($subjectFilter !== 'all') {
        $assignmentsSql .= " AND s.subjectID = :subjectFilter";
        $params[':subjectFilter'] = $subjectFilter;
    }
    
    if ($typeFilter !== 'all') {
        $assignmentsSql .= " AND a.assignmentType = :typeFilter";
        $params[':typeFilter'] = $typeFilter;
    }
    
    $assignmentsSql .= " ORDER BY a.dueDate ASC, s.subjectName";
    
    $stmt = $dbh->prepare($assignmentsSql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get upcoming assignments (next 7 days)
    $sql = "SELECT a.*, s.subjectName, s.subjectCode
            FROM assignments a
            INNER JOIN student_subjects ss ON a.subjectID = ss.subjectID
            INNER JOIN subjects s ON a.subjectID = s.subjectID
            LEFT JOIN student_grades sg ON a.assignmentID = sg.assignmentID AND sg.studentID = ss.studentID
            WHERE ss.studentID = :studentID 
            AND ss.status = 'active'
            AND a.dueDate BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
            AND sg.gradeID IS NULL
            ORDER BY a.dueDate ASC
            LIMIT 5";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $upcomingAssignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get overdue assignments
    $sql = "SELECT a.*, s.subjectName, s.subjectCode
            FROM assignments a
            INNER JOIN student_subjects ss ON a.subjectID = ss.subjectID
            INNER JOIN subjects s ON a.subjectID = s.subjectID
            LEFT JOIN student_grades sg ON a.assignmentID = sg.assignmentID AND sg.studentID = ss.studentID
            WHERE ss.studentID = :studentID 
            AND ss.status = 'active'
            AND a.dueDate < CURDATE()
            AND sg.gradeID IS NULL
            ORDER BY a.dueDate ASC";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $overdueAssignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get subjects for filter
    $sql = "SELECT DISTINCT s.subjectID, s.subjectName
            FROM student_subjects ss
            INNER JOIN subjects s ON ss.subjectID = s.subjectID
            WHERE ss.studentID = :studentID AND ss.status = 'active'
            ORDER BY s.subjectName";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $availableSubjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get assignment types for filter
    $sql = "SELECT DISTINCT a.assignmentType
            FROM assignments a
            INNER JOIN student_subjects ss ON a.subjectID = ss.subjectID
            WHERE ss.studentID = :studentID AND ss.status = 'active'
            ORDER BY a.assignmentType";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $assignmentTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    error_log("Student Assignments DB Error: " . $e->getMessage());
    $assignments = [];
    $assignmentStats = [];
    $upcomingAssignments = [];
    $overdueAssignments = [];
    $availableSubjects = [];
    $assignmentTypes = [];
}

// Helper functions
function getStatusBadgeClass($status) {
    switch(strtolower($status)) {
        case 'completed': return 'bg-success';
        case 'overdue': return 'bg-danger';
        case 'due_today': return 'bg-warning';
        case 'upcoming': return 'bg-info';
        default: return 'bg-secondary';
    }
}

function getStatusIcon($status) {
    switch(strtolower($status)) {
        case 'completed': return 'fas fa-check-circle';
        case 'overdue': return 'fas fa-exclamation-triangle';
        case 'due_today': return 'fas fa-clock';
        case 'upcoming': return 'fas fa-calendar';
        default: return 'fas fa-question-circle';
    }
}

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

function getDaysUntilDue($dueDate) {
    $today = new DateTime();
    $due = new DateTime($dueDate);
    $diff = $today->diff($due);
    
    if ($due < $today) {
        return -$diff->days; // Negative for overdue
    }
    return $diff->days;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>My Assignments - Baltimore School</title>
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

        /* Stat Cards */
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
            cursor: pointer;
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

        /* Assignment Cards */
        .assignment-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1rem;
            transition: transform 0.3s;
        }

        .assignment-card:hover {
            transform: translateY(-2px);
        }

        .assignment-card.overdue {
            border-left: 5px solid var(--danger-color);
        }

        .assignment-card.due-today {
            border-left: 5px solid var(--warning-color);
        }

        .assignment-card.upcoming {
            border-left: 3px solid var(--student-primary);
        }

        .assignment-card.completed {
            border-left: 3px solid var(--success-color);
            opacity: 0.8;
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

        .assignment-type-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
            border-radius: 1rem;
        }

        .type-homework { background-color: #e3f2fd; color: #1976d2; }
        .type-quiz { background-color: #fff3e0; color: #f57c00; }
        .type-exam { background-color: #fce4ec; color: #c2185b; }
        .type-project { background-color: #e8f5e8; color: #388e3c; }
        .type-essay { background-color: #f3e5f5; color: #7b1fa2; }
        .type-lab { background-color: #e0f2f1; color: #00796b; }
        .type-test { background-color: #ffebee; color: #d32f2f; }

        .table th {
            background-color: var(--student-primary);
            color: white;
            border: none;
        }

        .priority-high {
            background: linear-gradient(45deg, #ff6b6b, #ee5a24);
            color: white;
        }

        .priority-medium {
            background: linear-gradient(45deg, #feca57, #ff9ff3);
            color: white;
        }

        .priority-low {
            background: linear-gradient(45deg, #48dbfb, #0abde3);
            color: white;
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
                            <a class="nav-link active" href="assignments.php">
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
                <div class="page-header-enhanced fade-in-up">
                    <div>
                        <h2 class="page-title-large">📝 My Assignments</h2>
                        <p class="page-subtitle">Track and manage your coursework</p>
                    </div>
                </div>

                <!-- Assignment Statistics -->
                <div class="assignment-stats-grid fade-in-up delay-1">
                    <div class="assignment-stat-card total text-center" onclick="filterByStatus('all')" style="cursor: pointer;">
                        <div class="stat-label">Total Assignments</div>
                        <div class="stat-number-large"><?php echo $assignmentStats['totalAssignments'] ?? 0; ?></div>
                        <small class="text-muted">All time</small>
                    </div>
                    <div class="assignment-stat-card upcoming text-center" onclick="filterByStatus('upcoming')" style="cursor: pointer;">
                        <div class="stat-label">Upcoming</div>
                        <div class="stat-number-large"><?php echo $assignmentStats['upcomingCount'] ?? 0; ?></div>
                        <small class="text-muted">Not yet due</small>
                    </div>
                    <div class="assignment-stat-card overdue text-center" onclick="filterByStatus('overdue')" style="cursor: pointer;">
                        <div class="stat-label">Overdue</div>
                        <div class="stat-number-large"><?php echo $assignmentStats['overdueCount'] ?? 0; ?></div>
                        <small class="text-muted">Need attention</small>
                    </div>
                    <div class="assignment-stat-card completed text-center" onclick="filterByStatus('completed')" style="cursor: pointer;">
                        <div class="stat-label">Completed</div>
                        <div class="stat-number-large"><?php echo $assignmentStats['completedCount'] ?? 0; ?></div>
                        <small class="text-muted">Graded</small>
                    </div>
                </div>

                <!-- Priority Alerts -->
                <?php if(count($overdueAssignments) > 0): ?>
                <div class="alert-enhanced alert-danger alert-dismissible fade show fade-in-up delay-2" role="alert">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong>You have <?php echo count($overdueAssignments); ?> overdue assignment(s)!</strong>
                        Please check with your teachers about late submission policies.
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if(count($upcomingAssignments) > 0): ?>
                <div class="alert alert-warning alert-dismissible fade show fade-in-up delay-2" role="alert">
                    <i class="fas fa-clock me-2"></i>
                    <strong><?php echo count($upcomingAssignments); ?> assignment(s) due in the next 7 days.</strong>
                    Plan your time accordingly!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Filters -->
                <div class="modern-filters-row fade-in-up delay-3">
                    <div>
                        <label for="statusFilter" class="form-label fw-bold">Filter by Status:</label>
                        <select class="filter-select-enhanced" id="statusFilter" onchange="applyFilters()">
                            <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Assignments</option>
                            <option value="upcoming" <?php echo $statusFilter === 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                            <option value="due_today" <?php echo $statusFilter === 'due_today' ? 'selected' : ''; ?>>Due Today</option>
                            <option value="overdue" <?php echo $statusFilter === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                            <option value="completed" <?php echo $statusFilter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>
                    <div>
                        <label for="subjectFilter" class="form-label fw-bold">Filter by Subject:</label>
                        <select class="filter-select-enhanced" id="subjectFilter" onchange="applyFilters()">
                            <option value="all" <?php echo $subjectFilter === 'all' ? 'selected' : ''; ?>>All Subjects</option>
                            <?php foreach($availableSubjects as $subject): ?>
                                <option value="<?php echo $subject['subjectID']; ?>"
                                        <?php echo $subjectFilter == $subject['subjectID'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($subject['subjectName']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="typeFilter" class="form-label fw-bold">Filter by Type:</label>
                        <select class="filter-select-enhanced" id="typeFilter" onchange="applyFilters()">
                            <option value="all" <?php echo $typeFilter === 'all' ? 'selected' : ''; ?>>All Types</option>
                            <?php foreach($assignmentTypes as $type): ?>
                                <option value="<?php echo $type['assignmentType']; ?>"
                                        <?php echo $typeFilter === $type['assignmentType'] ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($type['assignmentType']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Assignments List -->
                <div class="row">
                    <div class="col-12">
                        <div class="section-container-enhanced fade-in-up delay-4">
                            <div class="section-header">
                                <h3 class="section-title mb-0">Assignment Details</h3>
                            </div>
                            <div>
                                <?php if(count($assignments) > 0): ?>
                                    <?php foreach($assignments as $assignment): ?>
                                        <?php
                                        $daysUntilDue = getDaysUntilDue($assignment['dueDate']);
                                        $status = $assignment['status'];
                                        ?>
                                        <div class="assignment-detail-card <?php echo str_replace('_', '-', $status); ?>">
                                            <div class="row align-items-center">
                                                <div class="col-md-6">
                                                        <div class="d-flex align-items-center mb-2">
                                                            <i class="<?php echo getStatusIcon($status); ?> me-2 text-<?php echo $status === 'overdue' ? 'danger' : ($status === 'completed' ? 'success' : 'info'); ?>"></i>
                                                            <h6 class="mb-0"><?php echo htmlspecialchars($assignment['assignmentName']); ?></h6>
                                                        </div>
                                                        <p class="text-muted mb-1"><?php echo htmlspecialchars($assignment['subjectName']); ?> (<?php echo htmlspecialchars($assignment['subjectCode']); ?>)</p>
                                                        <div class="d-flex gap-2 mb-2">
                                                            <span class="assignment-type-badge type-<?php echo $assignment['assignmentType']; ?>">
                                                                <?php echo ucfirst($assignment['assignmentType']); ?>
                                                            </span>
                                                            <span class="badge <?php echo getStatusBadgeClass($status); ?>">
                                                                <?php echo ucfirst(str_replace('_', ' ', $status)); ?>
                                                            </span>
                                                        </div>
                                                        <?php if($assignment['description']): ?>
                                                        <p class="small text-muted"><?php echo htmlspecialchars($assignment['description']); ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <div class="col-md-3 text-center">
                                                        <div class="mb-2">
                                                            <strong>Due Date</strong><br>
                                                            <?php echo date('M j, Y', strtotime($assignment['dueDate'])); ?>
                                                        </div>
                                                        <?php if($status === 'overdue'): ?>
                                                            <span class="badge bg-danger">
                                                                <?php echo abs($daysUntilDue); ?> day(s) overdue
                                                            </span>
                                                        <?php elseif($status === 'due_today'): ?>
                                                            <span class="badge bg-warning">Due Today!</span>
                                                        <?php elseif($status === 'upcoming'): ?>
                                                            <span class="badge bg-info">
                                                                <?php echo $daysUntilDue; ?> day(s) left
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <div class="col-md-3 text-center">
                                                        <div class="mb-2">
                                                            <strong>Points</strong><br>
                                                            <?php if($assignment['gradeID']): ?>
                                                                <span class="grade-badge <?php echo getGradeColorClass($assignment['letterGrade']); ?>">
                                                                    <?php echo $assignment['pointsEarned']; ?>/<?php echo $assignment['totalPoints']; ?>
                                                                </span>
                                                                <br>
                                                                <span class="grade-badge <?php echo getGradeColorClass($assignment['letterGrade']); ?>">
                                                                    <?php echo $assignment['percentage']; ?>% (<?php echo $assignment['letterGrade']; ?>)
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="text-muted"><?php echo $assignment['totalPoints']; ?> points</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <small class="text-muted">Weight: <?php echo $assignment['weightPercentage']; ?>%</small>
                                                    </div>
                                                </div>
                                                
                                            <?php if($assignment['gradeID'] && $assignment['comments']): ?>
                                            <div class="row mt-3">
                                                <div class="col-12">
                                                    <div class="alert alert-light">
                                                        <strong>Teacher Comments:</strong> <?php echo htmlspecialchars($assignment['comments']); ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> No assignments found for the selected filters.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function applyFilters() {
            const statusFilter = document.getElementById('statusFilter').value;
            const subjectFilter = document.getElementById('subjectFilter').value;
            const typeFilter = document.getElementById('typeFilter').value;
            
            let url = 'assignments.php?';
            const params = [];
            
            if (statusFilter !== 'all') {
                params.push('status=' + statusFilter);
            }
            
            if (subjectFilter !== 'all') {
                params.push('subject=' + subjectFilter);
            }
            
            if (typeFilter !== 'all') {
                params.push('type=' + typeFilter);
            }
            
            if (params.length > 0) {
                url += params.join('&');
            }
            
            window.location.href = url;
        }
        
        function filterByStatus(status) {
            document.getElementById('statusFilter').value = status;
            applyFilters();
        }
    </script>
</body>
</html>