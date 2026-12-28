<?php

declare(strict_types=1);

require_once __DIR__ . '/school_authority.php';
require_once __DIR__ . '/teacher_invitation_request.php';
require_once __DIR__ . '/staff_school.php';
require_once __DIR__ . '/account_flow.php';

function admin_account_event(PDO $db, int $actor, int $target, string $kind, ?string $reason = null): void
{
    school_query($db, 'INSERT INTO account_security_event (actor_id,account_id,event_kind,reason_code,occurred_at)
        VALUES (?,?,?,?,UTC_TIMESTAMP(6))', [$actor,$target,$kind,$reason]);
}

function admin_own_password_change(PDO $db, int $actor, string $current, string $replacement): int
{
    if (!account_new_password_valid($replacement)) {
        throw new InvalidArgumentException('Use at least 8 characters and at most 72 bytes.');
    }
    $candidate = school_query($db, 'SELECT password,auth_epoch FROM usertable
        WHERE userID=? AND categoryID=? AND account_disabled=0', [$actor, ROLE_ADMIN])->fetch(PDO::FETCH_ASSOC);
    if (!$candidate || !verify_password_and_upgrade($candidate, $current)['verified']) {
        throw new SchoolScopeDenied();
    }
    $hash = hash_password($replacement);
    return school_transaction($db, [$actor], static function () use ($db,$actor,$candidate,$hash): int {
        $changed = school_query($db, 'UPDATE usertable SET password=?,auth_epoch=auth_epoch+1
            WHERE userID=? AND categoryID=? AND account_disabled=0 AND auth_epoch=? AND BINARY password=?',
            [$hash,$actor,ROLE_ADMIN,$candidate['auth_epoch'],$candidate['password']])->rowCount();
        if ($changed !== 1) {
            throw new SchoolStateConflict('Your credentials changed. Sign in and try again.');
        }
        admin_account_event($db,$actor,$actor,'password_changed');
        return (int)$candidate['auth_epoch'] + 1;
    });
}

const ADMIN_USERS_PAGE_SIZE = 8;

function admin_managed_accounts(PDO $db, int $actor, int $school, string $search = '', ?int $role = null, bool $totals = false, ?int $account = null, ?int $page = null, bool $summaryKeys = false, ?bool $disabled = null): array
{
    if (!school_query($db, 'SELECT 1 FROM active_verified_school_grant WHERE administrator_id=? AND school_id=?', [$actor,$school])->fetchColumn()) {
        throw new SchoolScopeDenied();
    }
    $columns = $summaryKeys ? 'u.userID,u.categoryID,u.account_disabled' : ($totals ? 'u.categoryID,COUNT(*) AS total,SUM(u.account_disabled=0) AS active' : 'u.userID,u.firstName,u.surName,u.email,u.categoryID,u.account_disabled,u.email_verified,u.created_at,CASE WHEN u.categoryID=2 AND u.userID=? THEN u.phone ELSE NULL END AS contact_phone');
    $values = $totals || $summaryKeys ? [] : [$account];
    $order = $summaryKeys ? '' : ($totals ? 'GROUP BY u.categoryID' : 'ORDER BY u.surName,u.firstName,u.userID LIMIT '
        . ($page === null ? '100' : ADMIN_USERS_PAGE_SIZE . ' OFFSET ' . (max(1,min($page,1000000))-1)*ADMIN_USERS_PAGE_SIZE));
    [$where, $params] = admin_directory_scope($actor,$school,$search,$role,$account,$disabled);
    return school_query($db, "SELECT $columns FROM usertable u WHERE $where $order",
        [...$values,...$params])->fetchAll(PDO::FETCH_ASSOC);
}

/** Single source of authorization for scoped records, summaries and the combined directory. */
function admin_directory_scope(int $actor, int $school, string $search, ?int $role, ?int $account, ?bool $disabled): array
{
    return ["(u.categoryID=1 AND EXISTS(SELECT 1 FROM active_verified_school_grant g
            WHERE g.school_id=? AND g.administrator_id=u.userID)
          OR u.categoryID=2 AND u.email_verified=1 AND EXISTS(
            SELECT 1 FROM principal_school_review_assignment p
            JOIN school_administration_grant g ON g.school_id=p.school_id
                AND p.confirmation_scope_ref=CONCAT('school-grant:',g.grant_id)
            JOIN school_grant_provenance proof ON proof.grant_id=g.grant_id
            JOIN organization_school_scope scope ON scope.scope_id=proof.scope_id AND scope.current_school_id=p.school_id
            WHERE p.current_subject_id=u.userID AND p.school_id=? AND p.effective_from<=UTC_TIMESTAMP(6)
            AND (p.expires_at IS NULL OR p.expires_at>UTC_TIMESTAMP(6)) AND scope.confirmed_at<=UTC_TIMESTAMP(6)
            AND NOT EXISTS(SELECT 1 FROM school_authority_reconciliation r
                WHERE r.open_subject_id=u.userID AND r.authority_kind='principal_review'))
          OR u.categoryID=3 AND (EXISTS(SELECT 1 FROM verified_class_session lesson
            JOIN organization_school_scope s ON s.scope_id=lesson.scope_id AND s.current_school_id=?
            WHERE lesson.teacher_id=u.userID AND lesson.reviewed_at<=UTC_TIMESTAMP(6) AND lesson.revoked_at IS NULL)
            OR EXISTS(SELECT 1 FROM verified_staff_school m JOIN organization_school_scope s ON s.scope_id=m.scope_id AND s.current_school_id=?
              JOIN usertable reviewer ON reviewer.userID=m.confirmed_by AND reviewer.categoryID=1
              WHERE m.teacher_id=u.userID AND u.email_verified=1 AND m.revoked_at IS NULL
                AND s.confirmed_at<=m.confirmed_at AND m.confirmed_at<=UTC_TIMESTAMP(6)
                AND m.starts_on<=CURDATE() AND (m.ends_before IS NULL OR m.ends_before>CURDATE())))
          OR u.categoryID=5 AND EXISTS(SELECT 1 FROM student_school_placement p
            WHERE p.current_subject_id=u.userID AND p.school_id=? AND p.effective_from<=UTC_TIMESTAMP(6)
            AND (p.expires_at IS NULL OR p.expires_at>UTC_TIMESTAMP(6))
            AND NOT EXISTS(SELECT 1 FROM school_authority_reconciliation c
                WHERE c.open_subject_id=u.userID AND c.authority_kind='student_placement'))
          OR u.categoryID=4 AND u.email_verified=1 AND EXISTS(SELECT 1 FROM parent_link_requests r
            JOIN parent_relationship_verification v ON v.request_id=r.requestID AND v.decision='approved' AND v.revoked_at IS NULL
            JOIN studentparenttable l ON l.parentid=r.parentID AND l.studentID=r.studentID
            JOIN usertable child ON child.userID=r.studentID AND child.categoryID=5
            JOIN student_school_placement p ON p.current_subject_id=child.userID AND p.effective_from<=UTC_TIMESTAMP(6)
              AND (p.expires_at IS NULL OR p.expires_at>UTC_TIMESTAMP(6))
            WHERE r.parentID=u.userID AND p.school_id=? AND r.status='approved'
            AND NOT EXISTS(SELECT 1 FROM school_authority_reconciliation c
                WHERE c.open_subject_id=child.userID AND c.authority_kind='student_placement')))
        AND EXISTS(SELECT 1 FROM active_verified_school_grant access_grant WHERE access_grant.administrator_id=? AND access_grant.school_id=?)
        AND (? IS NULL OR u.userID=?)
        AND (? IS NULL OR u.categoryID=?)
        AND (? IS NULL OR u.account_disabled=?)
        AND LOCATE(?, CONCAT_WS(' ',u.firstName,u.surName,u.email))>0", [$school,$school,$school,$school,$school,$school,$actor,$school,$account,$account,$role,$role,$disabled === null ? null : (int)$disabled,(int)$disabled,$search]];
}

/** Aggregate only account keys visible through the actor's current verified school grants. */
function admin_dashboard_summary(PDO $db, int $actor, ?int $organization = null, bool $attention = false): array
{
    $summarize = static function () use ($db,$actor,$organization,$attention): array {
        if ($organization !== null && !academic_district_granted($db,$actor,$organization,true)) {
            throw new SchoolScopeDenied();
        }
        $schools = academic_subject_schools($db,$actor);
        $keys = $missing = $studentSchools = $items = $requests = [];
        $schoolCount = 0;
        foreach ($schools as $school) {
            $id = (int)$school['schoolID'];
            if ($organization !== null && (int)(academic_scope($db,$actor,$id)['organization_id'] ?? 0) !== $organization) {
                continue;
            }
            ++$schoolCount;
            $hasPrincipal = false;
            foreach (admin_managed_accounts($db,$actor,$id,summaryKeys:true) as $account) {
                $role = (int)$account['categoryID'];
                $keys[$role][(int)$account['userID']] = true;
                if ($role === ROLE_STUDENT) {
                    $studentSchools[$id] = true;
                }
                $hasPrincipal = $hasPrincipal || ($role === ROLE_PRINCIPAL && !(bool)$account['account_disabled']);
            }
            if ($attention && count($items) < 6) {
                $items += admin_dashboard_attention($db, $actor, $id, $school['schoolName']);
            }
            if ($attention && count($requests) < 3) {
                foreach (array_slice(teacher_invitation_pending($db,$actor,$id),0,3-count($requests)) as $request) {
                    $requests[] = ['school'=>$id, 'schoolName'=>$school['schoolName'],
                        'name'=>trim($request['first_name'].' '.$request['last_name'])];
                }
            }
            if (!$hasPrincipal) {
                $missing[$id] = $school['schoolName'];
            }
        }
        $result = ['schools'=>$schoolCount,'counts'=>array_map('count',$keys),'missing'=>$missing];
        if ($attention) {
            $result['studentSchools'] = count($studentSchools);
            $result['attention'] = array_slice($items,0,6,true);
            $result['requests'] = $requests;
        }
        return $result;
    };
    return $db->inTransaction() ? $summarize() : school_transaction($db,[$actor],$summarize);
}

/** Include unreconciled legacy projections in the lock set, never as proof of authority. */
function admin_parent_scope_candidates(PDO $db, int $parent): array
{
    return array_map('intval',school_query($db,"SELECT studentID FROM studentparenttable WHERE parentid=?
        UNION SELECT r.studentID FROM parent_link_requests r WHERE r.parentID=? AND r.status='approved'
            AND NOT EXISTS(SELECT 1 FROM parent_relationship_verification v WHERE v.request_id=r.requestID AND v.revoked_at IS NOT NULL)
        ORDER BY studentID",[$parent,$parent])->fetchAll(PDO::FETCH_COLUMN));
}

function admin_change_school_account_status(PDO $db, int $actor, int $school, int $target, bool $disable, string $reason): void
{
    $reasons = $disable ? ['left_school','duty_ended','approved_hold'] : ['approved_restore'];
    if ($actor === $target || !in_array($reason,$reasons,true)) {
        throw new SchoolScopeDenied();
    }
    $parentChildren = admin_parent_scope_candidates($db,$target);
    school_transaction($db, [$actor,$target,...$parentChildren], static function () use ($db,$actor,$school,$target,$disable,$reason,$parentChildren): void {
        $grant = school_query($db, 'SELECT 1 FROM active_verified_school_grant g JOIN usertable u ON u.userID=g.administrator_id
            WHERE g.administrator_id=? AND g.school_id=? AND u.account_disabled=0 FOR UPDATE', [$actor,$school])->fetchColumn();
        $role = (int)school_query($db,'SELECT categoryID FROM usertable WHERE userID=?', [$target])->fetchColumn();
        if (!$grant) {
            throw new SchoolScopeDenied();
        }
        if ($role === ROLE_ADMIN) {
            // The acting Administrator must stay active and cover every current school of the target.
            // Organizational issuers and officers with outstanding credential approvals need separate review.
            $targetGrant = school_query($db,"SELECT 1 FROM active_verified_school_grant t WHERE t.administrator_id=? AND t.school_id=?
                AND NOT EXISTS(SELECT 1 FROM active_verified_school_grant other
                    WHERE other.administrator_id=t.administrator_id AND NOT EXISTS(
                        SELECT 1 FROM active_verified_school_grant a
                        WHERE a.administrator_id=? AND a.school_id=other.school_id AND a.organization_id=other.organization_id))
                AND NOT EXISTS(SELECT 1 FROM organization_grant_issuer i
                    WHERE i.administrator_id=t.administrator_id AND i.revoked_at IS NULL AND i.expires_at>UTC_TIMESTAMP(6))
                AND NOT EXISTS(SELECT 1 FROM staff_credential_authority a
                    WHERE (a.officer_id=t.administrator_id OR a.witness_id=t.administrator_id)
                      AND a.revoked_at IS NULL AND a.superseded_at IS NULL AND a.consumed_at IS NULL
                      AND a.expires_at>UTC_TIMESTAMP(6))",[$target,$school,$actor])->fetchColumn();
            if (!$targetGrant) {
                throw new SchoolScopeDenied();
            }
        } elseif ($role === ROLE_TEACHER) {
            admin_assert_teacher_scope($db,$actor,$school,$target);
        } elseif ($role === ROLE_PARENT) {
            if ($reason === 'duty_ended' || !$parentChildren || $parentChildren !== admin_parent_scope_candidates($db,$target)
                || school_query($db,"SELECT 1 FROM parent_link_requests WHERE parentID=? AND status='pending' LIMIT 1",[$target])->fetchColumn()
                || school_query($db,'SELECT 1 FROM pending_student_references WHERE parent_id=?',[$target])->fetchColumn()) {
                throw new SchoolScopeDenied();
            }
            $selected = false;
            foreach ($parentChildren as $student) {
                $period = school_current_period($db,'student',$student);
                $childSchool = (int)($period['school_id'] ?? 0);
                if (!$childSchool || !school_parent_children($db,$target,$student,$childSchool)
                    || !school_query($db,'SELECT grant_id FROM active_verified_school_grant
                        WHERE administrator_id=? AND school_id=? LIMIT 1 FOR UPDATE',[$actor,$childSchool])->fetchColumn()) {
                    throw new SchoolScopeDenied();
                }
                $selected = $selected || $childSchool === $school;
            }
            if (!$selected) {
                throw new SchoolScopeDenied();
            }
        } else {
            $kind = match ($role) {
                ROLE_PRINCIPAL => 'principal',
                ROLE_STUDENT => 'student',
                default => throw new SchoolScopeDenied(),
            };
            if ($role === ROLE_STUDENT && $reason === 'duty_ended') {
                throw new SchoolScopeDenied();
            }
            $period = school_current_period($db,$kind,$target);
            if (!$period || (int)$period['school_id'] !== $school) {
                throw new SchoolScopeDenied();
            }
        }
        $changed = school_query($db, 'UPDATE usertable SET account_disabled=?,auth_epoch=auth_epoch+1
            WHERE userID=? AND categoryID=? AND account_disabled=?', [(int)$disable,$target,$role,(int)!$disable])->rowCount();
        if ($changed !== 1) {
            throw new SchoolStateConflict('The account status changed. Refresh the page and try again.');
        }
        if ($disable && $role === ROLE_PRINCIPAL) {
            school_query($db, 'UPDATE staff_activation_invitation SET superseded_at=UTC_TIMESTAMP(6)
                WHERE target_id=? AND consumed_at IS NULL AND superseded_at IS NULL', [$target]);
        }
        admin_account_event($db,$actor,$target,$disable ? 'disabled' : 'enabled',$reason);
    });
}

function admin_assert_teacher_scope(PDO $db, int $actor, int $school, int $target): void
{
    $today = date('Y-m-d');
    $schools = verified_teacher_schools($db,$target,$today);
    if (!in_array($school,$schools,true)) {
        throw new SchoolScopeDenied();
    }
    foreach ($schools as $staffSchool) {
        if (!school_query($db,'SELECT grant_id FROM active_verified_school_grant
            WHERE administrator_id=? AND school_id=? LIMIT 1 FOR UPDATE',[$actor,$staffSchool])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
    }
    // An outstanding future lesson at another school signals an incomplete staffing footprint.
    if (teacher_has_future_lesson_outside_schools($db,$target,$schools)) {
        throw new SchoolScopeDenied();
    }
}

/** Update names and the supported contact fields within one current verified school. */
function admin_edit_school_contact(PDO $db, int $actor, int $school, int $target, mixed $first, mixed $last, mixed $phone): bool
{
    foreach ([$first,$last] as $name) {
        if (!is_string($name) || !mb_check_encoding($name,'UTF-8') || trim($name)===''
            || mb_strlen(trim($name))>50 || preg_match('/[\p{C}<>]/u',$name)) {
            throw new InvalidArgumentException('Enter a valid first and last name, each no longer than 50 characters.');
        }
    }
    return school_transaction($db, [$actor,$target], static function () use ($db,$actor,$school,$target,$first,$last,$phone): bool {
        $grant = school_query($db, 'SELECT 1 FROM active_verified_school_grant g JOIN usertable u ON u.userID=g.administrator_id
            WHERE g.administrator_id=? AND g.school_id=? AND u.account_disabled=0 FOR UPDATE', [$actor,$school])->fetchColumn();
        $role = (int)school_query($db,'SELECT categoryID FROM usertable WHERE userID=?',[$target])->fetchColumn();
        if (!$grant) {
            throw new SchoolScopeDenied();
        }
        if ($role === ROLE_TEACHER) {
            admin_assert_teacher_scope($db,$actor,$school,$target);
        } else {
            $kind = match ($role) {
                ROLE_PRINCIPAL => 'principal',
                ROLE_STUDENT => 'student',
                default => throw new SchoolScopeDenied(),
            };
            $period = school_current_period($db,$kind,$target);
            if (!$period || (int)$period['school_id'] !== $school) {
                throw new SchoolScopeDenied();
            }
        }
        if ($role === ROLE_PRINCIPAL && (!is_string($phone)
            || (trim($phone)!=='' && !preg_match('/\A(?:410|443|667)-555-01[0-9]{2}\z/',trim($phone))))) {
            throw new InvalidArgumentException('Use a fictional number such as 410-555-0142, or leave it blank.');
        }
        if ($role !== ROLE_PRINCIPAL && $phone !== null) {
            throw new SchoolScopeDenied();
        }
        $changed = school_query($db, 'UPDATE usertable SET firstName=?,surName=?,phone=COALESCE(?,phone)
            WHERE userID=? AND categoryID=?', [trim($first),trim($last),$phone === null ? null : trim($phone),$target,$role])->rowCount() > 0;
        if ($changed) {
            admin_account_event($db,$actor,$target,'profile_changed','contact_details');
        }
        return $changed;
    });
}

/** P-10 may act on a Student only when both current periods independently identify the same school. */
function principal_change_school_student_status(PDO $db, int $principal, int $epoch, int $student, bool $disable, string $reason): void
{
    if ($principal === $student || !in_array($reason,$disable ? ['left_school','approved_hold'] : ['approved_restore'],true)) {
        throw new SchoolScopeDenied();
    }
    school_transaction($db,[$principal,$student],static function () use ($db,$principal,$epoch,$student,$disable,$reason): void {
        $live = school_query($db,'SELECT auth_epoch FROM usertable WHERE userID=? AND categoryID=? AND account_disabled=0',
            [$principal,ROLE_PRINCIPAL])->fetchColumn();
        $authority = school_current_period($db,'principal',$principal);
        $placement = school_current_period($db,'student',$student);
        if ($live === false || (int)$live !== $epoch || !$authority || !$placement
            || (int)$authority['school_id'] !== (int)$placement['school_id']) {
            throw new SchoolScopeDenied();
        }
        $changed = school_query($db,'UPDATE usertable SET account_disabled=?,auth_epoch=auth_epoch+1
            WHERE userID=? AND categoryID=? AND account_disabled=?',
            [(int)$disable,$student,ROLE_STUDENT,(int)!$disable])->rowCount();
        if ($changed !== 1) {
            throw new SchoolStateConflict('The account status changed. Refresh the page and try again.');
        }
        admin_account_event($db,$principal,$student,$disable ? 'disabled' : 'enabled',$reason);
    });
}

/** P-10 may manage a Teacher account only when verified staffing is exclusive to this school. */
function principal_change_school_teacher_status(PDO $db, int $principal, int $epoch, int $teacher, bool $disable, string $reason): void
{
    if ($principal === $teacher || !in_array($reason,$disable ? ['left_school','duty_ended','approved_hold'] : ['approved_restore'],true)) {
        throw new SchoolScopeDenied();
    }
    school_transaction($db,[$principal,$teacher],static function () use ($db,$principal,$epoch,$teacher,$disable,$reason): void {
        $placement = school_current_period($db,'principal',$principal);
        $schools = verified_teacher_schools($db,$teacher,date('Y-m-d'));
        if (!$placement || $schools !== [(int)$placement['school_id']]
            || !school_query($db,'SELECT 1 FROM usertable WHERE userID=? AND categoryID=? AND account_disabled=0 AND auth_epoch=?',
                [$principal,ROLE_PRINCIPAL,$epoch])->fetchColumn()
            || teacher_has_future_lesson_outside_schools($db,$teacher,$schools)) {
            throw new SchoolScopeDenied();
        }
        if (school_query($db,'UPDATE usertable SET account_disabled=?,auth_epoch=auth_epoch+1 WHERE userID=? AND categoryID=? AND account_disabled=?',
            [(int)$disable,$teacher,ROLE_TEACHER,(int)!$disable])->rowCount() !== 1) {
            throw new SchoolStateConflict('The account status changed. Refresh the page and try again.');
        }
        admin_account_event($db,$principal,$teacher,$disable ? 'disabled' : 'enabled',$reason);
    });
}



/** Reuse the directory's verified relationships for every account link. */
function admin_dashboard_attention(PDO $db, int $actor, int $school, string $name): array
{
    $items = [];
    $invitations = school_query($db, 'SELECT target_id, MAX(issued_at) AS issued FROM staff_activation_invitation
        WHERE school_id=? AND consumed_at IS NULL AND superseded_at IS NULL
        AND issued_at<=UTC_TIMESTAMP(6) AND expires_at>UTC_TIMESTAMP(6)
        GROUP BY target_id ORDER BY issued DESC, target_id LIMIT 3', [$school])->fetchAll(PDO::FETCH_ASSOC);
    foreach ($invitations as $invite) {
        $id = (int)$invite['target_id'];
        $row = admin_managed_accounts($db, $actor, $school, account:$id, disabled:false)[0] ?? null;
        if ($row !== null) {
            $items[$id] = ['school'=>$school, 'name'=>trim($row['firstName'].' '.$row['surName']),
                'role'=>$row['categoryID'], 'schoolName'=>$name, 'date'=>$invite['issued']];
        }
    }
    foreach (array_slice(admin_managed_accounts($db,$actor,$school,page:1,disabled:true),0,3) as $row) {
        $items[(int)$row['userID']] = ['school'=>$school, 'name'=>trim($row['firstName'].' '.$row['surName']),
            'role'=>$row['categoryID'], 'schoolName'=>$name, 'date'=>null];
    }
    return $items;
}
