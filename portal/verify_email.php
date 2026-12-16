<?php

require_once __DIR__ . '/lib/account_views.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && !isset($_GET['token']) && account_view_available()) {
    session_bootstrap();
    if (!empty($_SESSION['account_confirmation'])) {
        account_v2_page('confirmed');
    }
}
// Email Verification Handler
require_once('../essentials/config.php');

$message = '';
$messageType = '';

try {
    $token = is_string($_GET['token'] ?? null) ? trim($_GET['token']) : '';
    // The legacy email-only link must never accept the six-digit public OTP.
    if ($token !== '' && !preg_match('/\A[0-9]{6}\z/', $token)) {
        
        // Find user with this token
        $sql = "SELECT userID, email, firstName, surName, verification_token, verification_expiry 
                FROM usertable 
                WHERE BINARY verification_token = :token AND categoryID = 4 AND email_verified = 0";
        
        $stmt = $dbh->prepare($sql);
        $stmt->bindParam(':token', $token, PDO::PARAM_STR);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Check if token has expired
            $currentTime = new DateTime();
            $expiryTime = new DateTime($user['verification_expiry']);
            
            if ($user['verification_expiry'] === null || $currentTime > $expiryTime) {
                $messageType = 'danger';
                $message = "This verification link has expired. Please contact the school to resend the verification email.";
            } else {
                // Update user to mark as verified
                $updateSQL = "UPDATE usertable 
                             SET email_verified = 1, 
                                 verification_token = NULL, 
                                 verification_expiry = NULL 
                             WHERE userID = :userID AND email_verified = 0
                               AND BINARY verification_token = :token AND verification_expiry >= NOW()";
                
                $stmt = $dbh->prepare($updateSQL);
                $stmt->bindParam(':userID', $user['userID'], PDO::PARAM_INT);
                $stmt->bindValue(':token', $token);
                $stmt->execute();
                $messageType = $stmt->rowCount() === 1 ? 'success' : 'danger';
                $message = $messageType === 'success'
                    ? 'Your email has been verified successfully. You can now log in to the Parent Portal.'
                    : 'Invalid verification link. Please contact the school for assistance.';
            }
        } else {
            $messageType = 'danger';
            $message = "Invalid verification link. Please check your email or contact the school for assistance.";
        }
    } else {
        $messageType = 'danger';
        $message = "No verification token provided.";
    }
    
} catch (PDOException $e) {
    $messageType = 'danger';
    $message = "Email verification is temporarily unavailable. Please try again later.";
    error_log("[otp] Legacy verification service failure.");
}
if (account_view_available()) {
    account_v2_page($messageType === 'success' ? 'confirmed' : 'confirmation-failed');
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Email Verification - Maryland Public School</title>
    <link rel="stylesheet" href="plugins/bootstrap/js/bootstrap.min.css" integrity="sha384-MCw98/SFnGE8fJT3GXwEOngsV7Zt27NXFoaoApmYm81iuXoPkFOJwJ8ERdknLPMO" crossorigin="anonymous">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.6.1/css/all.css" integrity="sha384-gfdkjb5BdAXd+lj+gudLWI+BXq4IuLW5IT+brZEZsLFm++aCMlF1V92rMkPaX4PP" crossorigin="anonymous">
    <link href="//maxcdn.bootstrapcdn.com/bootstrap/4.1.1/css/bootstrap.min.css" rel="stylesheet" id="bootstrap-css">
    <link rel="stylesheet" type="text/css" href="css/login.css">
    <style>
        body {
            background: linear-gradient(90deg, #C7C5F4, #776BCC);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .verification-card {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            max-width: 500px;
            text-align: center;
        }
        .success-icon {
            font-size: 80px;
            color: #28a745;
            margin-bottom: 20px;
        }
        .error-icon {
            font-size: 80px;
            color: #dc3545;
            margin-bottom: 20px;
        }
        .btn-login {
            background: linear-gradient(90deg, #4e73df, #224abe);
            color: white;
            padding: 12px 40px;
            border: none;
            border-radius: 5px;
            font-weight: bold;
            margin-top: 20px;
            transition: all 0.3s;
        }
        .btn-login:hover {
            transform: scale(1.05);
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="verification-card">
            <?php if ($messageType === 'success'): ?>
                <i class="fas fa-check-circle success-icon"></i>
                <h2>Email Verified!</h2>
                <div class="alert alert-success mt-3">
                    <?php echo $message; ?>
                </div>
                <a href="index.php" class="btn btn-login">
                    <i class="fas fa-sign-in-alt"></i> Login Now
                </a>
            <?php else: ?>
                <i class="fas fa-times-circle error-icon"></i>
                <h2>Verification Failed</h2>
                <div class="alert alert-danger mt-3">
                    <?php echo $message; ?>
                </div>
                <a href="parent_register.php" class="btn btn-login">
                    <i class="fas fa-user-plus"></i> Register Again
                </a>
                <a href="index.php" class="btn btn-login ml-2">
                    <i class="fas fa-home"></i> Go to Login
                </a>
            <?php endif; ?>
            
            <div class="mt-4">
                <small class="text-muted">
                    Need help? Contact the school administration.
                </small>
            </div>
        </div>
    </div>
</body>
</html>
