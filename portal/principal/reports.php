<?php
require_once __DIR__ . '/../lib/auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    require_role_json(ROLE_PRINCIPAL);
} else {
    require_role(ROLE_PRINCIPAL);
}

// Database connection - using your existing config
require_once('../../essentials/config.php');

// Get current date and periods
$currentDate = date('Y-m-d');
$currentMonth = date('Y-m');
$currentYear = date('Y');

// Initialize variables
$reportCategories = [];
$recentReports = [];
$scheduledReports = [];
$reportStats = [];
$quickStats = [];

// Define report categories and types
$reportCategories = [
    'attendance' => [
        'title' => 'Attendance Reports',
        'icon' => 'fas fa-calendar-check',
        'color' => '#10b981',
        'reports' => [
            'daily_attendance' => 'Daily Attendance Summary',
            'weekly_attendance' => 'Weekly Attendance Trends',
            'monthly_attendance' => 'Monthly Attendance Report',
            'chronic_absenteeism' => 'Chronic Absenteeism Report',
            'attendance_by_class' => 'Class-wise Attendance',
            'attendance_by_grade' => 'Grade-wise Attendance'
        ]
    ],
    'academic' => [
        'title' => 'Academic Performance',
        'icon' => 'fas fa-chart-line',
        'color' => '#3b82f6',
        'reports' => [
            'grade_distribution' => 'Grade Distribution Report',
            'subject_performance' => 'Subject Performance Analysis',
            'student_progress' => 'Student Progress Report',
            'failing_students' => 'Students at Risk Report',
            'honor_roll' => 'Honor Roll & High Achievers',
            'assignment_analysis' => 'Assignment Performance Analysis'
        ]
    ],
    'communication' => [
        'title' => 'Communication Reports',
        'icon' => 'fas fa-comments',
        'color' => '#8b5cf6',
        'reports' => [
            'sms_delivery' => 'SMS Delivery Report',
            'parent_engagement' => 'Parent Engagement Metrics',
            'communication_logs' => 'Communication Activity Logs',
            'notification_effectiveness' => 'Notification Effectiveness',
            'response_rates' => 'Parent Response Analysis'
        ]
    ],
    'teachers' => [
        'title' => 'Teacher & Staff Reports',
        'icon' => 'fas fa-chalkboard-teacher',
        'color' => '#f59e0b',
        'reports' => [
            'teacher_performance' => 'Teacher Performance Summary',
            'class_management' => 'Class Management Report',
            'grading_analysis' => 'Grading Patterns Analysis',
            'attendance_taking' => 'Attendance Taking Compliance'
        ]
    ],
    'administrative' => [
        'title' => 'Administrative Reports',
        'icon' => 'fas fa-building',
        'color' => '#ef4444',
        'reports' => [
            'enrollment_summary' => 'Enrollment Summary',
            'demographic_analysis' => 'Student Demographics',
            'school_overview' => 'Comprehensive School Report',
            'system_usage' => 'System Usage Statistics'
        ]
    ]
];

try {
    // Get recent reports (simulated - would be from reports_generated table)
    $recentReports = [
        [
            'id' => 1,
            'report_name' => 'Daily Attendance Summary',
            'category' => 'Attendance',
            'generated_by' => 'Principal',
            'generated_at' => date('Y-m-d H:i:s', strtotime('-2 hours')),
            'status' => 'completed',
            'file_size' => '2.4 MB'
        ],
        [
            'id' => 2,
            'report_name' => 'Weekly Grade Distribution',
            'category' => 'Academic',
            'generated_by' => 'System Auto',
            'generated_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
            'status' => 'completed',
            'file_size' => '1.8 MB'
        ],
        [
            'id' => 3,
            'report_name' => 'Chronic Absenteeism Report',
            'category' => 'Attendance',
            'generated_by' => 'Principal',
            'generated_at' => date('Y-m-d H:i:s', strtotime('-3 days')),
            'status' => 'completed',
            'file_size' => '856 KB'
        ]
    ];

    // Quick statistics for dashboard
    $sql = "SELECT 
                (SELECT COUNT(*) FROM student) as total_students,
                (SELECT COUNT(*) FROM usertable WHERE categoryID = 3) as total_teachers,
                (SELECT COUNT(*) FROM attendance WHERE date = CURDATE()) as today_attendance_records,
                (SELECT COUNT(*) FROM student_grades WHERE gradedDate >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)) as recent_grades";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $quickStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Attendance statistics for reports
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
    $attendanceStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Academic statistics for reports
    $sql = "SELECT 
                COUNT(*) as total_grades,
                ROUND(AVG(percentage), 1) as average_grade,
                COUNT(CASE WHEN percentage >= 90 THEN 1 END) as a_grades,
                COUNT(CASE WHEN percentage >= 80 AND percentage < 90 THEN 1 END) as b_grades,
                COUNT(CASE WHEN percentage >= 70 AND percentage < 80 THEN 1 END) as c_grades,
                COUNT(CASE WHEN percentage < 70 THEN 1 END) as failing_grades
            FROM student_grades 
            WHERE gradedDate >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $academicStats = $stmt->fetch(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    error_log("Reports DB Error: " . $e->getMessage());
    // Initialize empty arrays to prevent errors
    $quickStats = ['total_students' => 0, 'total_teachers' => 0, 'today_attendance_records' => 0, 'recent_grades' => 0];
    $attendanceStats = ['total_records' => 0, 'present_count' => 0, 'absent_count' => 0, 'late_count' => 0, 'attendance_rate' => 0];
    $academicStats = ['total_grades' => 0, 'average_grade' => 0, 'a_grades' => 0, 'b_grades' => 0, 'c_grades' => 0, 'failing_grades' => 0];
}

// Handle AJAX requests for report generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'generate_report') {
        $reportType = $_POST['report_type'];
        $dateFrom = $_POST['date_from'];
        $dateTo = $_POST['date_to'];
        $format = $_POST['format'] ?? 'pdf';
        
        // Simulate report generation
        sleep(1); // Simulate processing time
        echo json_encode([
            'success' => true, 
            'message' => 'Report generated successfully',
            'download_url' => 'download_report.php?id=' . rand(1000, 9999),
            'file_name' => ucwords(str_replace('_', ' ', $reportType)) . '_Report_' . date('Y-m-d') . '.' . $format
        ]);
        exit;
    }
    
    if ($_POST['action'] === 'schedule_report') {
        $reportType = $_POST['report_type'];
        $frequency = $_POST['frequency'];
        $recipients = $_POST['recipients'];
        
        echo json_encode([
            'success' => true, 
            'message' => 'Report scheduled successfully'
        ]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Principal Dashboard</title>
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
            --info-blue: #3b82f6;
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

        .report-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border: none;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .report-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.15);
        }

        .category-card {
            background: white;
            border-radius: 12px;
            border: 2px solid #e5e7eb;
            padding: 1.5rem;
            margin-bottom: 20px;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .category-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--primary-purple);
            transform: scaleY(0);
            transition: transform 0.3s ease;
        }

        .category-card:hover {
            border-color: var(--primary-purple);
            box-shadow: 0 8px 20px rgba(139, 92, 246, 0.15);
            transform: translateY(-3px);
        }

        .category-card:hover::before {
            transform: scaleY(1);
        }

        .category-header {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .category-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 1.5rem;
            color: white;
        }

        .report-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .report-item {
            padding: 0.5rem 0;
            border-bottom: 1px solid #f3f4f6;
            display: flex;
            justify-content: between;
            align-items: center;
        }

        .report-item:last-child {
            border-bottom: none;
        }

        .report-item:hover {
            background: #f9fafb;
            margin: 0 -1rem;
            padding: 0.5rem 1rem;
            border-radius: 6px;
        }

        .quick-stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
        }

        .quick-stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
        }

        .quick-stat-card.students::before { background: var(--success-green); }
        .quick-stat-card.teachers::before { background: var(--info-blue); }
        .quick-stat-card.attendance::before { background: var(--warning-yellow); }
        .quick-stat-card.grades::before { background: var(--primary-purple); }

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

        .recent-report-item {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }

        .recent-report-item:hover {
            border-color: var(--primary-purple);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-completed { background-color: #dcfce7; color: #166534; }
        .status-processing { background-color: #fef3c7; color: #92400e; }
        .status-failed { background-color: #fee2e2; color: #991b1b; }

        .generate-btn {
            background: linear-gradient(135deg, var(--primary-purple), var(--light-purple));
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            margin: 0.25rem;
        }

        .generate-btn:hover {
            transform: scale(1.05);
            color: white;
            text-decoration: none;
        }

        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-purple), var(--light-purple));
            color: white;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-purple);
            box-shadow: 0 0 0 0.2rem rgba(139, 92, 246, 0.25);
        }

        .btn-primary {
            background: var(--primary-purple);
            border-color: var(--primary-purple);
        }

        .btn-primary:hover {
            background: var(--dark-purple);
            border-color: var(--dark-purple);
        }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 2rem;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin: 20px 0;
        }

        .download-link {
            display: inline-flex;
            align-items: center;
            color: var(--primary-purple);
            text-decoration: none;
            font-weight: 600;
        }

        .download-link:hover {
            color: var(--dark-purple);
            text-decoration: underline;
        }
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
            <a class="nav-link" href="attendance.php">
                <i class="fas fa-calendar-check me-2"></i> Attendance
            </a>
            <a class="nav-link" href="communications.php">
                <i class="fas fa-comments me-2"></i> Communications
            </a>
            <a class="nav-link active" href="reports.php">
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
                <h1><i class="fas fa-file-alt me-3"></i>Reports Center</h1>
                <p class="text-muted">Generate comprehensive reports and analytics for data-driven decisions</p>
            </div>
            <div class="text-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#customReportModal">
                    <i class="fas fa-plus me-2"></i>Custom Report
                </button>
                <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#scheduleReportModal">
                    <i class="fas fa-clock me-2"></i>Schedule Report
                </button>
            </div>
        </div>

        <!-- Quick Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="quick-stat-card students">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-value text-success"><?php echo number_format($quickStats['total_students'] ?? 0); ?></div>
                            <div class="stat-label">Total Students</div>
                        </div>
                        <div>
                            <i class="fas fa-users" style="font-size: 3rem; color: var(--success-green); opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="quick-stat-card teachers">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-value text-info"><?php echo number_format($quickStats['total_teachers'] ?? 0); ?></div>
                            <div class="stat-label">Faculty Members</div>
                        </div>
                        <div>
                            <i class="fas fa-chalkboard-teacher" style="font-size: 3rem; color: var(--info-blue); opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="quick-stat-card attendance">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-value text-warning"><?php echo number_format($quickStats['today_attendance_records'] ?? 0); ?></div>
                            <div class="stat-label">Today's Records</div>
                        </div>
                        <div>
                            <i class="fas fa-calendar-check" style="font-size: 3rem; color: var(--warning-yellow); opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="quick-stat-card grades">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-value" style="color: var(--primary-purple);"><?php echo number_format($quickStats['recent_grades'] ?? 0); ?></div>
                            <div class="stat-label">Recent Grades</div>
                        </div>
                        <div>
                            <i class="fas fa-star" style="font-size: 3rem; color: var(--primary-purple); opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Report Categories -->
        <div class="row">
            <?php foreach($reportCategories as $categoryKey => $category): ?>
            <div class="col-md-6 col-lg-4">
                <div class="category-card" onclick="showCategoryReports('<?php echo $categoryKey; ?>')">
                    <div class="category-header">
                        <div class="category-icon" style="background-color: <?php echo $category['color']; ?>">
                            <i class="<?php echo $category['icon']; ?>"></i>
                        </div>
                        <div>
                            <h5 class="mb-1"><?php echo $category['title']; ?></h5>
                            <small class="text-muted"><?php echo count($category['reports']); ?> available reports</small>
                        </div>
                    </div>
                    <ul class="report-list">
                        <?php foreach(array_slice($category['reports'], 0, 3) as $reportKey => $reportName): ?>
                        <li class="report-item">
                            <span class="report-name"><?php echo $reportName; ?></span>
                            <button class="btn btn-sm btn-outline-primary" onclick="event.stopPropagation(); generateQuickReport('<?php echo $reportKey; ?>')">
                                <i class="fas fa-download"></i>
                            </button>
                        </li>
                        <?php endforeach; ?>
                        <?php if(count($category['reports']) > 3): ?>
                        <li class="report-item">
                            <small class="text-muted">+<?php echo count($category['reports']) - 3; ?> more reports...</small>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Recent Reports and Quick Stats -->
        <div class="row">
            <!-- Recent Reports -->
            <div class="col-md-8">
                <div class="card report-card">
                    <div class="card-header">
                        <h5><i class="fas fa-history me-2"></i>Recent Reports</h5>
                        <small class="text-muted">Generated reports from the last 7 days</small>
                    </div>
                    <div class="card-body">
                        <?php foreach($recentReports as $report): ?>
                        <div class="recent-report-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($report['report_name']); ?></h6>
                                    <small class="text-muted">
                                        Generated by <?php echo htmlspecialchars($report['generated_by']); ?> • 
                                        <?php echo date('M j, Y g:i A', strtotime($report['generated_at'])); ?> • 
                                        <?php echo $report['file_size']; ?>
                                    </small>
                                </div>
                                <div class="text-end">
                                    <span class="status-badge status-<?php echo $report['status']; ?>">
                                        <?php echo ucfirst($report['status']); ?>
                                    </span>
                                    <br>
                                    <a href="#" class="download-link mt-1">
                                        <i class="fas fa-download me-1"></i>Download
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <div class="text-center mt-3">
                            <button class="btn btn-outline-primary" onclick="viewAllReports()">
                                <i class="fas fa-list me-2"></i>View All Reports
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Performance Summary -->
            <div class="col-md-4">
                <div class="card report-card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-pie me-2"></i>Performance Summary</h5>
                        <small class="text-muted">Last 30 days overview</small>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <h6>Attendance Overview</h6>
                            <div class="d-flex justify-content-between mb-2">
                                <small>Attendance Rate</small>
                                <strong><?php echo $attendanceStats['attendance_rate'] ?? 0; ?>%</strong>
                            </div>
                            <div class="progress mb-3">
                                <div class="progress-bar" style="width: <?php echo $attendanceStats['attendance_rate'] ?? 0; ?>%; background-color: var(--success-green);"></div>
                            </div>
                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="text-success"><?php echo number_format($attendanceStats['present_count'] ?? 0); ?></div>
                                    <small class="text-muted">Present</small>
                                </div>
                                <div class="col-4">
                                    <div class="text-danger"><?php echo number_format($attendanceStats['absent_count'] ?? 0); ?></div>
                                    <small class="text-muted">Absent</small>
                                </div>
                                <div class="col-4">
                                    <div class="text-warning"><?php echo number_format($attendanceStats['late_count'] ?? 0); ?></div>
                                    <small class="text-muted">Late</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <h6>Academic Performance</h6>
                            <div class="d-flex justify-content-between mb-2">
                                <small>Average Grade</small>
                                <strong><?php echo $academicStats['average_grade'] ?? 0; ?>%</strong>
                            </div>
                            <div class="row text-center">
                                <div class="col-3">
                                    <div class="text-success"><?php echo $academicStats['a_grades'] ?? 0; ?></div>
                                    <small class="text-muted">A's</small>
                                </div>
                                <div class="col-3">
                                    <div class="text-info"><?php echo $academicStats['b_grades'] ?? 0; ?></div>
                                    <small class="text-muted">B's</small>
                                </div>
                                <div class="col-3">
                                    <div class="text-warning"><?php echo $academicStats['c_grades'] ?? 0; ?></div>
                                    <small class="text-muted">C's</small>
                                </div>
                                <div class="col-3">
                                    <div class="text-danger"><?php echo $academicStats['failing_grades'] ?? 0; ?></div>
                                    <small class="text-muted">D/F's</small>
                                </div>
                            </div>
                        </div>

                        <div class="text-center">
                            <button class="btn btn-primary" onclick="generateComprehensiveReport()">
                                <i class="fas fa-file-pdf me-2"></i>Full School Report
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Generate Report Modal -->
    <div class="modal fade" id="customReportModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Generate Custom Report</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="customReportForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Report Category</label>
                                    <select class="form-select" name="category" id="reportCategory" onchange="updateReportTypes()" required>
                                        <option value="">Select category...</option>
                                        <?php foreach($reportCategories as $key => $category): ?>
                                        <option value="<?php echo $key; ?>"><?php echo $category['title']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Report Type</label>
                                    <select class="form-select" name="report_type" id="reportType" required>
                                        <option value="">Select report type...</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Date From</label>
                                    <input type="date" class="form-control" name="date_from" value="<?php echo date('Y-m-01'); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Date To</label>
                                    <input type="date" class="form-control" name="date_to" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Format</label>
                                    <select class="form-select" name="format">
                                        <option value="pdf">PDF Document</option>
                                        <option value="xlsx">Excel Spreadsheet</option>
                                        <option value="csv">CSV Data</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Filters (Optional)</label>
                                    <select class="form-select" name="filters">
                                        <option value="">All data</option>
                                        <option value="grade_specific">Specific Grade Level</option>
                                        <option value="class_specific">Specific Class</option>
                                        <option value="teacher_specific">Specific Teacher</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <!-- Loading spinner -->
                    <div class="loading-spinner" id="loadingSpinner">
                        <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                        <p class="mt-2">Generating report...</p>
                    </div>
                    
                    <!-- Success message -->
                    <div class="alert alert-success d-none" id="successMessage">
                        <i class="fas fa-check-circle me-2"></i>
                        <span id="successText"></span>
                        <a href="#" id="downloadLink" class="alert-link ms-2">
                            <i class="fas fa-download me-1"></i>Download Report
                        </a>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="generateCustomReport()">
                        <i class="fas fa-cog me-2"></i>Generate Report
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Schedule Report Modal -->
    <div class="modal fade" id="scheduleReportModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-clock me-2"></i>Schedule Automated Report</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="scheduleReportForm">
                        <div class="mb-3">
                            <label class="form-label">Report Type</label>
                            <select class="form-select" name="report_type" required>
                                <option value="">Select report...</option>
                                <option value="daily_attendance">Daily Attendance Summary</option>
                                <option value="weekly_performance">Weekly Performance Report</option>
                                <option value="monthly_overview">Monthly School Overview</option>
                                <option value="chronic_absenteeism">Chronic Absenteeism Alert</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Frequency</label>
                            <select class="form-select" name="frequency" required>
                                <option value="">Select frequency...</option>
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly">Monthly</option>
                                <option value="quarterly">Quarterly</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email Recipients</label>
                            <textarea class="form-control" name="recipients" rows="3" placeholder="Enter email addresses separated by commas"></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="auto_delivery" checked>
                                <label class="form-check-label">
                                    Automatically deliver to specified recipients
                                </label>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="scheduleReport()">
                        <i class="fas fa-calendar-plus me-2"></i>Schedule Report
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Report categories data
    const reportCategories = <?php echo json_encode($reportCategories); ?>;
    
    // Update report types based on selected category
    function updateReportTypes() {
        const category = document.getElementById('reportCategory').value;
        const reportTypeSelect = document.getElementById('reportType');
        
        // Clear existing options
        reportTypeSelect.innerHTML = '<option value="">Select report type...</option>';
        
        if(category && reportCategories[category]) {
            const reports = reportCategories[category].reports;
            for(const [key, name] of Object.entries(reports)) {
                const option = document.createElement('option');
                option.value = key;
                option.textContent = name;
                reportTypeSelect.appendChild(option);
            }
        }
    }
    
    // Generate custom report
    function generateCustomReport() {
        const form = document.getElementById('customReportForm');
        const formData = new FormData(form);
        formData.append('action', 'generate_report');
        
        // Show loading spinner
        document.getElementById('loadingSpinner').style.display = 'block';
        document.querySelector('.modal-footer').style.display = 'none';
        
        fetch('reports.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            document.getElementById('loadingSpinner').style.display = 'none';
            
            if(data.success) {
                const successDiv = document.getElementById('successMessage');
                document.getElementById('successText').textContent = data.message;
                document.getElementById('downloadLink').href = data.download_url;
                document.getElementById('downloadLink').download = data.file_name;
                successDiv.classList.remove('d-none');
            } else {
                alert('Error generating report: ' + data.message);
                document.querySelector('.modal-footer').style.display = 'block';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error generating report. Please try again.');
            document.getElementById('loadingSpinner').style.display = 'none';
            document.querySelector('.modal-footer').style.display = 'block';
        });
    }
    
    // Schedule automated report
    function scheduleReport() {
        const form = document.getElementById('scheduleReportForm');
        const formData = new FormData(form);
        formData.append('action', 'schedule_report');
        
        fetch('reports.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                alert('Report scheduled successfully!');
                bootstrap.Modal.getInstance(document.getElementById('scheduleReportModal')).hide();
            } else {
                alert('Error scheduling report: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error scheduling report. Please try again.');
        });
    }
    
    // Quick report generation
    function generateQuickReport(reportType) {
        const formData = new FormData();
        formData.append('action', 'generate_report');
        formData.append('report_type', reportType);
        formData.append('date_from', '<?php echo date('Y-m-01'); ?>');
        formData.append('date_to', '<?php echo date('Y-m-d'); ?>');
        formData.append('format', 'pdf');
        
        fetch('reports.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                alert('Report generated! Download will start shortly.');
                // Simulate download
                const link = document.createElement('a');
                link.href = data.download_url;
                link.download = data.file_name;
                link.click();
            } else {
                alert('Error generating report: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error generating report. Please try again.');
        });
    }
    
    // Show category reports
    function showCategoryReports(category) {
        document.getElementById('reportCategory').value = category;
        updateReportTypes();
        new bootstrap.Modal(document.getElementById('customReportModal')).show();
    }
    
    // Generate comprehensive report
    function generateComprehensiveReport() {
        generateQuickReport('school_overview');
    }
    
    // View all reports
    function viewAllReports() {
        alert('View all reports feature coming soon!');
    }
    </script>
</body>
</html>