<?php
// SMS Functions for Twilio Integration
// File: sms_functions.php

// Twilio Configuration - PLACEHOLDER VALUES
// Replace with your actual credentials in production
define('TWILIO_ACCOUNT_SID', 'YOUR_TWILIO_ACCOUNT_SID');
define('TWILIO_AUTH_TOKEN', 'YOUR_TWILIO_AUTH_TOKEN');
define('TWILIO_PHONE_NUMBER', 'YOUR_TWILIO_PHONE_NUMBER');

/**
 * Send SMS using Twilio API
 */
function sendSMS($to, $message) {
    $accountSid = TWILIO_ACCOUNT_SID;
    $authToken = TWILIO_AUTH_TOKEN;
    $twilioNumber = TWILIO_PHONE_NUMBER;
    
    // Prepare data for Twilio API
    $data = array(
        'From' => $twilioNumber,
        'To' => $to,
        'Body' => $message
    );
    
    // Initialize cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://api.twilio.com/2010-04-01/Accounts/{$accountSid}/Messages.json");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, "{$accountSid}:{$authToken}");
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/x-www-form-urlencoded'));
    
    // Execute request
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    // Parse response
    $responseData = json_decode($response, true);
    
    if ($httpCode == 201) {
        return array(
            'success' => true,
            'message_sid' => $responseData['sid'],
            'status' => $responseData['status']
        );
    } else {
        return array(
            'success' => false,
            'error' => $responseData['message'] ?? 'Unknown error',
            'code' => $responseData['code'] ?? $httpCode
        );
    }
}

/**
 * Get parent phone number for a student
 */
function getParentPhone($studentID, $dbh) {
    try {
        $sql = "SELECT u.phone, u.firstName, u.surName 
                FROM studentparenttable sp
                INNER JOIN usertable u ON sp.parentID = u.userID
                WHERE sp.studentID = :studentID AND u.categoryID = 4
                LIMIT 1";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':studentID', $studentID);
        $stmt->execute();
        
        $parent = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($parent && !empty($parent['phone'])) {
            return array(
                'success' => true,
                'phone' => $parent['phone'],
                'name' => $parent['firstName'] . ' ' . $parent['surName']
            );
        } else {
            return array(
                'success' => false,
                'error' => 'No parent phone number found'
            );
        }
        
    } catch (Exception $e) {
        return array(
            'success' => false,
            'error' => $e->getMessage()
        );
    }
}

/**
 * Get student name
 */
function getStudentName($studentID, $dbh) {
    try {
        $sql = "SELECT firstName, surName FROM usertable WHERE userID = :studentID";
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':studentID', $studentID);
        $stmt->execute();
        
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($student) {
            return $student['firstName'] . ' ' . $student['surName'];
        }
        return 'Unknown Student';
        
    } catch (Exception $e) {
        return 'Unknown Student';
    }
}

/**
 * Count total absences for a student in current school year
 */
function countStudentAbsences($studentID, $dbh) {
    try {
        $sql = "SELECT COUNT(*) as total_absences 
                FROM attendance 
                WHERE studentID = :studentID 
                AND status = 'absent' 
                AND YEAR(date) = YEAR(CURDATE())";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':studentID', $studentID);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$result['total_absences'];
        
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Create absence message based on absence count
 */
function createAbsenceMessage($studentName, $className, $period, $totalAbsences) {
    if ($totalAbsences <= 4) {
        // First absence message
        return "Hello, this is to inform you that {$studentName} was marked absent from {$className} class today during {$period} period. If this absence was unexpected, your child can still return to class, and we will update their attendance record. If you have any questions or need assistance, please reply to this message or contact your child's teacher.";
    } else {
        // Frequent absence message
        return "Hello, this is to inform you that {$studentName} was marked absent from {$className} class today during {$period} period. {$studentName} has missed a total of {$totalAbsences} days of {$className} class this school year. Every class your child misses is a critical learning opportunity that cannot be replaced. Please let us know if you have any questions.";
    }
}

/**
 * Get the subject name for a teacher's specific period on current day
 */
function getSubjectForTeacherPeriod($teacherID, $period, $dbh) {
    try {
        $currentDay = date('l'); // Get current day (Monday, Tuesday, etc.)
        
        $sql = "SELECT s.subjectName
                FROM teacherschedule ts
                INNER JOIN subjects s ON ts.subjectID = s.subjectID
                WHERE ts.teacherID = :teacherID 
                AND ts.dayOfWeek = :currentDay 
                AND ts.period = :period
                LIMIT 1";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':teacherID', $teacherID);
        $stmt->bindParam(':currentDay', $currentDay);
        $stmt->bindParam(':period', $period);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && !empty($result['subjectName'])) {
            return $result['subjectName'];
        } else {
            // Fallback: try to get any subject this teacher teaches
            $sql = "SELECT s.subjectName FROM subjects s WHERE s.teacherID = :teacherID LIMIT 1";
            $stmt = $dbh->prepare($sql);
            $stmt->bindParam(':teacherID', $teacherID);
            $stmt->execute();
            $fallback = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $fallback ? $fallback['subjectName'] : 'Class';
        }
        
    } catch (Exception $e) {
        error_log("Error getting subject for teacher period: " . $e->getMessage());
        return 'Class'; // Generic fallback
    }
}

/**
 * Main function to send absence notification
 */
function sendAbsenceNotification($studentID, $period, $teacherID, $dbh) {
    $result = array('success' => false, 'message' => '', 'sms_sent' => false);
    
    try {
        // Get student name
        $studentName = getStudentName($studentID, $dbh);
        
        // Get parent phone number
        $parentInfo = getParentPhone($studentID, $dbh);
        
        if (!$parentInfo['success']) {
            $result['message'] = "No parent contact found for student {$studentName} (ID: {$studentID})";
            return $result;
        }
        
        // Count total absences (including this one)
        $totalAbsences = countStudentAbsences($studentID, $dbh) + 1;
        
        // Get actual class/subject name from teacherschedule table
        $className = getSubjectForTeacherPeriod($teacherID, $period, $dbh);
        
        // Create message
        $message = createAbsenceMessage($studentName, $className, $period, $totalAbsences);
        
        // Format phone number (ensure it starts with +1 for US numbers)
        $parentPhone = $parentInfo['phone'];
        if (!str_starts_with($parentPhone, '+')) {
            $parentPhone = '+1' . preg_replace('/[^0-9]/', '', $parentPhone);
        }
        
        // Send SMS
        $smsResult = sendSMS($parentPhone, $message);
        
        if ($smsResult['success']) {
            $result['success'] = true;
            $result['sms_sent'] = true;
            $result['message'] = "SMS sent to {$parentInfo['name']} ({$parentPhone}) for {$studentName}";
            $result['total_absences'] = $totalAbsences;
        } else {
            $result['message'] = "Failed to send SMS: " . $smsResult['error'];
        }
        
    } catch (Exception $e) {
        $result['message'] = "Error sending absence notification: " . $e->getMessage();
    }
    
    return $result;
}
?>