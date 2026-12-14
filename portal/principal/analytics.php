<?php
require_once __DIR__ . '/../lib/auth.php';
require_role(ROLE_PRINCIPAL);

// Database connection - using your existing config
require_once('../../essentials/config.php');

// Get current date
$currentDate = date('Y-m-d');
$currentMonth = date('Y-m');
$currentYear = date('Y');

// Initialize variables
$gradeDistribution = [];
$subjectPerformance = [];
$gradeLevelPerformance = [];
$topStudents = [];
$assignmentTypes = [];
$monthlyTrend = [];
$riskStudents = [];

try {
    // Academic Performance Metrics - Grade Distribution (Simplified)
    $sql = "SELECT 
                letterGrade,
                COUNT(*) as count,
                ROUND(AVG(percentage), 2) as avg_percentage
            FROM student_grades 
            WHERE gradedDate >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY letterGrade 
            ORDER BY avg_percentage DESC";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $gradeDistribution = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If no recent data, try without date filter
    if (count($gradeDistribution) == 0) {
        $sql = "SELECT 
                    letterGrade,
                    COUNT(*) as count,
                    ROUND(AVG(percentage), 2) as avg_percentage
                FROM student_grades 
                GROUP BY letterGrade 
                ORDER BY avg_percentage DESC";
        $stmt = $dbh->prepare($sql);
        $stmt->execute();
        $gradeDistribution = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Subject Performance Analysis (Simplified - using only available tables)
    $sql = "SELECT 
                'General Subject' as subjectName,
                COUNT(sg.gradeID) as total_grades,
                ROUND(AVG(sg.percentage), 2) as avg_score,
                COUNT(DISTINCT sg.studentID) as total_students,
                SUM(CASE WHEN sg.percentage >= 90 THEN 1 ELSE 0 END) as a_grades,
                SUM(CASE WHEN sg.percentage >= 80 AND sg.percentage < 90 THEN 1 ELSE 0 END) as b_grades,
                SUM(CASE WHEN sg.percentage >= 70 AND sg.percentage < 80 THEN 1 ELSE 0 END) as c_grades,
                SUM(CASE WHEN sg.percentage < 70 THEN 1 ELSE 0 END) as failing_grades
            FROM student_grades sg
            WHERE sg.gradedDate >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $subjectPerformance = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If no recent data, try without date filter
    if (count($subjectPerformance) == 0) {
        $sql = "SELECT 
                    'General Subject' as subjectName,
                    COUNT(sg.gradeID) as total_grades,
                    ROUND(AVG(sg.percentage), 2) as avg_score,
                    COUNT(DISTINCT sg.studentID) as total_students,
                    SUM(CASE WHEN sg.percentage >= 90 THEN 1 ELSE 0 END) as a_grades,
                    SUM(CASE WHEN sg.percentage >= 80 AND sg.percentage < 90 THEN 1 ELSE 0 END) as b_grades,
                    SUM(CASE WHEN sg.percentage >= 70 AND sg.percentage < 80 THEN 1 ELSE 0 END) as c_grades,
                    SUM(CASE WHEN sg.percentage < 70 THEN 1 ELSE 0 END) as failing_grades
                FROM student_grades sg";
        $stmt = $dbh->prepare($sql);
        $stmt->execute();
        $subjectPerformance = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Grade Level Performance (Simplified)
    $sql = "SELECT 
                st.gradeID,
                CONCAT('Grade ', st.gradeID) as gradeName,
                COUNT(DISTINCT st.studentID) as total_students,
                ROUND(AVG(sg.percentage), 2) as avg_performance,
                COUNT(sg.gradeID) as total_assignments_graded
            FROM student st
            JOIN student_grades sg ON st.studentID = sg.studentID
            WHERE sg.gradedDate >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
            GROUP BY st.gradeID
            ORDER BY st.gradeID";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $gradeLevelPerformance = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Top Performing Students (Simplified)
    $sql = "SELECT 
                u.firstName,
                u.surName,
                st.gradeID,
                ROUND(AVG(sg.percentage), 2) as avg_score,
                COUNT(sg.gradeID) as assignments_completed
            FROM student_grades sg
            JOIN student st ON sg.studentID = st.studentID
            JOIN usertable u ON st.studentID = u.userID
            WHERE sg.gradedDate >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
            GROUP BY sg.studentID, u.firstName, u.surName, st.gradeID
            HAVING assignments_completed >= 3
            ORDER BY avg_score DESC
            LIMIT 10";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $topStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If no recent data, try without date filter
    if (count($topStudents) == 0) {
        $sql = "SELECT 
                    u.firstName,
                    u.surName,
                    st.gradeID,
                    ROUND(AVG(sg.percentage), 2) as avg_score,
                    COUNT(sg.gradeID) as assignments_completed
                FROM student_grades sg
                JOIN student st ON sg.studentID = st.studentID
                JOIN usertable u ON st.studentID = u.userID
                GROUP BY sg.studentID, u.firstName, u.surName, st.gradeID
                HAVING assignments_completed >= 2
                ORDER BY avg_score DESC
                LIMIT 10";
        $stmt = $dbh->prepare($sql);
        $stmt->execute();
        $topStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Assignment Type Analysis (Simplified - using only available data)
    $sql = "SELECT 
                'Assignment' as assignmentType,
                COUNT(sg.gradeID) as total_submissions,
                ROUND(AVG(sg.percentage), 2) as avg_score,
                ROUND(AVG(sg.pointsEarned), 2) as avg_points_possible
            FROM student_grades sg
            WHERE sg.gradedDate >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $assignmentTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If no recent data, try without date filter
    if (count($assignmentTypes) == 0) {
        $sql = "SELECT 
                    'Assignment' as assignmentType,
                    COUNT(sg.gradeID) as total_submissions,
                    ROUND(AVG(sg.percentage), 2) as avg_score,
                    ROUND(AVG(sg.pointsEarned), 2) as avg_points_possible
                FROM student_grades sg";
        $stmt = $dbh->prepare($sql);
        $stmt->execute();
        $assignmentTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Monthly Performance Trend (Simplified)
    $sql = "SELECT 
                DATE_FORMAT(sg.gradedDate, '%Y-%m') as month,
                ROUND(AVG(sg.percentage), 2) as avg_performance,
                COUNT(sg.gradeID) as total_grades
            FROM student_grades sg
            WHERE sg.gradedDate >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(sg.gradedDate, '%Y-%m')
            ORDER BY month";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $monthlyTrend = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If no recent data, try without date filter
    if (count($monthlyTrend) == 0) {
        $sql = "SELECT 
                    DATE_FORMAT(sg.gradedDate, '%Y-%m') as month,
                    ROUND(AVG(sg.percentage), 2) as avg_performance,
                    COUNT(sg.gradeID) as total_grades
                FROM student_grades sg
                GROUP BY DATE_FORMAT(sg.gradedDate, '%Y-%m')
                ORDER BY month";
        $stmt = $dbh->prepare($sql);
        $stmt->execute();
        $monthlyTrend = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Risk Analysis - Students with declining performance (Simplified)
    $sql = "SELECT 
                u.firstName,
                u.surName,
                st.gradeID,
                ROUND(AVG(sg.percentage), 2) as avg_score,
                COUNT(sg.gradeID) as total_assignments
            FROM student_grades sg
            JOIN student st ON sg.studentID = st.studentID
            JOIN usertable u ON st.studentID = u.userID
            WHERE sg.gradedDate >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY sg.studentID, u.firstName, u.surName, st.gradeID
            HAVING total_assignments >= 3 AND avg_score < 75
            ORDER BY avg_score ASC
            LIMIT 10";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $riskStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If no recent data, try without date filter
    if (count($riskStudents) == 0) {
        $sql = "SELECT 
                    u.firstName,
                    u.surName,
                    st.gradeID,
                    ROUND(AVG(sg.percentage), 2) as avg_score,
                    COUNT(sg.gradeID) as total_assignments
                FROM student_grades sg
                JOIN student st ON sg.studentID = st.studentID
                JOIN usertable u ON st.studentID = u.userID
                GROUP BY sg.studentID, u.firstName, u.surName, st.gradeID
                HAVING total_assignments >= 2 AND avg_score < 75
                ORDER BY avg_score ASC
                LIMIT 10";
        $stmt = $dbh->prepare($sql);
        $stmt->execute();
        $riskStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch(PDOException $e) {
    error_log("Analytics DB Error: " . $e->getMessage());
    echo "<div style='background: #fef2f2; padding: 15px; margin: 15px; border: 1px solid #fca5a5; border-radius: 8px;'>";
    echo "<h5 style='color: #dc2626; margin: 0 0 10px 0;'>⚠️ Analytics Database Error</h5>";
    echo "<p style='color: #dc2626; margin: 0; font-size: 14px;'>" . $e->getMessage() . "</p>";
    echo "</div>";
    // Initialize empty arrays to prevent errors
    $gradeDistribution = [];
    $subjectPerformance = [];
    $gradeLevelPerformance = [];
    $topStudents = [];
    $assignmentTypes = [];
    $monthlyTrend = [];
    $riskStudents = [];
}

// Debug: Show what data was fetched (cleaner version)
echo "<div style='background: #e6f3ff; padding: 10px; margin: 10px; border: 1px solid #99ccff; border-radius: 8px;'>";
echo "<h5 style='margin: 0 0 10px 0; color: #1e40af;'>📊 Analytics Data Summary</h5>";
echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; font-size: 12px;'>";
echo "<div><strong>Grade Distribution:</strong><br><span style='color: #059669;'>" . count($gradeDistribution) . " records</span></div>";
echo "<div><strong>Subject Performance:</strong><br><span style='color: #059669;'>" . count($subjectPerformance) . " records</span></div>";
echo "<div><strong>Top Students:</strong><br><span style='color: #059669;'>" . count($topStudents) . " records</span></div>";
echo "<div><strong>Risk Students:</strong><br><span style='color: #059669;'>" . count($riskStudents) . " records</span></div>";
echo "<div><strong>Monthly Trend:</strong><br><span style='color: #059669;'>" . count($monthlyTrend) . " records</span></div>";
echo "<div><strong>Assignment Types:</strong><br><span style='color: #059669;'>" . count($assignmentTypes) . " records</span></div>";
echo "</div>";

// Test query to see if we can get any data at all
try {
    $testSql = "SELECT COUNT(*) as total FROM student_grades";
    $testStmt = $dbh->prepare($testSql);
    $testStmt->execute();
    $totalGrades = $testStmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "<div style='margin-top: 10px; padding-top: 10px; border-top: 1px solid #99ccff;'>";
    echo "<strong>Database Status:</strong> <span style='color: #059669;'>✓ $totalGrades total grades found</span>";
    echo "</div>";
} catch(PDOException $e) {
    echo "<div style='margin-top: 10px; padding-top: 10px; border-top: 1px solid #ff9999;'>";
    echo "<strong>Database Error:</strong> <span style='color: #dc2626;'>✗ " . $e->getMessage() . "</span>";
    echo "</div>";
}
echo "</div>";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Principal Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-purple: #8b5cf6;
            --light-purple: #a78bfa;
            --dark-purple: #7c3aed;
            --bg-light: #f8fafc;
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

        .analytics-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border: none;
            margin-bottom: 20px;
        }

        .metric-card {
            background: linear-gradient(135deg, var(--primary-purple), var(--light-purple));
            color: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .metric-value {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .metric-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin: 20px 0;
        }

        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
        }

        .performance-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .badge-excellent { background-color: #dcfce7; color: #166534; }
        .badge-good { background-color: #dbeafe; color: #1e40af; }
        .badge-average { background-color: #fef3c7; color: #92400e; }
        .badge-poor { background-color: #fee2e2; color: #991b1b; }

        .risk-indicator {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }

        .risk-high { background-color: #ef4444; }
        .risk-medium { background-color: #f59e0b; }
        .risk-low { background-color: #10b981; }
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
            <a class="nav-link active" href="analytics.php">
                <i class="fas fa-chart-line me-2"></i> Analytics
            </a>
            <a class="nav-link" href="attendance.php">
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
                <h1><i class="fas fa-chart-line me-3"></i>Academic Analytics</h1>
                <p class="text-muted">Comprehensive academic performance analysis and insights</p>
            </div>
            <div>
                <span class="text-muted">Last Updated: <?php echo date('M d, Y H:i'); ?></span>
            </div>
        </div>

        <!-- Key Metrics Row -->
        <div class="row mb-4">
            <?php
            // Calculate key metrics
            try {
                $sql = "SELECT COUNT(*) as total FROM student_grades WHERE gradedDate >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                $stmt = $dbh->prepare($sql);
                $stmt->execute();
                $totalGrades = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                
                $sql = "SELECT ROUND(AVG(percentage), 1) as avg_perf FROM student_grades WHERE gradedDate >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                $stmt = $dbh->prepare($sql);
                $stmt->execute();
                $avgPerformance = $stmt->fetch(PDO::FETCH_ASSOC)['avg_perf'];
                
                $sql = "SELECT ROUND((SUM(CASE WHEN percentage >= 70 THEN 1 ELSE 0 END) / COUNT(*)) * 100, 1) as passing_rate FROM student_grades WHERE gradedDate >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                $stmt = $dbh->prepare($sql);
                $stmt->execute();
                $passingRate = $stmt->fetch(PDO::FETCH_ASSOC)['passing_rate'];
                
                $sql = "SELECT ROUND((SUM(CASE WHEN percentage >= 90 THEN 1 ELSE 0 END) / COUNT(*)) * 100, 1) as excellence_rate FROM student_grades WHERE gradedDate >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                $stmt = $dbh->prepare($sql);
                $stmt->execute();
                $excellenceRate = $stmt->fetch(PDO::FETCH_ASSOC)['excellence_rate'];
                
                // Debug: Show what was calculated (cleaner)
                echo "<div style='background: #f0f9ff; padding: 8px; margin: 5px; border: 1px solid #0ea5e9; border-radius: 6px; font-size: 11px; color: #0369a1;'>";
                echo "<strong>✓ Metrics Ready:</strong> $totalGrades assessments • $avgPerformance% avg • $passingRate% passing • $excellenceRate% excellence";
                echo "</div>";
                
            } catch(PDOException $e) {
                $totalGrades = 0;
                $avgPerformance = 0;
                $passingRate = 0;
                $excellenceRate = 0;
                echo "<div style='background: #fef2f2; padding: 8px; margin: 5px; border: 1px solid #fca5a5; border-radius: 6px; font-size: 11px; color: #dc2626;'>";
                echo "<strong>✗ Metrics Error:</strong> " . $e->getMessage();
                echo "</div>";
            }
            ?>
            
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-value"><?php echo number_format($totalGrades); ?></div>
                    <div class="metric-label">Total Assessments (30 days)</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-value"><?php echo $avgPerformance; ?>%</div>
                    <div class="metric-label">Average Performance</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-value"><?php echo $passingRate; ?>%</div>
                    <div class="metric-label">Passing Rate (≥70%)</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric-card">
                    <div class="metric-value"><?php echo $excellenceRate; ?>%</div>
                    <div class="metric-label">Excellence Rate (≥90%)</div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row">
            <!-- Grade Distribution Chart -->
            <div class="col-md-6">
                <div class="card analytics-card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-pie me-2"></i>Grade Distribution (Last 30 Days)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($gradeDistribution) > 0): ?>
                            <div class="chart-container">
                                <canvas id="gradeDistributionChart"></canvas>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                No grade data available for the last 30 days.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Monthly Performance Trend -->
            <div class="col-md-6">
                <div class="card analytics-card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-line me-2"></i>Performance Trend (6 Months)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($monthlyTrend) > 0): ?>
                            <div class="chart-container">
                                <canvas id="performanceTrendChart"></canvas>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                No performance trend data available for the last 6 months.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Subject Performance Analysis -->
        <div class="row">
            <div class="col-12">
                <div class="card analytics-card">
                    <div class="card-header">
                        <h5><i class="fas fa-book me-2"></i>Subject Performance Analysis (Last 90 Days)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Subject</th>
                                        <th>Avg Score</th>
                                        <th>Total Students</th>
                                        <th>A Grades</th>
                                        <th>B Grades</th>
                                        <th>C Grades</th>
                                        <th>Failing</th>
                                        <th>Performance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($subjectPerformance) > 0): ?>
                                        <?php foreach($subjectPerformance as $subject): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($subject['subjectName']); ?></strong></td>
                                            <td><?php echo $subject['avg_score']; ?>%</td>
                                            <td><?php echo $subject['total_students']; ?></td>
                                            <td><span class="badge bg-success"><?php echo $subject['a_grades']; ?></span></td>
                                            <td><span class="badge bg-primary"><?php echo $subject['b_grades']; ?></span></td>
                                            <td><span class="badge bg-warning"><?php echo $subject['c_grades']; ?></span></td>
                                            <td><span class="badge bg-danger"><?php echo $subject['failing_grades']; ?></span></td>
                                            <td>
                                                <?php
                                                $performance = $subject['avg_score'];
                                                if($performance >= 90) echo '<span class="performance-badge badge-excellent">Excellent</span>';
                                                elseif($performance >= 80) echo '<span class="performance-badge badge-good">Good</span>';
                                                elseif($performance >= 70) echo '<span class="performance-badge badge-average">Average</span>';
                                                else echo '<span class="performance-badge badge-poor">Needs Improvement</span>';
                                                ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted">
                                                <i class="fas fa-info-circle me-2"></i>
                                                No subject performance data available for the last 90 days.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Students and Risk Analysis -->
        <div class="row">
            <!-- Top Performing Students -->
            <div class="col-md-6">
                <div class="card analytics-card">
                    <div class="card-header">
                        <h5><i class="fas fa-trophy me-2"></i>Top Performing Students</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Student</th>
                                        <th>Grade</th>
                                        <th>Avg Score</th>
                                        <th>Assignments</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($topStudents) > 0): ?>
                                        <?php 
                                        $rank = 1;
                                        foreach($topStudents as $student): ?>
                                        <tr>
                                            <td>
                                                <?php if($rank <= 3): ?>
                                                    <i class="fas fa-medal" style="color: <?php echo $rank==1?'gold':($rank==2?'silver':'#cd7f32'); ?>"></i>
                                                <?php else: ?>
                                                    <?php echo $rank; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($student['firstName'] . ' ' . $student['surName']); ?></td>
                                            <td>Grade <?php echo $student['gradeID']; ?></td>
                                            <td><strong><?php echo $student['avg_score']; ?>%</strong></td>
                                            <td><?php echo $student['assignments_completed']; ?></td>
                                        </tr>
                                        <?php 
                                        $rank++;
                                        endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">
                                                <i class="fas fa-info-circle me-2"></i>
                                                No top performing student data available.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Students at Risk -->
            <div class="col-md-6">
                <div class="card analytics-card">
                    <div class="card-header">
                        <h5><i class="fas fa-exclamation-triangle me-2"></i>Students at Risk</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Risk Level</th>
                                        <th>Student</th>
                                        <th>Grade</th>
                                        <th>Avg Score</th>
                                        <th>Assignments</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($riskStudents) > 0): ?>
                                        <?php foreach($riskStudents as $riskStudent): ?>
                                        <tr>
                                                                                    <td>
                                            <?php
                                            $score = $riskStudent['avg_score'];
                                            if($score < 60) echo '<span class="risk-indicator risk-high"></span> High Risk';
                                            elseif($score < 70) echo '<span class="risk-indicator risk-medium"></span> Medium Risk';
                                            else echo '<span class="risk-indicator risk-low"></span> Low Risk';
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($riskStudent['firstName'] . ' ' . $riskStudent['surName']); ?></td>
                                        <td>Grade <?php echo $riskStudent['gradeID']; ?></td>
                                        <td><span class="text-danger"><?php echo $riskStudent['avg_score']; ?>%</span></td>
                                        <td><?php echo $riskStudent['total_assignments']; ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">
                                                <i class="fas fa-info-circle me-2"></i>
                                                No students at risk identified.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Assignment Type Analysis -->
        <div class="row">
            <div class="col-12">
                <div class="card analytics-card">
                    <div class="card-header">
                        <h5><i class="fas fa-tasks me-2"></i>Assignment Type Performance (Last 30 Days)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($assignmentTypes) > 0): ?>
                            <div class="chart-container">
                                <canvas id="assignmentTypeChart"></canvas>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                No assignment type data available for the last 30 days.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Grade Distribution Chart
    <?php if (count($gradeDistribution) > 0): ?>
    const gradeCtx = document.getElementById('gradeDistributionChart');
    if (gradeCtx) {
        const ctx = gradeCtx.getContext('2d');
        new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: [<?php 
                $labels = [];
                foreach($gradeDistribution as $grade) {
                    $labels[] = "'" . $grade['letterGrade'] . "'";
                }
                echo implode(',', $labels);
            ?>],
            datasets: [{
                data: [<?php 
                    $data = [];
                    foreach($gradeDistribution as $grade) {
                        $data[] = $grade['count'];
                    }
                    echo implode(',', $data);
                ?>],
                backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#ef4444', '#6b7280'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    }
    <?php endif; ?>

    // Performance Trend Chart
    <?php if (count($monthlyTrend) > 0): ?>
    const trendCtx = document.getElementById('performanceTrendChart');
    if (trendCtx) {
        const ctx = trendCtx.getContext('2d');
        new Chart(ctx, {
        type: 'line',
        data: {
            labels: [<?php 
                $months = [];
                foreach($monthlyTrend as $trend) {
                    $months[] = "'" . date('M Y', strtotime($trend['month'] . '-01')) . "'";
                }
                echo implode(',', $months);
            ?>],
            datasets: [{
                label: 'Average Performance %',
                data: [<?php 
                    $performance = [];
                    foreach($monthlyTrend as $trend) {
                        $performance[] = $trend['avg_performance'];
                    }
                    echo implode(',', $performance);
                ?>],
                borderColor: '#8b5cf6',
                backgroundColor: 'rgba(139, 92, 246, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: false,
                    min: 60,
                    max: 100
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
    }
    <?php endif; ?>

    // Assignment Type Chart
    <?php if (count($assignmentTypes) > 0): ?>
    const assignmentCtx = document.getElementById('assignmentTypeChart');
    if (assignmentCtx) {
        const ctx = assignmentCtx.getContext('2d');
        new Chart(ctx, {
        type: 'bar',
        data: {
            labels: [<?php 
                $types = [];
                foreach($assignmentTypes as $type) {
                    $types[] = "'" . ucfirst($type['assignmentType']) . "'";
                }
                echo implode(',', $types);
            ?>],
            datasets: [{
                label: 'Average Score %',
                data: [<?php 
                    $scores = [];
                    foreach($assignmentTypes as $type) {
                        $scores[] = $type['avg_score'];
                    }
                    echo implode(',', $scores);
                ?>],
                backgroundColor: 'rgba(139, 92, 246, 0.8)',
                borderColor: '#8b5cf6',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: false,
                    min: 60,
                    max: 100
                }
            }
        }
    });
    }
    <?php endif; ?>
    </script>
</body>
</html>