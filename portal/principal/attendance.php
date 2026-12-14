<?php
require_once __DIR__ . '/../lib/auth.php';
require_role(ROLE_PRINCIPAL);

// Database connection - using your existing config
require_once('../../essentials/config.php');

// Get current date and period info
$currentDate = date('Y-m-d');
$currentMonth = date('Y-m');
$currentYear = date('Y');

// Initialize variables
$todayStats = [];
$weeklyStats = [];
$monthlyStats = [];
$classAttendance = [];
$chronicAbsentees = [];
$attendanceTrends = [];
$recentActivity = [];
$periodAttendance = [];

// Function to get current period
function getCurrentPeriod() {
    $currentHour = date('H');
    $currentMinute = date('i');
    $currentTime = $currentHour * 60 + $currentMinute;
    
    if ($currentTime >= 480 && $currentTime < 540) return '1st';
    elseif ($currentTime >= 555 && $currentTime < 615) return '2nd';
    elseif ($currentTime >= 630 && $currentTime < 690) return '3rd';
    elseif ($currentTime >= 735 && $currentTime < 795) return '4th';
    else return 'Break';
}

$currentPeriod = getCurrentPeriod();

try {
    // Today's Attendance Statistics
    $sql = "SELECT 
                COUNT(*) as total_records,
                COUNT(CASE WHEN status = 'present' THEN 1 END) as present_count,
                COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_count,
                COUNT(CASE WHEN status = 'late' THEN 1 END) as late_count,
                ROUND((COUNT(CASE WHEN status = 'present' THEN 1 END) / COUNT(*)) * 100, 1) as attendance_rate
            FROM attendance 
            WHERE date = CURDATE()";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $todayStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Weekly Attendance Statistics
    $sql = "SELECT 
                COUNT(*) as total_records,
                COUNT(CASE WHEN status = 'present' THEN 1 END) as present_count,
                COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_count,
                COUNT(CASE WHEN status = 'late' THEN 1 END) as late_count,
                ROUND((COUNT(CASE WHEN status = 'present' THEN 1 END) / COUNT(*)) * 100, 1) as attendance_rate
            FROM attendance 
            WHERE date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $weeklyStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Monthly Attendance Statistics
    $sql = "SELECT 
                COUNT(*) as total_records,
                COUNT(CASE WHEN status = 'present' THEN 1 END) as present_count,
                COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_count,
                COUNT(CASE WHEN status = 'late' THEN 1 END) as late_count,
                ROUND((COUNT(CASE WHEN status = 'present' THEN 1 END) / COUNT(*)) * 100, 1) as attendance_rate
            FROM attendance 
            WHERE date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $monthlyStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Class-by-Class Attendance (Today)
    $sql = "SELECT 
                a.classID,
                CONCAT('Class ', a.classID) as className,
                COUNT(*) as total_students,
                COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present_count,
                COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent_count,
                COUNT(CASE WHEN a.status = 'late' THEN 1 END) as late_count,
                ROUND((COUNT(CASE WHEN a.status = 'present' THEN 1 END) / COUNT(*)) * 100, 1) as attendance_rate
            FROM attendance a
            WHERE a.date = CURDATE()
            GROUP BY a.classID
            ORDER BY attendance_rate DESC";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $classAttendance = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Chronic Absentees (Students with >20% absence in last 30 days)
    $sql = "SELECT 
                u.firstName,
                u.surName,
                st.gradeID,
                COUNT(*) as total_days,
                COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent_days,
                ROUND((COUNT(CASE WHEN a.status = 'absent' THEN 1 END) / COUNT(*)) * 100, 1) as absence_rate,
                MAX(a.date) as last_absence
            FROM attendance a
            JOIN student st ON a.studentID = st.studentID
            JOIN usertable u ON st.studentID = u.userID
            WHERE a.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY a.studentID, u.firstName, u.surName, st.gradeID
            HAVING absence_rate > 20
            ORDER BY absence_rate DESC
            LIMIT 20";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $chronicAbsentees = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Weekly Attendance Trends (Last 7 days)
    $sql = "SELECT 
                a.date,
                DAYNAME(a.date) as day_name,
                COUNT(*) as total_records,
                COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present_count,
                ROUND((COUNT(CASE WHEN a.status = 'present' THEN 1 END) / COUNT(*)) * 100, 1) as attendance_rate
            FROM attendance a
            WHERE a.date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            GROUP BY a.date, DAYNAME(a.date)
            ORDER BY a.date ASC";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $attendanceTrends = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Recent Attendance Activity
    $sql = "SELECT 
                u.firstName,
                u.surName,
                a.status,
                a.date,
                a.period,
                a.notes,
                a.marked_at,
                CONCAT('Class ', a.classID) as className
            FROM attendance a
            JOIN student st ON a.studentID = st.studentID
            JOIN usertable u ON st.studentID = u.userID
            WHERE a.marked_at >= DATE_SUB(NOW(), INTERVAL 2 HOUR)
            ORDER BY a.marked_at DESC
            LIMIT 15";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $recentActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Today's Period-by-Period Attendance
    $sql = "SELECT 
                a.period,
                COUNT(*) as total_records,
                COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present_count,
                COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent_count,
                COUNT(CASE WHEN a.status = 'late' THEN 1 END) as late_count,
                ROUND((COUNT(CASE WHEN a.status = 'present' THEN 1 END) / COUNT(*)) * 100, 1) as attendance_rate
            FROM attendance a
            WHERE a.date = CURDATE()
            GROUP BY a.period
            ORDER BY 
                CASE a.period
                    WHEN '1st' THEN 1
                    WHEN '2nd' THEN 2
                    WHEN '3rd' THEN 3
                    WHEN '4th' THEN 4
                    ELSE 5
                END";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $periodAttendance = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    error_log("Attendance DB Error: " . $e->getMessage());
    // Initialize empty arrays to prevent errors
    $todayStats = ['total_records' => 0, 'present_count' => 0, 'absent_count' => 0, 'late_count' => 0, 'attendance_rate' => 0];
    $weeklyStats = ['total_records' => 0, 'present_count' => 0, 'absent_count' => 0, 'late_count' => 0, 'attendance_rate' => 0];
    $monthlyStats = ['total_records' => 0, 'present_count' => 0, 'absent_count' => 0, 'late_count' => 0, 'attendance_rate' => 0];
    $classAttendance = [];
    $chronicAbsentees = [];
    $attendanceTrends = [];
    $recentActivity = [];
    $periodAttendance = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Management - Principal Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-purple: #8b5cf6;
            --light-purple: #a78bfa;
            --dark-purple: #7c3aed;
            --bg-light: #f8fafc;
            --success-green: #10b981;
            --warning-yellow: #f59e0b;
            --danger-red: #ef4444;
        }

        body {
            background-color: var(--bg-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .sidebar {
            background: linear-gradient(180deg, var(--primary-purple) 0%, var(--dark-purple) 100%);
            min-height: 100vh;
            width: 250px;
            position: fixed;
            left: 0;
            top: 0;
            color: white;
            padding: 20px 0;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
        }

        .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 5px 15px;
            transition: all 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            background-color: rgba(255,255,255,0.1);
            color: white;
        }

        .attendance-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border: none;
            margin-bottom: 20px;
            transition: transform 0.3s ease;
        }

        .attendance-card:hover {
            transform: translateY(-2px);
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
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
        }

        .stat-card.today::before { background: var(--success-green); }
        .stat-card.weekly::before { background: var(--primary-purple); }
        .stat-card.monthly::before { background: var(--warning-yellow); }

        .stat-value {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-present { background-color: #dcfce7; color: #166534; }
        .status-absent { background-color: #fee2e2; color: #991b1b; }
        .status-late { background-color: #fef3c7; color: #92400e; }

        .attendance-meter {
            height: 8px;
            background-color: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
            margin: 10px 0;
        }

        .attendance-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.8s ease;
        }

        .fill-excellent { background: linear-gradient(90deg, var(--success-green), #059669); }
        .fill-good { background: linear-gradient(90deg, var(--primary-purple), var(--light-purple)); }
        .fill-warning { background: linear-gradient(90deg, var(--warning-yellow), #d97706); }
        .fill-poor { background: linear-gradient(90deg, var(--danger-red), #dc2626); }

        .period-card {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--primary-purple);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .period-card.current {
            border-left-color: var(--success-green);
            background: linear-gradient(135deg, #ecfdf5, #ffffff);
        }

        .activity-item {
            display: flex;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e5e7eb;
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
            font-size: 1.2rem;
        }

        .activity-present { background: #dcfce7; color: #166534; }
        .activity-absent { background: #fee2e2; color: #991b1b; }
        .activity-late { background: #fef3c7; color: #92400e; }

        .chart-container {
            position: relative;
            height: 300px;
            margin: 20px 0;
        }

        .alert-banner {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            border: 1px solid #f87171;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 20px;
            color: #991b1b;
        }

        .quick-action-btn {
            background: linear-gradient(135deg, var(--primary-purple), var(--light-purple));
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 8px;
            transition: all 0.3s;
            text-decoration: none;
            display: block;
            text-align: center;
            margin-bottom: 1rem;
        }

        .quick-action-btn:hover {
            transform: scale(1.02);
            color: white;
            text-decoration: none;
        }

        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
        }

        .attendance-rate-display {
            font-size: 1.2rem;
            font-weight: bold;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-align: center;
            margin: 0.5rem 0;
        }

        .rate-excellent { background: #dcfce7; color: #166534; }
        .rate-good { background: #dbeafe; color: #1e40af; }
        .rate-warning { background: #fef3c7; color: #92400e; }
        .rate-poor { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="text-center mb-4">
            <h4><i class="fas fa-school me-2"></i>Maryland Public School</h4>
            <p class="small">Principal Portal</p>
        </div>
        
        <nav class="nav flex-column">
            <a class="nav-link" href="index.php">
                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
            </a>
            <a class="nav-link" href="students.php">
                <i class="fas fa-user-graduate me-2"></i> Students
            </a>
            <a class="nav-link" href="teachers.php">
                <i class="fas fa-chalkboard-teacher me-2"></i> Teachers
            </a>
            <a class="nav-link" href="parents.php">
                <i class="fas fa-user-friends me-2"></i> Parents
            </a>
            <a class="nav-link" href="schedule.php">
                <i class="fas fa-calendar-alt me-2"></i> Schedule
            </a>
            <a class="nav-link" href="analytics.php">
                <i class="fas fa-chart-line me-2"></i> Analytics
            </a>
            <a class="nav-link active" href="attendance.php">
                <i class="fas fa-calendar-check me-2"></i> Attendance
            </a>
            <a class="nav-link" href="communications.php">
                <i class="fas fa-comments me-2"></i> Communications
            </a>
            <a class="nav-link" href="reports.php">
                <i class="fas fa-file-alt me-2"></i> Reports
            </a>
            <a class="nav-link" href="administration.php">
                <i class="fas fa-cogs me-2"></i> Administration
            </a>
            <a class="nav-link" href="profile.php">
                <i class="fas fa-user me-2"></i> Profile
            </a>
            <a class="nav-link" href="logout.php">
                <i class="fas fa-sign-out-alt me-2"></i> Logout
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1><i class="fas fa-calendar-check me-3"></i>Attendance Management</h1>
                <p class="text-muted">School-wide attendance monitoring and management</p>
            </div>
            <div class="text-end">
                <p class="mb-0"><strong><?php echo date('l, F j, Y'); ?></strong></p>
                <p class="mb-0 text-muted">Current Period: <span class="badge bg-success"><?php echo $currentPeriod; ?></span></p>
            </div>
        </div>

        <!-- Attendance Alerts -->
        <?php if(count($chronicAbsentees) > 5): ?>
        <div class="alert-banner">
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-triangle me-3" style="font-size: 1.5rem;"></i>
                <div>
                    <h6 class="mb-1">Chronic Absenteeism Alert</h6>
                    <p class="mb-0"><?php echo count($chronicAbsentees); ?> students have attendance rates below 80% in the last 30 days.</p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Attendance Statistics Summary -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stat-card today">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-value text-success"><?php echo $todayStats['attendance_rate'] ?? 0; ?>%</div>
                            <div class="stat-label">Today's Attendance</div>
                            <small class="text-muted">
                                <?php echo $todayStats['present_count'] ?? 0; ?> present, 
                                <?php echo $todayStats['absent_count'] ?? 0; ?> absent, 
                                <?php echo $todayStats['late_count'] ?? 0; ?> late
                            </small>
                        </div>
                        <div>
                            <i class="fas fa-calendar-day" style="font-size: 3rem; color: var(--success-green); opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card weekly">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-value" style="color: var(--primary-purple);"><?php echo $weeklyStats['attendance_rate'] ?? 0; ?>%</div>
                            <div class="stat-label">Weekly Average</div>
                            <small class="text-muted">
                                <?php echo $weeklyStats['total_records'] ?? 0; ?> total records
                            </small>
                        </div>
                        <div>
                            <i class="fas fa-calendar-week" style="font-size: 3rem; color: var(--primary-purple); opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card monthly">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-value text-warning"><?php echo $monthlyStats['attendance_rate'] ?? 0; ?>%</div>
                            <div class="stat-label">Monthly Average</div>
                            <small class="text-muted">
                                <?php echo $monthlyStats['total_records'] ?? 0; ?> total records
                            </small>
                        </div>
                        <div>
                            <i class="fas fa-calendar-alt" style="font-size: 3rem; color: var(--warning-yellow); opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts and Period Breakdown -->
        <div class="row">
            <!-- Weekly Attendance Trend -->
            <div class="col-md-8">
                <div class="card attendance-card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-line me-2"></i>Weekly Attendance Trend</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="attendanceTrendChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Today's Period Breakdown -->
            <div class="col-md-4">
                <div class="card attendance-card">
                    <div class="card-header">
                        <h5><i class="fas fa-clock me-2"></i>Today's Periods</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach($periodAttendance as $period): ?>
                        <div class="period-card <?php echo ($period['period'] == $currentPeriod) ? 'current' : ''; ?>">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1"><?php echo $period['period']; ?> Period 
                                        <?php if($period['period'] == $currentPeriod): ?>
                                            <span class="badge bg-success">Current</span>
                                        <?php endif; ?>
                                    </h6>
                                    <small class="text-muted"><?php echo $period['total_records']; ?> records</small>
                                </div>
                                <div class="text-end">
                                    <div class="attendance-rate-display <?php 
                                        $rate = $period['attendance_rate'];
                                        echo $rate >= 95 ? 'rate-excellent' : ($rate >= 90 ? 'rate-good' : ($rate >= 80 ? 'rate-warning' : 'rate-poor'));
                                    ?>">
                                        <?php echo $period['attendance_rate']; ?>%
                                    </div>
                                </div>
                            </div>
                            <div class="attendance-meter">
                                <div class="attendance-fill <?php 
                                    echo $rate >= 95 ? 'fill-excellent' : ($rate >= 90 ? 'fill-good' : ($rate >= 80 ? 'fill-warning' : 'fill-poor'));
                                ?>" style="width: <?php echo $period['attendance_rate']; ?>%"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if(empty($periodAttendance)): ?>
                        <div class="text-center text-muted">
                            <i class="fas fa-clock fa-2x mb-2"></i>
                            <p>No attendance data for today yet.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Class Attendance and Chronic Absentees -->
        <div class="row">
            <!-- Class-by-Class Attendance -->
            <div class="col-md-8">
                <div class="card attendance-card">
                    <div class="card-header">
                        <h5><i class="fas fa-chalkboard me-2"></i>Class Attendance Today</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Class</th>
                                        <th>Total Students</th>
                                        <th>Present</th>
                                        <th>Absent</th>
                                        <th>Late</th>
                                        <th>Attendance Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($classAttendance as $class): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($class['className']); ?></strong></td>
                                        <td><?php echo $class['total_students']; ?></td>
                                        <td><span class="status-badge status-present"><?php echo $class['present_count']; ?></span></td>
                                        <td><span class="status-badge status-absent"><?php echo $class['absent_count']; ?></span></td>
                                        <td><span class="status-badge status-late"><?php echo $class['late_count']; ?></span></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="attendance-meter me-2" style="width: 100px;">
                                                    <div class="attendance-fill <?php 
                                                        $rate = $class['attendance_rate'];
                                                        echo $rate >= 95 ? 'fill-excellent' : ($rate >= 90 ? 'fill-good' : ($rate >= 80 ? 'fill-warning' : 'fill-poor'));
                                                    ?>" style="width: <?php echo $class['attendance_rate']; ?>%"></div>
                                                </div>
                                                <strong><?php echo $class['attendance_rate']; ?>%</strong>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            
                            <?php if(empty($classAttendance)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-calendar-times fa-2x mb-2"></i>
                                <p>No class attendance data available for today.</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Chronic Absentees -->
            <div class="col-md-4">
                <div class="card attendance-card">
                    <div class="card-header">
                        <h5><i class="fas fa-user-times me-2"></i>Students at Risk</h5>
                        <small class="text-muted">Attendance below 80%</small>
                    </div>
                    <div class="card-body">
                        <?php foreach(array_slice($chronicAbsentees, 0, 10) as $student): ?>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h6 class="mb-1"><?php echo htmlspecialchars($student['firstName'] . ' ' . $student['surName']); ?></h6>
                                <small class="text-muted">Grade <?php echo $student['gradeID']; ?> • <?php echo $student['absent_days']; ?>/<?php echo $student['total_days']; ?> days absent</small>
                            </div>
                            <div class="text-end">
                                <span class="badge <?php 
                                    $rate = $student['absence_rate'];
                                    echo $rate > 40 ? 'bg-danger' : ($rate > 30 ? 'bg-warning' : 'bg-secondary');
                                ?>"><?php echo $student['absence_rate']; ?>%</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if(empty($chronicAbsentees)): ?>
                        <div class="text-center text-muted">
                            <i class="fas fa-check-circle fa-2x mb-2 text-success"></i>
                            <p>No students at risk currently.</p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if(count($chronicAbsentees) > 10): ?>
                        <div class="text-center mt-3">
                            <small class="text-muted">+<?php echo count($chronicAbsentees) - 10; ?> more students need attention</small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity and Quick Actions -->
        <div class="row">
            <!-- Recent Attendance Activity -->
            <div class="col-md-8">
                <div class="card attendance-card">
                    <div class="card-header">
                        <h5><i class="fas fa-history me-2"></i>Recent Attendance Activity</h5>
                        <small class="text-muted">Last 2 hours</small>
                    </div>
                    <div class="card-body">
                        <?php foreach($recentActivity as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon activity-<?php echo $activity['status']; ?>">
                                <i class="fas fa-<?php 
                                    echo $activity['status'] == 'present' ? 'check' : 
                                        ($activity['status'] == 'absent' ? 'times' : 'clock'); 
                                ?>"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($activity['firstName'] . ' ' . $activity['surName']); ?></h6>
                                        <small class="text-muted">
                                            <?php echo ucfirst($activity['status']); ?> • <?php echo $activity['className']; ?> • <?php echo $activity['period']; ?> Period
                                            <?php if($activity['notes']): ?>
                                                <br><em><?php echo htmlspecialchars($activity['notes']); ?></em>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <small class="text-muted"><?php echo date('g:i A', strtotime($activity['marked_at'])); ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if(empty($recentActivity)): ?>
                        <div class="text-center text-muted">
                            <i class="fas fa-clock fa-2x mb-2"></i>
                            <p>No recent attendance activity.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="col-md-4">
                <div class="card attendance-card">
                    <div class="card-header">
                        <h5><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <a href="#" class="quick-action-btn" onclick="generateAttendanceReport()">
                            <i class="fas fa-file-download fa-2x mb-2"></i>
                            <strong>Generate Report</strong>
                            <small>Daily attendance report</small>
                        </a>
                        <a href="communications.php" class="quick-action-btn">
                            <i class="fas fa-sms fa-2x mb-2"></i>
                            <strong>Send Notifications</strong>
                            <small>Alert parents of absences</small>
                        </a>
                        <a href="#" class="quick-action-btn" onclick="viewDetailedAttendance()">
                            <i class="fas fa-search fa-2x mb-2"></i>
                            <strong>Detailed View</strong>
                            <small>Student-by-student breakdown</small>
                        </a>
                        <a href="reports.php" class="quick-action-btn">
                            <i class="fas fa-chart-bar fa-2x mb-2"></i>
                            <strong>Attendance Analytics</strong>
                            <small>Trends and patterns</small>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Weekly Attendance Trend Chart
    const trendCtx = document.getElementById('attendanceTrendChart').getContext('2d');
    new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: [<?php 
                $labels = [];
                foreach($attendanceTrends as $trend) {
                    $labels[] = "'" . date('M j', strtotime($trend['date'])) . " (" . substr($trend['day_name'], 0, 3) . ")'";
                }
                echo implode(',', $labels);
            ?>],
            datasets: [{
                label: 'Attendance Rate %',
                data: [<?php 
                    $data = [];
                    foreach($attendanceTrends as $trend) {
                        $data[] = $trend['attendance_rate'];
                    }
                    echo implode(',', $data);
                ?>],
                borderColor: '#8b5cf6',
                backgroundColor: 'rgba(139, 92, 246, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#8b5cf6',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: false,
                    min: 70,
                    max: 100,
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                },
                x: {
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0,0,0,0.8)',
                    titleColor: 'white',
                    bodyColor: 'white',
                    borderColor: '#8b5cf6',
                    borderWidth: 1
                }
            }
        }
    });

    // Quick Action Functions
    function generateAttendanceReport() {
        alert('Daily attendance report feature coming soon!');
    }

    function viewDetailedAttendance() {
        alert('Detailed attendance view feature coming soon!');
    }

    // Auto-refresh every 5 minutes
    setTimeout(function() {
        location.reload();
    }, 300000);
    </script>
</body>
</html>