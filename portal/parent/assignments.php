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

// Get all assignments for the student
$assignmentsSql = "SELECT a.*, s.subjectName, s.subjectCode,
                          CONCAT(u.firstName, ' ', u.surName) as teacherName,
                          sg.pointsEarned, sg.letterGrade, sg.percentage, 
                          sg.submittedDate, sg.gradedDate, sg.comments,
                          CASE 
                            WHEN sg.submittedDate IS NOT NULL THEN 'submitted'
                            WHEN a.dueDate < CURDATE() THEN 'overdue'
                            WHEN a.dueDate = CURDATE() THEN 'due_today'
                            WHEN DATEDIFF(a.dueDate, CURDATE()) <= 3 THEN 'due_soon'
                            ELSE 'upcoming'
                          END as status
                   FROM assignments a
                   JOIN subjects s ON a.subjectID = s.subjectID
                   LEFT JOIN usertable u ON s.teacherID = u.userID
                   LEFT JOIN student_subjects ss ON s.subjectID = ss.subjectID AND ss.studentID = :studentID
                   LEFT JOIN student_grades sg ON a.assignmentID = sg.assignmentID AND sg.studentID = :studentID
                   WHERE ss.status = 'active'
                   ORDER BY a.dueDate ASC, a.assignmentName";

$stmt = $dbh->prepare($assignmentsSql);
$stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
$stmt->execute();
$allAssignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Categorize assignments
$upcomingAssignments = [];
$submittedAssignments = [];
$overdueAssignments = [];
$completedAssignments = [];

$stats = [
    'total' => count($allAssignments),
    'completed' => 0,
    'pending' => 0,
    'overdue' => 0,
    'due_today' => 0
];

foreach($allAssignments as $assignment) {
    $stats['total']++;
    
    switch($assignment['status']) {
        case 'submitted':
            $submittedAssignments[] = $assignment;
            if($assignment['letterGrade']) {
                $completedAssignments[] = $assignment;
                $stats['completed']++;
            }
            break;
        case 'overdue':
            $overdueAssignments[] = $assignment;
            $stats['overdue']++;
            $stats['pending']++;
            break;
        case 'due_today':
            $upcomingAssignments[] = $assignment;
            $stats['due_today']++;
            $stats['pending']++;
            break;
        case 'due_soon':
        case 'upcoming':
            $upcomingAssignments[] = $assignment;
            $stats['pending']++;
            break;
    }
}

function getStatusBadge($status) {
    switch($status) {
        case 'submitted': return '<span class="badge bg-info">Submitted</span>';
        case 'overdue': return '<span class="badge bg-danger">Overdue</span>';
        case 'due_today': return '<span class="badge bg-warning">Due Today</span>';
        case 'due_soon': return '<span class="badge bg-warning">Due Soon</span>';
        case 'upcoming': return '<span class="badge bg-primary">Upcoming</span>';
        default: return '<span class="badge bg-secondary">Unknown</span>';
    }
}

function getAssignmentIcon($type) {
    $icons = [
        'quiz' => 'fa-question-circle',
        'test' => 'fa-file-alt',
        'homework' => 'fa-home',
        'project' => 'fa-project-diagram',
        'exam' => 'fa-clipboard-check',
        'essay' => 'fa-pen',
        'lab' => 'fa-flask',
        'presentation' => 'fa-presentation'
    ];
    return isset($icons[$type]) ? $icons[$type] : 'fa-tasks';
}

function getSubjectColor($subject) {
    $colors = [
        'Mathematics' => 'primary',
        'English Language Arts' => 'success',
        'Science' => 'info',
        'History' => 'warning'
    ];
    return isset($colors[$subject]) ? $colors[$subject] : 'secondary';
}

function formatDaysUntilDue($dueDate) {
    $today = new DateTime();
    $due = new DateTime($dueDate);
    $diff = $today->diff($due);
    
    if($due < $today) {
        return $diff->days . ' days overdue';
    } elseif($diff->days == 0) {
        return 'Due today';
    } elseif($diff->days == 1) {
        return 'Due tomorrow';
    } else {
        return 'Due in ' . $diff->days . ' days';
    }
}

// Get unique subjects for filtering
$subjects = [];
foreach($allAssignments as $assignment) {
    if(!in_array($assignment['subjectName'], $subjects)) {
        $subjects[] = $assignment['subjectName'];
    }
}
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

        /* Assignment Cards */
        .assignment-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
            border-left: 5px solid transparent;
        }

        .assignment-card:hover {
            transform: translateY(-5px);
        }

        .assignment-card.overdue {
            border-left-color: #dc3545;
            background: linear-gradient(135deg, #f8d7da 0%, #ffffff 100%);
        }

        .assignment-card.due-today {
            border-left-color: #ffc107;
            background: linear-gradient(135deg, #fff3cd 0%, #ffffff 100%);
        }

        .assignment-card.completed {
            border-left-color: #28a745;
            background: linear-gradient(135deg, #d4edda 0%, #ffffff 100%);
        }

        /* Assignment Icons */
        .assignment-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
            margin-right: 1rem;
        }

        /* Statistics Cards */
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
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

        /* Filter Tabs */
        .filter-tabs {
            background: white;
            border-radius: 15px;
            padding: 1rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
        }

        .filter-btn {
            background: transparent;
            border: 2px solid #e3e6f0;
            color: #5a5c69;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            transition: all 0.3s;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
            cursor: pointer;
        }

        .filter-btn:hover, .filter-btn.active {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        /* Assignment List */
        .assignment-list {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
        }

        .assignment-item {
            padding: 1.5rem;
            border-bottom: 1px solid #e3e6f0;
            transition: all 0.3s;
            cursor: pointer;
        }

        .assignment-item:hover {
            background: #f8f9fc;
        }

        .assignment-item:last-child {
            border-bottom: none;
        }

        /* Priority Indicators */
        .priority-high {
            border-left: 4px solid #dc3545;
        }

        .priority-medium {
            border-left: 4px solid #ffc107;
        }

        .priority-low {
            border-left: 4px solid #28a745;
        }

        /* Grade Display */
        .grade-display {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.875rem;
            font-weight: bold;
            color: white;
        }

        .grade-a { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .grade-b { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .grade-c { background: linear-gradient(135deg, #feca57 0%, #ff9ff3 100%); }



        /* Calendar View */
        .calendar-view {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
        }

        .calendar-day {
            aspect-ratio: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border: 1px solid #e3e6f0;
            border-radius: 8px;
            padding: 0.5rem;
            margin: 0.25rem;
            transition: all 0.3s;
            cursor: pointer;
        }

        .calendar-day:hover {
            background: #f8f9fc;
        }

        .calendar-day.has-assignments {
            background: var(--primary-color);
            color: white;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            
            .main-content {
                margin-left: 0 !important;
            }

            .assignment-card {
                padding: 1rem;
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
                            <a class="nav-link" href="grades.php">
                                <i class="fas fa-chart-line"></i> Grades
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
                    <h2>Assignments</h2>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary">
                            <i class="fas fa-calendar"></i> Calendar View
                        </button>
                    </div>
                </div>

                <!-- Student Info Bar -->
                <div class="alert alert-light d-flex justify-content-between align-items-center">
                    <div>
                        <strong>Student:</strong> <?php echo $studentData ? htmlspecialchars($studentData['firstName'] . ' ' . $studentData['surName']) : 'John Johnson'; ?>
                        <span class="ms-3"><strong>Grade:</strong> <?php echo $studentData ? htmlspecialchars($studentData['gradeName']) : '10th Grade'; ?></span>
                        <span class="ms-3"><strong>Academic Year:</strong> 2024-2025</span>
                        <span class="ms-3"><strong>Total Assignments:</strong> <?php echo $stats['total']; ?></span>
                    </div>
                </div>

                <!-- Assignment Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo $stats['completed']; ?></div>
                            <div class="stat-label">Completed</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $stats['pending']; ?></div>
                            <div class="stat-label">Pending</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-danger"><?php echo $stats['overdue']; ?></div>
                            <div class="stat-label">Overdue</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $stats['due_today']; ?></div>
                            <div class="stat-label">Due Today</div>
                        </div>
                    </div>
                </div>

                <!-- Filter Tabs -->
                <div class="filter-tabs">
                    <h6 class="mb-3">Filter Assignments</h6>
                    <div>
                        <button class="filter-btn active" data-filter="all">All Assignments</button>
                        <button class="filter-btn" data-filter="upcoming">Upcoming</button>
                        <button class="filter-btn" data-filter="submitted">Submitted</button>
                        <button class="filter-btn" data-filter="overdue">Overdue</button>
                        <button class="filter-btn" data-filter="completed">Completed</button>
                    </div>
                    <div class="mt-2">
                        <strong>By Subject:</strong>
                        <?php foreach($subjects as $subject): ?>
                        <button class="filter-btn" data-filter="<?php echo strtolower(str_replace(' ', '-', $subject)); ?>">
                            <?php echo htmlspecialchars($subject); ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Priority Assignments -->
                <?php if(count($overdueAssignments) > 0 || $stats['due_today'] > 0): ?>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-danger">
                                    <i class="fas fa-exclamation-triangle"></i> Priority Assignments
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php 
                                    $priorityAssignments = array_merge($overdueAssignments, array_filter($upcomingAssignments, function($a) { return $a['status'] == 'due_today'; }));
                                    foreach(array_slice($priorityAssignments, 0, 4) as $assignment): 
                                    ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="assignment-card <?php echo $assignment['status'] == 'overdue' ? 'overdue' : 'due-today'; ?>">
                                            <div class="d-flex align-items-center">
                                                <div class="assignment-icon bg-<?php echo getSubjectColor($assignment['subjectName']); ?>">
                                                    <i class="fas <?php echo getAssignmentIcon($assignment['assignmentType']); ?>"></i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($assignment['assignmentName']); ?></h6>
                                                    <p class="mb-0 text-muted">
                                                        <i class="fas fa-book me-1"></i><?php echo htmlspecialchars($assignment['subjectName']); ?>
                                                    </p>
                                                    <p class="mb-0 text-muted">
                                                        <i class="fas fa-calendar me-1"></i><?php echo formatDaysUntilDue($assignment['dueDate']); ?>
                                                    </p>
                                                </div>
                                                <div class="text-end">
                                                    <?php echo getStatusBadge($assignment['status']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- All Assignments List -->
                <div class="row">
                    <div class="col-12">
                        <div class="assignment-list">
                            <h5 class="p-3 mb-0 border-bottom">All Assignments</h5>
                            <?php if(count($allAssignments) > 0): ?>
                                <?php foreach($allAssignments as $assignment): ?>
                                <div class="assignment-item" data-status="<?php echo $assignment['status']; ?>" data-subject="<?php echo strtolower(str_replace(' ', '-', $assignment['subjectName'])); ?>">
                                    <div class="row align-items-center">
                                        <div class="col-md-1 text-center">
                                            <div class="assignment-icon bg-<?php echo getSubjectColor($assignment['subjectName']); ?>">
                                                <i class="fas <?php echo getAssignmentIcon($assignment['assignmentType']); ?>"></i>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($assignment['assignmentName']); ?></h6>
                                            <p class="mb-0 text-muted">
                                                <i class="fas fa-book me-1"></i><?php echo htmlspecialchars($assignment['subjectName']); ?>
                                                <span class="badge bg-secondary ms-2"><?php echo ucfirst($assignment['assignmentType']); ?></span>
                                            </p>
                                            <p class="mb-0 text-muted">
                                                <i class="fas fa-user-tie me-1"></i><?php echo htmlspecialchars($assignment['teacherName']); ?>
                                            </p>
                                        </div>
                                        <div class="col-md-2">
                                            <p class="mb-0"><strong>Due Date:</strong></p>
                                            <p class="mb-0"><?php echo date('M j, Y', strtotime($assignment['dueDate'])); ?></p>
                                            <small class="text-muted"><?php echo formatDaysUntilDue($assignment['dueDate']); ?></small>
                                        </div>
                                        <div class="col-md-2 text-center">
                                            <p class="mb-0"><strong>Points:</strong></p>
                                            <p class="mb-0"><?php echo $assignment['totalPoints']; ?> pts</p>
                                            <small class="text-muted"><?php echo $assignment['weightPercentage']; ?>% weight</small>
                                        </div>
                                        <div class="col-md-2 text-center">
                                            <?php if($assignment['letterGrade']): ?>
                                                <div class="grade-display grade-<?php echo strtolower(substr($assignment['letterGrade'], 0, 1)); ?> mx-auto">
                                                    <?php echo $assignment['letterGrade']; ?>
                                                </div>
                                                <small class="text-muted"><?php echo $assignment['percentage']; ?>%</small>
                                            <?php else: ?>
                                                <span class="text-muted">Not graded</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-1 text-end">
                                            <?php echo getStatusBadge($assignment['status']); ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-tasks fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No assignments found</h5>
                                <p class="text-muted">Assignments will appear here when they are added by teachers.</p>
                            </div>
                            <?php endif; ?>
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
                const items = document.querySelectorAll('.assignment-item');
                
                items.forEach(item => {
                    const status = item.dataset.status;
                    const subject = item.dataset.subject;
                    
                    let show = false;
                    
                    if(filter === 'all') {
                        show = true;
                    } else if(filter === 'upcoming') {
                        show = ['upcoming', 'due_soon', 'due_today'].includes(status);
                    } else if(filter === 'submitted') {
                        show = status === 'submitted';
                    } else if(filter === 'overdue') {
                        show = status === 'overdue';
                    } else if(filter === 'completed') {
                        show = status === 'submitted' && item.querySelector('.grade-display');
                    } else if(subject === filter) {
                        show = true;
                    }
                    
                    item.style.display = show ? '' : 'none';
                });
            });
        });



        // Assignment item click functionality
        document.querySelectorAll('.assignment-item').forEach(item => {
            item.addEventListener('click', function() {
                // In a real application, this would show assignment details
                const title = this.querySelector('h6').textContent;
                alert(`Assignment details for: ${title}\n\nThis would show full assignment description, requirements, and submission history.`);
            });
        });
    </script>
</body>
</html>