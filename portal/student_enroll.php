<?php

require_once __DIR__ . '/lib/account_views.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && account_view_available()) {
    account_v2_page('student');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - Maryland Public Schools</title>

    <!-- Google Fonts - Lato -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom Student Enrollment Styles -->
    <link rel="stylesheet" href="../css/student_enroll.css">

    <!-- jQuery -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
</head>
<body>
    <!-- Main Enrollment Container -->
    <div class="enrollment-container">

        <!-- Left Side - Image with Testimonial -->
        <div class="enrollment-left" style="background-image: url('../assets/images/Student registration image.png');">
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

        <!-- Right Side - Enrollment Form -->
        <div class="enrollment-right">

            <!-- Logo (Sticky at top) -->
            <div class="enrollment-logo">
                <a href="../index.html">
                    <div class="logo-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <span class="logo-text-gray">Maryland</span>
                    <span class="logo-text-blue">School</span>
                </a>
            </div>

            <!-- Scrollable Form Wrapper -->
            <div class="enrollment-form-wrapper">
                <div class="enrollment-form-container">

                    <!-- Form Title & Subtitle -->
                    <h1 class="form-title">Student Registration</h1>
                    <p class="form-subtitle">
                        Create your account to monitor the progress of your child
                    </p>

                    <!-- Enrollment Form -->
                    <form class="enrollment-form" id="enrollmentForm" method="post">

                        <!-- ======================================
                             SECTION 1: STUDENT INFORMATION
                             ====================================== -->

                        <!-- First Name -->
                        <div class="input-group" id="firstNameGroup">
                            <div class="input-wrapper">
                                <input
                                    type="text"
                                    id="firstName"
                                    name="firstName"
                                    class="form-input"
                                    placeholder="First name"
                                    aria-label="Student first name"
                                    pattern="[A-Za-z\s\-']+"
                                    title="Only letters, spaces, hyphens, and apostrophes allowed"
                                    required
                                >
                                <span class="input-icon">
                                    <img src="../assets/svg/profile.svg" alt="User" style="width: 20px; height: 20px; filter: invert(68%) sepia(7%) saturate(249%) hue-rotate(183deg) brightness(92%) contrast(87%);">
                                </span>
                            </div>
                            <div class="error-message" id="firstNameError">Please enter student's first name</div>
                        </div>

                        <!-- Middle Name (Optional) -->
                        <div class="input-group" id="middleNameGroup">
                            <div class="input-wrapper">
                                <input
                                    type="text"
                                    id="middleName"
                                    name="middleName"
                                    class="form-input"
                                    placeholder="Middle name (Optional)"
                                    aria-label="Student middle name"
                                    pattern="[A-Za-z\s\-']*"
                                    title="Only letters, spaces, hyphens, and apostrophes allowed"
                                >
                                <span class="input-icon">
                                    <img src="../assets/svg/profile.svg" alt="User" style="width: 20px; height: 20px; filter: invert(68%) sepia(7%) saturate(249%) hue-rotate(183deg) brightness(92%) contrast(87%);">
                                </span>
                            </div>
                            <small class="form-text text-muted" style="font-size: 12px; color: #999; display: block; margin-top: 4px; padding-left: 12px;">
                                Leave blank if no middle name
                            </small>
                        </div>

                        <!-- Last Name -->
                        <div class="input-group" id="lastNameGroup">
                            <div class="input-wrapper">
                                <input
                                    type="text"
                                    id="lastName"
                                    name="lastName"
                                    class="form-input"
                                    placeholder="Last name"
                                    aria-label="Student last name"
                                    pattern="[A-Za-z\s\-']+"
                                    title="Only letters, spaces, hyphens, and apostrophes allowed"
                                    required
                                >
                                <span class="input-icon">
                                    <img src="../assets/svg/profile.svg" alt="User" style="width: 20px; height: 20px; filter: invert(68%) sepia(7%) saturate(249%) hue-rotate(183deg) brightness(92%) contrast(87%);">
                                </span>
                            </div>
                            <div class="error-message" id="lastNameError">Please enter student's last name</div>
                        </div>

                        <!-- Date of Birth -->
                        <div class="input-group" id="dateOfBirthGroup">
                            <div class="input-wrapper">
                                <input
                                    type="date"
                                    id="dateOfBirth"
                                    name="dateOfBirth"
                                    class="form-input"
                                    aria-label="Date of birth"
                                    max="<?php echo date('Y-m-d', strtotime('-5 years')); ?>"
                                    min="<?php echo date('Y-m-d', strtotime('-25 years')); ?>"
                                    required
                                >
                            </div>
                            <div class="error-message" id="dateOfBirthError">Please enter a valid date of birth</div>
                        </div>

                        <!-- Phone Number -->
                        <div class="input-group" id="studentPhoneGroup">
                            <div class="phone-input-wrapper">
                                <div class="phone-prefix">+1</div>
                                <div class="input-wrapper" style="flex: 1;">
                                    <input
                                        type="tel"
                                        id="studentPhone"
                                        name="studentPhone"
                                        class="form-input"
                                        placeholder="123-456-7890"
                                        aria-label="Student phone number"
                                        maxlength="12"
                                        required
                                    >
                                    <span class="input-icon">
                                        <img src="../assets/svg/call.svg" alt="Phone" style="width: 20px; height: 20px; filter: invert(68%) sepia(7%) saturate(249%) hue-rotate(183deg) brightness(92%) contrast(87%);">
                                    </span>
                                </div>
                            </div>
                            <div class="error-message" id="studentPhoneError">Please enter a valid phone number (XXX-XXX-XXXX)</div>
                        </div>

                        <!-- Grade Level -->
                        <div class="input-group" id="gradeLevelGroup">
                            <div class="select-wrapper">
                                <select
                                    id="gradeLevel"
                                    name="gradeLevel"
                                    class="form-select"
                                    aria-label="Grade level"
                                    required
                                >
                                    <option value="" disabled selected>Grade Level</option>
                                    <option value="Pre-K">Pre-K</option>
                                    <option value="Kindergarten">Kindergarten</option>
                                    <option value="1st Grade">1st Grade</option>
                                    <option value="2nd Grade">2nd Grade</option>
                                    <option value="3rd Grade">3rd Grade</option>
                                    <option value="4th Grade">4th Grade</option>
                                    <option value="5th Grade">5th Grade</option>
                                    <option value="6th Grade">6th Grade</option>
                                    <option value="7th Grade">7th Grade</option>
                                    <option value="8th Grade">8th Grade</option>
                                    <option value="9th Grade">9th Grade</option>
                                    <option value="10th Grade">10th Grade</option>
                                    <option value="11th Grade">11th Grade</option>
                                    <option value="12th Grade">12th Grade</option>
                                </select>
                                <span class="input-icon">
                                    <img src="../assets/svg/Dowm arrow.svg" alt="Dropdown" style="width: 16px; height: 16px; filter: invert(68%) sepia(7%) saturate(249%) hue-rotate(183deg) brightness(92%) contrast(87%);">
                                </span>
                            </div>
                            <div class="error-message" id="gradeLevelError">Please select a grade level</div>
                        </div>

                        <!-- Gender -->
                        <div class="input-group" id="studentGenderGroup">
                            <div class="select-wrapper">
                                <select
                                    id="studentGender"
                                    name="studentGender"
                                    class="form-select"
                                    aria-label="Student gender"
                                    required
                                >
                                    <option value="" disabled selected>Select gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                                <span class="input-icon">
                                    <img src="../assets/svg/Dowm arrow.svg" alt="Dropdown" style="width: 16px; height: 16px; filter: invert(68%) sepia(7%) saturate(249%) hue-rotate(183deg) brightness(92%) contrast(87%);">
                                </span>
                            </div>
                            <div class="error-message" id="studentGenderError">Please select student's gender</div>
                        </div>

                        <!-- Title -->
                        <div class="input-group" id="titleGroup">
                            <div class="select-wrapper">
                                <select
                                    id="title"
                                    name="title"
                                    class="form-select"
                                    aria-label="Title"
                                    required
                                >
                                    <option value="" disabled selected>Select title</option>
                                    <option value="Mr">Mr</option>
                                    <option value="Miss">Miss</option>
                                    <option value="Ms">Ms</option>
                                </select>
                                <span class="input-icon">
                                    <img src="../assets/svg/Dowm arrow.svg" alt="Dropdown" style="width: 16px; height: 16px; filter: invert(68%) sepia(7%) saturate(249%) hue-rotate(183deg) brightness(92%) contrast(87%);">
                                </span>
                            </div>
                            <div class="error-message" id="titleError">Please select a title</div>
                        </div>

                        <!-- Email Address -->
                        <div class="input-group" id="studentEmailGroup">
                            <div class="input-wrapper">
                                <input
                                    type="email"
                                    id="studentEmail"
                                    name="studentEmail"
                                    class="form-input"
                                    placeholder="Email address"
                                    aria-label="Student email address"
                                    required
                                >
                                <span class="input-icon">
                                    <img src="../assets/svg/email.svg" alt="Email" style="width: 20px; height: 20px; filter: invert(68%) sepia(7%) saturate(249%) hue-rotate(183deg) brightness(92%) contrast(87%);">
                                </span>
                            </div>
                            <div class="error-message" id="studentEmailError">Please enter a valid email address</div>
                        </div>

                        <!-- Medical Information -->
                        <div class="input-group" id="medicalInfoGroup">
                            <div class="input-wrapper">
                                <textarea
                                    id="medicalInfo"
                                    name="medicalInfo"
                                    class="form-input form-textarea no-icon"
                                    placeholder="Medical Information"
                                    aria-label="Medical information"
                                    rows="3"
                                ></textarea>
                            </div>
                            <div class="error-message" id="medicalInfoError">Please provide medical information or enter "None"</div>
                        </div>

                        <!-- Student Address -->
                        <div class="input-group" id="studentAddressGroup">
                            <div class="input-wrapper">
                                <textarea
                                    id="studentAddress"
                                    name="studentAddress"
                                    class="form-input form-textarea no-icon"
                                    placeholder="Address"
                                    aria-label="Student address"
                                    rows="3"
                                    required
                                ></textarea>
                            </div>
                            <div class="error-message" id="studentAddressError">Please enter student's address</div>
                        </div>

                        <!-- ======================================
                             PARENT/GUARDIAN INFORMATION
                             ====================================== -->
                        <div class="section-divider" style="margin-top: 30px; margin-bottom: 20px;">
                            <span class="section-divider-text">Parent/Guardian Information</span>
                        </div>

                        <!-- Parent/Guardian Name -->
                        <div class="input-group" id="parentNameGroup">
                            <div class="input-wrapper">
                                <input
                                    type="text"
                                    id="parentName"
                                    name="parentName"
                                    class="form-input"
                                    placeholder="Parent/Guardian full name"
                                    aria-label="Parent or guardian full name"
                                    pattern="[A-Za-z\s\-']+"
                                    title="Only letters, spaces, hyphens, and apostrophes allowed"
                                    required
                                >
                                <span class="input-icon">
                                    <img src="../assets/svg/profile.svg" alt="User" style="width: 20px; height: 20px; filter: invert(68%) sepia(7%) saturate(249%) hue-rotate(183deg) brightness(92%) contrast(87%);">
                                </span>
                            </div>
                            <div class="error-message" id="parentNameError">Please enter parent/guardian full name</div>
                        </div>

                        <!-- Relationship to Student -->
                        <div class="input-group" id="relationshipGroup">
                            <div class="select-wrapper">
                                <select
                                    id="relationship"
                                    name="relationship"
                                    class="form-select"
                                    aria-label="Relationship to student"
                                    required
                                >
                                    <option value="" disabled selected>Relationship to student</option>
                                    <option value="Father">Father</option>
                                    <option value="Mother">Mother</option>
                                    <option value="Guardian">Guardian</option>
                                    <option value="Grandfather">Grandfather</option>
                                    <option value="Grandmother">Grandmother</option>
                                    <option value="Uncle">Uncle</option>
                                    <option value="Aunt">Aunt</option>
                                    <option value="Other">Other</option>
                                </select>
                                <span class="input-icon">
                                    <img src="../assets/svg/Dowm arrow.svg" alt="Dropdown" style="width: 16px; height: 16px; filter: invert(68%) sepia(7%) saturate(249%) hue-rotate(183deg) brightness(92%) contrast(87%);">
                                </span>
                            </div>
                            <div class="error-message" id="relationshipError">Please select relationship to student</div>
                        </div>

                        <!-- Password -->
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
                                    <img src="../assets/svg/eye.svg" alt="Show password" class="eye-icon" style="width: 20px; height: 20px; filter: invert(68%) sepia(7%) saturate(249%) hue-rotate(183deg) brightness(92%) contrast(87%);">
                                </span>
                            </div>
                            <div class="error-message" id="passwordError">Password must be at least 8 characters</div>
                        </div>

                        <!-- Confirm Password -->
                        <div class="input-group" id="confirmPasswordGroup">
                            <div class="input-wrapper">
                                <input
                                    type="password"
                                    id="confirmPassword"
                                    name="confirmPassword"
                                    class="form-input"
                                    placeholder="Confirm password"
                                    aria-label="Confirm password"
                                    required
                                >
                                <span class="input-icon clickable toggle-password" id="toggleConfirmPassword">
                                    <img src="../assets/svg/eye.svg" alt="Show password" class="eye-icon" style="width: 20px; height: 20px; filter: invert(68%) sepia(7%) saturate(249%) hue-rotate(183deg) brightness(92%) contrast(87%);">
                                </span>
                            </div>
                            <div class="error-message" id="confirmPasswordError">Passwords do not match</div>
                        </div>

                        <!-- ======================================
                             TERMS & SUBMIT
                             ====================================== -->

                        <!-- Terms Checkbox -->
                        <div class="terms-wrapper">
                            <label class="checkbox-wrapper">
                                <div class="custom-checkbox">
                                    <input type="checkbox" id="agreeTerms" name="agreeTerms" required>
                                    <span class="checkbox-box"></span>
                                </div>
                                <span class="checkbox-label">I agree to the Terms and Conditions of this research project</span>
                            </label>
                        </div>

                        <!-- Continue Button -->
                        <button type="submit" class="btn-primary" id="enrollBtn">
                            Continue
                        </button>

                        <!-- Sign In Link -->
                        <div class="signin-link-wrapper">
                            Have an account?
                            <a href="index.php" class="signin-link">Sign In</a>
                        </div>

                    </form>

                </div>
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
            const icon = $(this).find('img');

            if (passwordInput.attr('type') === 'password') {
                passwordInput.attr('type', 'text');
                icon.attr('src', '../assets/svg/eye-slash.svg');
                icon.attr('alt', 'Hide password');
            } else {
                passwordInput.attr('type', 'password');
                icon.attr('src', '../assets/svg/eye.svg');
                icon.attr('alt', 'Show password');
            }
        });

        $('#toggleConfirmPassword').on('click', function() {
            const passwordInput = $('#confirmPassword');
            const icon = $(this).find('img');

            if (passwordInput.attr('type') === 'password') {
                passwordInput.attr('type', 'text');
                icon.attr('src', '../assets/svg/eye-slash.svg');
                icon.attr('alt', 'Hide password');
            } else {
                passwordInput.attr('type', 'password');
                icon.attr('src', '../assets/svg/eye.svg');
                icon.attr('alt', 'Show password');
            }
        });

        // ============================================
        // Phone Number Formatting
        // ============================================
        function formatPhone(input) {
            let value = input.val().replace(/\D/g, ''); // Remove non-digits

            // Format: XXX-XXX-XXXX
            if (value.length > 6) {
                value = value.substring(0, 3) + '-' + value.substring(3, 6) + '-' + value.substring(6, 10);
            } else if (value.length > 3) {
                value = value.substring(0, 3) + '-' + value.substring(3, 6);
            }

            input.val(value);
        }

        $('#studentPhone, #parentPhone').on('input', function() {
            formatPhone($(this));
        });

        // ============================================
        // Name Capitalization
        // ============================================
        $('#firstName, #middleName, #lastName').on('blur', function() {
            if ($(this).val()) {
                const value = $(this).val().trim();
                const capitalized = value.split(' ')
                    .map(word => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
                    .join(' ');
                $(this).val(capitalized);
            }
        });

        // ============================================
        // Date of Birth Validation
        // ============================================
        $('#dateOfBirth').on('change', function() {
            const dob = new Date($(this).val());
            const today = new Date();
            const age = today.getFullYear() - dob.getFullYear();
            const monthDiff = today.getMonth() - dob.getMonth();

            // Adjust age if birthday hasn't occurred this year
            const actualAge = (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate()))
                ? age - 1 : age;

            if (actualAge < 5) {
                showError('dateOfBirthGroup', 'dateOfBirthError', 'Student must be at least 5 years old to register');
                $(this).val('');
            } else if (actualAge > 25) {
                if (!confirm('Age is ' + actualAge + ' years. Is this correct?')) {
                    $(this).val('');
                }
            }
        });

        // ============================================
        // Parent/Guardian Name Capitalization
        // ============================================
        $('#parentName').on('blur', function() {
            if ($(this).val()) {
                const value = $(this).val().trim();
                const capitalized = value.split(' ')
                    .map(word => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
                    .join(' ');
                $(this).val(capitalized);
            }
        });

        // ============================================
        // Input Focus/Blur States - Clear Errors
        // ============================================
        $('.form-input, .form-select, .form-textarea').on('focus', function() {
            $(this).closest('.input-group').removeClass('has-error');
            $(this).removeClass('error');
            $(this).closest('.input-group').find('.error-message').removeClass('show');
        });

        $('.form-input, .form-select, .form-textarea').on('input', function() {
            if ($(this).hasClass('error')) {
                $(this).removeClass('error');
                $(this).closest('.input-group').removeClass('has-error');
                $(this).closest('.input-group').find('.error-message').removeClass('show');
            }
        });

        // ============================================
        // Form Validation Helper Functions
        // ============================================
        function showError(groupId, errorId, message) {
            const group = $('#' + groupId);
            const input = group.find('.form-input, .form-select, .form-textarea');
            const errorMsg = $('#' + errorId);

            group.addClass('has-error');
            input.addClass('error');
            errorMsg.text(message).addClass('show');

            // Scroll to error
            $('html, body').animate({
                scrollTop: group.offset().top - 100
            }, 300);

            // Focus the input with error
            input.focus();
        }

        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        function isValidPhone(phone) {
            const phoneRegex = /^\d{3}-\d{3}-\d{4}$/;
            return phoneRegex.test(phone);
        }

        // ============================================
        // Form Submission & Validation
        // ============================================
        $('#enrollmentForm').on('submit', function(e) {
            e.preventDefault();

            // Get all form values
            const firstName = $('#firstName').val().trim();
            const middleName = $('#middleName').val().trim();
            const lastName = $('#lastName').val().trim();
            const dateOfBirth = $('#dateOfBirth').val();
            const studentPhone = $('#studentPhone').val().trim();
            const gradeLevel = $('#gradeLevel').val();
            const studentGender = $('#studentGender').val();
            const title = $('#title').val();
            const studentEmail = $('#studentEmail').val().trim();
            const medicalInfo = $('#medicalInfo').val().trim();
            const studentAddress = $('#studentAddress').val().trim();
            const parentName = $('#parentName').val().trim();
            const relationship = $('#relationship').val();
            const password = $('#password').val();
            const confirmPassword = $('#confirmPassword').val();

            const agreeTerms = $('#agreeTerms').is(':checked');

            // Clear previous errors
            $('.form-input, .form-select, .form-textarea').removeClass('error');
            $('.error-message').removeClass('show');
            $('.input-group').removeClass('has-error');

            // Validation - Student Information
            if (firstName.length === 0) {
                showError('firstNameGroup', 'firstNameError', 'Please enter student\'s first name');
                return false;
            }

            if (lastName.length === 0) {
                showError('lastNameGroup', 'lastNameError', 'Please enter student\'s last name');
                return false;
            }

            if (!dateOfBirth) {
                showError('dateOfBirthGroup', 'dateOfBirthError', 'Please enter date of birth');
                return false;
            }

            if (studentPhone.length === 0) {
                showError('studentPhoneGroup', 'studentPhoneError', 'Please enter student\'s phone number');
                return false;
            }

            if (!isValidPhone(studentPhone)) {
                showError('studentPhoneGroup', 'studentPhoneError', 'Please enter a valid phone number (XXX-XXX-XXXX)');
                return false;
            }

            if (!gradeLevel) {
                showError('gradeLevelGroup', 'gradeLevelError', 'Please select a grade level');
                return false;
            }

            if (!studentGender) {
                showError('studentGenderGroup', 'studentGenderError', 'Please select student\'s gender');
                return false;
            }

            if (!title) {
                showError('titleGroup', 'titleError', 'Please select a title');
                return false;
            }

            if (studentEmail.length === 0) {
                showError('studentEmailGroup', 'studentEmailError', 'Please enter student\'s email address');
                return false;
            }

            if (!isValidEmail(studentEmail)) {
                showError('studentEmailGroup', 'studentEmailError', 'Please enter a valid email address');
                return false;
            }

            if (studentAddress.length === 0) {
                showError('studentAddressGroup', 'studentAddressError', 'Please enter student\'s address');
                return false;
            }

            // Validate parent/guardian information (now required)
            if (parentName.length === 0) {
                showError('parentNameGroup', 'parentNameError', 'Please enter parent/guardian full name');
                return false;
            }

            if (!relationship) {
                showError('relationshipGroup', 'relationshipError', 'Please select relationship to student');
                return false;
            }

            if (password.length < 8) {
                showError('passwordGroup', 'passwordError', 'Password must be at least 8 characters');
                return false;
            }

            if (password !== confirmPassword) {
                showError('confirmPasswordGroup', 'confirmPasswordError', 'Passwords do not match');
                return false;
            }

            // Terms validation
            if (!agreeTerms) {
                alert('Please agree to the Terms and Conditions to continue');
                $('#agreeTerms').focus();
                return false;
            }

            // Show loading state
            const enrollBtn = $('#enrollBtn');
            enrollBtn.addClass('loading').prop('disabled', true);
            enrollBtn.text('Processing...');

            // Convert gender text to integer (1=Male, 2=Female)
            const studentGenderInt = studentGender === 'Male' ? 1 : 2;

            // Sanitize middle name (can be NULL if empty)
            const middleNameValue = middleName.length > 0 ? middleName : null;

            // Prepare data for submission to register_handler.php
            const formData = {
                role: 'student',
                firstName: firstName,
                middleName: middleNameValue,
                surName: lastName,
                dateOfBirth: dateOfBirth,
                address: studentAddress,
                parentName: parentName,
                relationship: relationship,
                gender: studentGenderInt,
                title: title,
                phone: studentPhone,
                email: studentEmail,
                password: password,
                agreeTerms: '1'
            };

            // AJAX Enrollment Request
            $.ajax({
                type: "POST",
                url: "register_handler.php",
                data: formData,
                dataType: "json",
                success: function(response) {
                    enrollBtn.removeClass('loading').prop('disabled', false);
                    enrollBtn.text('Continue');

                    if (response.status === 'success') {
                        // Get email from form (use studentEmail from response)
                        const email = response.email || studentEmail;

                        // Enhanced success message with Student ID
                        let successMessage = response.message || 'Registration successful!';

                        if (response.studentID) {
                            successMessage = '✓ STUDENT REGISTERED SUCCESSFULLY!\n\n' +
                                           '━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n' +
                                           '   STUDENT ID: ' + response.studentID + '\n' +
                                           '━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n' +
                                           'IMPORTANT: Save this Student ID!\n' +
                                           'You will need it for:\n' +
                                           '• Parent registration\n' +
                                           '• Linking student to parent account\n' +
                                           '• Future account access\n\n' +
                                           response.message;
                        }

                        alert(successMessage);

                        // Show OTP modal instead of redirecting - PASS 'student' ROLE
                        setTimeout(function() {
                            showOTPModal(email, 'student');
                        }, 500);
                    } else {
                        // Show error message
                        alert(response.message || 'Registration failed. Please try again.');
                    }
                },
                error: function(xhr, status, error) {
                    enrollBtn.removeClass('loading').prop('disabled', false);
                    enrollBtn.text('Continue');

                    // Parse error response
                    try {
                        const response = JSON.parse(xhr.responseText);
                        alert(response.message || 'Registration failed. Please try again.');
                    } catch (e) {
                        alert('Registration failed. Please check your information and try again.');
                    }
                }
            });

            return false;
        });

    });
    </script>

    <!-- OTP Modal Component -->
    <?php include 'components/otp_modal.php'; ?>
</body>
</html>
