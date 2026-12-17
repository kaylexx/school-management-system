<?php
declare(strict_types=1);

/*
 * V2-04 T-10 Your account: the teacher's own name and phone (principal_profile() with ROLE_TEACHER)
 * and their password. Codex's staff_change_password() is limited to principals (categoryID=2), so
 * teacher_change_password() repeats its pattern for categoryID=3 without changing the account
 * service. Codex owns the account services and reviews this function (handoff, request T-R1).
 */

require_once __DIR__ . '/principal_account.php';

/**
 * Same rules as staff_change_password(): the current password must verify; the new hash replaces
 * exactly the row that was checked (compare-and-swap) and auth_epoch ends every session of the account.
 * SchoolScopeDenied when the current password is wrong; SchoolStateConflict when the row changed.
 */
function teacher_change_password(PDO $db, int $id, string $current, string $replacement): void
{
    if (!staff_password_valid($replacement)) {
        throw new InvalidArgumentException('Use 8 to 72 characters.');
    }
    $account = school_query($db, 'SELECT password FROM usertable WHERE userID=? AND categoryID=3 AND email_verified=1', [$id])->fetch(PDO::FETCH_ASSOC);
    if (!$account || !verify_password_and_upgrade($account, $current)['verified']) {
        throw new SchoolScopeDenied();
    }
    $hash = hash_password($replacement);
    if (school_query($db, 'UPDATE usertable SET password=?,auth_epoch=auth_epoch+1 WHERE userID=? AND categoryID=3 AND email_verified=1 AND BINARY password=?',
        [$hash, $id, $account['password']])->rowCount() !== 1) {
        throw new SchoolStateConflict();
    }
}
