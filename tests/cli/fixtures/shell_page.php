<?php
declare(strict_types=1);

// Fixture for tests/cli/shell_test.php: renders one shell page through php-cgi with fictional values.
// Apache denies tests/; the fixture also refuses to run unless the test sets BS2_SHELL_FIXTURE.

if (getenv('BS2_SHELL_FIXTURE') !== '1' || !str_starts_with(PHP_SAPI, 'cgi')) {
    http_response_code(404);
    exit;
}

const BS2_TEMPLATE = true;
require dirname(__DIR__, 3) . '/templates/shell/account.php';
require dirname(__DIR__, 3) . '/templates/shell/app.php';

$view = getenv('BS2_SHELL_VIEW') ?: 'account';

if ($view === 'account') {
    account_start(['title' => 'Sign in', 'forms' => true, 'help' => 'Need help? Call the school office on 555-0100.']);
    echo '<form method="post" action="' . bs2_e(bs2_url('portal/login.php')) . '">';
    ui_csrf_input('csrf', 'fixture-token');
    ui_field(['id' => 'email', 'label' => 'Email address', 'type' => 'email']);
    ui_button(['label' => 'Sign in']);
    echo '</form>';
    account_end();
} elseif ($view === 'account-noform') {
    account_start(['title' => 'Check your email']);
    account_end();
} elseif ($view === 'app') {
    http_response_code(403);
    shell_start([
        'title' => 'Reports', 'portal' => 'teacher',
        'person' => ['name' => 'Jordan Example', 'role_label' => 'Teacher', 'school_label' => null],
        'nav' => [['label' => 'Teaching', 'items' => [
            ['key' => 'today', 'label' => 'Today', 'href' => bs2_url('portal/v2/teacher/index.php'), 'icon' => 'home', 'current' => true],
        ]]],
        'sign_out' => ['action' => bs2_url('portal/logout.php'), 'csrf_field' => 'csrf', 'csrf_token' => 'fixture-token'],
    ]);
    shell_state(['kind' => 'denied', 'title' => 'You don’t have access to this page', 'text' => 'Ask the school office.']);
    shell_end();
}
