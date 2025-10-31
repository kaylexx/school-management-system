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
$attendanceStats = [];
$detailedAttendance = [];
$monthFilter = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$subjectFilter = isset($_GET['subject']) ? $_GET['subject'] : 'all';

try {
    // Get overall attendance statistics
    $sql = "SELECT 
            COUNT(*) as totalClasses,
            COUNT(CASE WHEN a.status = 'present' THEN 1 END) as presentCount,
            COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absentCount,
            COUNT(CASE WHEN a.status = 'late' THEN 1 END) as lateCount
            FROM attendance a
            WHERE a.studentID = :studentID";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $attendanceStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Calculate percentages
    $totalClasses = $attendanceStats['totalClasses'] ?? 0;
    $presentCount = $attendanceStats['presentCount'] ?? 0;
    $absentCount = $attendanceStats['absentCount'] ?? 0;
    $lateCount = $attendanceStats['lateCount'] ?? 0;

    $presentPercentage = $totalClasses > 0 ? round(($presentCount / $totalClasses) * 100, 1) : 0;
    $absentPercentage = $totalClasses > 0 ? round(($absentCount / $totalClasses) * 100, 1) : 0;
    $latePercentage = $totalClasses > 0 ? round(($lateCount / $totalClasses) * 100, 1) : 0;

    // Get attendance by subject
    $sql = "SELECT 
            s.subjectName,
            s.subjectID,
            COUNT(*) as totalClasses,
            COUNT(CASE WHEN a.status = 'present' THEN 1 END) as presentCount,
            COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absentCount,
            COUNT(CASE WHEN a.status = 'late' THEN 1 END) as lateCount
            FROM attendance a
            LEFT JOIN subjects s ON a.classID = s.subjectID
            WHERE a.studentID = :studentID
            GROUP BY s.subjectID, s.subjectName
            ORDER BY s.subjectName";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $subjectAttendance = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Build detailed attendance query with filters
    $detailSql = "SELECT a.*, s.subjectName, s.subjectCode
                  FROM attendance a
                  LEFT JOIN subjects s ON a.classID = s.subjectID
                  WHERE a.studentID = :studentID";
    
    $params = [':studentID' => $studentID];
    
    if ($monthFilter !== 'all') {
        $detailSql .= " AND DATE_FORMAT(a.date, '%Y-%m') = :monthFilter";
        $params[':monthFilter'] = $monthFilter;
    }
    
    if ($subjectFilter !== 'all') {
        $detailSql .= " AND s.subjectID = :subjectFilter";
        $params[':subjectFilter'] = $subjectFilter;
    }
    
    $detailSql .= " ORDER BY a.date DESC, a.period";
    
    $stmt = $dbh->prepare($detailSql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $detailedAttendance = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get available months for filter
    $sql = "SELECT DISTINCT DATE_FORMAT(date, '%Y-%m') as month, DATE_FORMAT(date, '%M %Y') as monthName
            FROM attendance 
            WHERE studentID = :studentID 
            ORDER BY month DESC";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $availableMonths = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get subjects for filter
    $sql = "SELECT DISTINCT s.subjectID, s.subjectName
            FROM attendance a
            LEFT JOIN subjects s ON a.classID = s.subjectID
            WHERE a.studentID = :studentID AND s.subjectName IS NOT NULL
            ORDER BY s.subjectName";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $availableSubjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    error_log("Student Attendance DB Error: " . $e->getMessage());
    $attendanceStats = [];
    $detailedAttendance = [];
    $subjectAttendance = [];
    $availableMonths = [];
    $availableSubjects = [];
}

// Helper function to get status badge class
function getStatusBadgeClass($status) {
    switch(strtolower($status)) {
        case 'present': return 'bg-success';
        case 'absent': return 'bg-danger';
        case 'late': return 'bg-warning';
        default: return 'bg-secondary';
    }
}

// Helper function to get status icon
function getStatusIcon($status) {
    switch(strtolower($status)) {
        case 'present': return 'fas fa-check';
        case 'absent': return 'fas fa-times';
        case 'late': return 'fas fa-clock';
        default: return 'fas fa-question';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>My Attendance - Baltimore School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/modern-dashboard.css" rel="stylesheet">
    <link href="assets/css/modern-attendance.css" rel="stylesheet">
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

        .attendance-calendar {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
            margin-top: 1rem;
        }

        .calendar-day {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .calendar-day.present { background-color: var(--success-color); color: white; }
        .calendar-day.absent { background-color: var(--danger-color); color: white; }
        .calendar-day.late { background-color: var(--warning-color); color: black; }
        .calendar-day.no-class { background-color: #e9ecef; color: #6c757d; }

        .table th {
            background-color: var(--student-primary);
            color: white;
            border: none;
        }

        .progress-circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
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
                            <a class="nav-link active" href="attendance.php">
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
                <div class="attendance-page-header fade-in-up">
                    <div class="page-title-section">
                        <h1>
                            <span>📅</span>
                            My Attendance
                        </h1>
                        <p>Track your class attendance record</p>
                    </div>

                    <div class="main-attendance-circle">
                        <svg class="attendance-circle-svg" viewBox="0 0 200 200">
                            <defs>
                                <linearGradient id="attendanceGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" style="stop-color:#17a2b8;stop-opacity:1" />
                                    <stop offset="100%" style="stop-color:#20c997;stop-opacity:1" />
                                </linearGradient>
                            </defs>
                            <circle class="circle-bg" cx="100" cy="100" r="90"></circle>
                            <circle class="circle-progress" cx="100" cy="100" r="90"
                                    style="--attendance-percent: <?php echo $presentPercentage; ?>"></circle>
                        </svg>
                        <div class="attendance-circle-content">
                            <div class="main-attendance-number"><?php echo number_format($presentPercentage, 1); ?>%</div>
                            <div class="main-attendance-label">Overall Attendance</div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Row -->
                <div class="attendance-stats-grid fade-in-up">
                    <!-- Present Card -->
                    <div class="modern-attendance-stat-card present delay-1">
                        <div class="stat-card-icon">✅</div>
                        <div class="stat-card-number"><?php echo $presentCount; ?></div>
                        <div class="stat-card-label">Present</div>
                        <div class="stat-card-description"><?php echo number_format($presentPercentage, 1); ?>% of classes</div>
                    </div>

                    <!-- Absent Card -->
                    <div class="modern-attendance-stat-card absent delay-2">
                        <div class="stat-card-icon">❌</div>
                        <div class="stat-card-number"><?php echo $absentCount; ?></div>
                        <div class="stat-card-label">Absent</div>
                        <div class="stat-card-description"><?php echo number_format($absentPercentage, 1); ?>% of classes</div>
                    </div>

                    <!-- Late Card -->
                    <div class="modern-attendance-stat-card late delay-3">
                        <div class="stat-card-icon">⏰</div>
                        <div class="stat-card-number"><?php echo $lateCount; ?></div>
                        <div class="stat-card-label">Late</div>
                        <div class="stat-card-description"><?php echo number_format($latePercentage, 1); ?>% of classes</div>
                    </div>

                    <!-- Total Card -->
                    <div class="modern-attendance-stat-card total delay-4">
                        <div class="stat-card-icon">📊</div>
                        <div class="stat-card-number"><?php echo $totalClasses; ?></div>
                        <div class="stat-card-label">Total Classes</div>
                        <div class="stat-card-description">All time</div>
                    </div>
                </div>

                <!-- Subject Attendance Overview -->
                <?php if(count($subjectAttendance) > 0): ?>
                <div class="subject-attendance-section fade-in-up">
                    <div class="section-header">
                        <h2 class="section-title">
                            <span>📚</span>
                            Attendance by Subject
                        </h2>
                    </div>

                    <div class="subject-attendance-grid">
                        <?php
                        $index = 0;
                        foreach($subjectAttendance as $subject):
                            $subjectTotal = $subject['totalClasses'];
                            $subjectPresent = $subject['presentCount'];
                            $subjectPercentage = $subjectTotal > 0 ? round(($subjectPresent / $subjectTotal) * 100, 1) : 0;
                            $circleClass = $subjectPercentage >= 80 ? 'high' : ($subjectPercentage >= 60 ? 'medium' : 'low');
                        ?>
                        <div class="modern-subject-attendance-card delay-<?php echo ($index % 4) + 1; ?>">
                            <div class="subject-attendance-header">
                                <div class="subject-name-section">
                                    <h3><?php echo htmlspecialchars($subject['subjectName'] ?: 'Unknown Subject'); ?></h3>
                                </div>
                                <div class="mini-attendance-circle">
                                    <svg class="mini-circle-svg" viewBox="0 0 80 80">
                                        <defs>
                                            <linearGradient id="greenGradient">
                                                <stop offset="0%" style="stop-color:#28a745" />
                                                <stop offset="100%" style="stop-color:#20c997" />
                                            </linearGradient>
                                            <linearGradient id="yellowGradient">
                                                <stop offset="0%" style="stop-color:#ffc107" />
                                                <stop offset="100%" style="stop-color:#ffdb4d" />
                                            </linearGradient>
                                            <linearGradient id="redGradient">
                                                <stop offset="0%" style="stop-color:#dc3545" />
                                                <stop offset="100%" style="stop-color:#ff6b6b" />
                                            </linearGradient>
                                        </defs>
                                        <circle class="mini-circle-bg" cx="40" cy="40" r="36"></circle>
                                        <circle class="mini-circle-progress <?php echo $circleClass; ?>" cx="40" cy="40" r="36"
                                        style="stroke-dashoffset: <?php echo 226.19 - (226.19 * $subjectPercentage / 100); ?>"></circle>
                                    </svg>
                                    <div class="mini-circle-content">
                                        <div class="mini-circle-percent"><?php echo number_format($subjectPercentage, 0); ?>%</div>
                                    </div>
                                </div>
                            </div>

                            <div class="subject-attendance-stats">
                                <div class="subject-stat-item present">
                                    <div class="subject-stat-number"><?php echo $subject['presentCount']; ?></div>
                                    <div class="subject-stat-label">Present</div>
                                </div>
                                <div class="subject-stat-item absent">
                                    <div class="subject-stat-number"><?php echo $subject['absentCount']; ?></div>
                                    <div class="subject-stat-label">Absent</div>
                                </div>
                                <div class="subject-stat-item late">
                                    <div class="subject-stat-number"><?php echo $subject['lateCount']; ?></div>
                                    <div class="subject-stat-label">Late</div>
                                </div>
                            </div>
                        </div>
                        <?php
                        $index++;
                        endforeach;
                        ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Filters -->
                <div class="filters-row fade-in-up">
                    <div class="filter-group">
                        <label class="filter-label" for="monthFilter">Filter by Month:</label>
                        <select id="monthFilter" class="modern-filter-select" onchange="applyFilters()">
                            <option value="all" <?php echo $monthFilter === 'all' ? 'selected' : ''; ?>>All Months</option>
                            <?php foreach($availableMonths as $month): ?>
                                <option value="<?php echo $month['month']; ?>"
                                        <?php echo $monthFilter === $month['month'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($month['monthName']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label class="filter-label" for="subjectFilter">Filter by Subject:</label>
                        <select id="subjectFilter" class="modern-filter-select" onchange="applyFilters()">
                            <option value="all" <?php echo $subjectFilter === 'all' ? 'selected' : ''; ?>>All Subjects</option>
                            <?php foreach($availableSubjects as $subject): ?>
                                <option value="<?php echo $subject['subjectID']; ?>"
                                        <?php echo $subjectFilter == $subject['subjectID'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($subject['subjectName']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Detailed Attendance Table -->
                <div class="attendance-table-section fade-in-up">
                    <div class="table-section-header">
                        <h2 class="table-section-title">
                            <span>📋</span>
                            Attendance Details
                        </h2>
                    </div>

                    <?php if(count($detailedAttendance) > 0): ?>
                        <table class="modern-attendance-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Subject</th>
                                    <th>Period</th>
                                    <th>Status</th>
                                    <th>Notes</th>
                                    <th>Marked At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($detailedAttendance as $record): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($record['subjectName'] ?: 'Unknown'); ?>
                                        <?php if($record['subjectCode']): ?>
                                            <br><small style="color: var(--text-muted);"><?php echo htmlspecialchars($record['subjectCode']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['period']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo strtolower($record['status']); ?>">
                                            <?php echo ucfirst($record['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['notes'] ?: '-'); ?></td>
                                    <td><?php echo date('g:i A', strtotime($record['marked_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> No attendance records found for the selected filters.
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function applyFilters() {
            const monthFilter = document.getElementById('monthFilter').value;
            const subjectFilter = document.getElementById('subjectFilter').value;
            
            let url = 'attendance.php?';
            const params = [];
            
            if (monthFilter !== 'all') {
                params.push('month=' + monthFilter);
            }
            
            if (subjectFilter !== 'all') {
                params.push('subject=' + subjectFilter);
            }
            
            if (params.length > 0) {
                url += params.join('&');
            }
            
            window.location.href = url;
        }
    </script>
</body>
</html>