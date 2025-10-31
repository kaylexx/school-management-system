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

// Sample report data - will be replaced with database queries later
$attendanceReport = [
    'totalStudents' => 83,
    'presentToday' => 78,
    'absentToday' => 5,
    'lateToday' => 0,
    'attendanceRate' => 94.0,
    'weeklyTrend' => [92.5, 95.2, 93.8, 94.0, 96.1],
    'classBreakdown' => [
        '10th Grade A' => ['present' => 26, 'absent' => 2, 'total' => 28],
        '10th Grade B' => ['present' => 28, 'absent' => 2, 'total' => 30],
        '11th Grade A' => ['present' => 24, 'absent' => 1, 'total' => 25]
    ]
];

$gradeReport = [
    'classAverage' => 83.6,
    'highestGrade' => 94.3,
    'lowestGrade' => 69.0,
    'passingRate' => 89.2,
    'gradeDistribution' => [
        'A' => 23, 'B' => 35, 'C' => 18, 'D' => 5, 'F' => 2
    ],
    'subjectPerformance' => [
        'Mathematics' => 82.4,
        'Advanced Mathematics' => 86.7
    ],
    'improvementTrend' => [78.2, 79.5, 81.0, 82.8, 83.6]
];

$communicationReport = [
    'totalMessagesSent' => 156,
    'deliveryRate' => 94.2,
    'responseRate' => 67.3,
    'absentNotifications' => 89,
    'gradeAlerts' => 23,
    'generalMessages' => 44,
    'avgResponseTime' => '1.2 hours',
    'parentEngagement' => 78.5
];

$behaviorReport = [
    'totalIncidents' => 12,
    'resolvedIncidents' => 10,
    'pendingIncidents' => 2,
    'incidentTypes' => [
        'Late Arrival' => 5,
        'Missing Assignment' => 4,
        'Classroom Disruption' => 2,
        'Other' => 1
    ],
    'studentsCited' => 8,
    'improvementRate' => 83.3
];

// Recent activities for timeline
$recentActivities = [
    [
        'type' => 'attendance',
        'description' => 'Marked attendance for 1st period Mathematics',
        'timestamp' => '2025-08-18 08:15:00',
        'details' => '28 students present, 0 absent'
    ],
    [
        'type' => 'grade',
        'description' => 'Entered grades for Chapter 5 Quiz',
        'timestamp' => '2025-08-17 15:30:00',
        'details' => '25 assignments graded, average 78.5%'
    ],
    [
        'type' => 'message',
        'description' => 'Sent absence notification to Michael Johnson',
        'timestamp' => '2025-08-17 10:45:00',
        'details' => 'Message delivered successfully'
    ],
    [
        'type' => 'assignment',
        'description' => 'Created new homework assignment',
        'timestamp' => '2025-08-16 14:20:00',
        'details' => 'Homework Set 4 - Due Aug 23'
    ],
    [
        'type' => 'meeting',
        'description' => 'Parent conference with Lisa Davis',
        'timestamp' => '2025-08-16 13:00:00',
        'details' => 'Discussed Michael\'s attendance concerns'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Reports - Maryland Public School</title>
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

        /* Report Cards */
        .report-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
        }

        .report-card:hover {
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
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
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

        /* Chart Containers */
        .chart-container {
            position: relative;
            height: 300px;
            margin: 1rem 0;
        }

        .chart-container-small {
            position: relative;
            height: 150px; /* Adjust as needed for smaller charts */
            margin: 1rem 0;
            overflow: hidden; /* Prevent any overflow */
        }

        .chart-container-small canvas {
            max-height: 100%;
            max-width: 100%;
        }

        /* Ensure charts don't break layout */
        .report-card canvas {
            display: block;
            margin: 0 auto;
        }

        /* Responsive chart adjustments */
        @media (max-width: 768px) {
            .chart-container-small {
                height: 120px;
                margin: 0.5rem 0;
            }
        }

        /* Report Filters */
        .report-filters {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
        }

        /* Export Buttons */
        .export-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-size: 0.875rem;
            font-weight: 600;
            transition: all 0.3s;
            margin: 0.25rem;
        }

        .export-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .export-btn.btn-pdf {
            background: linear-gradient(135deg, #e74a3b 0%, #ff9a9e 100%);
        }

        .export-btn.btn-excel {
            background: linear-gradient(135deg, #1cc88a 0%, #36d1dc 100%);
        }

        .export-btn.btn-print {
            background: linear-gradient(135deg, #858796 0%, #c4c4c4 100%);
        }

        /* Progress Bars */
        .progress-custom {
            height: 10px;
            border-radius: 5px;
            background: #e3e6f0;
            overflow: hidden;
        }

        .progress-bar-custom {
            height: 100%;
            transition: width 0.3s;
        }

        .progress-excellent {
            background: linear-gradient(90deg, #1cc88a 0%, #36d1dc 100%);
        }

        .progress-good {
            background: linear-gradient(90deg, #36d1dc 0%, #5b86e5 100%);
        }

        .progress-average {
            background: linear-gradient(90deg, #f6c23e 0%, #feca57 100%);
        }

        .progress-poor {
            background: linear-gradient(90deg, #e74a3b 0%, #ff9a9e 100%);
        }

        /* Activity Timeline */
        .timeline {
            position: relative;
            padding: 1rem 0;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 30px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #e3e6f0;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 1.5rem;
            padding-left: 4rem;
        }

        .timeline-icon {
            position: absolute;
            left: 0;
            top: 0;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            z-index: 1;
        }

        .timeline-icon.attendance {
            background: linear-gradient(135deg, #1cc88a 0%, #36d1dc 100%);
        }

        .timeline-icon.grade {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .timeline-icon.message {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .timeline-icon.assignment {
            background: linear-gradient(135deg, #36d1dc 0%, #5b86e5 100%);
        }

        .timeline-icon.meeting {
            background: linear-gradient(135deg, #feca57 0%, #ff9ff3 100%);
        }

        .timeline-content {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
        }

        /* Report Table */
        .report-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
        }

        .report-table thead {
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .report-table th {
            border: none;
            padding: 1rem;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .report-table td {
            padding: 0.875rem 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #e3e6f0;
        }

        /* Grade Distribution Chart */
        .grade-distribution {
            display: flex;
            justify-content: space-around;
            align-items: flex-end;
            height: 200px;
            margin: 1rem 0;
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
            margin: 0 5px;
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
            font-size: 0.875rem;
        }

        /* Date Range Picker */
        .date-range {
            background: #f8f9fc;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        /* Print Styles */
        @media print {
            .sidebar, .export-btn, .report-filters {
                display: none !important;
            }
            
            .report-card {
                break-inside: avoid;
                margin-bottom: 1rem;
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .stat-number {
                font-size: 2rem;
            }
            
            .timeline-item {
                padding-left: 3rem;
            }
            
            .timeline-icon {
                width: 40px;
                height: 40px;
                font-size: 1rem;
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
                            <a class="nav-link active" href="reports.php">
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
                        <h2>Reports & Analytics</h2>
                        <p class="text-muted mb-0">Comprehensive insights into your classes and student performance</p>
                    </div>
                    <div>
                        <button class="export-btn btn-pdf" onclick="exportReport('pdf')">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </button>
                        <button class="export-btn btn-excel" onclick="exportReport('excel')">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </button>
                        <button class="export-btn btn-print" onclick="window.print()">
                            <i class="fas fa-print"></i> Print
                        </button>
                    </div>
                </div>

                <!-- Report Filters -->
                <div class="report-filters">
                    <div class="row align-items-center">
                        <div class="col-md-3">
                            <label class="form-label">Date Range</label>
                            <select class="form-select" id="dateRange" onchange="updateReports()">
                                <option value="today">Today</option>
                                <option value="week" selected>This Week</option>
                                <option value="month">This Month</option>
                                <option value="semester">This Semester</option>
                                <option value="year">This Year</option>
                                <option value="custom">Custom Range</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Class</label>
                            <select class="form-select" id="classFilter" onchange="updateReports()">
                                <option value="all">All Classes</option>
                                <option value="10th_grade_a">10th Grade A</option>
                                <option value="10th_grade_b">10th Grade B</option>
                                <option value="11th_grade_a">11th Grade A</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Subject</label>
                            <select class="form-select" id="subjectFilter" onchange="updateReports()">
                                <option value="all">All Subjects</option>
                                <option value="mathematics">Mathematics</option>
                                <option value="advanced_math">Advanced Mathematics</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Report Type</label>
                            <select class="form-select" id="reportType" onchange="switchReportType()">
                                <option value="overview">Overview</option>
                                <option value="attendance">Attendance</option>
                                <option value="grades">Grades</option>
                                <option value="communication">Communication</option>
                                <option value="behavior">Behavior</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats Overview -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $attendanceReport['totalStudents']; ?></div>
                            <div class="stat-label">Total Students</div>
                            <small class="text-muted">All classes</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo $attendanceReport['attendanceRate']; ?>%</div>
                            <div class="stat-label">Attendance Rate</div>
                            <small class="text-muted">This week</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo $gradeReport['classAverage']; ?>%</div>
                            <div class="stat-label">Class Average</div>
                            <small class="text-muted">Current semester</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $communicationReport['totalMessagesSent']; ?></div>
                            <div class="stat-label">Messages Sent</div>
                            <small class="text-muted">This month</small>
                        </div>
                    </div>
                </div>

                <!-- Report Content Tabs -->
                <ul class="nav nav-tabs mb-3" id="reportTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="attendance-report-tab" data-bs-toggle="tab" data-bs-target="#attendance-report">
                            <i class="fas fa-calendar-check"></i> Attendance Report
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="grade-report-tab" data-bs-toggle="tab" data-bs-target="#grade-report">
                            <i class="fas fa-chart-line"></i> Grade Report
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="communication-report-tab" data-bs-toggle="tab" data-bs-target="#communication-report">
                            <i class="fas fa-envelope"></i> Communication Report
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="activity-report-tab" data-bs-toggle="tab" data-bs-target="#activity-report">
                            <i class="fas fa-history"></i> Activity Timeline
                        </button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="reportTabContent">
                    <!-- Attendance Report -->
                    <div class="tab-pane fade show active" id="attendance-report">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="report-card">
                                    <h5 class="mb-3"><i class="fas fa-chart-bar"></i> Attendance Overview</h5>
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <h6>Today's Summary</h6>
                                            <div class="d-flex justify-content-between mb-2">
                                                <span>Present:</span>
                                                <strong class="text-success"><?php echo $attendanceReport['presentToday']; ?> students</strong>
                                            </div>
                                            <div class="d-flex justify-content-between mb-2">
                                                <span>Absent:</span>
                                                <strong class="text-danger"><?php echo $attendanceReport['absentToday']; ?> students</strong>
                                            </div>
                                            <div class="d-flex justify-content-between mb-2">
                                                <span>Late:</span>
                                                <strong class="text-warning"><?php echo $attendanceReport['lateToday']; ?> students</strong>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Weekly Trend</h6>
                                            <div class="chart-container-small">
                                                <canvas id="attendanceTrendChart"></canvas>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <h6>Class Breakdown</h6>
                                    <?php foreach($attendanceReport['classBreakdown'] as $class => $data): ?>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span><?php echo $class; ?></span>
                                            <span><?php echo round(($data['present'] / $data['total']) * 100, 1); ?>%</span>
                                        </div>
                                        <div class="progress-custom">
                                            <div class="progress-bar-custom progress-<?php echo ($data['present'] / $data['total']) >= 0.95 ? 'excellent' : (($data['present'] / $data['total']) >= 0.90 ? 'good' : 'average'); ?>" 
                                                 style="width: <?php echo ($data['present'] / $data['total']) * 100; ?>%"></div>
                                        </div>
                                        <small class="text-muted"><?php echo $data['present']; ?>/<?php echo $data['total']; ?> students present</small>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="report-card">
                                    <h6><i class="fas fa-exclamation-triangle"></i> Attendance Alerts</h6>
                                    <div class="alert alert-warning">
                                        <strong>5 students</strong> absent today
                                        <br><small>SMS notifications sent to parents</small>
                                    </div>
                                    <div class="alert alert-info">
                                        <strong>Michael Davis</strong> has missed 8 days this semester
                                        <br><small>Consider parent conference</small>
                                    </div>
                                    <div class="alert alert-success">
                                        <strong>Sarah Wilson</strong> maintains perfect attendance
                                        <br><small>Commendation recommended</small>
                                    </div>
                                </div>
                                
                                <div class="report-card">
                                    <h6><i class="fas fa-trophy"></i> Perfect Attendance</h6>
                                    <ul class="list-unstyled">
                                        <li class="mb-2">
                                            <i class="fas fa-medal text-warning"></i> Sarah Wilson
                                            <br><small class="text-muted">25 consecutive days</small>
                                        </li>
                                        <li class="mb-2">
                                            <i class="fas fa-medal text-warning"></i> Emily Smith
                                            <br><small class="text-muted">23 consecutive days</small>
                                        </li>
                                        <li class="mb-2">
                                            <i class="fas fa-medal text-warning"></i> John Johnson
                                            <br><small class="text-muted">20 consecutive days</small>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Grade Report -->
                    <div class="tab-pane fade" id="grade-report">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="report-card">
                                    <h5 class="mb-3"><i class="fas fa-chart-pie"></i> Grade Distribution</h5>
                                    <div class="grade-distribution">
                                        <?php foreach($gradeReport['gradeDistribution'] as $grade => $count): ?>
                                        <div class="grade-bar" style="height: <?php echo ($count * 8); ?>px;">
                                            <span class="grade-bar-count"><?php echo $count; ?></span>
                                            <span class="grade-bar-label"><?php echo $grade; ?></span>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <div class="report-card">
                                    <h5 class="mb-3"><i class="fas fa-trending-up"></i> Performance Trends</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>Subject Performance</h6>
                                            <?php foreach($gradeReport['subjectPerformance'] as $subject => $average): ?>
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span><?php echo $subject; ?></span>
                                                    <strong><?php echo $average; ?>%</strong>
                                                </div>
                                                <div class="progress-custom">
                                                    <div class="progress-bar-custom progress-<?php echo $average >= 85 ? 'excellent' : ($average >= 75 ? 'good' : 'average'); ?>" 
                                                         style="width: <?php echo $average; ?>%"></div>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Class Improvement</h6>
                                            <div class="chart-container-small">
                                                <canvas id="improvementChart"></canvas>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="report-card">
                                    <h6><i class="fas fa-star"></i> Top Performers</h6>
                                    <ol class="list-unstyled">
                                        <li class="mb-2">
                                            <span class="badge bg-warning">1st</span> Sarah Wilson - 94.3%
                                        </li>
                                        <li class="mb-2">
                                            <span class="badge bg-secondary">2nd</span> Emily Smith - 92.7%
                                        </li>
                                        <li class="mb-2">
                                            <span class="badge bg-secondary">3rd</span> John Johnson - 88.3%
                                        </li>
                                    </ol>
                                </div>
                                
                                <div class="report-card">
                                    <h6><i class="fas fa-exclamation-circle"></i> Students Needing Support</h6>
                                    <div class="alert alert-warning">
                                        <strong>Daniel Brown</strong> - 69.0%
                                        <br><small>Grade alert sent to parent</small>
                                    </div>
                                    <div class="alert alert-info">
                                        <strong>Michael Davis</strong> - 77.5%
                                        <br><small>Consider tutoring</small>
                                    </div>
                                </div>
                                
                                <div class="report-card">
                                    <h6><i class="fas fa-info-circle"></i> Class Statistics</h6>
                                    <div class="mb-2">
                                        <strong>Passing Rate:</strong> <?php echo $gradeReport['passingRate']; ?>%
                                    </div>
                                    <div class="mb-2">
                                        <strong>Highest Grade:</strong> <?php echo $gradeReport['highestGrade']; ?>%
                                    </div>
                                    <div class="mb-2">
                                        <strong>Lowest Grade:</strong> <?php echo $gradeReport['lowestGrade']; ?>%
                                    </div>
                                    <div class="mb-2">
                                        <strong>Class Average:</strong> <?php echo $gradeReport['classAverage']; ?>%
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Communication Report -->
                    <div class="tab-pane fade" id="communication-report">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="report-card">
                                    <h5 class="mb-3"><i class="fas fa-sms"></i> SMS Communication Overview</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>Message Statistics</h6>
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span>Delivery Rate:</span>
                                                    <strong class="text-success"><?php echo $communicationReport['deliveryRate']; ?>%</strong>
                                                </div>
                                                <div class="progress-custom">
                                                    <div class="progress-bar-custom progress-excellent" style="width: <?php echo $communicationReport['deliveryRate']; ?>%"></div>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span>Response Rate:</span>
                                                    <strong class="text-info"><?php echo $communicationReport['responseRate']; ?>%</strong>
                                                </div>
                                                <div class="progress-custom">
                                                    <div class="progress-bar-custom progress-good" style="width: <?php echo $communicationReport['responseRate']; ?>%"></div>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span>Parent Engagement:</span>
                                                    <strong class="text-primary"><?php echo $communicationReport['parentEngagement']; ?>%</strong>
                                                </div>
                                                <div class="progress-custom">
                                                    <div class="progress-bar-custom progress-good" style="width: <?php echo $communicationReport['parentEngagement']; ?>%"></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Message Types</h6>
                                            <div class="chart-container-small">
                                                <canvas id="messageTypesChart"></canvas>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="report-card">
                                    <h6><i class="fas fa-clock"></i> Response Times</h6>
                                    <div class="mb-2">
                                        <strong>Average Response Time:</strong>
                                        <br><?php echo $communicationReport['avgResponseTime']; ?>
                                    </div>
                                    <div class="mb-2">
                                        <strong>Fastest Response:</strong>
                                        <br>15 minutes
                                    </div>
                                    <div class="mb-2">
                                        <strong>Most Responsive Parent:</strong>
                                        <br>Karen Wilson
                                    </div>
                                </div>
                                
                                <div class="report-card">
                                    <h6><i class="fas fa-chart-bar"></i> Message Breakdown</h6>
                                    <div class="mb-2">
                                        <span>Absence Notifications:</span>
                                        <strong class="float-end"><?php echo $communicationReport['absentNotifications']; ?></strong>
                                    </div>
                                    <div class="mb-2">
                                        <span>Grade Alerts:</span>
                                        <strong class="float-end"><?php echo $communicationReport['gradeAlerts']; ?></strong>
                                    </div>
                                    <div class="mb-2">
                                        <span>General Messages:</span>
                                        <strong class="float-end"><?php echo $communicationReport['generalMessages']; ?></strong>
                                    </div>
                                    <hr>
                                    <div class="mb-2">
                                        <span><strong>Total Messages:</strong></span>
                                        <strong class="float-end"><?php echo $communicationReport['totalMessagesSent']; ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Activity Timeline -->
                    <div class="tab-pane fade" id="activity-report">
                        <div class="report-card">
                            <h5 class="mb-3"><i class="fas fa-history"></i> Recent Activity Timeline</h5>
                            <div class="timeline">
                                <?php foreach($recentActivities as $activity): ?>
                                <div class="timeline-item">
                                    <div class="timeline-icon <?php echo $activity['type']; ?>">
                                        <i class="fas fa-<?php 
                                            echo $activity['type'] === 'attendance' ? 'calendar-check' : 
                                                ($activity['type'] === 'grade' ? 'chart-line' : 
                                                 ($activity['type'] === 'message' ? 'envelope' : 
                                                  ($activity['type'] === 'assignment' ? 'tasks' : 'users')));
                                        ?>"></i>
                                    </div>
                                    <div class="timeline-content">
                                        <h6><?php echo htmlspecialchars($activity['description']); ?></h6>
                                        <p class="text-muted mb-1"><?php echo htmlspecialchars($activity['details']); ?></p>
                                        <small class="text-muted">
                                            <i class="fas fa-clock"></i>
                                            <?php echo date('M j, Y g:i A', strtotime($activity['timestamp'])); ?>
                                        </small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Update reports based on filters
        function updateReports() {
            const dateRange = document.getElementById('dateRange').value;
            const classFilter = document.getElementById('classFilter').value;
            const subjectFilter = document.getElementById('subjectFilter').value;
            
            console.log('Updating reports with filters:', {
                dateRange,
                classFilter,
                subjectFilter
            });
            
            // In real implementation, this would make AJAX calls to update data
            alert('Reports updated with selected filters');
        }

        // Switch report type
        function switchReportType() {
            const reportType = document.getElementById('reportType').value;
            
            // Show corresponding tab
            const tabs = {
                'overview': 'attendance-report-tab',
                'attendance': 'attendance-report-tab',
                'grades': 'grade-report-tab',
                'communication': 'communication-report-tab',
                'behavior': 'activity-report-tab'
            };
            
            if (tabs[reportType]) {
                document.getElementById(tabs[reportType]).click();
            }
        }

        // Export functions
        function exportReport(format) {
            alert(`Exporting report as ${format.toUpperCase()}...`);
            // In real implementation, this would generate and download the file
        }

        // Initialize charts
        document.addEventListener('DOMContentLoaded', function() {
            // Attendance Trend Chart
            const attendanceCtx = document.getElementById('attendanceTrendChart');
            if (attendanceCtx) {
                new Chart(attendanceCtx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'],
                        datasets: [{
                            label: 'Attendance %',
                            data: <?php echo json_encode($attendanceReport['weeklyTrend']); ?>,
                            borderColor: '#667eea',
                            backgroundColor: 'rgba(102, 126, 234, 0.1)',
                            tension: 0.4,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                labels: {
                                    boxWidth: 12,
                                    padding: 10,
                                    font: {
                                        size: 11
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100,
                                ticks: {
                                    font: {
                                        size: 10
                                    }
                                }
                            },
                            x: {
                                ticks: {
                                    font: {
                                        size: 10
                                    }
                                }
                            }
                        },
                        elements: {
                            point: {
                                radius: 3,
                                hoverRadius: 5
                            }
                        }
                    }
                });
            }

            // Improvement Chart
            const improvementCtx = document.getElementById('improvementChart');
            if (improvementCtx) {
                new Chart(improvementCtx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4', 'Week 5'],
                        datasets: [{
                            label: 'Class Average %',
                            data: <?php echo json_encode($gradeReport['improvementTrend']); ?>,
                            borderColor: '#1cc88a',
                            backgroundColor: 'rgba(28, 200, 138, 0.1)',
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100
                            }
                        }
                    }
                });
            }

            // Message Types Chart
            const messageCtx = document.getElementById('messageTypesChart');
            if (messageCtx) {
                new Chart(messageCtx.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Absence Notifications', 'Grade Alerts', 'General Messages'],
                        datasets: [{
                            data: [
                                <?php echo $communicationReport['absentNotifications']; ?>,
                                <?php echo $communicationReport['gradeAlerts']; ?>,
                                <?php echo $communicationReport['generalMessages']; ?>
                            ],
                            backgroundColor: ['#e74a3b', '#f6c23e', '#36d1dc']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }
        });

        // Auto-refresh reports every 5 minutes
        setInterval(function() {
            console.log('Auto-refreshing reports...');
            // In real implementation, this would update data from server
        }, 300000);
    </script>
</body>
</html>