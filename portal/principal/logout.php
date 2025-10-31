<?php
// Start the session to access session data
session_start();

// Log the logout action for security purposes
if (isset($_SESSION['userID']) && isset($_SESSION['firstName'])) {
    $userName = $_SESSION['firstName'] . ' ' . $_SESSION['surName'];
    $userId = $_SESSION['userID'];
    
    // You can log this to a database or file if needed
    error_log("Principal Portal Logout: User ID {$userId} ({$userName}) logged out at " . date('Y-m-d H:i:s'));
}

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session completely
session_destroy();

// Clear any other cookies that might be set
if (isset($_COOKIE['remember_me'])) {
    setcookie('remember_me', '', time() - 3600, '/');
}

// Redirect to the main login page
// You can change this URL to wherever your main login page is located
$redirectUrl = '../index.php'; // This will go to portal/index.php

// If you have a specific login page for principals, use that instead
// $redirectUrl = '../login.php';

// Add a small delay and show logout message
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logging Out - Maryland Public School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        
        .logout-card {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            max-width: 500px;
            width: 90%;
        }
        
        .logout-icon {
            font-size: 4rem;
            color: #667eea;
            margin-bottom: 1.5rem;
        }
        
        .countdown {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
            margin: 1rem 0;
        }
        
        .progress-bar {
            height: 6px;
            background: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
            margin: 1rem 0;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            width: 0%;
            transition: width 0.1s ease;
        }
        
        .manual-login-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin-top: 1rem;
            transition: transform 0.3s ease;
        }
        
        .manual-login-btn:hover {
            transform: translateY(-2px);
            color: white;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="logout-card">
        <div class="logout-icon">
            <i class="fas fa-sign-out-alt"></i>
        </div>
        
        <h2 class="mb-3">Successfully Logged Out</h2>
        <p class="text-muted mb-4">
            You have been successfully logged out of the Principal Portal.<br>
            Redirecting to login page in <span id="countdown">5</span> seconds...
        </p>
        
        <div class="progress-bar">
            <div class="progress-fill" id="progressBar"></div>
        </div>
        
        <p class="text-muted small mb-4">
            <i class="fas fa-shield-alt me-2"></i>
            Your session has been securely terminated
        </p>
        
        <a href="<?php echo $redirectUrl; ?>" class="manual-login-btn">
            <i class="fas fa-sign-in-alt me-2"></i>
            Login Again
        </a>
    </div>

    <script>
        let countdown = 5;
        const countdownElement = document.getElementById('countdown');
        const progressBar = document.getElementById('progressBar');
        
        // Update countdown and progress bar
        const timer = setInterval(() => {
            countdown--;
            countdownElement.textContent = countdown;
            
            // Update progress bar
            const progress = ((5 - countdown) / 5) * 100;
            progressBar.style.width = progress + '%';
            
            if (countdown <= 0) {
                clearInterval(timer);
                // Redirect to login page
                window.location.href = '<?php echo $redirectUrl; ?>';
            }
        }, 1000);
        
        // Allow manual redirect if user clicks the button
        document.querySelector('.manual-login-btn').addEventListener('click', function(e) {
            clearInterval(timer);
        });
    </script>
</body>
</html>
