<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/account_flow.php';

header('Cache-Control: no-store');
session_bootstrap();
if (current_user() === null) {
    header('Location: ../index.php', true, 303);
    exit;
}
$actor = require_role(...AUTH_ROLES);
$layout = dirname(__DIR__, 2) . '/templates/shell/app.php';
if (!is_file($layout)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Your portal is temporarily unavailable.';
    exit;
}
define('BS2_TEMPLATE', true);
require_once $layout;
[$portal, $label] = match ($actor['categoryID']) {
    ROLE_ADMIN => ['admin', 'Administrator'],
    ROLE_PRINCIPAL => ['principal', 'Principal'],
    ROLE_TEACHER => ['teacher', 'Teacher'],
    ROLE_PARENT => ['parent', 'Parent'],
    ROLE_STUDENT => ['student', 'Student'],
};
shell_start([
    'title' => 'Your account',
    'portal' => $portal,
    'person' => ['name' => trim($actor['firstName'] . ' ' . $actor['surName']) ?: 'Account', 'role_label' => $label, 'school_label' => null],
    'nav' => [],
    'sign_out' => ['action' => 'sign-out.php', 'csrf_field' => 'csrf', 'csrf_token' => account_csrf_token('sign-out')],
]);
shell_state(['kind' => 'unavailable', 'title' => 'Your portal is unavailable', 'text' => 'There are no portal pages available for this account yet.']);
shell_end();
