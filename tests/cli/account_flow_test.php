<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/fixtures/dev_database_lock.php';
require __DIR__ . '/../../portal/lib/db.php';
require __DIR__ . '/../../portal/lib/account_email_challenge.php';

$checks = 0;
function expect_account(bool $valid, string $reason): void
{
    global $checks;
    if (!$valid) {
        throw new RuntimeException($reason);
    }
    $checks++;
}

$db = db();
$id = null;
try {
    $email = 'v2-account-test-' . bin2hex(random_bytes(8)) . '@example.test';
    $db->beginTransaction();
    school_query($db, "INSERT INTO usertable (email,firstName,surName,phone,gender,title,categoryID,password,email_verified)
        VALUES (?, 'Fictional', 'Fixture', '', '1', 'Mr', ?, ?, 0)", [$email, ROLE_PARENT, hash_password(bin2hex(random_bytes(12)))]);
    $id = (int)$db->lastInsertId();
    $flow = account_email_challenge_create($db, $id, ROLE_PARENT, $email);
    $db->commit();
    $proof = $flow['proof'];
    $code = $flow['code'];
    $wrong = $code === '000000' ? '111111' : '000000';
    $stored = school_query($db, 'SELECT code_digest FROM account_email_challenges WHERE user_id=?', [$id])->fetchColumn();
    expect_account(is_string($stored) && strlen($stored) === 64 && $stored !== $code, 'OTP persisted as digest');
    expect_account(account_email_challenge_change($db, str_repeat('f', 64), $code) === null, 'unrelated proof denied');
    expect_account(account_email_challenge_change($db, $proof, null) === null, 'resend wait enforced');
    for ($i = 0; $i < ACCOUNT_EMAIL_ATTEMPTS; $i++) {
        expect_account(account_email_challenge_change($db, $proof, $wrong) === null, 'wrong code denied');
    }
    expect_account(account_email_challenge_change($db, $proof, $code) === null, 'exhausted code denied');
    school_query($db, 'UPDATE account_email_challenges SET resend_after=UTC_TIMESTAMP(6)-INTERVAL 1 SECOND WHERE user_id=?', [$id]);
    $sent = account_email_challenge_change($db, $proof, null);
    expect_account(is_array($sent) && $sent['code'] !== $code, 'resend issues different code');
    expect_account(account_email_challenge_change($db, $proof, $code) === null, 'old code denied after resend');
    school_query($db, 'UPDATE account_email_challenges SET expires_at=UTC_TIMESTAMP(6)-INTERVAL 1 SECOND WHERE user_id=?', [$id]);
    expect_account(account_email_challenge_change($db, $proof, $sent['code']) === null, 'expired code denied');
    school_query($db, 'UPDATE account_email_challenges SET expires_at=UTC_TIMESTAMP(6)+INTERVAL 1 MINUTE WHERE user_id=?', [$id]);

    $budget = school_query($db, 'SELECT total_attempts_remaining,resends_remaining FROM account_email_challenges WHERE user_id=?', [$id])->fetch(PDO::FETCH_ASSOC);
    expect_account((int)$budget['total_attempts_remaining'] === 9 && (int)$budget['resends_remaining'] === 1, 'resends do not restore the overall attempt budget');
    school_query($db, 'UPDATE account_email_challenges SET resend_after=UTC_TIMESTAMP(6)-INTERVAL 1 SECOND,total_attempts_remaining=0 WHERE user_id=?', [$id]);
    expect_account(account_email_challenge_change($db, $proof, null) === null, 'resend denied after overall attempt exhaustion');
    expect_account(account_email_challenge_change($db, $proof, $sent['code']) === null, 'correct code denied after overall attempt exhaustion');
    school_query($db, 'UPDATE account_email_challenges SET total_attempts_remaining=1,resends_remaining=0 WHERE user_id=?', [$id]);
    expect_account(account_email_challenge_change($db, $proof, null) === null, 'resend denied after send budget exhaustion');
    $changed = 'changed-' . $email;
    school_query($db, 'UPDATE usertable SET email=? WHERE userID=?', [$changed, $id]);
    expect_account(account_email_challenge_change($db, $proof, $sent['code']) === null, 'changed email is not confirmed by old challenge');
    school_query($db, 'UPDATE usertable SET email=? WHERE userID=?', [$email, $id]);
    expect_account(account_email_challenge_change($db, $proof, $sent['code']) === ['verified' => true], 'correct code verifies intended identity');
    expect_account(account_email_challenge_change($db, $proof, $sent['code']) === null, 'replay denied');
    expect_account((int)school_query($db, 'SELECT email_verified FROM usertable WHERE userID=?', [$id])->fetchColumn() === 1, 'verification persisted');
    expect_account(account_new_password_valid('abcdefgh') && !account_new_password_valid('abcdefg'), 'new password minimum');
    expect_account(!account_new_password_valid(str_repeat('a',73)), 'new password byte limit');
    expect_account(account_student_reference('S-20418') === 'S-20418', 'printed alphanumeric reference preserved');
    expect_account(account_student_reference('00020418') === '00020418', 'leading zeros preserved');
    expect_account(account_student_reference('  ab-009  ') === 'ab-009', 'formatting spaces trimmed and case preserved');
    expect_account(account_student_reference('S 20418') === null && account_student_reference(['S-20418']) === null
        && account_student_reference(str_repeat('A',31)) === null, 'malformed and oversized references denied');
    foreach (AUTH_ROLES as $role) {
        expect_account(account_landing(['categoryID' => $role]) === 'v2/account-home.php', 'safe fallback for role');
    }
    expect_account(account_landing(['categoryID' => ROLE_PRINCIPAL, 'scoped_staff_only' => true]) === 'staff_account.php', 'scoped Principal bypasses legacy dashboard');
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    if ($id !== null) {
        school_query($db, 'DELETE FROM usertable WHERE userID=?', [$id]);
    }
}

echo "V2 account flow: $checks checks passed.\n";
