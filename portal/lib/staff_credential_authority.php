<?php
declare(strict_types=1);

require_once __DIR__ . '/staff_activation.php';

function staff_authorization(PDO $db, int $id): array
{
    $row = school_query($db, 'SELECT a.* FROM staff_credential_authority a
        JOIN usertable officer ON officer.userID=a.officer_id AND officer.categoryID=1 AND officer.email_verified=1
        JOIN usertable witness ON witness.userID=a.witness_id AND witness.categoryID=1 AND witness.email_verified=1
        WHERE a.authority_id=? AND a.confirmed_at<=UTC_TIMESTAMP(6) AND a.expires_at>UTC_TIMESTAMP(6)
        AND a.revoked_at IS NULL AND a.superseded_at IS NULL AND a.consumed_at IS NULL FOR UPDATE',
        [$id])->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new SchoolScopeDenied();
    }
    return $row;
}

function staff_issue_authorized_code(PDO $db, int $officer, int $id, ?callable $handoff = null, ?int $teacherSchool = null, ?int $teacherRequest = null, array $profile = [], ?array $assisted = null): array
{
    $profile = staff_invitation_profile($profile);
    $token = bin2hex(random_bytes(32));
    $candidate = school_query($db, 'SELECT witness_id,target_id FROM staff_credential_authority
        WHERE authority_id=? AND officer_id=?', [$id,$officer])->fetch(PDO::FETCH_ASSOC);
    if (!$candidate) {
        throw new SchoolScopeDenied();
    }
    $locks = [$officer,(int)$candidate['witness_id']];
    if ($candidate['target_id'] !== null) {
        $locks[] = (int)$candidate['target_id'];
    }
    $authorization = school_transaction($db, $locks, static function () use ($db,$id,$officer,$candidate,$token,$teacherSchool,$teacherRequest,$profile,$assisted): array {
        $a = staff_authorization($db,$id);
        if ((int)$a['officer_id'] !== $officer || $a['issued_at'] !== null
            || $candidate['witness_id'] !== $a['witness_id'] || $candidate['target_id'] !== $a['target_id']) {
            throw new SchoolScopeDenied();
        }
        $activation = $a['purpose'] === 'activate';
        if ($assisted !== null) {
            $school = (int)$assisted['school'];
            $role = (int)$a['staff_role'];
            $target = (int)$a['target_id'];
            if ($activation || $target !== (int)$assisted['target'] || app_env() !== 'local'
                || config('db.name') !== DEV_DATABASE_NAME || config('notify.driver') !== 'log'
                || config('notify.live_enabled') !== false || config('staff.assisted_recovery_mode','synthetic') !== 'synthetic'
                || !str_ends_with($a['email'],'@example.test')
                || (int)school_query($db,'SELECT COUNT(*) FROM usertable WHERE userID IN (?,?) AND account_disabled=0',
                    [$officer,$a['witness_id']])->fetchColumn() !== 2
                || !school_query($db,'SELECT 1 FROM active_verified_school_grant WHERE administrator_id=? AND school_id=? AND organization_id=?',
                    [$officer,$school,$a['organization_id']])->fetchColumn()) {
                throw new SchoolScopeDenied();
            }
            if ($role === ROLE_PRINCIPAL) {
                if ((int)(school_current_period($db,'principal',$target)['school_id'] ?? 0) !== $school) {
                    throw new SchoolScopeDenied();
                }
            } elseif ($role === ROLE_TEACHER) {
                require_once __DIR__.'/admin_accounts.php';
                admin_assert_teacher_scope($db,$officer,$school,$target);
            } else {
                // Administrator recovery stays with the existing authorized institutional handoff.
                throw new SchoolScopeDenied();
            }
        }
        if ($teacherSchool !== null) {
            $grant = school_query($db, 'SELECT grant_id FROM active_verified_school_grant
                WHERE administrator_id=? AND school_id=? AND organization_id=? LIMIT 1 FOR UPDATE',
                [$officer,$teacherSchool,$a['organization_id']])->fetchColumn();
            if (!$grant || !$activation || (int)$a['staff_role'] !== ROLE_TEACHER
                || !notify_is_simulated() || !str_ends_with($a['email'],'@example.test')) {
                throw new SchoolScopeDenied();
            }
        }
        if ($teacherRequest !== null && ($teacherSchool === null || !school_query($db,
            "SELECT 1 FROM teacher_invitation_request WHERE request_id=? AND school_id=? AND state='pending'
                AND BINARY email=BINARY ? AND BINARY first_name=BINARY ? AND BINARY last_name=BINARY ? FOR UPDATE",
            [$teacherRequest,$teacherSchool,$a['email'],$a['first_name'],$a['last_name']])->fetchColumn())) {
            throw new SchoolScopeDenied();
        }
        if ($a['target_id'] === null) {
            if (!$activation || school_query($db, 'SELECT 1 FROM usertable WHERE email=?', [$a['email']])->fetchColumn()) {
                throw new SchoolScopeDenied();
            }
            school_query($db, "INSERT INTO usertable(email,password,categoryID,firstName,surName,middleName,phone,gender,title,email_verified)
                VALUES (?,?,?,?,?,?,?,'0','',0)", [$a['email'],hash_password(bin2hex(random_bytes(32))),
                $a['staff_role'],$a['first_name'],$a['last_name'],$profile['middle'],$profile['phone']]);
            $a['target_id'] = (int)$db->lastInsertId();
            if ($profile['middle'] !== '' || $profile['phone'] !== '') {
                school_query($db,"INSERT INTO account_security_event(actor_id,account_id,event_kind,reason_code,occurred_at)
                    VALUES (?,?,'profile_changed','invitation_metadata',UTC_TIMESTAMP(6))",[$officer,$a['target_id']]);
            }
        }
        $epoch = school_query($db, 'SELECT auth_epoch FROM usertable WHERE userID=? AND categoryID=?
            AND BINARY email=BINARY ? AND account_disabled=0 AND (?=0 OR email_verified=0)',
            [$a['target_id'],$a['staff_role'],$a['email'],(int)$activation])->fetchColumn();
        if ($epoch === false) {
            throw new SchoolScopeDenied();
        }
        school_query($db, 'UPDATE staff_credential_authority SET superseded_at=UTC_TIMESTAMP(6)
            WHERE target_id=? AND purpose=? AND authority_id<>? AND issued_at IS NOT NULL
            AND consumed_at IS NULL AND superseded_at IS NULL', [$a['target_id'],$a['purpose'],$id]);
        if ($activation) {
            school_query($db, 'UPDATE staff_activation_invitation SET superseded_at=UTC_TIMESTAMP(6)
                WHERE target_id=? AND consumed_at IS NULL AND superseded_at IS NULL', [$a['target_id']]);
        } else {
            school_query($db, 'UPDATE credential_recovery SET superseded_at=UTC_TIMESTAMP(6)
                WHERE user_id=? AND consumed_at IS NULL AND superseded_at IS NULL', [$a['target_id']]);
        }
        school_query($db, 'UPDATE staff_credential_authority SET target_id=?,digest=UNHEX(?),
            issued_at=UTC_TIMESTAMP(6),token_expires_at=LEAST(expires_at,DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 15 MINUTE)),
            issued_epoch=? WHERE authority_id=?', [$a['target_id'],hash('sha256',$token),$epoch,$id]);
        if ($teacherRequest !== null) {
            school_query($db,"UPDATE teacher_invitation_request SET state='issued',decided_by=?,decided_at=UTC_TIMESTAMP(6),authority_id=?
                WHERE request_id=?",[$officer,$id,$teacherRequest]);
        }
        return $a;
    });

    if ($authorization['purpose'] === 'assisted_recovery') {
        return ['state'=>'issued_for_private_handoff','code'=>$token];
    }
    $delivery = notify_mail($authorization['email'], 'Baltimore Schools account activation',
        '<p>Use this one-time activation code within 15 minutes.</p><p><strong>'.$token.'</strong></p>',
        ['template'=>'staff_activation']);
    if (!empty($delivery['success'])) {
        local_simulated_activation_handoff($handoff,$authorization['email'],$token);
    }
    return ['state'=>empty($delivery['success']) ? 'unavailable' : (notify_is_simulated() ? 'simulated' : 'accepted')];
}

function staff_redeem_authorized_code(PDO $db, string $token, string $password, string $purpose): bool
{
    $digest = hash('sha256',$token);
    $candidate = school_query($db, 'SELECT authority_id,target_id,officer_id,witness_id
        FROM staff_credential_authority WHERE digest=UNHEX(?) AND purpose=?', [$digest,$purpose])->fetch(PDO::FETCH_ASSOC);
    if (!$candidate) {
        return false;
    }
    $hash = hash_password($password);
    school_transaction($db, [(int)$candidate['target_id'],(int)$candidate['officer_id'],(int)$candidate['witness_id']],
        static function () use ($db,$candidate,$digest,$hash,$purpose): void {
            $a = staff_authorization($db,(int)$candidate['authority_id']);
            $activation = $purpose === 'activate';
            $changed = school_query($db, 'UPDATE staff_credential_authority SET consumed_at=UTC_TIMESTAMP(6)
                WHERE authority_id=? AND target_id=? AND officer_id=? AND witness_id=? AND purpose=? AND digest=UNHEX(?)
                AND issued_at<=UTC_TIMESTAMP(6) AND token_expires_at>UTC_TIMESTAMP(6)',
                [$a['authority_id'],$candidate['target_id'],$candidate['officer_id'],$candidate['witness_id'],$purpose,$digest])->rowCount();
            if ($changed !== 1 || school_query($db, 'UPDATE usertable SET password=?,auth_epoch=auth_epoch+1,
                email_verified=IF(?=1,1,email_verified),verification_token=NULL,verification_expiry=NULL
                WHERE userID=? AND categoryID=? AND BINARY email=BINARY ? AND auth_epoch=?
                AND account_disabled=0 AND (?=0 OR email_verified=0)',
                [$hash,(int)$activation,$a['target_id'],$a['staff_role'],$a['email'],$a['issued_epoch'],(int)$activation])->rowCount() !== 1) {
                throw new SchoolScopeDenied();
            }
        });
    return true;
}
