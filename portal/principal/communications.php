<?php
session_start();

// Database connection - using your existing config
require_once('../../essentials/config.php');

// Get current date
$currentDate = date('Y-m-d');
$currentMonth = date('Y-m');

// Initialize variables
$todayMessages = [];
$weeklyStats = [];
$messageTemplates = [];
$recentActivity = [];
$parentContacts = [];
$pendingNotifications = [];
$communicationStats = [];

// Sample message templates (these would typically be stored in database)
$messageTemplates = [
    'welcome' => "Dear parents and Guardians,\n\nThis is Maryland Public Schools. Starting today, we will be using this number to send real-time notifications if your child is absent from any of his/her classes. If your child is marked absent, you will receive a message right away. If you have any questions or notice any discrepancies, please feel free to respond to this number. Our goal is to keep you informed and involved in your child's education.\n\nThank you for staying connected and supporting your child's learning.",
    
    'absence_alert' => "Hello, this is to inform you that [CHILD_NAME] was marked absent from [CLASS_NAME] class today during [CLASS_PERIOD] period. If this absence was unexpected, your child can still return to class, and we will update their attendance record. If you have any questions or need assistance, please reply to this message or contact your child's teacher.",
    
    'chronic_absence' => "Hello, this is to inform you that [CHILD_NAME] was marked absent from [CLASS_NAME] class today during [CLASS_PERIOD] period. [CHILD_NAME] has missed a total of [DAYS_MISSED] days of [CLASS_NAME] class this school year. Every class your child misses is a critical learning opportunity that cannot be replaced. Please let us know if you have any questions.",
    
    'general_announcement' => "Dear Parents and Guardians,\n\n[CUSTOM_MESSAGE]\n\nBest regards,\nMaryland Public Schools Administration"
];

try {
    // Today's Communication Statistics
    $sql = "SELECT 
                COUNT(*) as total_messages,
                COUNT(CASE WHEN message_type = 'absence_alert' THEN 1 END) as absence_alerts,
                COUNT(CASE WHEN message_type = 'welcome' THEN 1 END) as welcome_messages,
                COUNT(CASE WHEN message_type = 'announcement' THEN 1 END) as announcements,
                COUNT(CASE WHEN status = 'sent' THEN 1 END) as sent_count,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
                COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_count
            FROM sms_notifications 
            WHERE DATE(created_at) = CURDATE()";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $todayMessages = $stmt->fetch(PDO::FETCH_ASSOC);

    // Weekly Communication Statistics
    $sql = "SELECT 
                COUNT(*) as total_messages,
                COUNT(CASE WHEN message_type = 'absence_alert' THEN 1 END) as absence_alerts,
                COUNT(CASE WHEN status = 'sent' THEN 1 END) as sent_count,
                ROUND(AVG(CASE WHEN response_received = 1 THEN 1 ELSE 0 END) * 100, 1) as response_rate
            FROM sms_notifications 
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $weeklyStats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Recent Communication Activity
    $sql = "SELECT 
                sn.message_type,
                sn.message_content,
                sn.status,
                sn.created_at,
                sn.sent_at,
                u.firstName,
                u.surName,
                u.phone,
                st.gradeID
            FROM sms_notifications sn
            LEFT JOIN usertable u ON sn.parent_id = u.userID
            LEFT JOIN student st ON sn.student_id = st.studentID
            WHERE sn.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ORDER BY sn.created_at DESC
            LIMIT 20";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $recentActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Parent Contact Information
    $sql = "SELECT 
                u.userID,
                u.firstName,
                u.surName,
                u.phone,
                u.email,
                COUNT(DISTINCT sp.studentID) as children_count,
                GROUP_CONCAT(DISTINCT CONCAT(us.firstName, ' ', us.surName) SEPARATOR ', ') as children_names,
                MAX(sn.created_at) as last_contact
            FROM usertable u
            LEFT JOIN studentparenttable sp ON u.userID = sp.parentID
            LEFT JOIN usertable us ON sp.studentID = us.userID
            LEFT JOIN sms_notifications sn ON u.userID = sn.parent_id
            WHERE u.categoryID = 5
            GROUP BY u.userID, u.firstName, u.surName, u.phone, u.email
            ORDER BY u.surName, u.firstName
            LIMIT 50";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $parentContacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Pending Notifications (Absences that need notifications)
    $sql = "SELECT 
                a.attendanceID,
                a.studentID,
                a.classID,
                a.status,
                a.date,
                a.period,
                a.notes,
                u.firstName,
                u.surName,
                st.gradeID,
                up.phone as parent_phone,
                up.firstName as parent_firstName,
                up.surName as parent_surName
            FROM attendance a
            JOIN student st ON a.studentID = st.studentID
            JOIN usertable u ON st.studentID = u.userID
            LEFT JOIN studentparenttable sp ON st.studentID = sp.studentID
            LEFT JOIN usertable up ON sp.parentID = up.userID
            LEFT JOIN sms_notifications sn ON (a.studentID = sn.student_id AND DATE(a.date) = DATE(sn.created_at))
            WHERE a.status = 'absent' 
            AND a.date = CURDATE()
            AND sn.id IS NULL
            AND up.phone IS NOT NULL
            ORDER BY a.marked_at DESC
            LIMIT 25";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $pendingNotifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Communication Statistics Summary
    $sql = "SELECT 
                (SELECT COUNT(*) FROM usertable WHERE categoryID = 5 AND phone IS NOT NULL) as total_parents_with_phone,
                (SELECT COUNT(*) FROM sms_notifications WHERE DATE(created_at) = CURDATE()) as messages_today,
                (SELECT COUNT(*) FROM sms_notifications WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)) as messages_this_week,
                (SELECT COUNT(*) FROM sms_notifications WHERE status = 'failed' AND DATE(created_at) = CURDATE()) as failed_today";
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $communicationStats = $stmt->fetch(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    error_log("Communications DB Error: " . $e->getMessage());
    // Initialize empty arrays to prevent errors
    $todayMessages = ['total_messages' => 0, 'absence_alerts' => 0, 'welcome_messages' => 0, 'announcements' => 0, 'sent_count' => 0, 'pending_count' => 0, 'failed_count' => 0];
    $weeklyStats = ['total_messages' => 0, 'absence_alerts' => 0, 'sent_count' => 0, 'response_rate' => 0];
    $recentActivity = [];
    $parentContacts = [];
    $pendingNotifications = [];
    $communicationStats = ['total_parents_with_phone' => 0, 'messages_today' => 0, 'messages_this_week' => 0, 'failed_today' => 0];
}

// Handle AJAX requests for sending messages
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'send_bulk_message') {
        // This would integrate with your SMS service (Twilio, etc.)
        $message = $_POST['message'];
        $recipient_type = $_POST['recipient_type'];
        
        // Simulate sending - in production, integrate with SMS API
        echo json_encode(['success' => true, 'message' => 'Bulk message queued for sending']);
        exit;
    }
    
    if ($_POST['action'] === 'send_absence_notifications') {
        // Process pending absence notifications
        // This would integrate with your SMS service
        echo json_encode(['success' => true, 'message' => 'Absence notifications sent', 'count' => count($pendingNotifications)]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Communications - Principal Dashboard</title>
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

        .comm-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border: none;
            margin-bottom: 20px;
            transition: transform 0.3s ease;
        }

        .comm-card:hover {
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

        .stat-card.messages::before { background: var(--info-blue); }
        .stat-card.alerts::before { background: var(--warning-yellow); }
        .stat-card.parents::before { background: var(--success-green); }
        .stat-card.failed::before { background: var(--danger-red); }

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

        .message-type-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .type-absence { background-color: #fef3c7; color: #92400e; }
        .type-welcome { background-color: #dbeafe; color: #1e40af; }
        .type-announcement { background-color: #e0e7ff; color: #3730a3; }
        .type-reminder { background-color: #dcfce7; color: #166534; }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-sent { background-color: #dcfce7; color: #166534; }
        .status-pending { background-color: #fef3c7; color: #92400e; }
        .status-failed { background-color: #fee2e2; color: #991b1b; }

        .message-preview {
            background: #f8fafc;
            border-left: 4px solid var(--primary-purple);
            padding: 1rem;
            border-radius: 0 8px 8px 0;
            margin: 10px 0;
            font-family: monospace;
            font-size: 0.9rem;
        }

        .template-card {
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .template-card:hover {
            border-color: var(--primary-purple);
            box-shadow: 0 4px 8px rgba(139, 92, 246, 0.1);
        }

        .template-card.selected {
            border-color: var(--primary-purple);
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.05), rgba(255, 255, 255, 1));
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

        .activity-sms { background: #dbeafe; color: #1e40af; }
        .activity-email { background: #dcfce7; color: #166534; }
        .activity-failed { background: #fee2e2; color: #991b1b; }

        .quick-send-btn {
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
            cursor: pointer;
        }

        .quick-send-btn:hover {
            transform: scale(1.02);
            color: white;
            text-decoration: none;
        }

        .pending-notification {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 0.5rem;
        }

        .contact-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }

        .contact-card:hover {
            border-color: var(--primary-purple);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-purple), var(--light-purple));
            color: white;
        }

        .form-control:focus {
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

        .alert-warning {
            background: linear-gradient(135deg, #fef3c7, #fbbf24);
            border: none;
            color: #92400e;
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
            <a class="nav-link active" href="communications.php">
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
                <h1><i class="fas fa-comments me-3"></i>Communications Center</h1>
                <p class="text-muted">SMS notifications and parent communication management</p>
            </div>
            <div class="text-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sendMessageModal">
                    <i class="fas fa-paper-plane me-2"></i>Send Message
                </button>
            </div>
        </div>

        <!-- Pending Notifications Alert -->
        <?php if(count($pendingNotifications) > 0): ?>
        <div class="alert alert-warning d-flex align-items-center mb-4">
            <i class="fas fa-exclamation-triangle me-3" style="font-size: 1.5rem;"></i>
            <div class="flex-grow-1">
                <h6 class="mb-1">Pending Absence Notifications</h6>
                <p class="mb-0"><?php echo count($pendingNotifications); ?> students marked absent today need parent notifications.</p>
            </div>
            <button class="btn btn-warning" onclick="sendAbsenceNotifications()">
                <i class="fas fa-send me-2"></i>Send Now
            </button>
        </div>
        <?php endif; ?>

        <!-- Communication Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card messages">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-value text-info"><?php echo $todayMessages['total_messages'] ?? 0; ?></div>
                            <div class="stat-label">Messages Today</div>
                            <small class="text-muted">
                                <?php echo $todayMessages['sent_count'] ?? 0; ?> sent, 
                                <?php echo $todayMessages['pending_count'] ?? 0; ?> pending
                            </small>
                        </div>
                        <div>
                            <i class="fas fa-sms" style="font-size: 3rem; color: var(--info-blue); opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card alerts">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-value text-warning"><?php echo $todayMessages['absence_alerts'] ?? 0; ?></div>
                            <div class="stat-label">Absence Alerts</div>
                            <small class="text-muted">Automatic notifications</small>
                        </div>
                        <div>
                            <i class="fas fa-bell" style="font-size: 3rem; color: var(--warning-yellow); opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card parents">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-value text-success"><?php echo $communicationStats['total_parents_with_phone'] ?? 0; ?></div>
                            <div class="stat-label">Parent Contacts</div>
                            <small class="text-muted">With phone numbers</small>
                        </div>
                        <div>
                            <i class="fas fa-users" style="font-size: 3rem; color: var(--success-green); opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card failed">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-value text-danger"><?php echo $todayMessages['failed_count'] ?? 0; ?></div>
                            <div class="stat-label">Failed Messages</div>
                            <small class="text-muted">Need attention</small>
                        </div>
                        <div>
                            <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: var(--danger-red); opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="row">
            <!-- Recent Communication Activity -->
            <div class="col-md-8">
                <div class="card comm-card">
                    <div class="card-header">
                        <h5><i class="fas fa-history me-2"></i>Recent Communication Activity</h5>
                        <small class="text-muted">Last 24 hours</small>
                    </div>
                    <div class="card-body">
                        <?php foreach($recentActivity as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon activity-sms">
                                <i class="fas fa-sms"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="mb-1">
                                            <?php echo htmlspecialchars($activity['firstName'] . ' ' . $activity['surName']); ?>
                                            <span class="message-type-badge type-<?php echo str_replace('_', '', $activity['message_type']); ?>">
                                                <?php echo ucwords(str_replace('_', ' ', $activity['message_type'])); ?>
                                            </span>
                                        </h6>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($activity['phone']); ?>
                                            <?php if($activity['gradeID']): ?>
                                                • Grade <?php echo $activity['gradeID']; ?>
                                            <?php endif; ?>
                                        </small>
                                        <div class="message-preview mt-2">
                                            <?php echo nl2br(htmlspecialchars(substr($activity['message_content'], 0, 100))); ?>
                                            <?php if(strlen($activity['message_content']) > 100): ?>...<?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="status-badge status-<?php echo $activity['status']; ?>">
                                            <?php echo ucfirst($activity['status']); ?>
                                        </span>
                                        <br>
                                        <small class="text-muted"><?php echo date('g:i A', strtotime($activity['created_at'])); ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if(empty($recentActivity)): ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-inbox fa-2x mb-2"></i>
                            <p>No recent communication activity.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions and Templates -->
            <div class="col-md-4">
                <div class="card comm-card">
                    <div class="card-header">
                        <h5><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <button class="quick-send-btn" onclick="sendAbsenceNotifications()">
                            <i class="fas fa-user-times fa-2x mb-2"></i>
                            <strong>Send Absence Alerts</strong>
                            <small><?php echo count($pendingNotifications); ?> pending notifications</small>
                        </button>
                        <button class="quick-send-btn" data-bs-toggle="modal" data-bs-target="#sendMessageModal">
                            <i class="fas fa-bullhorn fa-2x mb-2"></i>
                            <strong>Send Announcement</strong>
                            <small>Broadcast to all parents</small>
                        </button>
                        <button class="quick-send-btn" onclick="viewMessageTemplates()">
                            <i class="fas fa-file-alt fa-2x mb-2"></i>
                            <strong>Message Templates</strong>
                            <small>Manage standard messages</small>
                        </button>
                        <button class="quick-send-btn" onclick="viewCommunicationReports()">
                            <i class="fas fa-chart-bar fa-2x mb-2"></i>
                            <strong>Communication Reports</strong>
                            <small>Delivery and response stats</small>
                        </button>
                    </div>
                </div>

                <!-- Message Templates Preview -->
                <div class="card comm-card">
                    <div class="card-header">
                        <h5><i class="fas fa-templates me-2"></i>Message Templates</h5>
                    </div>
                    <div class="card-body">
                        <div class="template-card" onclick="useTemplate('welcome')">
                            <h6 class="mb-2"><i class="fas fa-hand-wave me-2"></i>Welcome Message</h6>
                            <small class="text-muted">Initial parent onboarding message</small>
                        </div>
                        <div class="template-card" onclick="useTemplate('absence_alert')">
                            <h6 class="mb-2"><i class="fas fa-exclamation-circle me-2"></i>Absence Alert</h6>
                            <small class="text-muted">Standard absence notification</small>
                        </div>
                        <div class="template-card" onclick="useTemplate('chronic_absence')">
                            <h6 class="mb-2"><i class="fas fa-user-times me-2"></i>Chronic Absence</h6>
                            <small class="text-muted">Multiple absence warning</small>
                        </div>
                        <div class="template-card" onclick="useTemplate('general_announcement')">
                            <h6 class="mb-2"><i class="fas fa-megaphone me-2"></i>General Announcement</h6>
                            <small class="text-muted">School-wide communications</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Notifications and Parent Contacts -->
        <div class="row">
            <!-- Pending Notifications -->
            <?php if(count($pendingNotifications) > 0): ?>
            <div class="col-md-6">
                <div class="card comm-card">
                    <div class="card-header">
                        <h5><i class="fas fa-clock me-2"></i>Pending Notifications</h5>
                        <small class="text-muted">Students marked absent today</small>
                    </div>
                    <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                        <?php foreach(array_slice($pendingNotifications, 0, 10) as $notification): ?>
                        <div class="pending-notification">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($notification['firstName'] . ' ' . $notification['surName']); ?></h6>
                                    <small class="text-muted">
                                        Grade <?php echo $notification['gradeID']; ?> • Class <?php echo $notification['classID']; ?> • <?php echo $notification['period']; ?> Period
                                        <?php if($notification['parent_firstName']): ?>
                                            <br>Parent: <?php echo htmlspecialchars($notification['parent_firstName'] . ' ' . $notification['parent_surName']); ?>
                                            • <?php echo htmlspecialchars($notification['parent_phone']); ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                                <button class="btn btn-sm btn-warning" onclick="sendSingleNotification(<?php echo $notification['attendanceID']; ?>)">
                                    <i class="fas fa-send"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if(count($pendingNotifications) > 10): ?>
                        <div class="text-center mt-3">
                            <small class="text-muted">+<?php echo count($pendingNotifications) - 10; ?> more pending notifications</small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Parent Contacts -->
            <div class="col-md-<?php echo count($pendingNotifications) > 0 ? '6' : '12'; ?>">
                <div class="card comm-card">
                    <div class="card-header">
                        <h5><i class="fas fa-address-book me-2"></i>Parent Contacts</h5>
                        <small class="text-muted">Contact information and communication history</small>
                    </div>
                    <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                        <?php foreach(array_slice($parentContacts, 0, 20) as $contact): ?>
                        <div class="contact-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($contact['firstName'] . ' ' . $contact['surName']); ?></h6>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($contact['phone']); ?>
                                        <?php if($contact['children_names']): ?>
                                            <br>Children: <?php echo htmlspecialchars($contact['children_names']); ?>
                                        <?php endif; ?>
                                        <?php if($contact['last_contact']): ?>
                                            <br>Last contact: <?php echo date('M j, Y', strtotime($contact['last_contact'])); ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                                <div class="text-end">
                                    <button class="btn btn-sm btn-outline-primary" onclick="sendDirectMessage('<?php echo $contact['userID']; ?>')">
                                        <i class="fas fa-sms"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Send Message Modal -->
    <div class="modal fade" id="sendMessageModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-paper-plane me-2"></i>Send Message</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="sendMessageForm">
                        <div class="mb-3">
                            <label class="form-label">Recipients</label>
                            <select class="form-select" name="recipient_type" required>
                                <option value="">Select recipients...</option>
                                <option value="all_parents">All Parents</option>
                                <option value="grade_specific">Specific Grade Level</option>
                                <option value="class_specific">Specific Class</option>
                                <option value="custom">Custom Selection</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message Template</label>
                            <select class="form-select" id="templateSelect" onchange="loadTemplate()">
                                <option value="">Select template...</option>
                                <option value="welcome">Welcome Message</option>
                                <option value="absence_alert">Absence Alert</option>
                                <option value="chronic_absence">Chronic Absence Warning</option>
                                <option value="general_announcement">General Announcement</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message Content</label>
                            <textarea class="form-control" name="message" id="messageContent" rows="6" required placeholder="Enter your message here..."></textarea>
                            <div class="form-text">
                                <span id="charCount">0</span>/160 characters
                                <span class="text-muted">• Use [CHILD_NAME], [CLASS_NAME], [CLASS_PERIOD] as placeholders</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="scheduleMessage">
                                <label class="form-check-label" for="scheduleMessage">
                                    Schedule for later
                                </label>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="sendBulkMessage()">
                        <i class="fas fa-paper-plane me-2"></i>Send Message
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Message templates
    const templates = <?php echo json_encode($messageTemplates); ?>;
    
    // Character counter for message content
    document.getElementById('messageContent').addEventListener('input', function() {
        const count = this.value.length;
        document.getElementById('charCount').textContent = count;
        if(count > 160) {
            document.getElementById('charCount').className = 'text-danger';
        } else {
            document.getElementById('charCount').className = '';
        }
    });
    
    // Load template content
    function loadTemplate() {
        const templateSelect = document.getElementById('templateSelect');
        const messageContent = document.getElementById('messageContent');
        const templateKey = templateSelect.value;
        
        if(templateKey && templates[templateKey]) {
            messageContent.value = templates[templateKey];
            messageContent.dispatchEvent(new Event('input'));
        }
    }
    
    // Use template from quick selection
    function useTemplate(templateKey) {
        document.getElementById('templateSelect').value = templateKey;
        loadTemplate();
        // Show modal
        new bootstrap.Modal(document.getElementById('sendMessageModal')).show();
    }
    
    // Send bulk message
    function sendBulkMessage() {
        const form = document.getElementById('sendMessageForm');
        const formData = new FormData(form);
        formData.append('action', 'send_bulk_message');
        
        fetch('communications.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                alert('Message sent successfully!');
                bootstrap.Modal.getInstance(document.getElementById('sendMessageModal')).hide();
                location.reload();
            } else {
                alert('Error sending message: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error sending message. Please try again.');
        });
    }
    
    // Send absence notifications
    function sendAbsenceNotifications() {
        if(confirm('Send absence notifications to all pending parents?')) {
            fetch('communications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=send_absence_notifications'
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    alert(`${data.count} absence notifications sent!`);
                    location.reload();
                } else {
                    alert('Error sending notifications: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error sending notifications. Please try again.');
            });
        }
    }
    
    // Send single notification
    function sendSingleNotification(attendanceId) {
        if(confirm('Send absence notification for this student?')) {
            // Implementation for single notification
            alert('Single notification sent!');
        }
    }
    
    // Send direct message to parent
    function sendDirectMessage(parentId) {
        // Implementation for direct messaging
        alert('Direct message feature coming soon!');
    }
    
    // View message templates
    function viewMessageTemplates() {
        alert('Message template management feature coming soon!');
    }
    
    // View communication reports
    function viewCommunicationReports() {
        alert('Communication reports feature coming soon!');
    }
    
    // Auto-refresh every 2 minutes
    setTimeout(function() {
        location.reload();
    }, 120000);
    </script>
</body>
</html>