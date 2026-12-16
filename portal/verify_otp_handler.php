<?php
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['account_flow'] ?? null) === 'v2') {
    require_once __DIR__ . '/lib/account_email_challenge.php';
    require_once __DIR__ . '/lib/db.php';
    require_once __DIR__ . '/lib/notify.php';
    account_challenge_json('verify-email', static function (mixed $proof): array {
        $code = $_POST['otp'] ?? '';
        $result = is_string($proof) ? account_email_challenge_change(db(), $proof, is_string($code) ? $code : '') : null;
        if ($result === null) {
            return ['status' => 'error', 'message' => 'The code could not be confirmed. Check the code or request a new one.'];
        }
        unset($_SESSION['account_email_proof']);
        $_SESSION['account_confirmation'] = true;
        return ['status' => 'success', 'message' => 'Email confirmed.', 'redirectUrl' => 'verify_email.php'];
    });
}
// Public Parent and Student email verification.
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once('../essentials/config.php');

header('Content-Type: application/json');
header('Cache-Control: no-store');

$response = array();

try {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        $otp = is_string($_POST['otp'] ?? null) ? trim($_POST['otp']) : '';
        $role = $_POST['role'] ?? null;

        // Debug logging of emails, codes and POST data was removed (Batch 01A, B1-04).

        $categoryID = match ($role) {
            'parent' => 4,
            'student' => 5,
            default => throw new InvalidArgumentException('Invalid verification request.'),
        };
        $roleName = ucfirst($role);

        // Validation
        if (empty($email) || empty($otp)) {
            throw new InvalidArgumentException("Email and OTP code are required.");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Invalid email format.");
        }

        if (!preg_match('/^\d{6}$/', $otp)) {
            throw new InvalidArgumentException("OTP must be 6 digits.");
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
            throw new InvalidArgumentException("No registration found for this email and role.");
        }

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Check if already verified
        if ($user['email_verified'] == 1) {
            throw new InvalidArgumentException("This account is already verified. Please login.");
        }

        // Check if OTP matches
        if ($user['verification_expiry'] === null || !hash_equals((string) $user['verification_token'], $otp)) {
            throw new InvalidArgumentException("Invalid verification code. Please check and try again.");
        }

        // Check if OTP has expired
        $currentTime = new DateTime();
        $expiryTime = new DateTime($user['verification_expiry']);
        
        if ($currentTime > $expiryTime) {
            throw new InvalidArgumentException("Verification code has expired. Please request a new code.");
        }

        // All checks passed - verify the account
        $updateSQL = "UPDATE usertable 
                     SET email_verified = 1, 
                         verification_token = NULL, 
                         verification_expiry = NULL 
                     WHERE userID = :userID AND email = :email AND email_verified = 0
                     AND BINARY verification_token = :otp AND verification_expiry >= NOW()";
        
        $stmt = $dbh->prepare($updateSQL);
        $stmt->bindParam(':userID', $user['userID'], PDO::PARAM_INT);
        $stmt->bindValue(':email', $user['email']);
        $stmt->bindValue(':otp', $otp);
        $stmt->execute();
        if ($stmt->rowCount() !== 1) {
            throw new InvalidArgumentException('Invalid verification code. Please request a new code.');
        }

        $response['status'] = 'success';
        $response['message'] = "Email verified successfully! You can now login to your {$roleName} portal.";
        $response['userID'] = $user['userID'];
        $response['role'] = $role;

        // Log success
        error_log("[otp] email verified for {$roleName} account (user ID {$user['userID']})");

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