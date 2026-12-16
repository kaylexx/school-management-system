<?php

declare(strict_types=1);

require_once __DIR__ . '/account_flow.php';

function account_view_available(): bool
{
    return is_file(dirname(__DIR__, 2) . '/templates/shell/account.php');
}

function account_v2_form(string $endpoint, string $action, bool $resend = false): void
{
    $timed = $resend ? ' data-account-resend' : '';
    echo '<form method="post" action="' . bs2_e($endpoint) . '" data-account-form' . $timed . '>';
    echo '<input type="hidden" name="account_flow" value="v2">';
    echo '<input type="hidden" name="csrf" value="' . bs2_e(account_csrf_token($action)) . '">';
}

function account_v2_field(string $name, string $label, string $type = 'text', array $extra = [], string $prefix = ''): void
{
    ui_field($extra + ['id' => $prefix . $name, 'name' => $name, 'label' => $label, 'type' => $type, 'required' => true]);
}

function account_v2_submit(string $label, bool $disabled = false): void
{
    ui_button(['label' => $label, 'variant' => 'primary', 'type' => 'submit', 'disabled' => $disabled]);
    echo '<p data-account-status role="status" tabindex="-1"></p></form>';
}

function account_v2_registration(string $role): void
{
    account_v2_form('register_handler.php', 'register');
    echo '<input type="hidden" name="role" value="' . $role . '">';
    account_v2_field('firstName', 'First name', 'text', ['autocomplete' => 'given-name']);
    account_v2_field('surName', 'Last name', 'text', ['autocomplete' => 'family-name']);
    account_v2_field('email', 'Email address', 'email', ['autocomplete' => 'email']);
    account_v2_field('phone', 'Phone number', 'tel', ['autocomplete' => 'tel']);
    echo '<p><label for="account-title">Title</label> <select id="account-title" name="title" required><option value="">Choose a title</option><option>Mr</option><option>Ms</option><option>Mrs</option><option>Dr</option></select></p>';
    echo '<p><label for="account-gender">Gender</label> <select id="account-gender" name="gender" required><option value="">Choose an option</option><option value="1">Male</option><option value="2">Female</option></select></p>';
    if ($role === 'student') {
        account_v2_field('dateOfBirth', 'Date of birth', 'text', ['autocomplete' => 'bday', 'hint' => 'Use YYYY-MM-DD. Ex: 2012-11-21.', 'pattern' => '[0-9]{4}-[0-9]{2}-[0-9]{2}']);
    } else {
        account_v2_field('studentIDs[]', 'Student ID', 'text', ['id' => 'account-student-id', 'inputmode' => 'numeric']);
    }
    account_v2_field('password', 'Password', 'password', ['autocomplete' => 'new-password', 'hint' => 'Use at least 8 characters and at most 72 bytes.']);
    echo '<p><label><input type="checkbox" required name="agreeTerms" value="1"> I agree to the terms and conditions</label></p>';
    account_v2_submit('Create account');
}

function account_v2_sign_in(): void
{
    account_v2_form('login.php', 'sign-in');
    account_v2_field('username', 'Email address', 'email', ['autocomplete' => 'username']);
    account_v2_field('password', 'Password', 'password', ['autocomplete' => 'current-password']);
    account_v2_submit('Sign in');
    ui_link_button(['label' => 'Forgot password?', 'href' => 'staff_recover.php', 'variant' => 'quiet']);
    ui_link_button(['label' => 'Create a parent account', 'href' => 'parent_register.php', 'variant' => 'quiet']);
    ui_link_button(['label' => 'Create a student account', 'href' => 'student_enroll.php', 'variant' => 'quiet']);
    ui_link_button(['label' => 'Activate staff account', 'href' => 'staff_activate.php', 'variant' => 'quiet']);
}

function account_v2_staff(bool $recovery): void
{
    $endpoint = $recovery ? 'staff_recover.php' : 'staff_activate.php';
    $action = $recovery ? 'recover-staff' : 'activate-staff';
    if ($recovery) {
        echo '<p>For school staff. Parents and students can contact their school office.</p>';
        account_v2_form($endpoint, $action);
        echo '<input type="hidden" name="action" value="request">';
        account_v2_field('email', 'Email address', 'email', ['autocomplete' => 'email']);
        account_v2_submit('Send a code');
    }
    account_v2_form($endpoint, $action);
    $code = $_GET['code'] ?? null;
    $prefill = !$recovery && is_string($code) && preg_match('/\A[a-f0-9]{64}\z/', $code) ? $code : '';
    account_v2_field('code', $recovery ? 'Recovery code' : 'Activation code', 'text', ['autocomplete' => 'one-time-code', 'value' => $prefill], 'staff-');
    account_v2_field('password', 'New password', 'password', ['autocomplete' => 'new-password'], 'staff-');
    account_v2_field('confirm_password', 'Confirm password', 'password', ['autocomplete' => 'new-password'], 'staff-');
    account_v2_submit($recovery ? 'Reset password' : 'Activate account');
}

function account_v2_verify(): void
{
    echo '<p>Enter the six-digit code sent to your email address.</p>';
    account_v2_form('verify_otp_handler.php', 'verify-email');
    ui_code_field(['id' => 'account-otp', 'name' => 'otp', 'label' => 'Verification code', 'required' => true, 'maxlength' => 6]);
    account_v2_submit('Confirm email');
    account_v2_form('resend_otp.php', 'resend-email', true);
    account_v2_submit('Send a new code', true);
}

function account_v2_page(string $screen): never
{
    session_bootstrap();
    define('BS2_TEMPLATE', true);
    require_once dirname(__DIR__, 2) . '/templates/shell/account.php';
    header('Cache-Control: no-store');
    $title = match ($screen) {
        'login' => 'Sign in',
        'parent' => 'Create a parent account',
        'student' => 'Create a student account',
        'confirmed' => 'Email confirmed',
        'confirmation-failed' => 'We could not confirm your email',
        'verify' => 'Check your email',
        'activate' => 'Activate your staff account',
        'recover' => 'Reset your password',
    };
    account_start(['title' => $title, 'back' => $screen === 'login' ? ['href' => '../', 'label' => 'Home'] : ['href' => 'index.php', 'label' => 'Sign in'], 'alerts' => [], 'forms' => !in_array($screen, ['confirmed', 'confirmation-failed'], true)]);
    match ($screen) {
        'login' => account_v2_sign_in(),
        'parent', 'student' => account_v2_registration($screen),
        'verify' => account_v2_verify(),
        'confirmation-failed' => ui_link_button(['label' => 'Check your email', 'href' => 'verify_otp.php?flow=v2', 'variant' => 'primary']),
        'confirmed' => ui_link_button(['label' => 'Sign in', 'href' => 'index.php', 'variant' => 'primary']),
        'activate' => account_v2_staff(false),
        'recover' => account_v2_staff(true),
    };
    echo '<script src="' . bs2_e(bs2_url('portal/v2/account-forms.js')) . '" defer></script>';
    account_end();
    exit;
}
