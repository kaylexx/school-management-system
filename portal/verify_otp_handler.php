<?php
// Universal OTP Verification Handler - Works for All Roles
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once('../essentials/config.php');

header('Content-Type: application/json');

$response = array();

try {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        
        $email = trim($_POST['email'] ?? '');
        $otp = trim($_POST['otp'] ?? '');
        $role = trim($_POST['role'] ?? 'parent');

        // Debug logging of emails, codes and POST data was removed (Batch 01A, B1-04).

        // Map role to categoryID
        $roleMap = [
            'admin' => 1,
            'principal' => 2,
            'teacher' => 3,
            'parent' => 4,
            'student' => 5
        ];

        // Get categoryID for this role
        // CRITICAL: Explicit integer casting to prevent type mismatch
        $categoryID = (int)($roleMap[$role] ?? 4);

        // Validation
        if (empty($email) || empty($otp)) {
            throw new Exception("Email and OTP code are required.");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format.");
        }

        if (!preg_match('/^\d{6}$/', $otp)) {
            throw new Exception("OTP must be 6 digits.");
        }

        // Find user with this email, OTP, and role
        $sql = "SELECT userID, email, firstName, surName, categoryID, verification_token, verification_expiry, email_verified 
                FROM usertable 
                WHERE email = :email AND categoryID = :categoryID";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->bindParam(':categoryID', $categoryID, PDO::PARAM_INT);  // MUST be PARAM_INT
        $stmt->execute();

        if ($stmt->rowCount() === 0) {
            // (A diagnostic query that read verification tokens and logged account details
            //  was removed in Batch 01A, B1-04.)
            throw new Exception("No registration found for this email and role.");
        }

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Check if already verified
        if ($user['email_verified'] == 1) {
            throw new Exception("This account is already verified. Please login.");
        }

        // Check if OTP matches
        if ($user['verification_token'] !== $otp) {
            throw new Exception("Invalid verification code. Please check and try again.");
        }

        // Check if OTP has expired
        $currentTime = new DateTime();
        $expiryTime = new DateTime($user['verification_expiry']);
        
        if ($currentTime > $expiryTime) {
            throw new Exception("Verification code has expired. Please request a new code.");
        }

        // All checks passed - verify the account
        $updateSQL = "UPDATE usertable 
                     SET email_verified = 1, 
                         verification_token = NULL, 
                         verification_expiry = NULL 
                     WHERE userID = :userID";
        
        $stmt = $dbh->prepare($updateSQL);
        $stmt->bindParam(':userID', $user['userID'], PDO::PARAM_INT);
        $stmt->execute();

        // Success!
        $roleNames = [
            'admin' => 'Admin',
            'principal' => 'Principal',
            'teacher' => 'Teacher',
            'parent' => 'Parent',
            'student' => 'Student'
        ];
        $roleName = $roleNames[$role] ?? 'User';

        $response['status'] = 'success';
        $response['message'] = "Email verified successfully! You can now login to your {$roleName} portal.";
        $response['userID'] = $user['userID'];
        $response['role'] = $role;

        // Log success
        error_log("[otp] email verified for {$roleName} account (user ID {$user['userID']})");

    } else {
        throw new Exception("Invalid request method.");
    }

} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
    error_log("OTP Verification Error: " . $e->getMessage());
}

echo json_encode($response);
exit();
?>