<?php
// Universal Resend OTP Handler - Works for All Roles
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once('../essentials/config.php');
require_once(__DIR__ . '/lib/notify.php');

header('Content-Type: application/json');

$response = array();

try {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        
        $email = trim($_POST['email'] ?? '');
        $role = trim($_POST['role'] ?? 'parent');

        // Map role to categoryID
        $roleMap = [
            'admin' => 1,
            'principal' => 2,
            'teacher' => 3,
            'parent' => 4,
            'student' => 5
        ];
        
        $categoryID = $roleMap[$role] ?? 4;
        
        $roleNames = [
            'admin' => 'Admin',
            'principal' => 'Principal',
            'teacher' => 'Teacher',
            'parent' => 'Parent',
            'student' => 'Student'
        ];
        $roleName = $roleNames[$role] ?? 'Parent';

        // Validation
        if (empty($email)) {
            throw new Exception("Email is required.");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format.");
        }

        // Find user
        $sql = "SELECT userID, email, firstName, surName, categoryID, email_verified 
                FROM usertable 
                WHERE email = :email AND categoryID = :categoryID";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->bindParam(':categoryID', $categoryID, PDO::PARAM_INT);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            throw new Exception("No registration found for this email.");
        }

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Check if already verified
        if ($user['email_verified'] == 1) {
            throw new Exception("This account is already verified. Please login.");
        }

        // Generate new OTP
        $newOtp = sprintf("%06d", random_int(0, 999999));
        
        // Set new expiry (15 minutes)
        $newExpiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        // Update database with new OTP
        $updateSQL = "UPDATE usertable 
                     SET verification_token = :otp, 
                         verification_expiry = :expiry 
                     WHERE userID = :userID";
        
        $stmt = $dbh->prepare($updateSQL);
        $stmt->bindParam(':otp', $newOtp, PDO::PARAM_STR);
        $stmt->bindParam(':expiry', $newExpiry, PDO::PARAM_STR);
        $stmt->bindParam(':userID', $user['userID'], PDO::PARAM_INT);
        $stmt->execute();

        // Send email with new OTP
        $subject = "New Verification Code - Maryland Public School";
        $message = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background: #f4f4f4; }
                .container { max-width: 600px; margin: 20px auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
                .content { padding: 40px 30px; }
                .otp-box { background: #f8f9fc; border: 3px dashed #667eea; padding: 20px; text-align: center; margin: 30px 0; border-radius: 10px; }
                .otp-code { font-size: 48px; font-weight: bold; color: #667eea; letter-spacing: 8px; font-family: monospace; }
                .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
                .footer { background: #f8f9fc; padding: 20px; text-align: center; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1 style='margin:0; font-size: 28px;'>🏫 Maryland Public School</h1>
                    <p style='margin: 10px 0 0 0; opacity: 0.9;'>New Verification Code - {$roleName}</p>
                </div>
                <div class='content'>
                    <h2 style='color: #2d3748;'>Hello {$user['firstName']} {$user['surName']}!</h2>
                    <p style='font-size: 16px;'>You requested a new verification code. Here it is:</p>
                    
                    <div class='otp-box'>
                        <p style='margin: 0 0 10px 0; color: #666; font-size: 14px;'>Your New Verification Code:</p>
                        <div class='otp-code'>{$newOtp}</div>
                        <p style='margin: 15px 0 0 0; color: #666; font-size: 12px;'>Enter this code on the verification page</p>
                    </div>
                    
                    <div class='warning'>
                        <strong>⏰ Important:</strong> This code will expire in <strong>15 minutes</strong>. Your previous code is no longer valid.
                    </div>
                    
                    <p style='font-size: 14px; color: #999; margin-top: 30px;'>If you did not request this code, please ignore this email or contact the school administration.</p>
                </div>
                <div class='footer'>
                    <p style='margin: 0;'><strong>Maryland Public School</strong></p>
                    <p style='margin: 5px 0;'>Real-Time Student Attendance System</p>
                    <p style='margin: 5px 0;'>This is an automated message, please do not reply.</p>
                    <p style='margin: 15px 0 0 0; font-size: 11px;'>© 2025 Maryland Public School. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";

        // Send email through the notification gateway (sender identity comes from config).
        // The verification code is never returned in the response or written to logs.
        $mailResult = notify_mail($email, $subject, $message, ['template' => 'otp_resend', 'user_id' => (int) $user['userID']]);
        $emailSent = $mailResult['success'];

        // Success response
        $response['status'] = 'success';
        $response['delivery'] = !empty($mailResult['simulated']) ? 'simulated' : 'live';

        if (!empty($mailResult['simulated'])) {
            $response['message'] = "A new verification code was generated. Email delivery is simulated in local mode (no email was sent).";
        } elseif ($emailSent) {
            $response['message'] = "A new verification code has been sent to your email.";
        } else {
            $response['message'] = "New code generated. Please check your email. (Delivery may be delayed)";
            error_log("[otp] resend email delivery failed (user ID {$user['userID']})");
        }

        // Log action (no email address, no code)
        error_log("[otp] code re-issued for {$roleName} account (user ID {$user['userID']})");

    } else {
        throw new Exception("Invalid request method.");
    }

} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
    error_log("Resend OTP Error: " . $e->getMessage());
}

echo json_encode($response);
exit();
?>