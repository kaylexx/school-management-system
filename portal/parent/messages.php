<?php
session_start();

// Check if user is logged in and is a parent
if (!isset($_SESSION['userID']) || $_SESSION['categoryID'] != 4) {
    header('Location: ../index.php');
    exit();
}

$parentName = $_SESSION['firstName'] . ' ' . $_SESSION['surName'];
$parentID = $_SESSION['userID'];
$parentPhone = $_SESSION['phone'] ?? 'N/A';

// Database connection
require_once('../../essentials/config.php');

// Get student data for this parent
$sql = "SELECT s.*, u.firstName, u.surName, c.className, g.gradeName 
        FROM student s 
        LEFT JOIN usertable u ON s.studentID = u.userID 
        LEFT JOIN classtable c ON s.classID = c.classID
        LEFT JOIN gradetable g ON s.gradeID = g.gradeID
        WHERE s.studentID IN (SELECT studentID FROM studentparenttable WHERE parentid = :parentId)
        LIMIT 1";

$stmt = $dbh->prepare($sql);
$stmt->bindParam(':parentId', $parentID);
$stmt->execute();
$studentData = $stmt->fetch(PDO::FETCH_ASSOC);

$studentID = $studentData ? $studentData['studentID'] : null;

$studentName = $studentData ? $studentData['firstName'] . ' ' . $studentData['surName'] : 'John Johnson';

// Sample messages data
$messagesData = [
    [
        'id' => 1,
        'type' => 'absence_notification',
        'title' => 'Absence Alert - Mathematics Class',
        'message' => "Hello, this is to inform you that {$studentName} was marked absent from Mathematics class today during 2nd period. If this absence was unexpected, your child can still return to class, and we will update their attendance record. If you have any questions or need assistance, please reply to this message or contact your child's teacher.",
        'sender' => 'Baltimore School System',
        'teacher' => 'JOSEPH BROWN',
        'teacherEmail' => 'joseph.brown@baltschool.edu',
        'subject' => 'Mathematics',
        'period' => '2nd Period',
        'time' => '9:15 AM',
        'date' => date('Y-m-d H:i:s', strtotime('-2 hours')),
        'status' => 'unread',
        'priority' => 'high',
        'absenceCount' => 1,
        'response' => null,
        'responseTime' => null
    ],
    [
        'id' => 2,
        'type' => 'absence_notification',
        'title' => 'Absence Alert - Science Class',
        'message' => "Hello, this is to inform you that {$studentName} was marked absent from Science class today during 3rd period. {$studentName} has missed a total of 3 days of Science class this school year. Every class your child misses is a critical learning opportunity that cannot be replaced. Please let us know if you have any questions.",
        'sender' => 'Baltimore School System',
        'teacher' => 'MICHALE OLAJIDE',
        'teacherEmail' => 'michale.olajide@baltschool.edu',
        'subject' => 'Science',
        'period' => '3rd Period',
        'time' => '10:30 AM',
        'date' => date('Y-m-d H:i:s', strtotime('-5 hours')),
        'status' => 'read',
        'priority' => 'urgent',
        'absenceCount' => 3,
        'response' => 'contacted_teacher',
        'responseTime' => date('Y-m-d H:i:s', strtotime('-4 hours'))
    ],
    [
        'id' => 3,
        'type' => 'welcome_message',
        'title' => 'Welcome to Real-Time Notifications',
        'message' => "Dear parents and Guardians, This is Maryland Public Schools. Starting today, we will be using this number to send real-time notifications if your child is absent from any of his/her classes. If your child is marked absent, you will receive a message right away. If you have any questions or notice any discrepancies, please feel free to respond to this number. Our goal is to keep you informed and involved in your child's education. Thank you for staying connected and supporting your child's learning.",
        'sender' => 'Baltimore School System',
        'teacher' => null,
        'teacherEmail' => null,
        'subject' => null,
        'period' => null,
        'time' => null,
        'date' => date('Y-m-d H:i:s', strtotime('-3 days')),
        'status' => 'read',
        'priority' => 'normal',
        'absenceCount' => null,
        'response' => 'acknowledged',
        'responseTime' => date('Y-m-d H:i:s', strtotime('-3 days') + 1800)
    ],
    [
        'id' => 4,
        'type' => 'absence_notification',
        'title' => 'Absence Alert - English Class',
        'message' => "Hello, this is to inform you that {$studentName} was marked absent from English Language Arts class yesterday during 1st period. If this absence was unexpected, please contact us. If you have any questions or need assistance, please reply to this message or contact your child's teacher.",
        'sender' => 'Baltimore School System',
        'teacher' => 'JOHN JOSEPH',
        'teacherEmail' => 'john.joseph@baltschool.edu',
        'subject' => 'English Language Arts',
        'period' => '1st Period',
        'time' => '8:00 AM',
        'date' => date('Y-m-d H:i:s', strtotime('-1 day')),
        'status' => 'read',
        'priority' => 'high',
        'absenceCount' => 1,
        'response' => 'sms_reply',
        'responseTime' => date('Y-m-d H:i:s', strtotime('-1 day') + 3600)
    ]
];

// Sort messages by date (newest first)
usort($messagesData, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});

// Calculate statistics
$totalMessages = count($messagesData);
$unreadMessages = count(array_filter($messagesData, function($msg) { return $msg['status'] == 'unread'; }));
$absentNotifications = count(array_filter($messagesData, function($msg) { return $msg['type'] == 'absence_notification'; }));
$urgentMessages = count(array_filter($messagesData, function($msg) { return $msg['priority'] == 'urgent'; }));

function getMessageIcon($type) {
    switch($type) {
        case 'absence_notification': return 'fa-exclamation-triangle';
        case 'welcome_message': return 'fa-info-circle';
        case 'general_announcement': return 'fa-bullhorn';
        default: return 'fa-envelope';
    }
}

function getMessageColor($type, $priority) {
    if($priority == 'urgent') return 'danger';
    if($priority == 'high') return 'warning';
    
    switch($type) {
        case 'absence_notification': return 'warning';
        case 'welcome_message': return 'info';
        case 'general_announcement': return 'primary';
        default: return 'secondary';
    }
}

function getPriorityBadge($priority) {
    switch($priority) {
        case 'urgent': return '<span class="badge bg-danger">Urgent</span>';
        case 'high': return '<span class="badge bg-warning">High Priority</span>';
        case 'normal': return '<span class="badge bg-primary">Normal</span>';
        default: return '';
    }
}

function getResponseBadge($response) {
    switch($response) {
        case 'contacted_teacher': return '<span class="badge bg-success"><i class="fas fa-user-tie"></i> Contacted Teacher</span>';
        case 'contacted_school': return '<span class="badge bg-info"><i class="fas fa-school"></i> Contacted School</span>';
        case 'contacted_child': return '<span class="badge bg-primary"><i class="fas fa-child"></i> Contacted Child</span>';
        case 'acknowledged': return '<span class="badge bg-secondary"><i class="fas fa-check"></i> Acknowledged</span>';
        case 'no_action': return '<span class="badge bg-light text-dark"><i class="fas fa-times"></i> No Action</span>';
        case 'sms_reply': return '<span class="badge bg-success"><i class="fas fa-sms"></i> SMS Reply Sent</span>';
        default: return '<span class="badge bg-warning"><i class="fas fa-clock"></i> Awaiting Response</span>';
    }
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if($time < 60) return 'Just now';
    if($time < 3600) return floor($time/60) . ' minutes ago';
    if($time < 86400) return floor($time/3600) . ' hours ago';
    if($time < 604800) return floor($time/86400) . ' days ago';
    return date('M j, Y', strtotime($datetime));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
                    <title>Messages - Maryland Public School</title>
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

        /* Message Cards */
        .message-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: all 0.3s;
            cursor: pointer;
            border-left: 5px solid transparent;
        }

        .message-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 2rem 0 rgba(58,59,69,.3);
        }

        .message-card.unread {
            border-left-color: var(--primary-color);
            background: linear-gradient(135deg, #e3f2fd 0%, #ffffff 100%);
        }

        .message-card.urgent {
            border-left-color: var(--danger-color);
            background: linear-gradient(135deg, #ffebee 0%, #ffffff 100%);
        }

        .message-card.high-priority {
            border-left-color: var(--warning-color);
            background: linear-gradient(135deg, #fff8e1 0%, #ffffff 100%);
        }

        /* Message Icons */
        .message-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
            margin-right: 1rem;
            flex-shrink: 0;
        }

        /* Response Actions */
        .response-actions {
            background: #f8f9fc;
            border-radius: 10px;
            padding: 1rem;
            margin-top: 1rem;
        }

        .response-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            transition: all 0.3s;
            margin: 0.25rem;
            font-size: 0.875rem;
        }

        .response-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .response-btn.teacher {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .response-btn.school {
            background: linear-gradient(135deg, #36d1dc 0%, #5b86e5 100%);
        }

        .response-btn.child {
            background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
            color: #333;
        }

        .response-btn.no-action {
            background: linear-gradient(135deg, #d7d2cc 0%, #304352 100%);
        }

        .response-btn.sms {
            background: linear-gradient(135deg, #25D366 0%, #128C7E 100%);
        }

        /* Phone Display */
        .phone-display {
            background: #1a1a1a;
            border-radius: 25px;
            padding: 2rem;
            color: white;
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .phone-screen {
            background: #2d2d2d;
            border-radius: 15px;
            padding: 1.5rem;
            margin: 1rem 0;
        }

        .message-bubble {
            background: #4caf50;
            border-radius: 15px;
            padding: 1rem;
            margin: 0.5rem 0;
            text-align: left;
        }

        /* Filter Buttons */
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

        /* SMS Modal Styles */
        .phone-simulation {
            background: #f0f0f0;
            border-radius: 15px;
            padding: 1rem;
        }

        .phone-frame {
            background: white;
            border-radius: 25px;
            padding: 0;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            max-width: 350px;
            margin: 0 auto;
        }

        .phone-header {
            background: #25D366;
            color: white;
            padding: 1rem;
            font-weight: 600;
        }

        .sms-conversation {
            height: 300px;
            overflow-y: auto;
            padding: 1rem;
            background: #e5ddd5;
        }

        .sms-message {
            margin-bottom: 1rem;
            max-width: 80%;
        }

        .sms-message.received {
            margin-right: auto;
        }

        .sms-message.sent {
            margin-left: auto;
        }

        .sms-message .message-content {
            background: white;
            padding: 0.75rem;
            border-radius: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .sms-message.sent .message-content {
            background: #dcf8c6;
        }

        .sms-message .message-time {
            font-size: 0.75rem;
            color: #666;
            text-align: right;
            margin-top: 0.25rem;
        }

        .sms-input-area {
            background: white;
            padding: 1rem;
            border-top: 1px solid #ddd;
        }

        .sms-input {
            border-radius: 25px;
            border: 1px solid #ddd;
        }

        .sms-info {
            background: #f8f9fc;
            border-radius: 10px;
            padding: 1.5rem;
            height: fit-content;
        }

        .info-item {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid #25D366;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            
            .main-content {
                margin-left: 0 !important;
            }

            .message-card {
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
                            <a class="nav-link active" href="messages.php">
                                <i class="fas fa-envelope"></i> Messages
                                <?php if($unreadMessages > 0): ?>
                                <span class="badge bg-danger ms-2"><?php echo $unreadMessages; ?></span>
                                <?php endif; ?>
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
                    <h2>Messages & Notifications</h2>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary">
                            <i class="fas fa-plus"></i> New Message
                        </button>
                        <button class="btn btn-primary" id="markAllRead">
                            <i class="fas fa-check-double"></i> Mark All Read
                        </button>
                    </div>
                </div>

                <!-- Student Info Bar -->
                <div class="alert alert-light d-flex justify-content-between align-items-center">
                    <div>
                        <strong>Student:</strong> <?php echo htmlspecialchars($studentName); ?>
                        <span class="ms-3"><strong>Parent:</strong> <?php echo htmlspecialchars($parentName); ?></span>
                        <span class="ms-3"><strong>Phone:</strong> <?php echo htmlspecialchars($parentPhone); ?></span>
                        <span class="ms-3"><strong>Notification Status:</strong> <span class="badge bg-success">Active</span></span>
                    </div>
                </div>

                <!-- Message Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $totalMessages; ?></div>
                            <div class="stat-label">Total Messages</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $unreadMessages; ?></div>
                            <div class="stat-label">Unread</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-danger"><?php echo $urgentMessages; ?></div>
                            <div class="stat-label">Urgent</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo $absentNotifications; ?></div>
                            <div class="stat-label">Absence Alerts</div>
                        </div>
                    </div>
                </div>

                <!-- Phone Simulation and Response Options -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="phone-display">
                            <h6><i class="fas fa-mobile-alt"></i> Live SMS Preview</h6>
                            <div class="phone-screen">
                                <div class="message-bubble">
                                    <strong>Baltimore School:</strong><br>
                                    Hello, this is to inform you that <?php echo htmlspecialchars($studentName); ?> was marked absent from Mathematics class today during 2nd period...
                                </div>
                                <div class="mt-2">
                                    <small class="text-muted">Received: <?php echo date('g:i A'); ?></small>
                                </div>
                            </div>
                            <small class="text-muted">This is how messages appear on your phone</small>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div style="background: white; border-radius: 15px; padding: 1.5rem; box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);">
                            <h6><i class="fas fa-paper-plane"></i> Response Options</h6>
                            <p class="text-muted">When you receive an absence notification, choose your response:</p>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="text-primary"><i class="fas fa-desktop"></i> Dashboard Response:</h6>
                                    <div class="d-grid gap-2">
                                        <button class="response-btn teacher">
                                            <i class="fas fa-user-tie"></i> Contact Teacher
                                        </button>
                                        <button class="response-btn school">
                                            <i class="fas fa-school"></i> Contact School
                                        </button>
                                        <button class="response-btn child">
                                            <i class="fas fa-child"></i> Contact Child
                                        </button>
                                        <button class="response-btn no-action">
                                            <i class="fas fa-times"></i> No Action
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <h6 class="text-success"><i class="fas fa-sms"></i> SMS Response:</h6>
                                    <div class="d-grid gap-2">
                                        <button class="response-btn sms" onclick="openSMSModal()">
                                            <i class="fas fa-sms"></i> Send SMS Reply
                                        </button>
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle"></i> 
                                            Quick SMS replies directly to teacher
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filter Tabs -->
                <div style="background: white; border-radius: 15px; padding: 1rem; box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15); margin-bottom: 1.5rem;">
                    <h6 class="mb-3">Filter Messages</h6>
                    <div>
                        <button class="filter-btn active" data-filter="all">All Messages</button>
                        <button class="filter-btn" data-filter="unread">Unread</button>
                        <button class="filter-btn" data-filter="absence_notification">Absence Alerts</button>
                        <button class="filter-btn" data-filter="urgent">Urgent</button>
                        <button class="filter-btn" data-filter="responded">Responded</button>
                    </div>
                </div>

                <!-- Messages List -->
                <div class="messages-container">
                    <?php foreach($messagesData as $message): ?>
                    <div class="message-card <?php echo $message['status']; ?> <?php echo str_replace('_', '-', $message['priority']); ?>" 
                         data-status="<?php echo $message['status']; ?>" 
                         data-type="<?php echo $message['type']; ?>"
                         data-priority="<?php echo $message['priority']; ?>"
                         data-message-id="<?php echo $message['id']; ?>">
                        <div class="d-flex">
                            <div class="message-icon bg-<?php echo getMessageColor($message['type'], $message['priority']); ?>">
                                <i class="fas <?php echo getMessageIcon($message['type']); ?>"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($message['title']); ?></h6>
                                        <p class="mb-0 text-muted">
                                            <strong><?php echo htmlspecialchars($message['sender']); ?></strong>
                                            <?php if($message['subject']): ?>
                                            • <?php echo htmlspecialchars($message['subject']); ?> (<?php echo htmlspecialchars($message['period']); ?>)
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <div class="text-end">
                                        <?php echo getPriorityBadge($message['priority']); ?>
                                        <br><small class="text-muted"><?php echo timeAgo($message['date']); ?></small>
                                    </div>
                                </div>
                                
                                <div class="mt-2">
                                    <p class="message-content"><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                                </div>

                                <?php if($message['teacher']): ?>
                                <div class="mt-2">
                                    <small class="text-muted">
                                        <i class="fas fa-user-tie"></i> Teacher: <strong><?php echo htmlspecialchars($message['teacher']); ?></strong>
                                        <?php if($message['absenceCount'] && $message['absenceCount'] > 1): ?>
                                        <span class="ms-3 badge bg-warning">
                                            <i class="fas fa-exclamation-triangle"></i> <?php echo $message['absenceCount']; ?> total absences
                                        </span>
                                        <?php endif; ?>
                                    </small>
                                </div>
                                <?php endif; ?>

                                <!-- Response Section -->
                                <?php if($message['type'] == 'absence_notification'): ?>
                                <div class="response-actions">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong>Your Response:</strong>
                                            <?php echo getResponseBadge($message['response']); ?>
                                            <?php if($message['responseTime']): ?>
                                            <br><small class="text-muted">Responded: <?php echo timeAgo($message['responseTime']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                        <?php if(!$message['response']): ?>
                                        <div>
                                            <button class="response-btn teacher btn-sm" onclick="handleResponse('contacted_teacher', <?php echo $message['id']; ?>)">
                                                <i class="fas fa-user-tie"></i> Teacher
                                            </button>
                                            <button class="response-btn school btn-sm" onclick="handleResponse('contacted_school', <?php echo $message['id']; ?>)">
                                                <i class="fas fa-school"></i> School
                                            </button>
                                            <button class="response-btn child btn-sm" onclick="handleResponse('contacted_child', <?php echo $message['id']; ?>)">
                                                <i class="fas fa-child"></i> Child
                                            </button>
                                            <button class="response-btn sms btn-sm" onclick="openSMSModal(<?php echo $message['id']; ?>, '<?php echo addslashes($message['teacher']); ?>')">
                                                <i class="fas fa-sms"></i> SMS
                                            </button>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- SMS Modal -->
    <div class="modal fade" id="smsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-sms"></i> Send SMS Reply
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="phone-simulation">
                                <div class="phone-frame">
                                    <div class="phone-header">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <i class="fas fa-arrow-left"></i>
                                                <strong id="smsTeacherName">Teacher Name</strong>
                                            </div>
                                            <div>
                                                <i class="fas fa-phone"></i>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="sms-conversation">
                                        <div class="sms-message received">
                                            <div class="message-content">
                                                <strong>Baltimore School:</strong><br>
                                                Hello, this is to inform you that your child was marked absent...
                                            </div>
                                            <div class="message-time">2:30 PM</div>
                                        </div>
                                        
                                        <div class="sms-message sent" id="parentReplyPreview" style="display: none;">
                                            <div class="message-content" id="replyPreviewText"></div>
                                            <div class="message-time">Now</div>
                                        </div>
                                    </div>
                                    
                                    <div class="sms-input-area">
                                        <div class="d-flex align-items-center">
                                            <input type="text" class="form-control sms-input" 
                                                   placeholder="Type your reply..." 
                                                   id="smsReplyText"
                                                   maxlength="160">
                                            <button class="btn btn-success ms-2" onclick="sendSMS()">
                                                <i class="fas fa-paper-plane"></i>
                                            </button>
                                        </div>
                                        <div class="text-end mt-1">
                                            <small class="text-muted">
                                                <span id="charCount">0</span>/160 characters
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="sms-info">
                                <h6><i class="fas fa-info-circle"></i> SMS Reply Details</h6>
                                <div class="info-item">
                                    <strong>To:</strong> <span id="smsToTeacher">Teacher Name</span><br>
                                    <strong>Phone:</strong> <span class="text-muted">(443) 555-0123</span>
                                </div>
                                
                                <div class="mt-3">
                                    <h6>Quick Reply Options:</h6>
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-outline-primary btn-sm" onclick="setQuickReply('Thank you for letting me know. I will check with my child.')">
                                            "I will check with my child"
                                        </button>
                                        <button class="btn btn-outline-primary btn-sm" onclick="setQuickReply('My child was sick today. Please excuse the absence.')">
                                            "Child was sick"
                                        </button>
                                        <button class="btn btn-outline-primary btn-sm" onclick="setQuickReply('There may have been an error. My child should have been present.')">
                                            "Possible error"
                                        </button>
                                        <button class="btn btn-outline-primary btn-sm" onclick="setQuickReply('Thank you for the notification.')">
                                            "Thank you"
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" onclick="sendSMS()">
                        <i class="fas fa-paper-plane"></i> Send SMS
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentMessageId = null;

        // Filter functionality
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const filter = this.dataset.filter;
                const messages = document.querySelectorAll('.message-card');
                
                messages.forEach(msg => {
                    const status = msg.dataset.status;
                    const type = msg.dataset.type;
                    const priority = msg.dataset.priority;
                    const hasResponse = msg.querySelector('.response-actions .badge:not(.bg-warning)');
                    
                    let show = false;
                    
                    if(filter === 'all') {
                        show = true;
                    } else if(filter === 'unread') {
                        show = status === 'unread';
                    } else if(filter === 'absence_notification') {
                        show = type === 'absence_notification';
                    } else if(filter === 'urgent') {
                        show = priority === 'urgent';
                    } else if(filter === 'responded') {
                        show = hasResponse !== null;
                    }
                    
                    msg.style.display = show ? '' : 'none';
                });
            });
        });

        // Handle response actions
        function handleResponse(action, messageId) {
            const message = document.querySelector(`[data-message-id="${messageId}"]`);
            const responseArea = message.querySelector('.response-actions');
            
            let badgeHtml = '';
            let actionText = '';
            
            switch(action) {
                case 'contacted_teacher':
                    badgeHtml = '<span class="badge bg-success"><i class="fas fa-user-tie"></i> Contacted Teacher</span>';
                    actionText = 'You have chosen to contact the teacher directly.';
                    break;
                case 'contacted_school':
                    badgeHtml = '<span class="badge bg-info"><i class="fas fa-school"></i> Contacted School</span>';
                    actionText = 'You have chosen to contact the school office.';
                    break;
                case 'contacted_child':
                    badgeHtml = '<span class="badge bg-primary"><i class="fas fa-child"></i> Contacted Child</span>';
                    actionText = 'You have chosen to contact your child directly.';
                    break;
            }
            
            responseArea.innerHTML = `
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong>Your Response:</strong>
                        ${badgeHtml}
                        <br><small class="text-muted">Responded: Just now</small>
                    </div>
                </div>
            `;
            
            alert(`Response Recorded!\n\n${actionText}\n\nThis action has been logged for research purposes.`);
            
            // Mark message as read
            message.classList.remove('unread');
            message.classList.add('read');
        }

        // Open SMS modal
        function openSMSModal(messageId = null, teacherName = 'Teacher') {
            currentMessageId = messageId;
            document.getElementById('smsTeacherName').textContent = teacherName;
            document.getElementById('smsToTeacher').textContent = teacherName;
            document.getElementById('smsReplyText').value = '';
            document.getElementById('parentReplyPreview').style.display = 'none';
            updateCharCount();
            
            const modal = new bootstrap.Modal(document.getElementById('smsModal'));
            modal.show();
        }

        // Set quick reply
        function setQuickReply(text) {
            document.getElementById('smsReplyText').value = text;
            updateCharCount();
            showReplyPreview();
        }

        // Update character count
        function updateCharCount() {
            const input = document.getElementById('smsReplyText');
            const count = input.value.length;
            document.getElementById('charCount').textContent = count;
            
            const charCountElement = document.getElementById('charCount');
            if(count > 140) {
                charCountElement.style.color = '#dc3545';
            } else if(count > 120) {
                charCountElement.style.color = '#ffc107';
            } else {
                charCountElement.style.color = '#6c757d';
            }
        }

        // Show reply preview
        function showReplyPreview() {
            const text = document.getElementById('smsReplyText').value;
            if(text.trim()) {
                document.getElementById('replyPreviewText').textContent = text;
                document.getElementById('parentReplyPreview').style.display = 'block';
                
                const conversation = document.querySelector('.sms-conversation');
                conversation.scrollTop = conversation.scrollHeight;
            } else {
                document.getElementById('parentReplyPreview').style.display = 'none';
            }
        }

        // Handle SMS input
        document.getElementById('smsReplyText').addEventListener('input', function() {
            updateCharCount();
            showReplyPreview();
        });

        // Send SMS
        function sendSMS() {
            const text = document.getElementById('smsReplyText').value.trim();
            if(!text) {
                alert('Please enter a message to send.');
                return;
            }

            if(currentMessageId) {
                const message = document.querySelector(`[data-message-id="${currentMessageId}"]`);
                const responseArea = message.querySelector('.response-actions');
                
                responseArea.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <strong>Your Response:</strong>
                            <span class="badge bg-success"><i class="fas fa-sms"></i> SMS Reply Sent</span>
                            <br><small class="text-muted">SMS sent: Just now</small>
                            <div class="mt-2 p-2 bg-light rounded">
                                <small><strong>Your SMS:</strong> "${text}"</small>
                            </div>
                        </div>
                    </div>
                `;
                
                message.classList.remove('unread');
                message.classList.add('read');
            }
            
            // Close modal
            bootstrap.Modal.getInstance(document.getElementById('smsModal')).hide();
            
            // Show success
            alert(`SMS sent successfully!\n\nMessage: "${text}"\n\nThis response has been recorded for research purposes.`);
        }

        // Mark all as read
        document.getElementById('markAllRead').addEventListener('click', function() {
            document.querySelectorAll('.message-card.unread').forEach(msg => {
                msg.classList.remove('unread');
                msg.classList.add('read');
            });
            alert('All messages marked as read!');
        });

        // Message card click to mark as read
        document.querySelectorAll('.message-card').forEach(card => {
            card.addEventListener('click', function() {
                if(this.classList.contains('unread')) {
                    this.classList.remove('unread');
                    this.classList.add('read');
                }
            });
        });
    </script>
</body>
</html>