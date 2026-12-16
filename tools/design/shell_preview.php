<?php
declare(strict_types=1);

/*
 * Development preview of the shared shell slice, with fictional values only.
 * Runs only under PHP's built-in server on loopback, never through Apache:
 *   php -S 127.0.0.1:8091 -t <worktree>   then open http://localhost:8091 /tools/design/shell_preview.php?view=account
 * Views: account, account-refused, account-code, account-form, app, app-denied, app-compact.
 * POST ?view=submit answers the account-form script with JSON: a stand-in for an account endpoint, so the
 * browser check can prove that a same-origin fetch() submission passes the CSP (SHELL-01). Nothing is stored.
 * Forms here post nowhere useful: the sign-out action is this page, and nothing is stored.
 */

if (PHP_SAPI !== 'cli-server' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}

const BS2_TEMPLATE = true;
require dirname(__DIR__, 2) . '/templates/shell/account.php';
require dirname(__DIR__, 2) . '/templates/shell/app.php';

$view = (string) ($_GET['view'] ?? 'account');
$self = 'shell_preview.php';
$help = 'Need help? Call the school office on 555-0100.';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $view === 'submit') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $ok = hash_equals('preview-token', (string) ($_POST['csrf'] ?? ''));
    http_response_code($ok ? 200 : 403);
    echo json_encode(['message' => $ok ? 'Received. Nothing was stored.' : 'Refresh the form and try again.']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'HEAD') {
    http_response_code(303);
    header('Location: ' . $self . '?view=account');
    exit;
}

if (str_starts_with($view, 'account')) {
    if ($view === 'account-form') {
        // Shared controls for U-02 and U-03: two-field rows, select and checkbox. Fictional values only.
        account_start([
            'title' => 'Create a parent account', 'lead' => 'The school checks every request before you can see a child’s information.',
            'back' => ['href' => $self . '?view=account', 'label' => 'Back to sign in'], 'forms' => true, 'help' => $help, 'wide' => true,
        ]);
        echo '<form class="bs2-account__form" method="post" action="' . bs2_e($self . '?view=submit') . '" data-preview-fetch>';
        ui_csrf_input('csrf', 'preview-token');
        echo '<div class="ui-field-row">';
        ui_field(['id' => 'first', 'label' => 'First name', 'value' => 'Sam', 'autocomplete' => 'given-name']);
        ui_field(['id' => 'last', 'label' => 'Last name', 'value' => 'Quinn', 'autocomplete' => 'family-name']);
        echo '</div><div class="ui-field-row">';
        ui_field(['id' => 'sid', 'label' => 'Student ID', 'placeholder' => 'For example S-20418', 'hint' => 'On letters from the school']);
        ui_select(['id' => 'rel', 'label' => 'You are the child’s', 'placeholder' => 'Choose', 'required' => true,
            'options' => ['mother' => 'Mother', 'father' => 'Father', 'guardian' => 'Guardian']]);
        echo '</div>';
        ui_checkbox(['id' => 'agree', 'name' => 'agreeTerms', 'label' => 'I agree to the terms of use', 'checked' => isset($_GET['checked'])]);
        ui_button(['label' => 'Create account']);
        echo '<p data-preview-status role="status"></p></form>';
        echo '<script src="shell_preview.js" defer></script>';
        account_end();
        exit;
    }
    if ($view === 'account-code') {
        account_start([
            'title' => 'Enter your code', 'lead' => 'We sent a 6-digit code to s•••@example.test.',
            'back' => ['href' => $self . '?view=account', 'label' => 'Back to sign in'], 'forms' => true, 'help' => $help,
        ]);
        echo '<form method="post" action="' . bs2_e($self) . '" data-bs2-busy novalidate>';
        ui_csrf_input('csrf', 'preview-token');
        ui_code_field(['id' => 'code', 'label' => 'Code', 'maxlength' => 6, 'hint' => 'The code works for 10 minutes.', 'required' => true]);
        ui_button(['label' => 'Continue']);
        echo '</form>';
        ui_button(['label' => 'Send a new code', 'variant' => 'quiet', 'type' => 'button']);
        account_end();
        exit;
    }
    $refused = $view === 'account-refused';
    account_start([
        'title' => 'Sign in', 'lead' => 'Use the email address the school has for you.', 'forms' => true, 'help' => $help,
        'alerts' => $refused ? [['kind' => 'error', 'title' => 'Email or password is incorrect.', 'text' => 'Check both and try again.']] : [],
    ]);
    echo '<form method="post" action="' . bs2_e($self) . '" data-bs2-busy novalidate>';
    ui_csrf_input('csrf', 'preview-token');
    ui_field(['id' => 'email', 'name' => 'email', 'label' => 'Email address', 'type' => 'email', 'autocomplete' => 'username',
        'value' => $refused ? 'sam.quinn@example.test' : null, 'required' => true]);
    ui_field(['id' => 'password', 'label' => 'Password', 'type' => 'password', 'autocomplete' => 'current-password', 'required' => true, 'placeholder' => 'Enter your password',
        'value' => 'never-shown']);
    ui_button(['label' => 'Sign in']);
    echo '</form>';
    ui_link_button(['label' => 'Forgot password?', 'href' => $self . '?view=account-code', 'variant' => 'quiet']);
    if (!$refused) {
        ui_link_button(['label' => 'Create a parent account', 'href' => '#', 'variant' => 'secondary']);
        ui_link_button(['label' => 'Create a student account', 'href' => '#', 'variant' => 'secondary']);
    }
    account_end();
    exit;
}

$nav = [
    ['label' => 'Overview', 'items' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => $self . '?view=app', 'icon' => 'home', 'current' => $view === 'app'],
    ]],
    ['label' => 'School', 'items' => [
        ['key' => 'attendance', 'label' => 'Attendance', 'href' => $self . '?view=app-compact', 'icon' => 'calendar-check', 'current' => $view === 'app-compact', 'count' => 3],
        ['key' => 'classes', 'label' => 'Classes', 'href' => '#', 'icon' => 'people'],
        ['key' => 'reports', 'label' => 'Reports', 'href' => $self . '?view=app-denied', 'icon' => 'chart', 'current' => $view === 'app-denied'],
    ]],
];
$base = [
    'portal' => 'principal',
    'person' => ['name' => 'Avery Example', 'role_label' => 'Principal', 'school_label' => 'North Harbor Middle School'],
    'nav' => $nav,
    'home' => $self . '?view=app',
    'sign_out' => ['action' => $self, 'csrf_field' => 'csrf', 'csrf_token' => 'preview-token'],
];

if ($view === 'app-denied') {
    http_response_code(403);
    shell_start($base + ['title' => 'Reports']);
    shell_state(['kind' => 'denied', 'title' => 'You don’t have access to this page',
        'text' => 'Ask the school office if you need it for your work.', 'action' => ['href' => $self . '?view=app', 'label' => 'Go to dashboard']]);
    shell_end();
    exit;
}

if ($view === 'app-compact') {
    shell_start($base + ['title' => 'Attendance', 'density' => 'compact',
        'header' => ['description' => 'Fictional data. Compact density applies from 1280 px.',
            'back' => ['href' => $self . '?view=app', 'label' => 'Back to dashboard']]]);
    ui_state(['kind' => 'loading', 'title' => 'Loading roster', 'text' => 'Fetching the roster for your selected class and period.']);
    shell_end();
    exit;
}

shell_start($base + [
    'title' => 'Dashboard',
    'header' => ['description' => 'Shell slice preview with fictional values.',
        'actions' => [['label' => 'Export', 'href' => '#', 'variant' => 'secondary', 'icon' => 'download']]],
    'alerts' => [
        ['kind' => 'success', 'title' => 'Attendance saved.', 'text' => '28 students in Grade 7 Science.'],
        ['kind' => 'warning', 'title' => 'Notifications were not sent.', 'text' => 'Development mode keeps them local.'],
    ],
]);
?>
<section class="bs2-alerts" aria-label="Components">
  <div class="ui-state"><h2 class="ui-state__title">Buttons</h2>
    <p class="bs2-page-header__actions"><?php ui_button(['label' => 'Save', 'type' => 'button']); ui_button(['label' => 'Cancel', 'variant' => 'secondary', 'type' => 'button']); ui_button(['label' => 'Skip', 'variant' => 'quiet', 'type' => 'button']); ui_button(['label' => 'Remove', 'variant' => 'danger', 'type' => 'button']); ?></p>
    <p class="bs2-page-header__actions"><?php ui_button(['label' => 'Saving…', 'busy' => true, 'type' => 'button']); ui_button(['label' => 'Not available', 'disabled' => true, 'type' => 'button']); ?></p>
  </div>
  <div class="ui-state"><h2 class="ui-state__title">Status</h2>
    <p class="bs2-page-header__actions"><?php ui_status(['kind' => 'success', 'label' => 'Present']); ui_status(['kind' => 'error', 'label' => 'Absent']); ui_status(['kind' => 'warning', 'label' => 'Late']); ui_status(['kind' => 'neutral', 'label' => 'Unmarked']); ?></p>
  </div>
<?php ui_state(['kind' => 'empty', 'title' => 'No students in this class yet', 'text' => 'Students appear here after the office assigns them to the class.']); ?>
<?php ui_state(['kind' => 'error', 'title' => 'The roster could not be loaded', 'text' => 'Nothing was changed. Try again in a moment.', 'reference' => 'DEV-0001', 'action' => ['href' => '#', 'label' => 'Try again']]); ?>
  <div class="ui-state"><h2 class="ui-state__title">Field</h2>
<?php ui_field(['id' => 'contact', 'label' => 'Contact email', 'type' => 'email', 'hint' => 'Used for attendance notices.']); ?>
<?php ui_field(['id' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'value' => '555-01', 'error' => 'Enter the full phone number.']); ?>
  </div>
</section>
<?php
shell_end();
