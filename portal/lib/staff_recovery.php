<?php
declare(strict_types=1);
require_once __DIR__ . '/staff_activation.php';

/** Fixed, shared 15-minute buckets keyed by digest. No forwarded client headers. */
function recovery_budget(PDO $db, string $key, int $limit): bool
{
    $bucket = intdiv(time(), 900) * 900;
    $digest = hash('sha256', $key);
    return school_transaction($db, [], function () use ($db,$bucket,$digest,$limit): bool {
        school_query($db, 'INSERT INTO recovery_rate_bucket(bucket_key,window_start,attempts) VALUES (UNHEX(?),?,1)
            ON DUPLICATE KEY UPDATE attempts=IF(window_start=VALUES(window_start),LEAST(attempts+1,1000),1),
            window_start=VALUES(window_start)', [$digest,$bucket]);
        return (int)school_query($db, 'SELECT attempts FROM recovery_rate_bucket WHERE bucket_key=UNHEX(?)',
            [$digest])->fetchColumn() <= $limit;
    });
}

function recoverable_staff(PDO $db, string $email): ?array
{
    return school_query($db, 'SELECT u.userID,u.email,u.auth_epoch FROM usertable u
        WHERE u.email=? AND u.categoryID IN (1,2,3) AND u.email_verified=1 AND u.account_disabled=0
        AND (u.categoryID=2 AND EXISTS(SELECT 1 FROM staff_activation_invitation i
           WHERE i.target_id=u.userID AND i.consumed_at IS NOT NULL AND BINARY i.email=BINARY u.email)
        OR EXISTS(SELECT 1 FROM verified_staff_recovery_channel c
           JOIN organization_grant_issuer d ON d.organization_id=c.organization_id AND d.administrator_id=c.attested_by
           JOIN usertable attestor ON attestor.userID=d.administrator_id AND attestor.categoryID=1 AND attestor.email_verified=1
           WHERE c.current_user_id=u.userID AND c.staff_role=u.categoryID AND BINARY c.verified_email=BINARY u.email
           AND c.attested_at<=UTC_TIMESTAMP(6) AND c.expires_at>UTC_TIMESTAMP(6)
           AND d.confirmed_at<=c.attested_at AND d.revoked_at IS NULL AND d.expires_at>UTC_TIMESTAMP(6)))',
        [$email])->fetch(PDO::FETCH_ASSOC) ?: null;
}

function request_staff_recovery(PDO $db, string $email): void
{
    $candidate = recoverable_staff($db,$email);
    if (!$candidate) {
        return;
    }
    $token = bin2hex(random_bytes(32));
    $recipient = school_transaction($db, [(int)$candidate['userID']], function () use ($db,$email,$candidate,$token): ?string {
        $current = recoverable_staff($db,$email);
        if (!$current || (int)$current['userID'] !== (int)$candidate['userID']) {
            return null;
        }
        school_query($db, 'UPDATE credential_recovery SET superseded_at=UTC_TIMESTAMP(6)
            WHERE user_id=? AND consumed_at IS NULL AND superseded_at IS NULL', [$current['userID']]);
        school_query($db, "UPDATE staff_credential_authority SET superseded_at=UTC_TIMESTAMP(6)
            WHERE target_id=? AND purpose='assisted_recovery' AND issued_at IS NOT NULL
            AND consumed_at IS NULL AND superseded_at IS NULL", [$current['userID']]);
        school_query($db, 'INSERT INTO credential_recovery(user_id,email,auth_epoch,token_digest,issued_at,expires_at)
            VALUES (?,?,?,UNHEX(?),UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 15 MINUTE))',
            [$current['userID'],$current['email'],$current['auth_epoch'],hash('sha256',$token)]);
        return $current['email'];
    });
    if ($recipient !== null) {
        notify_mail($recipient,'Baltimore Schools account recovery',
            '<p>Use this one-time code on the account recovery page within 15 minutes:</p><p><strong>'.$token.'</strong></p>',
            ['template'=>'staff_recovery']);
    }
}

function redeem_staff_recovery(PDO $db, string $token, string $password): void
{
    $digest = hash('sha256',$token);
    $id = auth_positive_id(school_query($db, 'SELECT user_id FROM credential_recovery WHERE token_digest=UNHEX(?)', [$digest])->fetchColumn());
    if ($id === null) {
        throw new SchoolScopeDenied();
    }
    $hash = hash_password($password);
    school_transaction($db, [$id], function () use ($db,$digest,$id,$hash): void {
        $row = school_query($db, 'SELECT r.recovery_id,r.email,r.auth_epoch FROM credential_recovery r
            WHERE r.user_id=? AND r.token_digest=UNHEX(?) AND r.consumed_at IS NULL AND r.superseded_at IS NULL
            AND r.issued_at<=UTC_TIMESTAMP(6) AND r.expires_at>UTC_TIMESTAMP(6) FOR UPDATE', [$id,$digest])->fetch(PDO::FETCH_ASSOC);
        $account = $row ? recoverable_staff($db,$row['email']) : null;
        if (!$account || (int)$account['userID'] !== $id || (int)$account['auth_epoch'] !== (int)$row['auth_epoch']
            || school_query($db, 'UPDATE credential_recovery SET consumed_at=UTC_TIMESTAMP(6)
                WHERE recovery_id=? AND expires_at>UTC_TIMESTAMP(6)', [$row['recovery_id']])->rowCount() !== 1) {
            throw new SchoolScopeDenied();
        }
        school_query($db, 'UPDATE usertable SET password=?,auth_epoch=auth_epoch+1 WHERE userID=?',[$hash,$id]);
    });
}
