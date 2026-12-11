<?php
/**
 * SMS Reply Handler for School Attendance System
 * Handles incoming SMS replies from parents via Twilio webhook
 * 
 * Webhook URL: https://yourdomain.com/path/to/handle_sms_replies.php
 */

// Set content type for Twilio response
header('Content-Type: text/xml');

// Database connection
try {
    require_once('../../essentials/config.php');
} catch (Exception $e) {
    error_log("Database config error: " . $e->getMessage());
    echo '<?xml version="1.0" encoding="UTF-8"?><Response><Message>System error</Message></Response>';
    exit;
}

// Include SMS functions
try {
    require_once('sms_functions.php');
} catch (Exception $e) {
    error_log("SMS functions error: " . $e->getMessage());
    echo '<?xml version="1.0" encoding="UTF-8"?><Response><Message>System error</Message></Response>';
    exit;
}

// Log all incoming requests for debugging
error_log("SMS Reply Handler called at " . date('Y-m-d H:i:s'));
// Raw POST bodies (phone numbers, message text) are no longer logged (Batch 01A).
error_log("SMS webhook request received (message SID present: " . (isset($_POST['MessageSid']) ? 'yes' : 'no') . ")");

// Test if database connection is working
if (!isset($dbh)) {
    error_log("Database connection failed");
    echo '<?xml version="1.0" encoding="UTF-8"?><Response><Message>Database connection failed</Message></Response>';
    exit;
}

// Validate Twilio webhook (basic security)
$requiredParams = ['From', 'Body', 'To'];
foreach ($requiredParams as $param) {
    if (!isset($_POST[$param])) {
        error_log("Missing required parameter: $param");
        echo '<?xml version="1.0" encoding="UTF-8"?><Response></Response>';
        exit;
    }
}

// Get SMS data from Twilio webhook
$fromNumber = $_POST['From']; // Parent's phone number
$messageBody = trim($_POST['Body']); // Reply message content
$toNumber = $_POST['To']; // School's Twilio number
$messageSid = $_POST['MessageSid'] ?? 'unknown';

// Log the incoming message
error_log("Incoming SMS - From: $fromNumber, Body: $messageBody");

try {
    // Process the SMS reply
    $response = processSMSReply($fromNumber, $messageBody, $toNumber, $messageSid, $dbh);
    
    // Send TwiML response
    if (isset($response['reply_message'])) {
        echo generateTwiMLResponse($response['reply_message']);
    } else {
        echo generateTwiMLResponse("Thank you for your message. We'll review it and get back to you if needed.");
    }
    
} catch (Exception $e) {
    error_log("Error processing SMS reply: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    // Send generic error response
    echo generateTwiMLResponse("Thank you for your message. We'll review it and get back to you if needed.");
}

/**
 * Process incoming SMS reply from parent
 */
function processSMSReply($fromNumber, $messageBody, $toNumber, $messageSid, $dbh) {
    
    // Clean and normalize phone number
    $cleanFromNumber = normalizePhoneNumber($fromNumber);
    
    // Find parent and student information
    $parentInfo = findParentByPhone($cleanFromNumber, $dbh);
    
    if (!$parentInfo) {
        // Unknown number - log and send generic response
        logSMSReply(null, null, $fromNumber, $messageBody, 'unknown_sender', $messageSid, $dbh);
        
        return [
            'status' => 'unknown_sender',
            'reply_message' => "Thank you for contacting Maryland Public School. If you're a parent, please ensure your phone number is registered with us."
        ];
    }
    
    // Categorize the message type
    $messageType = categorizeMessage($messageBody);
    
    // Generate appropriate response
    $replyMessage = generateResponse($messageType, $messageBody, $parentInfo);
    
    // Log the interaction
    logSMSReply($parentInfo['studentID'], $parentInfo['parentID'], $fromNumber, $messageBody, $messageType, $messageSid, $dbh);
    
    // Send response SMS if needed
    if ($replyMessage) {
        sendResponseSMS($fromNumber, $replyMessage);
    }
    
    return [
        'status' => 'processed',
        'message_type' => $messageType,
        'reply_message' => $replyMessage,
        'parent_info' => $parentInfo
    ];
}

/**
 * Find parent information by phone number
 */
function findParentByPhone($phoneNumber, $dbh) {
    try {
        // Try exact match first
        $sql = "SELECT sp.studentID, sp.parentID, 
                       pu.firstName as parentFirstName, pu.surName as parentSurName, pu.phone as parentPhone,
                       su.firstName as studentFirstName, su.surName as studentSurName
                FROM studentparenttable sp
                INNER JOIN usertable pu ON sp.parentID = pu.userID
                INNER JOIN usertable su ON sp.studentID = su.userID
                WHERE pu.phone = :phone AND pu.categoryID = 4";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':phone', $phoneNumber);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            return $result;
        }
        
        // Try partial match (last 10 digits)
        $last10Digits = substr($phoneNumber, -10);
        
        $sql = "SELECT sp.studentID, sp.parentID, 
                       pu.firstName as parentFirstName, pu.surName as parentSurName, pu.phone as parentPhone,
                       su.firstName as studentFirstName, su.surName as studentSurName
                FROM studentparenttable sp
                INNER JOIN usertable pu ON sp.parentID = pu.userID
                INNER JOIN usertable su ON sp.studentID = su.userID
                WHERE RIGHT(pu.phone, 10) = :last10 AND pu.categoryID = 4";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':last10', $last10Digits);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Error finding parent by phone: " . $e->getMessage());
        return null;
    }
}

/**
 * Categorize incoming message type
 */
function categorizeMessage($messageBody) {
    $lowerBody = strtolower($messageBody);
    
    // Acknowledgment responses
    if (preg_match('/^(thanks?|thank you|ok|okay|got it|received)$/i', trim($messageBody))) {
        return 'acknowledgment';
    }
    
    // Questions about absence
    if (preg_match('/(why|what|when|how|where)\s+(was|is)|question|\?/', $lowerBody)) {
        return 'question';
    }
    
    // Excuse/explanation for absence
    if (preg_match('/(sick|ill|doctor|appointment|emergency|family|late|traffic|overslept)/', $lowerBody)) {
        return 'excuse';
    }
    
    // Request for information
    if (preg_match('/(can you|please|need|want|help|info|information)/', $lowerBody)) {
        return 'request';
    }
    
    // Disagreement/correction
    if (preg_match('/(wrong|mistake|error|not absent|was present|incorrect)/', $lowerBody)) {
        return 'correction';
    }
    
    // Contact request
    if (preg_match('/(call|contact|speak|talk|meet|discuss)/', $lowerBody)) {
        return 'contact_request';
    }
    
    // Default to general response
    return 'general';
}

/**
 * Generate appropriate response based on message type
 */
function generateResponse($messageType, $originalMessage, $parentInfo) {
    $studentName = $parentInfo['studentFirstName'];
    
    switch ($messageType) {
        case 'acknowledgment':
            return "Thank you for confirming, {$parentInfo['parentFirstName']}. We appreciate your attention to {$studentName}'s attendance.";
            
        case 'question':
            return "Thank you for your question about {$studentName}'s absence. A teacher will review your message and respond during school hours. For urgent matters, please call the school office.";
            
        case 'excuse':
            return "Thank you for the explanation regarding {$studentName}'s absence. We've recorded your message and will update the attendance record accordingly.";
            
        case 'request':
            return "We've received your request regarding {$studentName}. A school administrator will follow up with you during regular school hours.";
            
        case 'correction':
            return "Thank you for bringing this to our attention. We'll investigate {$studentName}'s attendance record and correct any errors. A teacher will contact you to confirm.";
            
        case 'contact_request':
            return "We've noted your request to speak with someone about {$studentName}. A teacher or administrator will contact you during school hours.";
            
        case 'general':
        default:
            return "Thank you for your message regarding {$studentName}. We've received it and will respond during school hours if needed. For urgent matters, please call the school.";
    }
}

/**
 * Log SMS reply to database
 */
function logSMSReply($studentID, $parentID, $fromNumber, $messageBody, $messageType, $messageSid, $dbh) {
    try {
        $sql = "INSERT INTO sms_replies (studentID, parentID, phone_number, message_body, message_type, twilio_message_sid, status) 
                VALUES (:studentID, :parentID, :phone_number, :message_body, :message_type, :twilio_message_sid, 'unread')";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            ':studentID' => $studentID,
            ':parentID' => $parentID,
            ':phone_number' => $fromNumber,
            ':message_body' => $messageBody,
            ':message_type' => $messageType,
            ':twilio_message_sid' => $messageSid
        ]);
        
        return $dbh->lastInsertId();
        
    } catch (Exception $e) {
        error_log("Error logging SMS reply: " . $e->getMessage());
        
        // Try to create table if it doesn't exist
        createSMSRepliesTable($dbh);
        
        // Retry the insert
        try {
            $stmt = $dbh->prepare($sql);
            $stmt->execute([
                ':studentID' => $studentID,
                ':parentID' => $parentID,
                ':phone_number' => $fromNumber,
                ':message_body' => $messageBody,
                ':message_type' => $messageType,
                ':twilio_message_sid' => $messageSid
            ]);
            return $dbh->lastInsertId();
        } catch (Exception $e2) {
            error_log("Failed to log SMS reply after table creation: " . $e2->getMessage());
            return false;
        }
    }
}

/**
 * Create SMS replies table if it doesn't exist
 */
function createSMSRepliesTable($dbh) {
    try {
        $sql = "CREATE TABLE IF NOT EXISTS sms_replies (
            id INT AUTO_INCREMENT PRIMARY KEY,
            studentID INT NULL,
            parentID INT NULL,
            phone_number VARCHAR(20) NOT NULL,
            message_body TEXT NOT NULL,
            message_type VARCHAR(50) NOT NULL,
            message_sid VARCHAR(100) NOT NULL,
            received_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            status VARCHAR(20) DEFAULT 'received',
            responded_at TIMESTAMP NULL,
            response_message TEXT NULL,
            teacher_notified BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_student (studentID),
            INDEX idx_parent (parentID),
            INDEX idx_phone (phone_number),
            INDEX idx_received (received_at)
        )";
        
        $dbh->exec($sql);
        error_log("SMS replies table created successfully");
        
    } catch (Exception $e) {
        error_log("Error creating SMS replies table: " . $e->getMessage());
    }
}

/**
 * Send response SMS using existing SMS functions
 */
function sendResponseSMS($toNumber, $message) {
    try {
        return sendSMS($toNumber, $message);
    } catch (Exception $e) {
        error_log("Error sending response SMS: " . $e->getMessage());
        return false;
    }
}

/**
 * Normalize phone number format
 */
function normalizePhoneNumber($phoneNumber) {
    // Remove all non-numeric characters
    $cleaned = preg_replace('/[^0-9]/', '', $phoneNumber);
    
    // Add +1 if US number without country code
    if (strlen($cleaned) == 10) {
        $cleaned = '+1' . $cleaned;
    } elseif (strlen($cleaned) == 11 && substr($cleaned, 0, 1) == '1') {
        $cleaned = '+' . $cleaned;
    } elseif (!str_starts_with($cleaned, '+')) {
        $cleaned = '+' . $cleaned;
    }
    
    return $cleaned;
}

/**
 * Generate TwiML response for Twilio
 */
function generateTwiMLResponse($message) {
    $twiml = '<?xml version="1.0" encoding="UTF-8"?>';
    $twiml .= '<Response>';
    
    if ($message) {
        $twiml .= '<Message>' . htmlspecialchars($message) . '</Message>';
    }
    
    $twiml .= '</Response>';
    
    return $twiml;
}

// End of script - TwiML response already sent above
?>