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

// Handle SMS reply actions
if ($_POST && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'mark_reply_read':
            echo json_encode(markReplyAsRead($_POST['reply_id'], $dbh));
            exit;
            
        case 'respond_to_parent':
            echo json_encode(respondToParent($_POST['reply_id'], $_POST['response_message'], $dbh));
            exit;
            
        case 'get_reply_details':
            echo json_encode(getReplyDetails($_POST['reply_id'], $dbh));
            exit;
    }
}

// Get real SMS replies from database
function getSMSReplies($teacherID, $dbh) {
    try {
        $sql = "SELECT sr.*, 
                       sp.studentFirstName, sp.studentSurName,
                       sp.parentFirstName, sp.parentSurName,
                       sp.parentPhone
                FROM sms_replies sr
                LEFT JOIN (
                    SELECT sp.studentID, sp.parentID,
                           su.firstName as studentFirstName, su.surName as studentSurName,
                           pu.firstName as parentFirstName, pu.surName as parentSurName, pu.phone as parentPhone
                    FROM studentparenttable sp
                    INNER JOIN usertable su ON sp.studentID = su.userID
                    INNER JOIN usertable pu ON sp.parentID = pu.userID
                    WHERE pu.categoryID = 4
                ) sp ON sr.studentID = sp.studentID AND sr.parentID = sp.parentID
                WHERE sr.studentID IN (
                    SELECT ts.studentID FROM teacherstudenttable ts WHERE ts.teacherID = :teacherID
                )
                ORDER BY sr.received_at DESC
                LIMIT 50";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':teacherID', $teacherID);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Error getting SMS replies: " . $e->getMessage());
        return [];
    }
}

// Mark reply as read
function markReplyAsRead($replyId, $dbh) {
    try {
        $sql = "UPDATE sms_replies SET status = 'read', teacher_notified = TRUE WHERE id = :replyId";
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':replyId', $replyId);
        $stmt->execute();
        
        return ['success' => true, 'message' => 'Reply marked as read'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error marking reply as read: ' . $e->getMessage()];
    }
}

// Respond to parent SMS
function respondToParent($replyId, $responseMessage, $dbh) {
    try {
        // Get reply details
        $sql = "SELECT phone_number FROM sms_replies WHERE id = :replyId";
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':replyId', $replyId);
        $stmt->execute();
        $reply = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$reply) {
            return ['success' => false, 'message' => 'Reply not found'];
        }
        
        // Send SMS response (using existing SMS functions)
        require_once('sms_functions.php');
        $smsResult = sendSMS($reply['phone_number'], $responseMessage);
        
        if ($smsResult['success']) {
            // Update reply record
            $sql = "UPDATE sms_replies SET 
                    status = 'responded', 
                    response_sent_at = NOW(), 
                    teacher_response = :response 
                    WHERE id = :replyId";
            $stmt = $dbh->prepare($sql);
            $stmt->execute([
                ':response' => $responseMessage,
                ':replyId' => $replyId
            ]);
            
            $outcome = !empty($smsResult['simulated']) ? 'Response simulated (not sent, local mode)' : 'Response sent successfully';
            return ['success' => true, 'simulated' => !empty($smsResult['simulated']), 'message' => $outcome];
        } else {
            return ['success' => false, 'message' => 'Failed to send SMS: ' . $smsResult['error']];
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error sending response: ' . $e->getMessage()];
    }
}

// Get SMS reply statistics
function getSMSReplyStats($teacherID, $dbh) {
    try {
        $sql = "SELECT 
                    COUNT(*) as total_replies,
                    COUNT(CASE WHEN status = 'received' THEN 1 END) as unread_replies,
                    COUNT(CASE WHEN status = 'responded' THEN 1 END) as responded_replies,
                    COUNT(CASE WHEN message_type = 'question' THEN 1 END) as questions,
                    COUNT(CASE WHEN message_type = 'correction' THEN 1 END) as corrections
                FROM sms_replies sr
                WHERE sr.studentID IN (
                    SELECT ts.studentID FROM teacherstudenttable ts WHERE ts.teacherID = :teacherID
                )
                AND sr.received_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':teacherID', $teacherID);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Error getting SMS reply stats: " . $e->getMessage());
        return [
            'total_replies' => 0,
            'unread_replies' => 0,
            'responded_replies' => 0,
            'questions' => 0,
            'corrections' => 0
        ];
    }
}

// Get real data
$smsReplies = getSMSReplies($teacherID, $dbh);
$replyStats = getSMSReplyStats($teacherID, $dbh);

// Sample message templates (keeping your existing ones)
$messageTemplates = [
    'absence_first' => [
        'title' => 'First Absence Notification',
        'message' => 'Hello, this is to inform you that {student_name} was marked absent from {class_name} class today during {class_period} period. If this absence was unexpected, your child can still return to class, and we will update their attendance record. If you have any questions or need assistance, please reply to this message or contact your child\'s teacher.',
        'category' => 'absence'
    ],
    'absence_frequent' => [
        'title' => 'Frequent Absence Alert',
        'message' => 'Hello, this is to inform you that {student_name} was marked absent from {class_name} class today during {class_period} period. {student_name} has missed a total of {total_absences} days of {class_name} class this school year. Every class your child misses is a critical learning opportunity that cannot be replaced. Please let us know if you have any questions.',
        'category' => 'absence'
    ],
    'welcome' => [
        'title' => 'Welcome Message',
        'message' => 'Dear parents and Guardians, This is Maryland Public Schools. Starting today, we will be using this number to send real-time notifications if your child is absent from any of his/her classes. If your child is marked absent, you will receive a message right away. If you have any questions or notice any discrepancies, please feel free to respond to this number. Our goal is to keep you informed and involved in your child\'s education. Thank you for staying connected and supporting your child\'s learning.',
        'category' => 'welcome'
    ]
];

// Sample message history (keeping your existing sample data for comparison)
$messageHistory = [
    [
        'id' => 1,
        'recipient' => 'Michael Johnson',
        'phone' => '(410) 555-0126',
        'student' => 'John Johnson',
        'message' => 'Hello, this is to inform you that John Johnson was marked absent from Mathematics class today during 1st period...',
        'template' => 'absence_first',
        'status' => 'delivered',
        'sentDate' => '2025-08-18 08:15:00',
        'deliveredDate' => '2025-08-18 08:15:23',
        'response' => 'Thank you for letting me know. John had a doctor appointment.',
        'responseDate' => '2025-08-18 08:22:00'
    ]
];

// Calculate statistics
$totalMessages = count($messageHistory);
$deliveredMessages = count(array_filter($messageHistory, function($m) { return $m['status'] === 'delivered'; }));
$failedMessages = count(array_filter($messageHistory, function($m) { return $m['status'] === 'failed'; }));
$responseRate = $totalMessages > 0 ? round((count(array_filter($messageHistory, function($m) { return !empty($m['response']); })) / $totalMessages) * 100, 1) : 0;
$deliveryRate = $totalMessages > 0 ? round(($deliveredMessages / $totalMessages) * 100, 1) : 0;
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

        /* Message Cards */
        .message-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
        }

        /* SMS Reply specific styles */
        .reply-card {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            border-left: 4px solid #e3e6f0;
            transition: all 0.3s;
        }

        .reply-card:hover {
            transform: translateX(3px);
            box-shadow: 0 0.25rem 2rem 0 rgba(58,59,69,.2);
        }

        .reply-card.unread {
            border-left-color: #f6c23e;
            background: #fff9e6;
        }

        .reply-card.question {
            border-left-color: #e74a3b;
        }

        .reply-card.correction {
            border-left-color: #f6c23e;
        }

        .reply-card.excuse {
            border-left-color: #1cc88a;
        }

        .reply-card.responded {
            border-left-color: #858796;
            opacity: 0.8;
        }

        /* Message Type Badges */
        .message-type-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .type-question {
            background: #f8d7da;
            color: #721c24;
        }

        .type-excuse {
            background: #d4edda;
            color: #155724;
        }

        .type-correction {
            background: #fff3cd;
            color: #856404;
        }

        .type-acknowledgment {
            background: #cce5ff;
            color: #004085;
        }

        .type-general {
            background: #e2e3e5;
            color: #383d41;
        }

        /* Quick Response Templates */
        .quick-response {
            background: #f8f9fc;
            border: 1px solid #e3e6f0;
            border-radius: 8px;
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .quick-response:hover {
            background: #e3e6f0;
            border-color: var(--primary-color);
        }

        /* Response Status */
        .response-status {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-responded {
            background: #d4edda;
            color: #155724;
        }

        /* Notification Badge */
        .notification-badge {
            background: #e74a3b;
            color: white;
            border-radius: 50%;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            position: absolute;
            top: -8px;
            right: -8px;
        }

        /* Keep all your existing styles */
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

        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-delivered {
            background: #d4edda;
            color: #155724;
        }

        .twilio-status {
            background: linear-gradient(135deg, #1cc88a 0%, #36d1dc 100%);
            color: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .quick-action-btn {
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

        .quick-action-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar (keeping your existing sidebar) -->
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
                            <a class="nav-link active" href="messages.php" style="position: relative;">
                                <i class="fas fa-envelope"></i> Messages
                                <?php if ($replyStats['unread_replies'] > 0): ?>
                                <span class="notification-badge"><?php echo $replyStats['unread_replies']; ?></span>
                                <?php endif; ?>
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
                <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <div>
                        <h2>SMS Messages & Parent Replies</h2>
                        <p class="text-muted mb-0">Send messages and manage parent responses</p>
                    </div>
                    <div>
                        <button class="quick-action-btn" data-bs-toggle="modal" data-bs-target="#composeSmsModal">
                            <i class="fas fa-sms"></i> Compose SMS
                        </button>
                    </div>
                </div>

                <!-- Twilio Status -->
                <div class="twilio-status">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1"><i class="fas fa-check-circle"></i> SMS System Active</h6>
                            <p class="mb-0">Two-way communication enabled | Webhook configured</p>
                        </div>
                    </div>
                </div>

                <!-- SMS Reply Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo $replyStats['total_replies']; ?></div>
                            <div class="stat-label">Total Replies</div>
                            <small class="text-muted">Last 30 days</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $replyStats['unread_replies']; ?></div>
                            <div class="stat-label">Unread Replies</div>
                            <small class="text-muted">Need attention</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-danger"><?php echo $replyStats['questions']; ?></div>
                            <div class="stat-label">Questions</div>
                            <small class="text-muted">From parents</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo $replyStats['responded_replies']; ?></div>
                            <div class="stat-label">Responded</div>
                            <small class="text-muted">This month</small>
                        </div>
                    </div>
                </div>

                <!-- Message Tabs -->
                <ul class="nav nav-tabs mb-3" id="messageTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="replies-tab" data-bs-toggle="tab" data-bs-target="#replies" type="button">
                            <i class="fas fa-reply"></i> Parent Replies 
                            <?php if ($replyStats['unread_replies'] > 0): ?>
                                <span class="badge bg-warning ms-1"><?php echo $replyStats['unread_replies']; ?></span>
                            <?php endif; ?>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#history" type="button">
                            <i class="fas fa-history"></i> Message History
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="templates-tab" data-bs-toggle="tab" data-bs-target="#templates" type="button">
                            <i class="fas fa-clipboard-list"></i> Templates
                        </button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="messageTabContent">
                    <!-- Parent Replies Tab -->
                    <div class="tab-pane fade show active" id="replies">
                        <?php if (empty($smsReplies)): ?>
                        <div class="message-card text-center">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <h5>No Parent Replies Yet</h5>
                            <p class="text-muted">When parents reply to SMS notifications, they'll appear here.</p>
                        </div>
                        <?php else: ?>
                        <div class="row">
                            <div class="col-md-8">
                                <!-- SMS Replies List -->
                                <?php foreach($smsReplies as $reply): ?>
                                <div class="reply-card <?php echo $reply['status']; ?> <?php echo $reply['message_type']; ?>" 
                                     onclick="viewReplyDetails(<?php echo $reply['id']; ?>)">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center mb-2">
                                                <strong><?php echo htmlspecialchars($reply['parentFirstName'] . ' ' . $reply['parentSurName']); ?></strong>
                                                <span class="message-type-badge type-<?php echo $reply['message_type']; ?> ms-2">
                                                    <?php echo ucfirst($reply['message_type']); ?>
                                                </span>
                                                <?php if ($reply['status'] === 'received'): ?>
                                                <span class="badge bg-warning ms-2">NEW</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="mb-2">
                                                <small class="text-muted">
                                                    <i class="fas fa-user"></i> Student: <?php echo htmlspecialchars($reply['studentFirstName'] . ' ' . $reply['studentSurName']); ?>
                                                    | <i class="fas fa-phone"></i> <?php echo htmlspecialchars($reply['phone_number']); ?>
                                                </small>
                                            </div>
                                            <div class="mb-2">
                                                <strong>Message:</strong> <?php echo htmlspecialchars($reply['message_body']); ?>
                                            </div>
                                            <?php if (isset($reply['teacher_response']) && !empty($reply['teacher_response'])): ?>
                                            <div class="mt-2 p-2 bg-light rounded">
                                                <small><strong>Your Response:</strong> <?php echo htmlspecialchars($reply['teacher_response']); ?></small>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-muted">
                                                <?php echo date('M j, Y g:i A', strtotime($reply['received_at'])); ?>
                                            </small>
                                            <br>
                                            <?php if ($reply['status'] === 'responded' || !empty($reply['teacher_response'])): ?>
                                                <span class="response-status status-responded">
                                                    <i class="fas fa-check"></i> Responded
                                                </span>
                                            <?php else: ?>
                                                <span class="response-status status-pending">
                                                    <i class="fas fa-clock"></i> Needs Response
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="col-md-4">
                                <!-- Quick Response Panel -->
                                <div class="message-card">
                                    <h6><i class="fas fa-reply"></i> Quick Response</h6>
                                    <div id="responsePanel" style="display: none;">
                                        <div class="mb-3">
                                            <strong id="selectedParent"></strong>
                                            <br><small class="text-muted" id="selectedStudent"></small>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Quick Templates:</label>
                                            <div class="quick-response" onclick="useQuickResponse('Thank you for letting us know. We have updated our records.')">
                                                "Thank you for letting us know. We have updated our records."
                                            </div>
                                            <div class="quick-response" onclick="useQuickResponse('We will investigate this matter and get back to you shortly.')">
                                                "We will investigate this matter and get back to you shortly."
                                            </div>
                                            <div class="quick-response" onclick="useQuickResponse('Please contact the school office for further assistance.')">
                                                "Please contact the school office for further assistance."
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <textarea class="form-control" id="responseMessage" rows="3" placeholder="Type your response..."></textarea>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-primary" onclick="sendResponse()">
                                                <i class="fas fa-paper-plane"></i> Send
                                            </button>
                                            <button class="btn btn-secondary" onclick="markAsRead()">
                                                <i class="fas fa-check"></i> Mark Read
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div id="noSelectionMessage">
                                        <p class="text-muted text-center">
                                            <i class="fas fa-hand-pointer"></i><br>
                                            Click on a parent reply to respond
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Your existing Message History Tab -->
                    <div class="tab-pane fade" id="history">
                        <!-- Keep your existing message history content -->
                        <div class="message-card">
                            <h5>Message History</h5>
                            <p class="text-muted">Your existing message history content goes here...</p>
                        </div>
                    </div>

                    <!-- Your existing Templates Tab -->
                    <div class="tab-pane fade" id="templates">
                        <!-- Keep your existing templates content -->
                        <div class="message-card">
                            <h5>Message Templates</h5>
                            <p class="text-muted">Your existing templates content goes here...</p>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let selectedReplyId = null;

        // View reply details
        function viewReplyDetails(replyId) {
            selectedReplyId = replyId;
            
            // Find the reply data (in real implementation, fetch from server)
            const replyCard = event.currentTarget;
            const parentName = replyCard.querySelector('strong').textContent;
            const studentInfo = replyCard.querySelector('small i.fa-user').parentElement.textContent;
            
            // Update response panel
            document.getElementById('selectedParent').textContent = parentName;
            document.getElementById('selectedStudent').textContent = studentInfo;
            document.getElementById('responsePanel').style.display = 'block';
            document.getElementById('noSelectionMessage').style.display = 'none';
            
            // Highlight selected reply
            document.querySelectorAll('.reply-card').forEach(card => {
                card.style.borderWidth = '4px';
                card.style.borderLeftColor = '#e3e6f0';
            });
            replyCard.style.borderLeftColor = '#4e73df';
        }

        // Use quick response template
        function useQuickResponse(message) {
            document.getElementById('responseMessage').value = message;
        }

        // Send response to parent
        function sendResponse() {
            if (!selectedReplyId) {
                alert('Please select a reply first');
                return;
            }
            
            const message = document.getElementById('responseMessage').value.trim();
            if (!message) {
                alert('Please enter a response message');
                return;
            }
            
            fetch('messages.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=respond_to_parent&reply_id=${selectedReplyId}&response_message=${encodeURIComponent(message)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Response sent successfully!');
                    location.reload(); // Refresh to show updated status
                } else {
                    alert('Error sending response: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error sending response. Please try again.');
            });
        }

        // Mark reply as read
        function markAsRead() {
            if (!selectedReplyId) {
                alert('Please select a reply first');
                return;
            }
            
            fetch('messages.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=mark_reply_read&reply_id=${selectedReplyId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload(); // Refresh to show updated status
                } else {
                    alert('Error marking as read: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error marking as read. Please try again.');
            });
        }

        // Auto-refresh every 2 minutes to check for new replies
        setInterval(function() {
            // Check for new replies without full page reload
            fetch('messages.php?check_new_replies=1')
                .then(response => response.json())
                .then(data => {
                    if (data.new_replies > 0) {
                        location.reload(); // Refresh if new replies
                    }
                })
                .catch(error => {
                    console.log('Auto-refresh check failed:', error);
                });
        }, 120000); // 2 minutes
    </script>
</body>
</html>