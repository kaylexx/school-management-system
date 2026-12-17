<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../../portal/lib/admin_accounts.php';
require_once __DIR__ . '/../../portal/lib/db.php';
require_once __DIR__ . '/../../portal/lib/staff_recovery.php';
require_once __DIR__ . '/../../portal/lib/staff_credential_authority.php';

$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME) {
    throw new RuntimeException('Expected synthetic development database.');
}
session_start();
$fixture = 0; $principal = 0; $inviteEmail = null; $teacherEmail = null; $ticket = null;
$messages = [];
try {
    $email = 'b107-' . bin2hex(random_bytes(8)) . '@example.test';
    $original = bin2hex(random_bytes(16));
    $replacement = bin2hex(random_bytes(16));
    school_query($db, "INSERT INTO usertable
        (email,password,email_verified,categoryID,firstName,surName,middleName,phone,gender,title,schoolID)
        VALUES (?,?,1,1,'Fixture','Lifecycle','','','','',(SELECT MIN(schoolID) FROM schooltable))", [$email,hash_password($original)]);
    $fixture = (int)$db->lastInsertId();
    try {
        admin_own_password_change($db,$fixture,'incorrect-' . $original,$replacement);
        throw new RuntimeException('Wrong password accepted.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS wrong current password denied';
    }
    $epoch = admin_own_password_change($db,$fixture,$original,$replacement);
    if (auth_sign_in($db,$email,$original) !== null
        || !auth_sign_in($db,$email,$replacement)
        || $epoch !== (int)school_query($db,'SELECT auth_epoch FROM usertable WHERE userID=?',[$fixture])->fetchColumn()
        || (int)school_query($db,"SELECT COUNT(*) FROM account_security_event WHERE actor_id=? AND account_id=?
             AND event_kind='password_changed' AND reason_code IS NULL",[$fixture,$fixture])->fetchColumn() !== 1) {
        throw new RuntimeException('Password rotation or audit failed.');
    }
    $messages[] = 'PASS new credential active, previous credential denied, auth epoch and audit updated';
    school_query($db,'UPDATE usertable SET account_disabled=1 WHERE userID=?',[$fixture]);
    if (auth_sign_in($db,$email,$replacement) !== null) {
        throw new RuntimeException('Disabled account accepted at sign-in.');
    }
    $messages[] = 'PASS disabled account denied at sign-in';
    $school = (int)$db->query('SELECT MIN(schoolID) FROM schooltable')->fetchColumn();
    try {
        admin_managed_accounts($db,$fixture,$school);
        throw new RuntimeException('An Administrator without a verified grant could list accounts.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS account list denied without verified grant';
    }
    $grant = $db->query('SELECT administrator_id,school_id,organization_id FROM active_verified_school_grant ORDER BY grant_id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    if (!$grant) {
        throw new RuntimeException('A verified synthetic school grant is required.');
    }
    $actor = (int)$grant['administrator_id'];
    $school = (int)$grant['school_id'];
    $principalEmail = 'b107-principal-' . bin2hex(random_bytes(8)) . '@example.test';
    school_query($db, "INSERT INTO usertable
        (email,password,email_verified,categoryID,firstName,surName,middleName,phone,gender,title,schoolID)
        VALUES (?,?,1,2,'Fixture','Principal','','','','',?)", [$principalEmail,hash_password($original),$school]);
    $principal = (int)$db->lastInsertId();
    school_certify($db,'principal',$actor,$principal,$school,'synthetic-v2-07-fixture');
    $matches = admin_managed_accounts($db,$actor,$school,$principalEmail,ROLE_PRINCIPAL);
    if (count($matches) !== 1 || (int)$matches[0]['userID'] !== $principal
        || admin_managed_accounts($db,$actor,$school,$principalEmail,ROLE_STUDENT)) {
        throw new RuntimeException('Directory relationship or role filter failed.');
    }
    $messages[] = 'PASS verified Principal found and excluded by a mismatching role filter';
    try {
        admin_change_principal_status($db,$actor,0,$principal,true,'approved_hold');
        throw new RuntimeException('Out-of-scope status change accepted.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS out-of-scope status change denied';
    }
    $epoch = (int)school_query($db,'SELECT auth_epoch FROM usertable WHERE userID=?',[$principal])->fetchColumn();
    admin_change_principal_status($db,$actor,$school,$principal,true,'approved_hold');
    if (auth_sign_in($db,$principalEmail,$original) !== null || recoverable_staff($db,$principalEmail) !== null
        || (int)school_query($db,'SELECT auth_epoch FROM usertable WHERE userID=?',[$principal])->fetchColumn() !== $epoch+1) {
        throw new RuntimeException('Deactivation did not revoke entry points or advance the epoch.');
    }
    $messages[] = 'PASS disabled Principal denied login and recovery and previous epoch revoked';
    admin_change_principal_status($db,$actor,$school,$principal,false,'approved_restore');
    if (!auth_sign_in($db,$principalEmail,$original)
        || (int)school_query($db,'SELECT COUNT(*) FROM account_security_event WHERE account_id=? AND actor_id=?',
            [$principal,$actor])->fetchColumn() !== 2) {
        throw new RuntimeException('Reactivation or lifecycle audit failed.');
    }
    $messages[] = 'PASS restored Principal can sign in and both status events are audited';
    if (!notify_is_simulated()) {
        throw new RuntimeException('Synthetic invitation requires simulated notifications.');
    }
    $inviteEmail = 'b107-invite-' . bin2hex(random_bytes(8)) . '@example.test';
    $token = '';
    staff_invite_principal($db,$actor,$school,$inviteEmail,'Fixture','Invited',static function (string $issued) use (&$token): void {
        $token = $issued;
    });
    if ($token === '' || auth_sign_in($db,$inviteEmail,$replacement) !== null) {
        throw new RuntimeException('Invitation did not keep the account inactive.');
    }
    staff_activate($db,$token,$replacement);
    if (!auth_sign_in($db,$inviteEmail,$replacement)) {
        throw new RuntimeException('Activation did not permit sign-in.');
    }
    $messages[] = 'PASS simulated invitation and one-time activation enable sign-in';

    $witness = (int)school_query($db, 'SELECT userID FROM usertable WHERE categoryID=1 AND email_verified=1
        AND userID<>? AND email LIKE ? ORDER BY userID LIMIT 1',[$actor,'%@example.test'])->fetchColumn();
    if (!$witness) {
        throw new RuntimeException('A synthetic witness is required.');
    }
    $teacherEmail = 'b107-teacher-' . bin2hex(random_bytes(8)) . '@example.test';
    school_query($db, "INSERT INTO staff_credential_authority(organization_id,officer_id,witness_id,staff_role,purpose,
        email,first_name,last_name,identity_ref,assignment_ref,channel_ref,confirmed_at,expires_at)
        VALUES (?,?,?,3,'activate',?,'Fixture','Teacher','qa-identity','qa-assignment','qa-simulated-channel',
        UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 DAY))", [(int)$grant['organization_id'],$actor,$witness,$teacherEmail]);
    $ticket = (int)$db->lastInsertId();
    try {
        staff_issue_authorized_code($db,$actor,$ticket,null,0);
        throw new RuntimeException('Unscoped Teacher invitation accepted.');
    } catch (SchoolScopeDenied) {
        $messages[] = 'PASS Teacher invitation denied for an unauthorized school';
    }
    $activation = staff_issue_authorized_code($db,$actor,$ticket,
        static function (string $code) use ($db,$replacement): void {
            staff_redeem_authorized_code($db,$code,$replacement,'activate');
        },$school);
    if ($activation['state'] !== 'simulated' || !auth_sign_in($db,$teacherEmail,$replacement)) {
        throw new RuntimeException('Authorized Teacher invitation or activation failed.');
    }
    $messages[] = 'PASS two-officer Teacher invitation issued, activated, and signed in with simulated delivery';
} finally {
    if ($ticket !== null) {
        school_query($db,'DELETE FROM staff_credential_authority WHERE authority_id=?',[$ticket]);
    }
    if ($teacherEmail !== null) {
        school_query($db,'DELETE FROM usertable WHERE email=?',[$teacherEmail]);
    }
    if ($inviteEmail !== null) {
        school_query($db,'DELETE i FROM staff_activation_invitation i JOIN usertable u ON u.userID=i.target_id WHERE u.email=?',[$inviteEmail]);
        school_query($db,'DELETE FROM usertable WHERE email=?',[$inviteEmail]);
    }
    if ($principal !== 0) {
        school_query($db,'DELETE FROM account_security_event WHERE account_id=?',[$principal]);
        school_query($db,'DELETE FROM principal_school_review_assignment WHERE principal_id=?',[$principal]);
        school_query($db,'DELETE FROM usertable WHERE userID=?',[$principal]);
    }
    if ($fixture !== 0) {
        school_query($db,'DELETE FROM account_security_event WHERE account_id=?',[$fixture]);
        school_query($db,'DELETE FROM usertable WHERE userID=?',[$fixture]);
    }
}
echo implode(PHP_EOL,$messages),PHP_EOL;
