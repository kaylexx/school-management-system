<?php
// Test SMS functionality
// File: test_sms.php

session_start();

// Database connection
require_once('../../essentials/config.php');
require_once('sms_functions.php');

$testResults = [];
$message = '';

// Handle form submission
if ($_POST) {
    if (isset($_POST['test_connection'])) {
        // Test basic SMS sending
        $testPhone = $_POST['test_phone'] ?? '';
        $testMessage = $_POST['test_message'] ?? 'Test message from Maryland Public School SMS system.';
        
        if (!empty($testPhone)) {
            $result = sendSMS($testPhone, $testMessage);
            $testResults['connection'] = $result;
        } else {
            $testResults['connection'] = ['success' => false, 'error' => 'Phone number required'];
        }
    }
    
    if (isset($_POST['test_student_sms'])) {
        // Test student absence notification
        $studentID = $_POST['student_id'] ?? '';
        $period = $_POST['period'] ?? '1st';
        $teacherID = $_SESSION['userID'] ?? 1; // Use session teacher ID or default
        
        if (!empty($studentID)) {
            $result = sendAbsenceNotification($studentID, $period, $teacherID, $dbh);
            $testResults['student'] = $result;
        } else {
            $testResults['student'] = ['success' => false, 'message' => 'Student ID required'];
        }
    }
}

// Get students with parents for testing
try {
    $sql = "SELECT sp.studentID, u.firstName, u.surName, pu.phone as parentPhone, pu.firstName as parentFirst, pu.surName as parentLast
            FROM studentparenttable sp
            INNER JOIN usertable u ON sp.studentID = u.userID
            INNER JOIN usertable pu ON sp.parentID = pu.userID
            WHERE pu.categoryID = 4";
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $studentsWithParents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $studentsWithParents = [];
    $message = "Error getting student data: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>SMS Testing - Maryland Public School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fc; padding: 2rem; }
        .test-card { background: white; border-radius: 10px; padding: 2rem; margin-bottom: 2rem; box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15); }
        .result-success { background: #d4edda; color: #155724; padding: 1rem; border-radius: 5px; margin-top: 1rem; }
        .result-error { background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 5px; margin-top: 1rem; }
        .config-info { background: #cce5ff; color: #004085; padding: 1rem; border-radius: 5px; margin-bottom: 2rem; }
    </style>
</head>
<body>
    <div class="container">
        <h2><i class="fas fa-sms"></i> SMS Testing Dashboard</h2>
        <p class="text-muted">Test your Twilio SMS integration for the attendance system</p>
        
        <!-- Configuration Info -->
        <div class="config-info">
            <h5><i class="fas fa-cog"></i> Current Configuration</h5>
            <p><strong>Account SID:</strong> <?php echo substr(TWILIO_ACCOUNT_SID, 0, 10) . '...'; ?></p>
            <p><strong>Phone Number:</strong> <?php echo TWILIO_PHONE_NUMBER; ?></p>
            <p><strong>Database Status:</strong> <?php echo $dbh ? '✅ Connected' : '❌ Not Connected'; ?></p>
            <p><strong>Students with Parents:</strong> <?php echo count($studentsWithParents); ?></p>
        </div>
        
        <?php if ($message): ?>
        <div class="alert alert-warning"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <!-- Test 1: Basic SMS Connection -->
        <div class="test-card">
            <h4><i class="fas fa-phone"></i> Test 1: Basic SMS Sending</h4>
            <p>Test if Twilio connection is working by sending a simple SMS</p>
            
            <form method="POST">
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label">Test Phone Number:</label>
                        <input type="text" name="test_phone" class="form-control" placeholder="+1234567890" required>
                        <small class="text-muted">Include country code (e.g., +1 for US)</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Test Message:</label>
                        <input type="text" name="test_message" class="form-control" value="Test message from Maryland Public School SMS system.">
                    </div>
                </div>
                <button type="submit" name="test_connection" class="btn btn-primary mt-3">
                    <i class="fas fa-paper-plane"></i> Send Test SMS
                </button>
            </form>
            
            <?php if (isset($testResults['connection'])): ?>
                <?php if ($testResults['connection']['success']): ?>
                <div class="result-success">
                    <strong>✅ Success!</strong> SMS sent successfully.<br>
                    Message SID: <?php echo htmlspecialchars($testResults['connection']['message_sid']); ?><br>
                    Status: <?php echo htmlspecialchars($testResults['connection']['status']); ?>
                </div>
                <?php else: ?>
                <div class="result-error">
                    <strong>❌ Failed!</strong> <?php echo htmlspecialchars($testResults['connection']['error']); ?><br>
                    <?php if (isset($testResults['connection']['code'])): ?>
                    Error Code: <?php echo htmlspecialchars($testResults['connection']['code']); ?>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <!-- Test 2: Student Absence Notification -->
        <div class="test-card">
            <h4><i class="fas fa-user-times"></i> Test 2: Student Absence Notification</h4>
            <p>Test the complete absence notification system including parent lookup and message formatting</p>
            
            <form method="POST">
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label">Student ID:</label>
                        <select name="student_id" class="form-select" required>
                            <option value="">Select Student</option>
                            <?php foreach ($studentsWithParents as $student): ?>
                            <option value="<?php echo $student['studentID']; ?>">
                                <?php echo htmlspecialchars($student['firstName'] . ' ' . $student['surName']) . ' (ID: ' . $student['studentID'] . ')'; ?>
                                - Parent: <?php echo htmlspecialchars($student['parentFirst'] . ' ' . $student['parentLast']); ?>
                                <?php if (!empty($student['parentPhone'])): ?>
                                - Phone: <?php echo htmlspecialchars($student['parentPhone']); ?>
                                <?php endif; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Period:</label>
                        <select name="period" class="form-select">
                            <option value="1st">1st Period</option>
                            <option value="2nd">2nd Period</option>
                            <option value="3rd">3rd Period</option>
                            <option value="4th">4th Period</option>
                            <option value="5th">5th Period</option>
                        </select>
                    </div>
                </div>
                <button type="submit" name="test_student_sms" class="btn btn-warning mt-3">
                    <i class="fas fa-exclamation-triangle"></i> Send Absence Notification
                </button>
            </form>
            
            <?php if (isset($testResults['student'])): ?>
                <?php if ($testResults['student']['success'] && $testResults['student']['sms_sent']): ?>
                <div class="result-success">
                    <strong>✅ Success!</strong> <?php echo htmlspecialchars($testResults['student']['message']); ?><br>
                    Total Absences: <?php echo htmlspecialchars($testResults['student']['total_absences']); ?>
                </div>
                <?php else: ?>
                <div class="result-error">
                    <strong>❌ Failed!</strong> <?php echo htmlspecialchars($testResults['student']['message']); ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <!-- Database Info -->
        <div class="test-card">
            <h4><i class="fas fa-database"></i> Database Information</h4>
            
            <h6>Students with Parent Contacts:</h6>
            <?php if (!empty($studentsWithParents)): ?>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Parent Name</th>
                            <th>Parent Phone</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($studentsWithParents as $student): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student['studentID']); ?></td>
                            <td><?php echo htmlspecialchars($student['firstName'] . ' ' . $student['surName']); ?></td>
                            <td><?php echo htmlspecialchars($student['parentFirst'] . ' ' . $student['parentLast']); ?></td>
                            <td><?php echo htmlspecialchars($student['parentPhone'] ?? 'N/A'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="alert alert-warning">No students with parent contacts found.</div>
            <?php endif; ?>
        </div>
        
        <!-- Navigation -->
        <div class="text-center">
            <a href="attendance.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Back to Attendance System
            </a>
            <a href="messages.php" class="btn btn-info">
                <i class="fas fa-envelope"></i> View Messages Dashboard
            </a>
        </div>
    </div>
</body>
</html>