<?php
// Get role from URL parameter
$role = isset($_GET['role']) ? $_GET['role'] : '';

// Set page variables based on role
$pageTitle = 'Login';
$registerLink = '';
$showSignUp = true;

if ($role == 'parent') {
    $pageTitle = 'Parent Login';
    $registerLink = 'parent_register.php';
} elseif ($role == 'student') {
    $pageTitle = 'Student Login';
    $registerLink = 'student_register.php';
} elseif ($role == 'teacher' || $role == 'staff') {
    $pageTitle = 'Staff Login';
    $showSignUp = false; // Staff cannot self-register
} else {
    // Generic login (default to parent registration)
    $pageTitle = 'Login';
    $registerLink = 'parent_register.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Maryland Public Schools</title>

    <!-- Google Fonts - Lato -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom Sign-In Styles -->
    <link rel="stylesheet" href="../css/signin.css">

    <!-- jQuery -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
</head>
<body>
    <!-- Main Sign-In Container -->
    <div class="signin-container">

        <!-- Left Side - Image with Testimonial -->
        <div class="signin-left" style="background-image: url('../assets/images/Login Image.png');">
            <div class="testimonial-card">
                <div class="testimonial-quote">
                    "Our students have the best facilities and equipment's to prepare them for their respective career"
                </div>
                <div class="testimonial-author">
                    <div class="author-info">
                        <div class="testimonial-stars">
                            <span class="star">★</span>
                            <span class="star">★</span>
                            <span class="star">★</span>
                            <span class="star">★</span>
                            <span class="star">★</span>
                        </div>
                        <h4>Thomas Cranbury</h4>
                        <p>Principal</p>
                        <p>Maryland Public School</p>
                    </div>
                    <div class="testimonial-navigation">
                        <button class="nav-arrow" aria-label="Previous testimonial">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button class="nav-arrow" aria-label="Next testimonial">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Sign-In Form -->
        <div class="signin-right">

            <!-- Logo -->
            <div class="signin-logo">
                <img src="../assets/images/Logo.png" alt="Maryland School" class="logo-image">
                <div class="logo-text">
                    <span class="logo-text-gray">Maryland</span>
                    <span class="logo-text-blue">School</span>
                </div>
            </div>

            <!-- Form Container -->
            <div class="signin-form-container">

                <!-- Form Title & Subtitle -->
                <h1 class="form-title">Welcome!</h1>
                <p class="form-subtitle">
                    Welcome to Maryland Public school where we instill good education and take full responsibility of your child
                </p>

                <!-- Sign-In Form -->
                <form class="signin-form" id="signinForm" name="loginform" method="post">

                    <!-- Email Input -->
                    <div class="input-group" id="emailGroup">
                        <div class="input-wrapper">
                            <input
                                type="email"
                                id="username"
                                name="username"
                                class="form-input"
                                placeholder="Enter email address"
                                aria-label="Email address"
                                required
                            >
                            <span class="input-icon">
                                <img src="../assets/svg/email.svg" alt="" class="input-icon-svg">
                            </span>
                        </div>
                        <div class="error-message" id="emailError">Incorrect email try again</div>
                    </div>

                    <!-- Password Input -->
                    <div class="input-group" id="passwordGroup">
                        <div class="input-wrapper">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-input"
                                placeholder="Enter password"
                                aria-label="Password"
                                required
                            >
                            <span class="input-icon clickable toggle-password" id="togglePassword">
                                <img src="../assets/svg/eye-slash.svg" alt="Show password" class="input-icon-svg" id="passwordIcon">
                            </span>
                        </div>
                        <div class="error-message" id="passwordError">Incorrect password try again</div>
                    </div>

                    <!-- Remember Me & Forgot Password -->
                    <div class="form-options">
                        <label class="checkbox-wrapper">
                            <div class="custom-checkbox">
                                <input type="checkbox" id="rememberMe" name="remember">
                                <span class="checkbox-box"></span>
                            </div>
                            <span class="checkbox-label">Remember for 30 days</span>
                        </label>
                        <a href="#" class="forgot-link">Forgot password?</a>
                    </div>

                    <!-- Continue Button -->
                    <button type="submit" class="btn-primary" id="loginBtn">
                        Continue
                    </button>

                    <!-- Sign Up Link -->
                    <?php if ($showSignUp): ?>
                    <div class="signup-link-wrapper">
                        Don't have an account?
                        <a href="<?php echo $registerLink; ?>" class="signup-link">Sign Up</a>
                    </div>
                    <?php else: ?>
                    <div class="signup-link-wrapper" style="color: #6B7280;">
                        Staff accounts are created by administration
                    </div>
                    <?php endif; ?>

                </form>

            </div>

        </div>

    </div>

    <!-- JavaScript -->
    <script>
    $(document).ready(function() {

        // ============================================
        // Password Visibility Toggle
        // ============================================
        $('#togglePassword').on('click', function() {
            const passwordInput = $('#password');
            const iconImg = $('#passwordIcon');

            if (passwordInput.attr('type') === 'password') {
                passwordInput.attr('type', 'text');
                iconImg.attr('src', '../assets/svg/eye.svg');
                iconImg.attr('alt', 'Hide password');
            } else {
                passwordInput.attr('type', 'password');
                iconImg.attr('src', '../assets/svg/eye-slash.svg');
                iconImg.attr('alt', 'Show password');
            }
        });

        // ============================================
        // Input Focus/Blur States
        // ============================================
        $('.form-input').on('focus', function() {
            $(this).closest('.input-group').removeClass('has-error');
            $(this).removeClass('error');
            $(this).siblings('.error-message').removeClass('show');
        });

        // ============================================
        // Form Submission & Validation
        // ============================================
        $('#signinForm').on('submit', function(e) {
            e.preventDefault();

            const username = $('#username').val().trim();
            const password = $('#password').val();

            // Clear previous errors
            $('.form-input').removeClass('error');
            $('.error-message').removeClass('show');
            $('.input-group').removeClass('has-error');

            // Client-side validation
            if (username.length === 0) {
                showError('emailGroup', 'emailError', 'Please enter your email address');
                return false;
            }

            if (!isValidEmail(username)) {
                showError('emailGroup', 'emailError', 'Please enter a valid email address');
                return false;
            }

            if (password.length === 0) {
                showError('passwordGroup', 'passwordError', 'Please enter your password');
                return false;
            }

            // Show loading state
            const loginBtn = $('#loginBtn');
            loginBtn.addClass('loading').prop('disabled', true);

            // AJAX Login Request
            $.ajax({
                type: "POST",
                url: "login.php",
                data: {
                    action: "login",
                    username: username,
                    password: password
                },
                dataType: "json",
                success: function(data) {
                    loginBtn.removeClass('loading').prop('disabled', false);

                    if (data && data.action) {
                        // Successful login - redirect
                        window.location.href = data.action;
                    } else if (data && data.response) {
                        // Show generic error
                        alert(data.response);
                    }
                },
                error: function(xhr, status, error) {
                    loginBtn.removeClass('loading').prop('disabled', false);

                    // Parse error response
                    try {
                        const response = JSON.parse(xhr.responseText);

                        if (response.error) {
                            // Show specific field errors
                            if (response.field === 'email' || response.field === 'username') {
                                showError('emailGroup', 'emailError', 'Incorrect email try again');
                            } else if (response.field === 'password') {
                                showError('passwordGroup', 'passwordError', 'Incorrect password try again');
                            } else {
                                alert(response.error);
                            }
                        } else {
                            // Generic error
                            showError('passwordGroup', 'passwordError', 'Incorrect password try again');
                        }
                    } catch (e) {
                        // Fallback error handling
                        if (xhr.status === 401 || xhr.status === 403) {
                            showError('passwordGroup', 'passwordError', 'Incorrect password try again');
                        } else {
                            alert("Login failed. Please check your credentials and try again.");
                        }
                    }
                }
            });

            return false;
        });

        // ============================================
        // Helper Functions
        // ============================================
        function showError(groupId, errorId, message) {
            const group = $('#' + groupId);
            const input = group.find('.form-input');
            const errorMsg = $('#' + errorId);

            group.addClass('has-error');
            input.addClass('error');
            errorMsg.text(message).addClass('show');

            // Focus the input with error
            input.focus();
        }

        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        // ============================================
        // Remove Error on Input
        // ============================================
        $('.form-input').on('input', function() {
            if ($(this).hasClass('error')) {
                $(this).removeClass('error');
                $(this).closest('.input-group').removeClass('has-error');
                $(this).closest('.input-group').find('.error-message').removeClass('show');
            }
        });

    });
    </script>
</body>
</html>
