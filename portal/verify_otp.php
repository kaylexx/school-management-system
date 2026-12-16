<?php

require_once __DIR__ . '/lib/account_views.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && account_view_available() && ($_GET['flow'] ?? null) === 'v2') {
    account_v2_page('verify');
}
// Get email and role from URL parameters
$email = $_GET['email'] ?? '';
$role = $_GET['role'] ?? 'parent';

if (empty($email)) {
    header("Location: parent_register.php");
    exit();
}

// Display role name
$roleNames = [
    'admin' => 'Admin',
    'principal' => 'Principal',
    'teacher' => 'Teacher',
    'parent' => 'Parent',
    'student' => 'Student'
];
$roleName = $roleNames[$role] ?? 'Parent';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Verify Email - Maryland Public School</title>
    <link rel="stylesheet" href="plugins/bootstrap/js/bootstrap.min.css" integrity="sha384-MCw98/SFnGE8fJT3GXwEOngsV7Zt27NXFoaoApmYm81iuXoPkFOJwJ8ERdknLPMO" crossorigin="anonymous">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.6.1/css/all.css" integrity="sha384-gfdkjb5BdAXd+lj+gudLWI+BXq4IuLW5IT+brZEZsLFm++aCMlF1V92rMkPaX4PP" crossorigin="anonymous">
    <link href="//maxcdn.bootstrapcdn.com/bootstrap/4.1.1/css/bootstrap.min.css" rel="stylesheet" id="bootstrap-css">
    <link rel="stylesheet" type="text/css" href="css/login.css">
    <script src="//maxcdn.bootstrapcdn.com/bootstrap/4.1.1/js/bootstrap.min.js"></script>
    <style>
        body {
            background: linear-gradient(90deg, #C7C5F4, #776BCC);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .verification-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 500px;
            width: 100%;
        }

        .icon-circle {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            animation: pulse 2s infinite;
        }

        .icon-circle i {
            font-size: 40px;
            color: white;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        h2 {
            text-align: center;
            color: #2d3748;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .subtitle {
            text-align: center;
            color: #718096;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .role-badge {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .email-display {
            background: #f8f9fc;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 30px;
            word-break: break-all;
        }

        .email-display strong {
            color: #667eea;
            font-size: 16px;
        }

        .otp-container {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin: 30px 0;
        }

        .otp-input {
            width: 60px;
            height: 60px;
            text-align: center;
            font-size: 24px;
            font-weight: bold;
            border: 3px solid #e2e8f0;
            border-radius: 10px;
            transition: all 0.3s;
            outline: none;
        }

        .otp-input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            transform: scale(1.05);
        }

        .otp-input.filled {
            border-color: #667eea;
            background: #f0f4ff;
        }

        .btn-verify {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }

        .btn-verify:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        .btn-verify:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .resend-section {
            text-align: center;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #e2e8f0;
        }

        .resend-link {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .resend-link:hover {
            color: #764ba2;
            text-decoration: underline;
        }

        .resend-link.disabled {
            color: #cbd5e0;
            cursor: not-allowed;
            pointer-events: none;
        }

        .timer {
            color: #e53e3e;
            font-weight: 700;
            font-size: 16px;
        }

        .alert {
            margin-top: 20px;
            border-radius: 10px;
            animation: slideIn 0.5s;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .back-link {
            text-align: center;
            margin-top: 20px;
        }

        .back-link a {
            color: #718096;
            text-decoration: none;
            font-size: 14px;
        }

        .back-link a:hover {
            color: #667eea;
        }
    </style>
</head>

<body>
    <div class="verification-card">
        <div class="icon-circle">
            <i class="fas fa-envelope"></i>
        </div>

        <div class="text-center">
            <span class="role-badge"><?php echo htmlspecialchars($roleName); ?> Registration</span>
        </div>

        <h2>Verify Your Email</h2>
        <p class="subtitle">We've sent a 6-digit verification code to:</p>

        <div class="email-display">
            <strong><?php echo htmlspecialchars($email); ?></strong>
        </div>

        <form id="otpForm">
            <input type="hidden" name="email" id="email" value="<?php echo htmlspecialchars($email); ?>">
            <input type="hidden" name="role" id="role" value="<?php echo htmlspecialchars($role); ?>">
            
            <div class="otp-container">
                <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autocomplete="off" data-index="0">
                <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autocomplete="off" data-index="1">
                <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autocomplete="off" data-index="2">
                <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autocomplete="off" data-index="3">
                <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autocomplete="off" data-index="4">
                <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autocomplete="off" data-index="5">
            </div>

            <button type="submit" class="btn-verify" id="btnVerify">
                <i class="fas fa-check-circle"></i> Verify Code
            </button>
        </form>

        <div id="alertContainer"></div>

        <div class="resend-section">
            <p style="color: #718096; margin-bottom: 10px;">Didn't receive the code?</p>
            <a href="#" class="resend-link" id="resendLink">
                <i class="fas fa-redo"></i> Resend Code
            </a>
            <p style="margin-top: 10px; color: #718096; font-size: 14px;">
                Code expires in: <span class="timer" id="timer">15:00</span>
            </p>
        </div>

        <div class="back-link">
            <a href="<?php echo $role === 'parent' ? 'parent_register.php' : ($role === 'student' ? 'student_register.php' : 'parent_register.php'); ?>">
                <i class="fas fa-arrow-left"></i> Back to Registration
            </a>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            const inputs = $('.otp-input');
            const email = $('#email').val();
            const role = $('#role').val();
            let timeLeft = 900; // 15 minutes in seconds

            // Auto-focus first input
            inputs.first().focus();

            // Handle input
            inputs.on('input', function() {
                const $this = $(this);
                const value = $this.val();

                // Only allow numbers
                if (!/^\d$/.test(value)) {
                    $this.val('');
                    return;
                }

                // Add filled class
                $this.addClass('filled');

                // Move to next input
                const index = $this.data('index');
                if (index < 5 && value) {
                    inputs.eq(index + 1).focus();
                }

                // Check if all inputs filled
                checkAllFilled();
            });

            // Handle backspace
            inputs.on('keydown', function(e) {
                const $this = $(this);
                const index = $this.data('index');

                if (e.key === 'Backspace') {
                    if (!$this.val() && index > 0) {
                        inputs.eq(index - 1).focus().val('').removeClass('filled');
                    } else {
                        $this.val('').removeClass('filled');
                    }
                }
            });

            // Handle paste
            inputs.first().on('paste', function(e) {
                e.preventDefault();
                const pastedData = e.originalEvent.clipboardData.getData('text').trim();
                
                if (/^\d{6}$/.test(pastedData)) {
                    const digits = pastedData.split('');
                    inputs.each(function(index) {
                        $(this).val(digits[index]).addClass('filled');
                    });
                    inputs.last().focus();
                    checkAllFilled();
                }
            });

            function checkAllFilled() {
                const allFilled = inputs.toArray().every(input => $(input).val() !== '');
                $('#btnVerify').prop('disabled', !allFilled);
            }

            // Timer countdown
            function updateTimer() {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                $('#timer').text(`${minutes}:${seconds.toString().padStart(2, '0')}`);

                if (timeLeft <= 0) {
                    showAlert('Code expired. Please request a new code.', 'danger');
                    $('#btnVerify').prop('disabled', true);
                    $('#resendLink').removeClass('disabled');
                } else {
                    timeLeft--;
                    setTimeout(updateTimer, 1000);
                }
            }
            updateTimer();

            // Submit form
            $('#otpForm').on('submit', function(e) {
                e.preventDefault();

                // Get OTP code
                let otp = '';
                inputs.each(function() {
                    otp += $(this).val();
                });

                if (otp.length !== 6) {
                    showAlert('Please enter all 6 digits', 'warning');
                    return;
                }

                // Disable button and show loading
                $('#btnVerify').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Verifying...');

                // Send verification request
                $.ajax({
                    type: 'POST',
                    url: 'verify_otp_handler.php',
                    data: {
                        email: email,
                        role: role,
                        otp: otp
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            showAlert(response.message, 'success');
                            setTimeout(function() {
                                window.location.href = 'index.php?verified=1';
                            }, 2000);
                        } else {
                            showAlert(response.message, 'danger');
                            $('#btnVerify').prop('disabled', false).html('<i class="fas fa-check-circle"></i> Verify Code');
                            
                            // Clear inputs on error
                            inputs.val('').removeClass('filled');
                            inputs.first().focus();
                        }
                    },
                    error: function() {
                        showAlert('Verification failed. Please try again.', 'danger');
                        $('#btnVerify').prop('disabled', false).html('<i class="fas fa-check-circle"></i> Verify Code');
                    }
                });
            });

            // Resend OTP
            $('#resendLink').on('click', function(e) {
                e.preventDefault();
                
                if ($(this).hasClass('disabled')) return;

                $(this).addClass('disabled').html('<i class="fas fa-spinner fa-spin"></i> Sending...');

                $.ajax({
                    type: 'POST',
                    url: 'resend_otp.php',
                    data: { 
                        email: email,
                        role: role 
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            showAlert(response.message, 'success');
                            timeLeft = 900; // Reset timer
                            inputs.val('').removeClass('filled');
                            inputs.first().focus();
                        } else {
                            showAlert(response.message, 'danger');
                        }
                        
                        // Re-enable after 60 seconds
                        setTimeout(function() {
                            $('#resendLink').removeClass('disabled').html('<i class="fas fa-redo"></i> Resend Code');
                        }, 60000);
                    },
                    error: function() {
                        showAlert('Failed to resend code. Please try again.', 'danger');
                        $('#resendLink').removeClass('disabled').html('<i class="fas fa-redo"></i> Resend Code');
                    }
                });
            });

            function showAlert(message, type) {
                const alertHTML = `
                    <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                        ${message}
                        <button type="button" class="close" data-dismiss="alert">
                            <span>&times;</span>
                        </button>
                    </div>
                `;
                $('#alertContainer').html(alertHTML);
            }
        });
    </script>
</body>
</html>