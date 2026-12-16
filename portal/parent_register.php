<?php

require_once __DIR__ . '/lib/account_views.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && account_view_available()) {
    account_v2_page('parent');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Registration - Maryland School</title>

    <!-- Google Fonts - Lato -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* ===== ROOT VARIABLES (MATCHING FIGMA DESIGN) ===== */
        :root {
            --primary-blue: #5B8DEF;
            --text-dark: #2D3748;
            --text-gray: #718096;
            --text-light: #FFFFFF;
            --bg-white: #FFFFFF;
            --bg-light-gray: #F7FAFC;
            --border-color: #E2E8F0;
            --input-focus: #5B8DEF;
        }

        /* ===== GLOBAL STYLES ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Lato', sans-serif;
            background-color: var(--bg-light-gray);
            overflow-x: hidden;
        }

        /* ===== SPLIT SCREEN CONTAINER ===== */
        .registration-container {
            display: flex;
            min-height: 100vh;
            overflow: hidden;
        }

        /* ===== LEFT SIDE - TESTIMONIAL WITH CAROUSEL ===== */
        .left-side {
            flex: 0 0 50%;
            width: 50%;
            background-image: url('../assets/images/parent registration image.png');
            background-size: cover;
            background-position: center;
            position: relative;
            display: flex;
            align-items: flex-end;
            padding: 60px;
        }

        .left-side::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.3));
        }

        .testimonial-card {
            position: relative;
            z-index: 2;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 32px;
            color: white;
        }

        .testimonial-quote {
            font-size: 20px;
            line-height: 1.6;
            margin-bottom: 24px;
            font-weight: 400;
        }

        .testimonial-author {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .testimonial-role {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 16px;
        }

        .testimonial-stars {
            margin-bottom: 20px;
        }

        .testimonial-stars i {
            color: #FFD700;
            font-size: 18px;
            margin-right: 4px;
        }

        .carousel-controls {
            display: flex;
            gap: 12px;
        }

        .carousel-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            border: none;
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .carousel-btn:hover {
            background: rgba(255, 255, 255, 0.5);
        }

        /* ===== RIGHT SIDE - REGISTRATION FORM ===== */
        .right-side {
            flex: 0 0 50%;
            width: 50%;
            background-color: var(--bg-white);
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 60px 40px;
            overflow-y: auto;
        }

        .form-wrapper {
            max-width: 450px;
            width: 100%;
        }

        .form-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .logo-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 24px;
        }

        .header-logo-image {
            height: 30px;
            width: auto;
        }

        .logo-icon {
            width: 32px;
            height: 32px;
            background-color: var(--primary-blue);
            border-radius: 50%;
        }

        .logo-text {
            font-size: 20px;
            font-weight: 600;
            display: flex;
            gap: 4px;
        }

        .logo-dark {
            color: var(--text-dark);
        }

        .logo-blue {
            color: var(--primary-blue);
        }

        .logo-text .school {
            color: var(--primary-blue);
        }

        .input-icon-svg {
            width: 20px;
            height: 20px;
            opacity: 0.6;
        }

        .form-title {
            font-size: 28px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 8px;
        }

        .form-subtitle {
            font-size: 14px;
            color: var(--text-gray);
        }

        /* ===== FORM STYLES ===== */
        .form-group {
            margin-bottom: 16px;
            position: relative;
        }

        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 8px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-gray);
            font-size: 16px;
            pointer-events: none;
        }

        .input-icon.clickable {
            pointer-events: auto;
            cursor: pointer;
        }

        .form-control {
            width: 100%;
            height: 48px;
            padding: 12px 48px 12px 16px;
            font-size: 14px;
            font-family: 'Lato', sans-serif;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background-color: var(--bg-white);
            color: var(--text-dark);
            transition: all 0.2s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px rgba(91, 141, 239, 0.1);
        }

        .form-control::placeholder {
            color: #A0AEC0;
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23718096' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 16px center;
            padding-right: 48px;
        }

        /* Phone input with country code */
        .phone-wrapper {
            display: flex;
            gap: 8px;
        }

        .country-code {
            flex: 0 0 80px;
            position: relative;
        }

        .country-flag {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 20px;
        }

        .phone-wrapper .form-control {
            padding-left: 48px;
        }

        .phone-number {
            flex: 1;
        }

        /* Section headers */
        .section-header {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-dark);
            margin: 32px 0 16px 0;
        }

        /* Add child button */
        .add-child-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--primary-blue);
            font-size: 14px;
            font-weight: 600;
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px 0;
            margin-bottom: 16px;
        }

        .add-child-btn:hover {
            opacity: 0.8;
        }

        /* Checkbox */
        .checkbox-wrapper {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin: 24px 0;
        }

        .checkbox-wrapper input[type="checkbox"] {
            width: 20px;
            height: 20px;
            margin-top: 2px;
            cursor: pointer;
            accent-color: var(--primary-blue);
        }

        .checkbox-label {
            font-size: 14px;
            color: var(--text-gray);
            cursor: pointer;
        }

        /* Submit button */
        .submit-btn {
            width: 100%;
            height: 48px;
            background-color: var(--primary-blue);
            color: white;
            font-size: 16px;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 24px;
        }

        .submit-btn:hover {
            background-color: #4372CE;
            box-shadow: 0 4px 12px rgba(91, 141, 239, 0.3);
        }

        .submit-btn:disabled {
            background-color: #CBD5E0;
            cursor: not-allowed;
        }

        /* Sign in link */
        .signin-link {
            text-align: center;
            font-size: 14px;
            color: var(--text-gray);
        }

        .signin-link a {
            color: var(--primary-blue);
            font-weight: 600;
            text-decoration: none;
        }

        .signin-link a:hover {
            text-decoration: underline;
        }

        /* Alert styles */
        .alert-fixed {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
            min-width: 350px;
            padding: 16px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .alert-success {
            background-color: #D4EDDA;
            color: #155724;
            border: 1px solid #C3E6CB;
        }

        .alert-danger {
            background-color: #F8D7DA;
            color: #721C24;
            border: 1px solid #F5C6CB;
        }

        .alert-warning {
            background-color: #FFF3CD;
            color: #856404;
            border: 1px solid #FFEAA7;
        }

        .alert .close {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            opacity: 0.5;
        }

        .alert .close:hover {
            opacity: 1;
        }

        /* Student entry styling */
        .student-entry {
            position: relative;
            padding-left: 40px;
            margin-bottom: 12px;
        }

        .student-entry .remove-btn {
            position: absolute;
            left: 0;
            top: 12px;
            background: none;
            border: none;
            color: #E53E3E;
            cursor: pointer;
            font-size: 18px;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
        }

        .student-entry .remove-btn:hover {
            background-color: #FED7D7;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .registration-container {
                flex-direction: column;
            }

            .left-side {
                flex: 0 0 auto;
                min-height: 300px;
            }

            .right-side {
                padding: 40px 32px;
            }
        }

        @media (max-width: 768px) {
            .left-side {
                padding: 40px 24px;
                min-height: 250px;
            }

            .testimonial-quote {
                font-size: 16px;
            }

            .right-side {
                padding: 32px 24px;
            }

            .form-title {
                font-size: 24px;
            }

            .phone-wrapper {
                flex-direction: column;
            }

            .country-code {
                flex: 1;
            }
        }
    </style>
</head>
<body>
    <!-- Alert Container -->
    <div id="alertContainer"></div>

    <div class="registration-container">
        <!-- Left Side - Testimonial -->
        <div class="left-side">
            <div class="testimonial-card">
                <p class="testimonial-quote">
                    "Our students have the best facilities and equipment's to prepare them for their respective career"
                </p>
                <div class="testimonial-author">Thomas Cranbury</div>
                <div class="testimonial-role">Principal<br>Maryland Public School</div>
                <div class="testimonial-stars">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                </div>
                <div class="carousel-controls">
                    <button class="carousel-btn" onclick="previousTestimonial()">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="carousel-btn" onclick="nextTestimonial()">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Right Side - Registration Form -->
        <div class="right-side">
            <div class="form-wrapper">
                <div class="form-header">
                <div class="logo-container">
                    <img src="../assets/images/Logo.png" alt="Maryland School" class="header-logo-image">
                    <div class="logo-text">
                        <span class="logo-dark">Maryland</span>
                        <span class="logo-blue">School</span>
                    </div>
                </div>
                <h1 class="form-title">Parent Registration</h1>
                <p class="form-subtitle">Create your account to monitor the progress of your child</p>
            </div>

            <form id="registerForm" method="POST">
                <!-- Hidden role field -->
                <input type="hidden" name="role" value="parent">

                <!-- Select Title -->
                <div class="form-group">
                    <div class="input-wrapper">
                        <select name="title" id="title" class="form-control" required>
                            <option value="">Select title</option>
                            <option value="Mr">Mr</option>
                            <option value="Mrs">Mrs</option>
                            <option value="Ms">Ms</option>
                            <option value="Dr">Dr</option>
                        </select>
                        <img src="../assets/svg/Dowm arrow.svg" alt="" class="input-icon input-icon-svg">
                    </div>
                </div>

                <!-- Full Name -->
                <div class="form-group">
                    <div class="input-wrapper">
                        <input type="text" name="firstName" id="firstName" class="form-control" placeholder="Full name" required>
                        <img src="../assets/svg/profile.svg" alt="" class="input-icon input-icon-svg">
                    </div>
                </div>

                <!-- Hidden surname field for backend compatibility -->
                <input type="hidden" name="surName" id="surName" value="">

                <!-- Phone Number -->
                <div class="form-group">
                    <div class="phone-wrapper">
                        <div class="country-code">
                            <div class="input-wrapper">
                                <input type="text" class="form-control" value="+1" readonly>
                                <span class="country-flag">🇺🇸</span>
                            </div>
                        </div>
                        <div class="phone-number">
                            <div class="input-wrapper">
                                <input type="tel" name="phone" id="phone" class="form-control" placeholder="123-456-7890" required>
                                <img src="../assets/svg/call.svg" alt="" class="input-icon input-icon-svg">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Email Address -->
                <div class="form-group">
                    <div class="input-wrapper">
                        <input type="email" name="email" id="email" class="form-control" placeholder="Email address" required>
                        <img src="../assets/svg/email.svg" alt="" class="input-icon input-icon-svg">
                    </div>
                </div>

                <!-- Select Gender -->
                <div class="form-group">
                    <div class="input-wrapper">
                        <select name="gender" id="gender" class="form-control" required>
                            <option value="">Select gender</option>
                            <option value="1">Male</option>
                            <option value="2">Female</option>
                        </select>
                        <img src="../assets/svg/Dowm arrow.svg" alt="" class="input-icon input-icon-svg">
                    </div>
                </div>

                <!-- Password -->
                <div class="form-group">
                    <div class="input-wrapper">
                        <input type="password" name="password" id="password" class="form-control" placeholder="Enter password" required minlength="6">
                        <img src="../assets/svg/eye-slash.svg" alt="Show password" class="input-icon input-icon-svg clickable" id="togglePassword" onclick="togglePasswordVisibility('password')">
                    </div>
                </div>

                <!-- Confirm Password -->
                <div class="form-group">
                    <div class="input-wrapper">
                        <input type="password" name="confirmPassword" id="confirmPassword" class="form-control" placeholder="Confirm password" required>
                        <img src="../assets/svg/eye-slash.svg" alt="Show password" class="input-icon input-icon-svg clickable" id="toggleConfirmPassword" onclick="togglePasswordVisibility('confirmPassword')">
                    </div>
                </div>

                <!-- Link Your Child Section -->
                <div class="section-header">Link your child</div>

                <div id="studentContainer">
                    <div class="student-entry">
                        <div class="input-wrapper">
                            <input type="number" name="studentIDs[]" class="form-control" placeholder="Enter student ID" required>
                            <i class="fas fa-id-card input-icon"></i>
                        </div>
                    </div>
                </div>

                <button type="button" class="add-child-btn" onclick="addStudentField()">
                    <i class="fas fa-plus-circle"></i>
                    Add another child
                </button>

                <!-- Terms and Conditions -->
                <div class="checkbox-wrapper">
                    <input type="checkbox" id="agreeTerms" name="agreeTerms" value="1" required>
                    <label for="agreeTerms" class="checkbox-label">
                        I agree to the Terms and Conditions of this research project
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="submit-btn" id="btnRegister">Continue</button>

                <!-- Sign In Link -->
                <div class="signin-link">
                    Have an account? <a href="index.php">Sign In</a>
                </div>
            </form>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- OTP Modal Component -->
    <?php include 'components/otp_modal.php'; ?>

    <script>
        // Password visibility toggle
        function togglePasswordVisibility(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = document.getElementById('toggle' + fieldId.charAt(0).toUpperCase() + fieldId.slice(1));

            if (field.type === 'password') {
                field.type = 'text';
                icon.src = '../assets/svg/eye.svg';
                icon.alt = 'Hide password';
            } else {
                field.type = 'password';
                icon.src = '../assets/svg/eye-slash.svg';
                icon.alt = 'Show password';
            }
        }

        // Add student field
        function addStudentField() {
            const studentHTML = `
                <div class="student-entry">
                    <button type="button" class="remove-btn" onclick="removeStudentField(this)">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="input-wrapper">
                        <input type="number" name="studentIDs[]" class="form-control" placeholder="Enter student ID" required>
                        <i class="fas fa-id-card input-icon"></i>
                    </div>
                </div>
            `;
            $('#studentContainer').append(studentHTML);
        }

        // Remove student field
        function removeStudentField(button) {
            $(button).closest('.student-entry').remove();
        }

        // Carousel functions (placeholder for future implementation)
        function previousTestimonial() {
            // Future: Add carousel logic
        }

        function nextTestimonial() {
            // Future: Add carousel logic
        }

        // Show alert function
        function showAlert(message, type) {
            const alertHTML = `
                <div class="alert-fixed alert-${type}">
                    <span>${message}</span>
                    <button class="close" onclick="this.parentElement.remove()">&times;</button>
                </div>
            `;
            $('#alertContainer').html(alertHTML);

            // Auto-hide after 5 seconds
            setTimeout(function() {
                $('.alert-fixed').fadeOut(300, function() { $(this).remove(); });
            }, 5000);
        }

        // Form submission
        $(document).ready(function() {
            $('#registerForm').on('submit', function(e) {
                e.preventDefault();

                // Split full name into firstName and surName for backend
                const fullName = $('#firstName').val().trim();
                const [firstName, ...surnameParts] = fullName.split(/\s+/);
                const surName = surnameParts.join(' ') || firstName;

                // Validate passwords match
                const password = $('#password').val();
                const confirmPassword = $('#confirmPassword').val();

                if (password !== confirmPassword) {
                    showAlert('Passwords do not match!', 'danger');
                    return false;
                }

                // Format phone number with country code
                const phone = $('#phone').val();
                const digits = phone.replace(/\D/g, '');
                const formattedPhone = digits.length === 11 && digits.startsWith('1') ? '+' + digits : '+1' + digits;

                // Check terms agreement
                if (!$('#agreeTerms').is(':checked')) {
                    showAlert('You must agree to the Terms and Conditions', 'warning');
                    return false;
                }

                // Disable submit button and show loading
                $('#btnRegister').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');

                const normalized = { firstName, surName, phone: formattedPhone };
                const registrationData = $(this).serializeArray().map(field => ({
                    name: field.name,
                    value: normalized[field.name] ?? field.value
                }));

                // Submit form via AJAX
                $.ajax({
                    type: 'POST',
                    url: 'register_handler.php',
                    data: registrationData,
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            showAlert(response.message, 'success');
                            $('#btnRegister').prop('disabled', false).html('Continue');

                            // Show OTP modal instead of redirecting - PASS 'parent' ROLE
                            setTimeout(function() {
                                showOTPModal(response.email, 'parent');
                            }, 1000);
                        } else {
                            showAlert(response.message, 'danger');
                            $('#btnRegister').prop('disabled', false).html('Continue');
                        }
                    },
                    error: function() {
                        showAlert('Registration failed. Please try again.', 'danger');
                        $('#btnRegister').prop('disabled', false).html('Continue');
                    }
                });
            });

            // Phone number formatting
            $('#phone').on('input', function() {
                let value = $(this).val().replace(/\D/g, '');
                if (value.length > 3 && value.length <= 6) {
                    value = value.slice(0, 3) + '-' + value.slice(3);
                } else if (value.length > 6) {
                    value = value.slice(0, 3) + '-' + value.slice(3, 6) + '-' + value.slice(6, 10);
                }
                $(this).val(value);
            });
        });
    </script>
</body>
</html>
