<?php
declare(strict_types=1);

/*
 * Preview data for the browser checks of the P-08 staff controls, in baltimoreschool_dev only, under the shared lock.
 *   C:\xampp\php\php.exe tools\staff_preview_dev.php up     add one fictional teacher at the QA school
 *   C:\xampp\php\php.exe tools\staff_preview_dev.php down   remove the teacher, its account history and the
 *                                                          invitation requests of the browser check
 * The teacher (qa-staff-<tag>@example.test, "Rowan Fieldstone") is confirmed through Codex's verified staff
 * membership service, so the P-08 record offers Turn off and Turn on without touching a shared QA account.
 * Invitation requests of the check use qa-invite-<tag>-*@example.test and are removed by "down".
 * The ids are kept in storage/dev/staff-preview.json (ignored by Git) so "down" removes exactly them.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../tests/cli/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../portal/lib/db.php';
require_once __DIR__ . '/../portal/lib/school_authority.php';
require_once __DIR__ . '/../portal/lib/academic_setup.php';
require_once __DIR__ . '/../portal/lib/staff_school.php';

if (app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME || config('notify.live_enabled') !== false) {
    fwrite(STDERR, "Synthetic local environment required.\n");
    exit(1);
}
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    exit(1);
}
$state = app_root() . '/storage/dev/staff-preview.json';
is_dir(dirname($state)) || mkdir(dirname($state), 0700, true);
$command = $argv[1] ?? '';

if ($command === 'down') {
    if (!is_file($state)) {
        echo "Nothing to remove.\n";
        exit(0);
    }
    $s = json_decode((string) file_get_contents($state), true, 8, JSON_THROW_ON_ERROR);
    $teacher = (int) $s['teacher'];
    school_query($db, 'DELETE FROM teacher_invitation_request WHERE email LIKE ?', ['qa-invite-' . $s['tag'] . '-%@example.test']);
    school_query($db, 'DELETE FROM account_security_event WHERE account_id=?', [$teacher]);
    school_query($db, 'DELETE FROM academic_setup_audit WHERE action_code=? AND entity_id=?', ['staff-membership-confirm', (int) $s['membership']]);
    school_query($db, 'DELETE FROM verified_staff_school WHERE membership_id=? AND teacher_id=?', [(int) $s['membership'], $teacher]);
    school_query($db, 'DELETE FROM usertable WHERE userID=? AND email=?', [$teacher, $s['email']]);
    unlink($state);
    echo "Staff preview removed.\n";
    exit(0);
}
if ($command !== 'up') {
    fwrite(STDERR, "Usage: staff_preview_dev.php up|down\n");
    exit(1);
}
if (is_file($state)) {
    fwrite(STDERR, "Preview data exists already; run down first.\n");
    exit(1);
}
$principal = (int) school_query($db, 'SELECT userID FROM usertable WHERE email=?', ['qa-principal@example.test'])->fetchColumn();
$school = (int) (school_current_period($db, 'principal', $principal)['school_id'] ?? 0);
$admin = (int) school_query($db, 'SELECT administrator_id FROM active_verified_school_grant WHERE school_id=? ORDER BY grant_id LIMIT 1', [$school])->fetchColumn();
if (!$principal || !$school || !$admin) {
    fwrite(STDERR, "Provision the persistent QA identities and the synthetic school grant first.\n");
    exit(1);
}
$tag = bin2hex(random_bytes(3));
$email = 'qa-staff-' . $tag . '@example.test';
school_query($db, "INSERT INTO usertable(email,password,email_verified,categoryID,firstName,surName,middleName,phone,gender,title,schoolID)
    VALUES (?,?,1,3,'Rowan','Fieldstone','','','','',?)", [$email, hash_password(bin2hex(random_bytes(24))), $school]);
$teacher = (int) $db->lastInsertId();
try {
    $today = (new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get())))->format('Y-m-d');
    $membership = confirm_teacher_school_membership($db, $admin, $school, $teacher, $today, null, 'qa-staff:' . $tag);
} catch (Throwable $e) {
    school_query($db, 'DELETE FROM usertable WHERE userID=?', [$teacher]);
    throw $e;
}
file_put_contents($state, json_encode(['tag' => $tag, 'teacher' => $teacher, 'email' => $email, 'membership' => $membership], JSON_PRETTY_PRINT));
echo "Staff preview loaded ($tag): fictional teacher Rowan Fieldstone at the QA school. Sign in as the QA principal.\n";
