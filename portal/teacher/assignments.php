<?php
session_start();

// Check if user is logged in and is a teacher
if (!isset($_SESSION['userID']) || $_SESSION['categoryID'] != 3) {
    header('Location: ../index.php');
    exit();
}

$teacherID = $_SESSION['userID'];

// Get teacher info from session
$teacherName = $_SESSION['firstName'] . ' ' . $_SESSION['surName'];

// Database connection
require_once('../../essentials/config.php');

// Test database connection
try {
    $testStmt = $dbh->query("SELECT 1");
    error_log("Database connection successful");
} catch (Exception $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection failed. Please check your configuration.");
}

// Fetch teacher's assignments from database
try {
    // Get assignments for this teacher's subjects
    $stmt = $dbh->prepare("
        SELECT a.*, s.subjectName 
        FROM assignments a 
        LEFT JOIN subjects s ON a.subjectID = s.subjectID 
        WHERE s.teacherID = :teacherID
        ORDER BY a.dueDate DESC
    ");
    $stmt->bindParam(':teacherID', $teacherID, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug: Log the number of assignments found
    error_log("Found " . count($result) . " assignments for teacher ID: " . $teacherID);
    
    $assignments = [];
    foreach ($result as $row) {
        // Calculate student statistics for each assignment
        $assignmentID = $row['assignmentID'];
        
        // Get student counts for this assignment
        $countStmt = $dbh->prepare("
            SELECT 
                COUNT(DISTINCT ts.studentID) as studentsAssigned,
                COUNT(DISTINCT sg.studentID) as studentsSubmitted,
                COUNT(DISTINCT CASE WHEN sg.pointsEarned IS NOT NULL THEN sg.studentID END) as studentsGraded,
                AVG(sg.pointsEarned) as averageScore
            FROM teacherstudenttable ts
            LEFT JOIN student_grades sg ON ts.studentID = sg.studentID AND sg.assignmentID = :assignmentID
            WHERE ts.teacherID = :teacherID
        ");
        $countStmt->bindParam(':assignmentID', $assignmentID, PDO::PARAM_INT);
        $countStmt->bindParam(':teacherID', $teacherID, PDO::PARAM_INT);
        $countStmt->execute();
        $stats = $countStmt->fetch(PDO::FETCH_ASSOC);
        
        // Format assignment data to match frontend structure
        $assignment = [
            'id' => $row['assignmentID'],
            'title' => $row['assignmentName'],
            'subject' => $row['subjectName'] ?? 'Unknown Subject',
            'subjectCode' => 'SUBJ' . $row['subjectID'],
            'type' => strtolower($row['assignmentType']),
            'description' => $row['description'] ?? '',
            'dueDate' => $row['dueDate'],
            'assignedDate' => $row['assignedDate'],
            'totalPoints' => (int)$row['totalPoints'],
            'timeLimit' => null, // Add this field to your database if needed
            'grade' => 'Various Grades', // You might want to add grade/class info
            'studentsAssigned' => (int)$stats['studentsAssigned'],
            'studentsSubmitted' => (int)$stats['studentsSubmitted'],
            'studentsGraded' => (int)$stats['studentsGraded'],
            'status' => determineAssignmentStatus($row['dueDate']),
            'averageScore' => $stats['averageScore'] ? round($stats['averageScore'], 1) : null,
            'difficulty' => 'medium', // Add this field to database or determine logic
            'instructions' => $row['description'] ?? '',
            'materials' => [], // Add this if you have a materials table
            'attachments' => [] // Add this if you have an attachments table
        ];
        
        $assignments[] = $assignment;
    }
    
    // Debug: Log the final assignments array
    error_log("Processed " . count($assignments) . " assignments successfully");
    
} catch (Exception $e) {
    error_log("Database error in assignments.php: " . $e->getMessage());
    error_log("Error trace: " . $e->getTraceAsString());
    $assignments = []; // Fallback to empty array
}

// Function to determine assignment status based on due date
function determineAssignmentStatus($dueDate) {
    $today = date('Y-m-d');
    $due = date('Y-m-d', strtotime($dueDate));
    
    if ($due < $today) {
        return 'completed';
    } elseif ($due == $today) {
        return 'active';
    } else {
        return 'upcoming';
    }
}

// Calculate statistics
$totalAssignments = count($assignments);
$activeAssignments = count(array_filter($assignments, function($a) { return $a['status'] === 'active'; }));
$completedAssignments = count(array_filter($assignments, function($a) { return $a['status'] === 'completed'; }));
$upcomingAssignments = count(array_filter($assignments, function($a) { return $a['status'] === 'upcoming'; }));

$totalStudentsAssigned = array_sum(array_column($assignments, 'studentsAssigned'));
$totalSubmissions = array_sum(array_column($assignments, 'studentsSubmitted'));
$needsGrading = array_sum(array_map(function($a) { 
    return $a['studentsSubmitted'] - $a['studentsGraded']; 
}, $assignments));

$submissionRate = $totalStudentsAssigned > 0 ? round(($totalSubmissions / $totalStudentsAssigned) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Assignments - Maryland Public School</title>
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

        /* Assignment Cards */
        .assignment-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
        }

        .assignment-card:hover {
            transform: translateY(-3px);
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

        /* Assignment Type Badges */
        .assignment-type {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .type-quiz {
            background: #d1f2eb;
            color: #0e6251;
        }

        .type-homework {
            background: #d4edda;
            color: #155724;
        }

        .type-exam {
            background: #f8d7da;
            color: #721c24;
        }

        .type-project {
            background: #cce5ff;
            color: #004085;
        }

        .type-challenge {
            background: #fff3cd;
            color: #856404;
        }

        .type-review {
            background: #e2e3e5;
            color: #383d41;
        }

        /* Status Badges */
        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-upcoming {
            background: #cce5ff;
            color: #004085;
        }

        .status-completed {
            background: #e2e3e5;
            color: #383d41;
        }

        .status-overdue {
            background: #f8d7da;
            color: #721c24;
        }

        /* Difficulty Indicators */
        .difficulty {
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .difficulty-star {
            color: #f6c23e;
        }

        .difficulty-star.empty {
            color: #e3e6f0;
        }

        /* Progress Bars */
        .progress-custom {
            height: 8px;
            border-radius: 4px;
            background: #e3e6f0;
            overflow: hidden;
        }

        .progress-bar-custom {
            height: 100%;
            background: linear-gradient(90deg, #1cc88a 0%, #36d1dc 100%);
            transition: width 0.3s;
        }

        /* Quick Actions */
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

        .quick-action-btn.btn-edit {
            background: linear-gradient(135deg, #36d1dc 0%, #5b86e5 100%);
        }

        .quick-action-btn.btn-grade {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .quick-action-btn.btn-delete {
            background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
        }

        /* Search and Filter */
        .search-filter-bar {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
        }

        /* Create Assignment Button */
        .create-assignment-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 30px;
            font-size: 1.1rem;
            font-weight: 600;
            transition: all 0.3s;
        }

        .create-assignment-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
            color: white;
        }

        /* Assignment Details */
        .assignment-details {
            background: #f8f9fc;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
        }

        /* Due Date Indicator */
        .due-date {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .due-soon {
            color: #f6c23e;
        }

        .due-today {
            color: #e74a3b;
        }

        .due-future {
            color: #1cc88a;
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

        /* Assignment List Table */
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
            font-size: 0.875rem;
        }

        .assignment-table td {
            padding: 0.875rem 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #e3e6f0;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .stat-number {
                font-size: 2rem;
            }
        }

        /* No assignments message */
        .no-assignments {
            text-align: center;
            padding: 3rem;
            color: #858796;
        }

        .no-assignments i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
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
                            <a class="nav-link active" href="assignments.php">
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3 mb-0">Assignments Management</h1>
                    <div>
                        <a href="test_db.php" class="btn btn-outline-info btn-sm me-2" target="_blank">
                            <i class="fas fa-database"></i> Test DB
                        </a>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAssignmentModal">
                            <i class="fas fa-plus"></i> Create Assignment
                        </button>
                    </div>
                </div>

                <!-- Assignment Overview Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $totalAssignments; ?></div>
                            <div class="stat-label">Total Assignments</div>
                            <small class="text-muted">All time</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo $activeAssignments; ?></div>
                            <div class="stat-label">Active</div>
                            <small class="text-muted">Currently assigned</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $needsGrading; ?></div>
                            <div class="stat-label">Need Grading</div>
                            <small class="text-muted">Pending review</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo $submissionRate; ?>%</div>
                            <div class="stat-label">Submission Rate</div>
                            <small class="text-muted">Average completion</small>
                        </div>
                    </div>
                </div>

                <?php if(empty($assignments)): ?>
                <!-- No Assignments Message -->
                <div class="no-assignments">
                    <i class="fas fa-tasks"></i>
                    <h3>No Assignments Yet</h3>
                    <p>You haven't created any assignments yet. Click the "Create Assignment" button to get started!</p>
                </div>
                <?php else: ?>

                <!-- Search and Filter Bar -->
                <div class="search-filter-bar">
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control" placeholder="Search assignments..." id="searchAssignment">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="filterType">
                                <option value="">All Types</option>
                                <option value="quiz">Quiz</option>
                                <option value="homework">Homework</option>
                                <option value="exam">Exam</option>
                                <option value="project">Project</option>
                                <option value="challenge">Challenge</option>
                                <option value="review">Review</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="filterStatus">
                                <option value="">All Status</option>
                                <option value="active">Active</option>
                                <option value="upcoming">Upcoming</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="filterSubject">
                                <option value="">All Subjects</option>
                                <?php 
                                $subjects = array_unique(array_column($assignments, 'subject'));
                                foreach($subjects as $subject): 
                                ?>
                                <option value="<?php echo htmlspecialchars($subject); ?>"><?php echo htmlspecialchars($subject); ?></option>
                                <?php endforeach; ?>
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

                <!-- Assignments Card View -->
                <div id="cardView" class="row">
                    <?php foreach($assignments as $assignment): ?>
                    <div class="col-md-6 col-xl-4 assignment-item" 
                         data-type="<?php echo $assignment['type']; ?>" 
                         data-status="<?php echo $assignment['status']; ?>"
                         data-subject="<?php echo $assignment['subject']; ?>">
                        <div class="assignment-card">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h5 class="mb-1"><?php echo htmlspecialchars($assignment['title']); ?></h5>
                                    <p class="text-muted mb-0"><?php echo htmlspecialchars($assignment['subject']); ?></p>
                                </div>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="#" onclick="viewAssignment(<?php echo $assignment['id']; ?>)">
                                            <i class="fas fa-eye"></i> View Details</a></li>
                                        <li><a class="dropdown-item" href="#" onclick="editAssignment(<?php echo $assignment['id']; ?>)">
                                            <i class="fas fa-edit"></i> Edit</a></li>
                                        <li><a class="dropdown-item" href="#" onclick="duplicateAssignment(<?php echo $assignment['id']; ?>)">
                                            <i class="fas fa-copy"></i> Duplicate</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item text-danger" href="#" onclick="deleteAssignment(<?php echo $assignment['id']; ?>)">
                                            <i class="fas fa-trash"></i> Delete</a></li>
                                    </ul>
                                </div>
                            </div>

                            <!-- Assignment Type and Status -->
                            <div class="mb-3">
                                <span class="assignment-type type-<?php echo $assignment['type']; ?>">
                                    <?php echo ucfirst($assignment['type']); ?>
                                </span>
                                <span class="status-badge status-<?php echo $assignment['status']; ?> ms-2">
                                    <?php echo ucfirst($assignment['status']); ?>
                                </span>
                            </div>

                            <!-- Due Date -->
                            <div class="due-date mb-3">
                                <i class="fas fa-calendar-alt"></i>
                                <span class="<?php 
                                    $dueDate = strtotime($assignment['dueDate']);
                                    $today = strtotime(date('Y-m-d'));
                                    $daysDiff = ($dueDate - $today) / (60 * 60 * 24);
                                    
                                    if ($daysDiff < 0) echo 'text-danger';
                                    elseif ($daysDiff <= 1) echo 'due-today';
                                    elseif ($daysDiff <= 3) echo 'due-soon';
                                    else echo 'due-future';
                                ?>">
                                    Due: <?php echo date('M j, Y', strtotime($assignment['dueDate'])); ?>
                                    <?php if($daysDiff < 0): ?>
                                        (Overdue)
                                    <?php elseif($daysDiff <= 1): ?>
                                        (Today)
                                    <?php elseif($daysDiff <= 3): ?>
                                        (<?php echo ceil($daysDiff); ?> days)
                                    <?php endif; ?>
                                </span>
                            </div>

                            <!-- Assignment Details -->
                            <div class="assignment-details">
                                <div class="row mb-2">
                                    <div class="col-6">
                                        <small class="text-muted">Points:</small><br>
                                        <strong><?php echo $assignment['totalPoints']; ?></strong>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">Class:</small><br>
                                        <strong><?php echo htmlspecialchars($assignment['grade']); ?></strong>
                                    </div>
                                </div>
                                <div class="row mb-2">
                                    <div class="col-6">
                                        <small class="text-muted">Assigned:</small><br>
                                        <strong><?php echo $assignment['studentsAssigned']; ?></strong>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">Submitted:</small><br>
                                        <strong><?php echo $assignment['studentsSubmitted']; ?></strong>
                                    </div>
                                </div>
                                
                                <!-- Progress Bar -->
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Completion Rate</small>
                                        <small><?php echo $assignment['studentsAssigned'] > 0 ? round(($assignment['studentsSubmitted'] / $assignment['studentsAssigned']) * 100) : 0; ?>%</small>
                                    </div>
                                    <div class="progress-custom">
                                        <div class="progress-bar-custom" style="width: <?php echo $assignment['studentsAssigned'] > 0 ? ($assignment['studentsSubmitted'] / $assignment['studentsAssigned']) * 100 : 0; ?>%"></div>
                                    </div>
                                </div>

                                <!-- Difficulty -->
                                <div class="mb-2">
                                    <small class="text-muted">Difficulty:</small>
                                    <div class="difficulty">
                                        <?php 
                                        $difficultyLevel = $assignment['difficulty'] === 'easy' ? 1 : ($assignment['difficulty'] === 'medium' ? 2 : 3);
                                        for($i = 1; $i <= 3; $i++): 
                                        ?>
                                        <i class="fas fa-star difficulty-star <?php echo $i <= $difficultyLevel ? '' : 'empty'; ?>"></i>
                                        <?php endfor; ?>
                                        <span class="ms-1"><?php echo ucfirst($assignment['difficulty']); ?></span>
                                    </div>
                                </div>

                                <?php if($assignment['averageScore']): ?>
                                <div class="mb-2">
                                    <small class="text-muted">Average Score:</small><br>
                                    <strong><?php echo $assignment['averageScore']; ?>%</strong>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Quick Actions -->
                            <div class="text-center mt-3">
                                <?php if($assignment['studentsSubmitted'] > $assignment['studentsGraded']): ?>
                                <button class="quick-action-btn btn-grade" onclick="gradeAssignment(<?php echo $assignment['id']; ?>)">
                                    <i class="fas fa-check-circle"></i> Grade (<?php echo $assignment['studentsSubmitted'] - $assignment['studentsGraded']; ?>)
                                </button>
                                <?php endif; ?>
                                <button class="quick-action-btn" onclick="viewSubmissions(<?php echo $assignment['id']; ?>)">
                                    <i class="fas fa-eye"></i> Submissions
                                </button>
                                <button class="quick-action-btn btn-edit" onclick="editAssignment(<?php echo $assignment['id']; ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Assignments List View (Hidden by default) -->
                <div id="listView" class="assignment-table" style="display: none;">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Assignment</th>
                                <th>Type</th>
                                <th>Subject</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Progress</th>
                                <th>Points</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($assignments as $assignment): ?>
                            <tr class="assignment-item" 
                                data-type="<?php echo $assignment['type']; ?>" 
                                data-status="<?php echo $assignment['status']; ?>"
                                data-subject="<?php echo $assignment['subject']; ?>">
                                <td>
                                    <strong><?php echo htmlspecialchars($assignment['title']); ?></strong>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($assignment['grade']); ?></small>
                                </td>
                                <td>
                                    <span class="assignment-type type-<?php echo $assignment['type']; ?>">
                                        <?php echo ucfirst($assignment['type']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($assignment['subject']); ?></td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($assignment['dueDate'])); ?>
                                    <br><small class="text-muted"><?php echo date('g:i A', strtotime($assignment['dueDate'])); ?></small>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $assignment['status']; ?>">
                                        <?php echo ucfirst($assignment['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="progress-custom" style="width: 100px;">
                                        <div class="progress-bar-custom" style="width: <?php echo $assignment['studentsAssigned'] > 0 ? ($assignment['studentsSubmitted'] / $assignment['studentsAssigned']) * 100 : 0; ?>%"></div>
                                    </div>
                                    <small><?php echo $assignment['studentsSubmitted']; ?>/<?php echo $assignment['studentsAssigned']; ?></small>
                                </td>
                                <td><strong><?php echo $assignment['totalPoints']; ?></strong></td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewAssignment(<?php echo $assignment['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-success" onclick="editAssignment(<?php echo $assignment['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if($assignment['studentsSubmitted'] > $assignment['studentsGraded']): ?>
                                        <button class="btn btn-sm btn-outline-warning" onclick="gradeAssignment(<?php echo $assignment['id']; ?>)">
                                            <i class="fas fa-check-circle"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Create Assignment Modal -->
    <div class="modal fade" id="createAssignmentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Assignment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="createAssignmentForm" method="POST" action="create_assignment.php">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">Assignment Title</label>
                                    <input type="text" name="assignmentName" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Type</label>
                                    <select name="assignmentType" class="form-select" required>
                                        <option value="">Select Type</option>
                                        <option value="quiz">Quiz</option>
                                        <option value="homework">Homework</option>
                                        <option value="exam">Exam</option>
                                        <option value="project">Project</option>
                                        <option value="challenge">Challenge</option>
                                        <option value="review">Review</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Subject</label>
                                    <select name="subjectID" class="form-select" required>
                                        <?php
                                        // Fetch subjects from database
                                        $subjectQuery = "SELECT subjectID, subjectName FROM subjects";
                                        $subjectResult = $dbh->query($subjectQuery);
                                        while($subject = $subjectResult->fetch(PDO::FETCH_ASSOC)):
                                        ?>
                                        <option value="<?php echo $subject['subjectID']; ?>"><?php echo htmlspecialchars($subject['subjectName']); ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Weight Percentage</label>
                                    <input type="number" name="weightPercentage" class="form-control" min="0" max="100" step="0.1" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Due Date</label>
                                    <input type="date" name="dueDate" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Total Points</label>
                                    <input type="number" name="totalPoints" class="form-control" min="1" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Assignment description..."></textarea>
                        </div>
                        <input type="hidden" name="teacherID" value="<?php echo $teacherID; ?>">
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="createAssignmentForm" class="btn btn-primary">Create Assignment</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Search functionality
        document.getElementById('searchAssignment').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            filterAssignments();
        });

        // Filter functionality
        document.getElementById('filterType').addEventListener('change', filterAssignments);
        document.getElementById('filterStatus').addEventListener('change', filterAssignments);
        document.getElementById('filterSubject').addEventListener('change', filterAssignments);

        function filterAssignments() {
            const searchTerm = document.getElementById('searchAssignment').value.toLowerCase();
            const typeFilter = document.getElementById('filterType').value;
            const statusFilter = document.getElementById('filterStatus').value;
            const subjectFilter = document.getElementById('filterSubject').value;

            document.querySelectorAll('.assignment-item').forEach(item => {
                const itemText = item.textContent.toLowerCase();
                const type = item.dataset.type;
                const status = item.dataset.status;
                const subject = item.dataset.subject;

                const matchesSearch = itemText.includes(searchTerm);
                const matchesType = !typeFilter || type === typeFilter;
                const matchesStatus = !statusFilter || status === statusFilter;
                const matchesSubject = !subjectFilter || subject === subjectFilter;

                if (matchesSearch && matchesType && matchesStatus && matchesSubject) {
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

        // Assignment actions
        function viewAssignment(id) {
            window.location.href = `view_assignment.php?id=${id}`;
        }

        function editAssignment(id) {
            window.location.href = `edit_assignment.php?id=${id}`;
        }

        function duplicateAssignment(id) {
            if (confirm('Are you sure you want to duplicate this assignment?')) {
                window.location.href = `duplicate_assignment.php?id=${id}`;
            }
        }

        function deleteAssignment(id) {
            if (confirm('Are you sure you want to delete this assignment? This action cannot be undone.')) {
                window.location.href = `delete_assignment.php?id=${id}`;
            }
        }

        function gradeAssignment(id) {
            window.location.href = `grade_assignment.php?id=${id}`;
        }

        function viewSubmissions(id) {
            window.location.href = `view_submissions.php?id=${id}`;
        }
    </script>
</body>
</html>