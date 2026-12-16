<?php
declare(strict_types=1);

require_once __DIR__ . '/account_flow.php';
require_once __DIR__ . '/../../config/account_availability.php';

function account_view_available(): bool
{
    return is_file(dirname(__DIR__, 2) . '/templates/shell/account.php');
}

function account_v2_entry(string $screen, ?string $gate = null, string $confirmedAddress = ''): never
{
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    header('Cache-Control: no-store');
    if (!in_array($method, ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        http_response_code(405);
        exit;
    }
    if ($gate !== null && !account_route_enabled($gate)) {
        http_response_code(404);
        echo 'Page not found.';
        exit;
    }
    if (!account_view_available()) {
        http_response_code(503);
        echo 'The account page is temporarily unavailable.';
        exit;
    }
    account_v2_page($screen, $confirmedAddress);
}

function account_v2_form(string $endpoint, string $action, bool $resend = false): void
{
    $timed = $resend ? ' data-account-resend' : '';
    echo '<form method="post" action="' . bs2_e(bs2_url('portal/' . $endpoint)) . '" data-account-form' . $timed . '>';
    ui_csrf_input('csrf', account_csrf_token($action));
    echo '<div data-account-alert hidden tabindex="-1">';
    ui_alert(['kind' => 'error', 'title' => 'Check your details', 'text' => 'Check the highlighted fields.', 'id' => 'account-' . $action . '-alert']);
    echo '</div>';
}

function account_v2_field(string $name, string $label, string $type = 'text', array $extra = []): void
{
    ui_field($extra + ['id' => $name, 'name' => $name, 'label' => $label, 'type' => $type, 'required' => true]);
}

function account_v2_submit(string $label, bool $disabled = false): void
{
    ui_button(['label' => $label, 'variant' => 'primary', 'type' => 'submit', 'disabled' => $disabled]);
    echo '<p data-account-status role="status" tabindex="-1"></p></form>';
}

function account_v2_passwords(string $first = 'Password', string $again = 'Password again'): void
{
    echo '<div class="ui-field-row">';
    account_v2_field('password', $first, 'password', ['autocomplete' => 'new-password', 'hint' => 'Use at least 8 characters.']);
    account_v2_field('confirm_password', $again, 'password', ['autocomplete' => 'new-password']);
    echo '</div>';
}

function account_v2_registration(string $role): void
{
    account_v2_form('register_handler.php', 'register');
    echo '<input type="hidden" name="role" value="' . bs2_e($role) . '">';
    echo '<div class="ui-field-row">';
    account_v2_field('firstName', 'First name', 'text', ['autocomplete' => 'given-name']);
    account_v2_field('surName', 'Last name', 'text', ['autocomplete' => 'family-name']);
    echo '</div>';
    if ($role === 'student') {
        account_v2_field('middleName', 'Middle name (optional)', 'text', ['autocomplete' => 'additional-name', 'required' => false]);
    }
    account_v2_field('email', 'Email address', 'email', ['autocomplete' => 'email']);
    if ($role === 'student') {
        account_v2_field('guardianName', 'Parent or guardian name');
        account_v2_field('guardianPhone', 'Parent or guardian phone number', 'tel');
    } else {
        account_v2_field('phone', 'Phone number', 'tel', ['autocomplete' => 'tel']);
    }
    account_v2_passwords();
    if ($role === 'parent') {
        echo '<h2>Which child?</h2>';
        account_v2_field('studentID', 'Student ID', 'text', ['inputmode' => 'numeric']);
        ui_select(['id' => 'relationship', 'label' => "You are the child's", 'options' => ACCOUNT_PARENT_RELATIONSHIPS, 'placeholder' => 'Choose', 'required' => true]);
        ui_checkbox(['id' => 'agreeTerms', 'label' => 'I agree to the terms of use', 'required' => true]);
    }
    account_v2_submit('Create account');
}

function account_v2_sign_in(): void
{
    account_v2_form('login.php', 'sign-in');
    account_v2_field('username', 'Email address', 'email', ['autocomplete' => 'username']);
    account_v2_field('password', 'Password', 'password', ['autocomplete' => 'current-password', 'placeholder' => 'Enter your password']);
    account_v2_submit('Sign in');
    foreach ([
        'staff_recovery' => ['Forgot password?', 'staff_recover.php', 'quiet'],
        'parent_account' => ['Create a parent account', 'parent_register.php', 'secondary'],
        'student_account' => ['Create a student account', 'student_enroll.php', 'secondary'],
    ] as $gate => [$label, $file, $variant]) {
        if (account_route_enabled($gate)) {
            ui_link_button(['label' => $label, 'href' => bs2_url('portal/' . $file), 'variant' => $variant]);
        }
    }
}

function account_v2_staff(string $screen): void
{
    if ($screen === 'recover') {
        account_v2_form('staff_recover.php', 'recover-staff');
        echo '<input type="hidden" name="action" value="request">';
        account_v2_field('email', 'Email address', 'email', ['autocomplete' => 'email']);
        account_v2_submit('Send a code');
        ui_link_button(['label' => 'I already have a code', 'href' => bs2_url('portal/staff_recover.php?step=code'), 'variant' => 'quiet']);
        return;
    }
    $activate = $screen === 'activate';
    account_v2_form($activate ? 'staff_activate.php' : 'staff_recover.php', $activate ? 'activate-staff' : 'recover-staff');
    $invitation = $activate ? ($_SESSION['account_invitation'] ?? null) : null;
    if ($activate) {
        unset($_SESSION['account_invitation']);
    }
    $prefill = is_array($invitation) && ($invitation['expires'] ?? 0) >= time() ? ($invitation['code'] ?? '') : '';
    account_v2_field('code', $activate ? 'Invitation code' : 'Code', 'text', [
        'autocomplete' => 'one-time-code',
        'value' => $prefill,
    ]);
    account_v2_passwords('New password', 'New password again');
    account_v2_submit($activate ? 'Activate account' : 'Set new password');
}

function account_v2_verify(): void
{
    account_v2_form('verify_otp_handler.php', 'verify-email');
    ui_code_field(['id' => 'account-otp', 'name' => 'otp', 'label' => 'Verification code', 'required' => true, 'maxlength' => 6, 'hint' => 'Enter the six digits from the email.']);
    account_v2_submit('Confirm email');
    account_v2_form('resend_otp.php', 'resend-email', true);
    account_v2_submit('Send a new code', true);
}

function account_v2_page(string $screen, string $confirmedAddress = ''): never
{
    session_bootstrap();
    defined('BS2_TEMPLATE') || define('BS2_TEMPLATE', true);
    require_once dirname(__DIR__, 2) . '/templates/shell/account.php';

    $contact = bs2_contact();
    $phone = $contact['phone'] ?? '';
    if ($phone !== '' && !empty($contact['example'])) {
        $phone .= ' (example)';
    }
    $help = $phone === '' ? 'Need help? Contact the school office.' : 'Need help? Call the school office on ' . $phone . '.';
    $alerts = [];
    [$title, $lead] = match ($screen) {
        'login' => ['Sign in', 'Use the email address the school has for you.'],
        'parent' => ['Create a parent account', 'The school checks every request before you can see a child’s information.'],
        'student' => ['Create a student account', 'The school will confirm your place.'],
        'confirmed' => ['Email confirmed', 'You can sign in now.'],
        'confirmation-failed' => ['This link does not work', 'The link may have expired or already been used.'],
        'verify' => ['Check your email', empty($_SESSION['account_email_label']) ? 'Enter the six-digit code from your email.' : 'We sent a six-digit code to ' . $_SESSION['account_email_label'] . '.'],
        'activate' => ['Activate your staff account', 'Use the invitation code from your school.'],
        'recover' => ['Reset your password', 'For school staff. We send a code to the email address the school has confirmed.'],
        'recover-code' => ['Choose a new password', 'If the address belongs to an eligible staff account, a code is on its way.'],
    };
    if ($screen === 'verify' && config('app.env') === 'local') {
        $alerts[] = ['kind' => 'info', 'title' => 'Test environment', 'text' => 'Email delivery is simulated.'];
    }
    if ($screen === 'confirmed' && $confirmedAddress !== '') {
        $alerts[] = ['kind' => 'success', 'title' => 'Confirmed address', 'text' => $confirmedAddress];
    }
    account_start([
        'title' => $title, 'lead' => $lead, 'alerts' => $alerts,
        'back' => $screen === 'login' ? ['href' => bs2_url(), 'label' => 'Home']
            : ['href' => bs2_url('portal/index.php'), 'label' => 'Back to sign in'],
        'forms' => !in_array($screen, ['confirmed', 'confirmation-failed'], true),
        'wide' => in_array($screen, ['parent', 'student'], true),
        'help' => $screen === 'activate' ? 'No invitation? Contact the school office.' : $help,
    ]);
    match ($screen) {
        'login' => account_v2_sign_in(),
        'parent', 'student' => account_v2_registration($screen),
        'verify' => account_v2_verify(),
        'confirmed' => ui_link_button(['label' => 'Sign in', 'href' => bs2_url('portal/index.php'), 'variant' => 'primary']),
        'confirmation-failed' => (!empty($_SESSION['account_email_pending']) || account_route_enabled('email_code'))
            ? ui_link_button(['label' => 'Send a new code', 'href' => bs2_url('portal/verify_otp.php'), 'variant' => 'primary'])
            : ui_alert(['kind' => 'info', 'title' => 'Need a new code?', 'text' => 'Contact the school office for help.']),
        'activate', 'recover', 'recover-code' => account_v2_staff($screen),
    };
    echo '<script src="' . bs2_e(bs2_url('portal/v2/account-forms.js')) . '" defer></script>';
    account_end();
    exit;
}
