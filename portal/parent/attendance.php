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

// Get attendance data for current month
$currentMonth = 8;
$currentYear = 2025;
$attendanceData = [];

if($studentID) {
    $sql = "SELECT * FROM attendance 
            WHERE studentID = :studentID 
            AND MONTH(date) = :currentMonth 
            AND YEAR(date) = :currentYear 
            ORDER BY date DESC";
    
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->bindParam(':currentMonth', $currentMonth, PDO::PARAM_INT);
    $stmt->bindParam(':currentYear', $currentYear, PDO::PARAM_INT);
    $stmt->execute();
    $attendanceData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

}

// Calculate attendance statistics
$totalDays = 0;
$presentDays = 0;
$absentDays = 0;
$lateDays = 0;

foreach($attendanceData as $record) {
    $totalDays++;
    if($record['status'] == 'present') $presentDays++;
    elseif($record['status'] == 'absent') $absentDays++;
    elseif($record['status'] == 'late') $lateDays++;
}

$attendancePercentage = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
                    <title>Attendance - Maryland Public School</title>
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

        /* Stats Cards */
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
            margin: 0;
        }

        .stat-label {
            color: #858796;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
        }

        /* Calendar Styles */
        .calendar-container {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
        }

        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 0.5rem;
        }

        .calendar-day-header {
            text-align: center;
            font-weight: 600;
            color: #5a5c69;
            padding: 0.5rem;
            font-size: 0.875rem;
        }

        .calendar-day {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }

        .calendar-day:hover {
            transform: scale(1.05);
        }

        .day-present {
            background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
            color: white;
        }

        .day-absent {
            background: linear-gradient(135deg, #ff6b6b 0%, #ff8787 100%);
            color: white;
        }

        .day-late {
            background: linear-gradient(135deg, #feca57 0%, #ff9ff3 100%);
            color: white;
        }

        .day-weekend {
            background: #f8f9fc;
            color: #b8c1d0;
        }

        .day-empty {
            background: transparent;
        }

        .day-today {
            border: 2px solid var(--primary-color);
            font-weight: 700;
        }

        /* Attendance List */
        .attendance-list {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
        }

        .attendance-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #e3e6f0;
            transition: background 0.3s;
        }

        .attendance-item:hover {
            background: #f8f9fc;
        }

        .attendance-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 0.35rem;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .badge-present {
            background-color: #d1f2eb;
            color: #0e6251;
        }

        .badge-absent {
            background-color: #f8d7da;
            color: #721c24;
        }

        .badge-late {
            background-color: #fff3cd;
            color: #856404;
        }

        /* Progress Circle */
        .progress-circle {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto;
        }

        .progress-circle svg {
            transform: rotate(-90deg);
        }

        .progress-circle-bg {
            fill: none;
            stroke: #e9ecef;
            stroke-width: 10;
        }

        .progress-circle-fill {
            fill: none;
            stroke: url(#gradient);
            stroke-width: 10;
            stroke-linecap: round;
            transition: stroke-dashoffset 1s ease;
        }

        .progress-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
        }

        .progress-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .progress-label {
            font-size: 0.875rem;
            color: #858796;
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
                            <a class="nav-link active" href="attendance.php">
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
                            <a class="nav-link" href="assignments.php">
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
                    <h2>Attendance Overview</h2>
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-outline-primary active">This Month</button>
                        <button type="button" class="btn btn-outline-primary">Last Month</button>
                        <button type="button" class="btn btn-outline-primary">This Year</button>
                    </div>
                </div>

                <!-- Student Info Bar -->
                <div class="alert alert-light d-flex justify-content-between align-items-center">
                    <div>
                        <strong>Student:</strong> <?php echo $studentData ? htmlspecialchars($studentData['firstName'] . ' ' . $studentData['surName']) : 'John Johnson'; ?>
                        <span class="ms-3"><strong>Grade:</strong> <?php echo $studentData ? htmlspecialchars($studentData['gradeName']) : '10th Grade'; ?></span>
                        <span class="ms-3"><strong>Class:</strong> <?php echo $studentData ? htmlspecialchars($studentData['className']) : 'Section A'; ?></span>
                    </div>
                    <button class="btn btn-sm btn-primary">
                        <i class="fas fa-download"></i> Download Report
                    </button>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card text-center">
                            <div class="progress-circle">
                                <svg width="150" height="150">
                                    <defs>
                                        <linearGradient id="gradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                            <stop offset="0%" style="stop-color:#667eea;stop-opacity:1" />
                                            <stop offset="100%" style="stop-color:#764ba2;stop-opacity:1" />
                                        </linearGradient>
                                    </defs>
                                    <circle cx="75" cy="75" r="70" class="progress-circle-bg"></circle>
                                    <circle cx="75" cy="75" r="70" class="progress-circle-fill" 
                                            style="stroke-dasharray: 440; stroke-dashoffset: <?php echo 440 - (440 * $attendancePercentage / 100); ?>">
                                    </circle>
                                </svg>
                                <div class="progress-text">
                                    <div class="progress-value"><?php echo $attendancePercentage; ?>%</div>
                                    <div class="progress-label">Attendance</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-label">Total Present</div>
                            <div class="stat-value text-success"><?php echo $presentDays; ?></div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: <?php echo $totalDays > 0 ? ($presentDays/$totalDays)*100 : 0; ?>%"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-label">Total Absent</div>
                            <div class="stat-value text-danger"><?php echo $absentDays; ?></div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-danger" style="width: <?php echo $totalDays > 0 ? ($absentDays/$totalDays)*100 : 0; ?>%"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-label">Total Late</div>
                            <div class="stat-value text-warning"><?php echo $lateDays; ?></div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-warning" style="width: <?php echo $totalDays > 0 ? ($lateDays/$totalDays)*100 : 0; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Calendar and List Row -->
                <div class="row">
                    <!-- Calendar -->
                    <div class="col-md-7">
                        <div class="calendar-container">
                            <div class="calendar-header">
                                <button class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <h5 class="mb-0"><?php echo date('F Y', mktime(0, 0, 0, $currentMonth, 1, $currentYear)); ?></h5>
                                <button class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                            <div class="calendar-grid">
                                <!-- Day headers -->
                                <div class="calendar-day-header">Sun</div>
                                <div class="calendar-day-header">Mon</div>
                                <div class="calendar-day-header">Tue</div>
                                <div class="calendar-day-header">Wed</div>
                                <div class="calendar-day-header">Thu</div>
                                <div class="calendar-day-header">Fri</div>
                                <div class="calendar-day-header">Sat</div>
                                
                                <?php
                                // Generate calendar for the specific month/year
                                $firstDay = date('w', mktime(0, 0, 0, $currentMonth, 1, $currentYear));
                                $daysInMonth = date('t', mktime(0, 0, 0, $currentMonth, 1, $currentYear));
                                $currentDay = date('j');
                                $currentMonthNow = date('n');
                                $currentYearNow = date('Y');
                                
                                // Empty cells for days before month starts
                                for($i = 0; $i < $firstDay; $i++) {
                                    echo '<div class="calendar-day day-empty"></div>';
                                }
                                
                                // Days of the month
                                for($day = 1; $day <= $daysInMonth; $day++) {
                                    $dayOfWeek = ($firstDay + $day - 1) % 7;
                                    $isWeekend = ($dayOfWeek == 0 || $dayOfWeek == 6);
                                    $isToday = ($day == $currentDay && $currentMonth == $currentMonthNow && $currentYear == $currentYearNow);
                                    
                                    // Check attendance for this day
                                    $dayStatus = '';
                                    $dateToCheck = sprintf('%04d-%02d-%02d', $currentYear, $currentMonth, $day);
                                    foreach($attendanceData as $record) {
                                        if($record['date'] == $dateToCheck) {
                                            if($record['status'] == 'present') $dayStatus = 'day-present';
                                            elseif($record['status'] == 'absent') $dayStatus = 'day-absent';
                                            elseif($record['status'] == 'late') $dayStatus = 'day-late';
                                            break;
                                        }
                                    }
                                    
                                    $classes = 'calendar-day';
                                    if($isWeekend) $classes .= ' day-weekend';
                                    if($isToday) $classes .= ' day-today';
                                    if($dayStatus) $classes .= ' ' . $dayStatus;
                                    
                                    echo '<div class="'.$classes.'" data-date="'.$dateToCheck.'">'.$day.'</div>';
                                }
                                ?>
                            </div>
                            
                            <!-- Legend -->
                            <div class="d-flex justify-content-center mt-3 gap-3">
                                <div class="d-flex align-items-center">
                                    <div class="calendar-day day-present" style="width: 25px; height: 25px; margin-right: 5px;"></div>
                                    <small>Present</small>
                                </div>
                                <div class="d-flex align-items-center">
                                    <div class="calendar-day day-absent" style="width: 25px; height: 25px; margin-right: 5px;"></div>
                                    <small>Absent</small>
                                </div>
                                <div class="d-flex align-items-center">
                                    <div class="calendar-day day-late" style="width: 25px; height: 25px; margin-right: 5px;"></div>
                                    <small>Late</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Attendance List -->
                    <div class="col-md-5">
                        <div class="attendance-list">
                            <h5 class="mb-3">Recent Attendance</h5>
                            <div style="max-height: 500px; overflow-y: auto;">
                                <?php if(count($attendanceData) > 0): ?>
                                    <?php foreach($attendanceData as $record): ?>
                                        <div class="attendance-item">
                                            <div>
                                                <div class="fw-bold"><?php echo date('l, F j', strtotime($record['date'])); ?></div>
                                                <small class="text-muted">Period: <?php echo htmlspecialchars($record['period']); ?></small>
                                            </div>
                                            <div>
                                                <?php
                                                $badgeClass = 'badge-present';
                                                $badgeText = 'Present';
                                                if($record['status'] == 'absent') {
                                                    $badgeClass = 'badge-absent';
                                                    $badgeText = 'Absent';
                                                } elseif($record['status'] == 'late') {
                                                    $badgeClass = 'badge-late';
                                                    $badgeText = 'Late';
                                                }
                                                ?>
                                                <span class="attendance-badge <?php echo $badgeClass; ?>"><?php echo $badgeText; ?></span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center text-muted py-5">
                                        <i class="fas fa-calendar-times fa-3x mb-3"></i>
                                        <p>No attendance records found for this month</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Monthly Summary -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="attendance-list">
                            <h5 class="mb-3">Monthly Summary</h5>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Month</th>
                                            <th>Days Present</th>
                                            <th>Days Absent</th>
                                            <th>Days Late</th>
                                            <th>Attendance %</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><?php echo date('F Y', mktime(0, 0, 0, $currentMonth, 1, $currentYear)); ?></td>
                                            <td><span class="badge bg-success"><?php echo $presentDays; ?></span></td>
                                            <td><span class="badge bg-danger"><?php echo $absentDays; ?></span></td>
                                            <td><span class="badge bg-warning"><?php echo $lateDays; ?></span></td>
                                            <td>
                                                <div class="progress" style="width: 100px;">
                                                    <div class="progress-bar" style="width: <?php echo $attendancePercentage; ?>%">
                                                        <?php echo $attendancePercentage; ?>%
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i> View Details
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle calendar day clicks
        document.querySelectorAll('.calendar-day').forEach(day => {
            day.addEventListener('click', function() {
                const date = this.dataset.date;
                if(date) {
                    // Show details for this date
                    console.log('Clicked date:', date);
                }
            });
        });
    </script>
</body>
</html>