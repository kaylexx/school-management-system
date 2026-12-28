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
if (in_array($actor['categoryID'], [ROLE_ADMIN, ROLE_STUDENT, ROLE_PRINCIPAL], true) && (string) ($_SERVER['SERVER_PORT'] ?? '') === '8091') {
    require_once __DIR__ . '/../lib/db.php';
    try {
        $destination = account_unified_preview_landing($actor, db());
        if ($destination !== null) {
            header('Location: ../' . $destination, true, 303);
            exit;
        }
    } catch (Throwable) {
        error_log('[account] Preview destination unavailable.');
    }
}
// The Parent portal exists (F-01): its Overview keeps its own guard and shows the linked, pending or unlinked state.
if ($actor['categoryID'] === ROLE_PARENT && is_file(__DIR__ . '/parent/index.php')) {
    header('Location: parent/index.php', true, 303);
    exit;
}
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
$navigation = [];
if ($actor['categoryID'] === ROLE_ADMIN) {
    require_once __DIR__ . '/../lib/academic_subjects.php';
    require_once __DIR__ . '/../lib/db.php';
    if (academic_subject_schools(db(), $actor['userID']) !== []) {
        $navigation = [['label' => 'Academic setup', 'items' => [
            ['label'=>'Administrator dashboard','href'=>bs2_url('portal/v2/admin/accounts.php'),'icon'=>'home'],
            ['label'=>'Users','href'=>bs2_url('portal/v2/admin/accounts.php?view=users'),'icon'=>'people'],
            ['label'=>'Change password','href'=>bs2_url('portal/v2/admin/change-password.php'),'icon'=>'lock'],
            ['label'=>'Schools','href'=>bs2_url('portal/v2/admin/academic-setup.php?view=schools'),'icon'=>'school'],
            ['label'=>'School years','href'=>bs2_url('portal/v2/admin/academic-setup.php?view=years'),'icon'=>'calendar'],
            ['label'=>'Grades and classes','href'=>bs2_url('portal/v2/admin/academic-setup.php?view=classes'),'icon'=>'layers'],
            ['label'=>'Subjects','href'=>bs2_url('portal/v2/admin/subjects.php'),'icon'=>'book'],
        ]]];
    }
}
shell_start([
    'title' => 'Your account',
    'portal' => $portal,
    'person' => ['name' => trim($actor['firstName'] . ' ' . $actor['surName']) ?: 'Account', 'role_label' => $label, 'school_label' => null],
    'nav' => $navigation,
    'sign_out' => ['action' => 'sign-out.php', 'csrf_field' => 'csrf', 'csrf_token' => account_csrf_token('sign-out')],
]);
if ($navigation === []) {
    shell_state(['kind' => 'unavailable', 'title' => 'Your portal is unavailable', 'text' => 'There are no portal pages available for this account yet.']);
} else {
    ui_link_button(['label' => 'Open Subjects', 'href' => bs2_url('portal/v2/admin/subjects.php'), 'variant' => 'primary']);
}
shell_end();
