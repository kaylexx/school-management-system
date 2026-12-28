<?php
declare(strict_types=1);
require_once __DIR__.'/lib/auth.php';

header('Cache-Control: no-store');
if (current_user() === null) {
    header('Location: index.php',true,302);
    exit;
}
$actor = require_role(ROLE_ADMIN,ROLE_PRINCIPAL,ROLE_TEACHER);
$subjectsAvailable = false;
if ($actor['categoryID'] === ROLE_ADMIN) {
    require_once __DIR__ . '/lib/academic_subjects.php';
    require_once __DIR__ . '/lib/db.php';
    if (($_SERVER['SERVER_PORT'] ?? '') === '8091') {
        require_once __DIR__ . '/lib/account_flow.php';
        $destination = account_unified_preview_landing($actor, db());
        if ($destination !== null) {
            header('Location: ' . $destination, true, 303);
            exit;
        }
    }
    $subjectsAvailable = academic_subject_schools(db(), $actor['userID']) !== [];
}
$logout = match ($actor['categoryID']) {
    ROLE_ADMIN => 'admin/logout.php',
    ROLE_PRINCIPAL => 'principal/logout.php',
    ROLE_TEACHER => 'teacher/logout.php',
};
?>
<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Staff account</title>
<main>
  <h1>Staff account</h1>
  <p>Your account is active. Access to school records depends on a verified assignment.</p>
  <?php if ($subjectsAvailable): ?>
    <p><a href="v2/admin/academic-setup.php?view=schools">Academic setup</a></p>
    <p><a href="v2/admin/subjects.php">Subjects</a></p>
  <?php endif; ?>
  <a href="<?= $logout ?>">Sign out</a>
</main>
</html>
