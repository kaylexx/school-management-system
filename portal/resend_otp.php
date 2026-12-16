<?php
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['account_flow'] ?? null) === 'v2') {
    require_once __DIR__ . '/lib/account_email_challenge.php';
    require_once __DIR__ . '/lib/db.php';
    require_once __DIR__ . '/lib/notify.php';
    account_challenge_json('resend-email', static function (mixed $proof): array {
        $result = is_string($proof) ? account_email_challenge_change(db(), $proof, null) : null;
        if ($result !== null) {
            notify_mail($result['email'], 'Your verification code',
                '<p>Your code is <strong>' . $result['code'] . '</strong>. It expires in 15 minutes.</p>',
                ['template' => 'otp_resend', 'user_id' => $result['user_id']]);
        }
        return ['status' => 'success', 'message' => 'If a new code can be sent, it will arrive shortly.'];
    });
}
// Public Parent and Student email verification.
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once('../essentials/config.php');
require_once(__DIR__ . '/lib/notify.php');

header('Content-Type: application/json');
header('Cache-Control: no-store');

$response = array();

try {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        $role = $_POST['role'] ?? null;

        $categoryID = match ($role) {
            'parent' => 4,
            'student' => 5,
            default => throw new InvalidArgumentException('Invalid verification request.'),
        };
        $roleName = ucfirst($role);

        // Validation
        if (empty($email)) {
            throw new InvalidArgumentException("Email is required.");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Invalid email format.");
        }

        // Find user
        $sql = "SELECT userID, email, firstName, surName, categoryID, email_verified, verification_token, verification_expiry
                FROM usertable 
                WHERE email = :email AND categoryID = :categoryID";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->bindParam(':categoryID', $categoryID, PDO::PARAM_INT);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            throw new InvalidArgumentException("No registration found for this email.");
        }

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ((int) $user['email_verified'] !== 0 || $user['verification_expiry'] === null
            || !preg_match('/\A[0-9]{6}\z/', (string) $user['verification_token'])) {
            throw new InvalidArgumentException('No registration found for this email.');
        }

        // Generate new OTP
        do {
            $newOtp = sprintf("%06d", random_int(0, 999999));
        } while ($newOtp === $user['verification_token']);
        
        // Set new expiry (15 minutes)
        $newExpiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        // Update database with new OTP
        $updateSQL = "UPDATE usertable 
                     SET verification_token = :otp, 
                         verification_expiry = :expiry 
                     WHERE userID = :userID AND email = :email AND email_verified = 0
                     AND BINARY verification_token = :previous";
        
        $stmt = $dbh->prepare($updateSQL);
        $stmt->bindParam(':otp', $newOtp, PDO::PARAM_STR);
        $stmt->bindParam(':expiry', $newExpiry, PDO::PARAM_STR);
        $stmt->bindParam(':userID', $user['userID'], PDO::PARAM_INT);
        $stmt->bindValue(':email', $user['email']);
        $stmt->bindValue(':previous', $user['verification_token']);
        $stmt->execute();
        if ($stmt->rowCount() !== 1) {
            throw new InvalidArgumentException('No registration found for this email.');
        }

        $firstName = htmlspecialchars($user['firstName'], ENT_QUOTES, 'UTF-8');
        $surName = htmlspecialchars($user['surName'], ENT_QUOTES, 'UTF-8');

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
                    <h2 style='color: #2d3748;'>Hello {$firstName} {$surName}!</h2>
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
        $mailResult = notify_mail($user['email'], $subject, $message, ['template' => 'otp_resend', 'user_id' => (int) $user['userID']]);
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
        throw new InvalidArgumentException("Invalid request method.");
    }

} catch (InvalidArgumentException $e) {
    $response = ['status' => 'error', 'message' => $e->getMessage()];
} catch (Throwable $e) {
    http_response_code(503);
    $response = ['status' => 'error', 'message' => 'Email verification is temporarily unavailable. Please try again later.'];
    error_log('[otp] Public verification service failure.');
}

echo json_encode($response);
exit();
?>
