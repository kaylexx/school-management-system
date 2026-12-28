<?php
declare(strict_types=1);

require_once __DIR__.'/academic_setup.php';

/** Institutional enrollment, appointment and evidence procedures require separate production approval. */
function admin_school_governance_enabled(): bool
{
    return app_env()==='local' && config('db.name')==='baltimoreschool_dev'
        && config('notify.driver')==='log' && config('notify.live_enabled')===false;
}

function admin_school_governance(PDO $db, int $actor, int $anchor, string $action, array $input): int
{
    if (!admin_school_governance_enabled()) {
        throw new SchoolScopeDenied();
    }
    $reference = academic_approval_reference($input);
    $principal = $action==='principal-appoint' ? academic_id($input,'principal') : null;
    $previous = $action==='principal-appoint' ? auth_positive_id($input['previous'] ?? null) : null;
    if ($action === 'principal-appoint' && ($input['previous'] ?? null) !== '0' && $previous === null) {
        throw new InvalidArgumentException('Reopen the school and review the current Principal.');
    }
    $locks = array_filter([$actor,$principal,$previous],static fn(?int $id): bool => $id !== null);
    return school_transaction($db,$locks,static function () use ($db,$actor,$anchor,$action,$input,$reference,$principal,$previous): int {
        $scope = academic_scope($db,$actor,$anchor);
        if (!$scope) {
            throw new SchoolScopeDenied();
        }
        $org = (int)$scope['organization_id'];
        school_query($db,'SELECT organization_id FROM authority_organization WHERE organization_id=? FOR UPDATE',[$org]);
        if (!academic_district_granted($db,$actor,$org,true)) {
            throw new SchoolScopeDenied();
        }
        $grant = school_query($db,'SELECT grant_id FROM active_verified_school_grant WHERE administrator_id=?
            AND school_id=? AND organization_id=? ORDER BY grant_id LIMIT 1',[$actor,$anchor,$org])->fetchColumn();
        if (!$grant || ($input['confirm'] ?? null) !== '1') {
            throw new SchoolScopeDenied();
        }
        if ($action === 'school-create' || $action === 'school-identity') {
            return admin_write_school_identity($db,$actor,$anchor,$org,$scope,$action,$input,$reference);
        }
        if ($action !== 'principal-appoint') {
            throw new SchoolScopeDenied();
        }
        return admin_write_principal_assignment($db,$actor,$anchor,$org,(int)$grant,$principal,$previous,$reference);
    });
}

/** Inside the district transaction, with district authority and evidence already verified. */
function admin_write_school_identity(PDO $db, int $actor, int $anchor, int $org, array $scope,
    string $action, array $input, string $reference): int
{
    $name = academic_value($input,'name',255);
    $address = academic_value($input,'address',255);
    if (school_query($db,'SELECT 1 FROM schooltable WHERE schoolName=? AND schoolID<>?',
        [$name,$action==='school-create' ? 0 : $anchor])->fetchColumn()) {
        throw new SchoolStateConflict('A school with this name already exists.');
    }
    if ($action === 'school-create') {
        school_query($db,"INSERT INTO schooltable(schoolName,location,principal,phone,fax,website) VALUES (?,?,0,0,0,'')",[$name,$address]);
        $school = (int)$db->lastInsertId();
        school_query($db,'INSERT INTO organization_school_scope(organization_id,school_id,evidence_ref,confirmed_at)
            VALUES (?,?,?,UTC_TIMESTAMP(6))',[$org,$school,$reference]);
    } else {
        $school = $anchor;
        school_query($db,'UPDATE schooltable SET schoolName=?,location=? WHERE schoolID=?',[$name,$address,$school]);
    }
    // Creating a verified scope does not grant authority over it.
    academic_audit($db,$org,$school,$actor,$action,$school,
        ['evidence_ref'=>$reference,'previous_name'=>$action==='school-identity' ? $scope['schoolName'] : null,
         'previous_address'=>$action==='school-identity' ? $scope['location'] : null,'name'=>$name,'address'=>$address]);
    return $school;
}

/** Called after locking the district, the administrator and both principals. */
function admin_write_principal_assignment(PDO $db, int $actor, int $anchor, int $org, int $grant,
    int $principal, ?int $previous, string $reference): int
{
    if ($principal === $previous || $principal === $actor) {
        throw new InvalidArgumentException('Choose a different verified Principal.');
    }
    $periods = school_query($db,'SELECT period_id,principal_id FROM principal_school_review_assignment
        WHERE school_id=? AND effective_to IS NULL FOR UPDATE',[$anchor])->fetchAll(PDO::FETCH_ASSOC);
    if (count($periods)>1 || (isset($periods[0]) ? (int)$periods[0]['principal_id'] : null)!==$previous) {
        throw new SchoolStateConflict('The current appointment changed or requires reconciliation.');
    }
    if (!school_query($db,'SELECT 1 FROM usertable WHERE userID=? AND categoryID=? AND email_verified=1 AND account_disabled=0',
        [$principal,ROLE_PRINCIPAL])->fetchColumn()
        || school_query($db,'SELECT 1 FROM principal_school_review_assignment WHERE current_subject_id=?',[$principal])->fetchColumn()
        || school_query($db,"SELECT 1 FROM school_authority_reconciliation
            WHERE open_subject_id IN (?,?) AND authority_kind='principal_review'",[$principal,$previous ?? 0])->fetchColumn()) {
        throw new SchoolScopeDenied();
    }
    $grantRef = 'school-grant:'.$grant;
    if ($previous !== null) {
        school_query($db,"UPDATE principal_school_review_assignment SET effective_to=UTC_TIMESTAMP(6),closed_by=?,
            closure_scope_ref=?,closure_ref=?,closure_reason='superseded' WHERE period_id=?",
            [$actor,$grantRef,$reference,$periods[0]['period_id']]);
        school_query($db,'UPDATE usertable SET auth_epoch=auth_epoch+1 WHERE userID=?',[$previous]);
    }
    school_query($db,"INSERT INTO principal_school_review_assignment
        (principal_id,school_id,effective_from,confirmed_at,confirmed_by,confirmation_scope_ref,evidence_kind,evidence_ref,confirmation_reason)
        VALUES (?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6),?,?,'organizational_assignment',?,?)",
        [$principal,$anchor,$actor,$grantRef,$reference,$previous===null ? 'initial' : 'reassignment']);
    $id = (int)$db->lastInsertId();
    school_query($db,'UPDATE usertable SET auth_epoch=auth_epoch+1 WHERE userID=?',[$principal]);
    academic_audit($db,$org,$anchor,$actor,'principal-appoint',$id,
        ['previous_principal'=>$previous,'principal'=>$principal,'evidence_ref'=>$reference]);
    return $anchor;
}
