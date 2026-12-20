<?php

declare(strict_types=1);

require_once __DIR__ . '/school_authority.php';
require_once __DIR__ . '/notify.php';

function staff_password_valid(mixed $password): bool
{
    return is_string($password) && strlen($password) >= 8 && strlen($password) <= 72 && !str_contains($password, "\0");
}

function staff_change_password(PDO $db, int $id, string $current, string $replacement,
    int $role = ROLE_PRINCIPAL, ?int $expectedEpoch = null): void
{
    if (!in_array($role,[ROLE_PRINCIPAL,ROLE_TEACHER],true) || ($role === ROLE_TEACHER && $expectedEpoch === null)) {
        throw new SchoolScopeDenied();
    }
    if (!staff_password_valid($replacement)) {
        throw new InvalidArgumentException('Use 8 to 72 bytes.');
    }
    $account = school_query($db, 'SELECT password,auth_epoch FROM usertable
        WHERE userID=? AND categoryID=? AND account_disabled=0 AND email_verified=1', [$id,$role])->fetch(PDO::FETCH_ASSOC);
    if (!$account || ($expectedEpoch !== null && (int)$account['auth_epoch'] !== $expectedEpoch)
        || !verify_password_and_upgrade($account,$current)['verified']) {
        throw new SchoolScopeDenied();
    }
    $hash = hash_password($replacement);
    if (school_query($db, 'UPDATE usertable SET password=?,auth_epoch=auth_epoch+1
        WHERE userID=? AND categoryID=? AND account_disabled=0 AND email_verified=1
          AND auth_epoch=? AND BINARY password=?',
        [$hash,$id,$role,$account['auth_epoch'],$account['password']])->rowCount() !== 1) {
        throw new SchoolStateConflict();
    }
}

function local_simulated_activation_handoff(?callable $handoff, string $email, string $token): void
{
    if ($handoff === null) {
        return;
    }
    if (PHP_SAPI !== 'cli' || app_env() !== 'local' || config('db.name') !== DEV_DATABASE_NAME
        || !notify_is_simulated() || !str_ends_with($email, '@example.test')) {
        throw new LogicException('Local synthetic activation handoff required.');
    }
    $handoff($token);
}

function staff_invitation_profile(array $input): array
{
    $middle = $input['middle_name'] ?? '';
    $phone = $input['phone'] ?? '';
    if (!is_string($middle) || !mb_check_encoding($middle,'UTF-8') || mb_strlen(trim($middle))>50
        || preg_match('/[\p{C}<>]/u',$middle) || !is_string($phone)
        || (trim($phone)!=='' && !preg_match('/\A(?:410|443|667)-555-01[0-9]{2}\z/',trim($phone)))) {
        throw new InvalidArgumentException('Enter a middle name of up to 50 characters and a fictional phone such as 410-555-0142.');
    }
    return ['middle'=>trim($middle),'phone'=>trim($phone)];
}

function staff_invite_principal(PDO $db, int $issuer, int $school, string $email, string $first, string $last, ?callable $handoff = null, array $profile = []): void
{
    $profile = staff_invitation_profile($profile);
    $token = bin2hex(random_bytes(32));
    $digest = hash('sha256', $token);
    $existing = auth_positive_id(school_query($db, 'SELECT userID FROM usertable WHERE email=?', [$email])->fetchColumn());
    $locks = $existing === null ? [$issuer] : [$issuer, $existing];
    $recipient = school_transaction($db, $locks, function () use ($db,$issuer,$school,$email,$first,$last,$existing,$digest,$profile): string {
        $grant = school_query($db, 'SELECT grant_id FROM active_verified_school_grant WHERE administrator_id=? AND school_id=? ORDER BY grant_id LIMIT 1 FOR UPDATE', [$issuer,$school])->fetchColumn();
        if (!$grant) {
            throw new SchoolScopeDenied();
        }
        if ($existing === null) {
            // Random, undisclosed credential cannot be used to sign in before activation.
            school_query($db, "INSERT INTO usertable(email,password,categoryID,firstName,surName,middleName,phone,gender,title,email_verified,schoolID)
                VALUES (?,?,2,?,?,?,?,'0','',0,?)", [$email,hash_password(bin2hex(random_bytes(32))),$first,$last,$profile['middle'],$profile['phone'],$school]);
            $target = (int) $db->lastInsertId();
            if ($profile['middle'] !== '' || $profile['phone'] !== '') {
                school_query($db,"INSERT INTO account_security_event(actor_id,account_id,event_kind,reason_code,occurred_at)
                    VALUES (?,?,'profile_changed','invitation_metadata',UTC_TIMESTAMP(6))",[$issuer,$target]);
            }
        } else {
            $account = school_query($db, 'SELECT email FROM usertable WHERE userID=? AND email=? AND categoryID=2 AND account_disabled=0 AND email_verified=0',
                [$existing,$email])->fetchColumn();
            $previous = school_query($db, 'SELECT 1 FROM staff_activation_invitation WHERE target_id=? AND school_id=? AND email=? LIMIT 1',
                [$existing,$school,$email])->fetchColumn();
            $assignment = school_current_period_for_activation($db, $existing, $school);
            if (!$account || (!$previous && !$assignment)
                || school_query($db, 'SELECT 1 FROM principal_school_review_assignment WHERE current_subject_id=? AND school_id<>?',
                    [$existing,$school])->fetchColumn()
                || school_query($db, "SELECT 1 FROM school_authority_reconciliation WHERE open_subject_id=? AND authority_kind='principal_review'",
                    [$existing])->fetchColumn()) {
                throw new SchoolScopeDenied();
            }
            $target = $existing;
            $email = $account;
            school_query($db, 'UPDATE staff_activation_invitation SET superseded_at=UTC_TIMESTAMP(6)
              WHERE target_id=? AND consumed_at IS NULL AND superseded_at IS NULL', [$target]);
            school_query($db, "UPDATE staff_credential_authority SET superseded_at=UTC_TIMESTAMP(6)
                WHERE target_id=? AND purpose='activate' AND issued_at IS NOT NULL
                AND consumed_at IS NULL AND superseded_at IS NULL", [$target]);
        }
        school_query($db, 'INSERT INTO staff_activation_invitation(target_id,issuer_id,school_id,grant_id,email,token_digest,issued_at,expires_at)
           VALUES (?,?,?,?,?,UNHEX(?),UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 DAY))',
            [$target,$issuer,$school,$grant,$email,$digest]);
        return $email;
    });

    $delivery = notify_mail($recipient, 'Baltimore Schools account activation',
        '<p>Use this one-time code on the account activation page. The code expires in one day.</p><p><strong>'
        . $token . '</strong></p>', ['template'=>'staff_activation']);
    if (empty($delivery['success'])) {
        throw new RuntimeException('Invitation delivery unavailable');
    }
    local_simulated_activation_handoff($handoff,$recipient,$token);
}

function school_current_period_for_activation(PDO $db, int $target, int $school): bool
{
    $assignment = school_current_period($db, 'principal', $target, false);
    return $assignment && (int)$assignment['school_id'] === $school;
}

function staff_activate(PDO $db, string $token, string $password): void
{
    $digest = hash('sha256', $token);
    $candidate = school_query($db, 'SELECT target_id,issuer_id FROM staff_activation_invitation WHERE token_digest=UNHEX(?)',
        [$digest])->fetch(PDO::FETCH_ASSOC);
    if (!$candidate) {
        throw new SchoolScopeDenied();
    }
    $hash = hash_password($password);
    school_transaction($db, [(int)$candidate['target_id'],(int)$candidate['issuer_id']],
        function () use ($db,$digest,$candidate,$hash): void {
            $invite = school_query($db, 'SELECT i.invitation_id,i.target_id FROM staff_activation_invitation i
                JOIN active_verified_school_grant g ON g.grant_id=i.grant_id
                    AND g.administrator_id=i.issuer_id AND g.school_id=i.school_id
                JOIN usertable issuer ON issuer.userID=g.administrator_id AND issuer.categoryID=1 AND issuer.email_verified=1
                JOIN usertable target ON target.userID=i.target_id AND target.categoryID=2
                    AND target.account_disabled=0 AND target.email_verified=0 AND BINARY target.email=BINARY i.email
                WHERE i.token_digest=UNHEX(?) AND i.target_id=? AND i.issuer_id=?
                    AND i.consumed_at IS NULL AND i.superseded_at IS NULL
                    AND i.issued_at<=UTC_TIMESTAMP(6) AND i.expires_at>UTC_TIMESTAMP(6)
                    AND NOT EXISTS(SELECT 1 FROM principal_school_review_assignment p
                        WHERE p.current_subject_id=i.target_id AND p.school_id<>i.school_id)
                    AND NOT EXISTS(SELECT 1 FROM school_authority_reconciliation c
                        WHERE c.open_subject_id=i.target_id AND c.authority_kind=\'principal_review\')
                FOR UPDATE', [$digest,$candidate['target_id'],$candidate['issuer_id']])->fetch(PDO::FETCH_ASSOC);
            if (!$invite || school_query($db, 'UPDATE staff_activation_invitation SET consumed_at=UTC_TIMESTAMP(6)
                WHERE invitation_id=? AND expires_at>UTC_TIMESTAMP(6)', [$invite['invitation_id']])->rowCount() !== 1) {
                throw new SchoolScopeDenied();
            }
            school_query($db, 'UPDATE usertable SET password=?,auth_epoch=auth_epoch+1,email_verified=1,verification_token=NULL,verification_expiry=NULL
               WHERE userID=?', [$hash,$invite['target_id']]);
        });
}
