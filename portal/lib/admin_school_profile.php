<?php
declare(strict_types=1);

require_once __DIR__.'/admin_school_governance.php';

/** Only show verified, available candidates with a district record visible to this administrator. */
function school_principal_options(PDO $db, int $actor, int $org): array
{
    $rows = school_query($db, "SELECT DISTINCT u.userID,u.firstName,u.surName
        FROM usertable u JOIN staff_activation_invitation i ON i.target_id=u.userID
        JOIN active_verified_school_grant g ON g.school_id=i.school_id
        WHERE g.administrator_id=? AND g.organization_id=? AND u.categoryID=?
          AND u.email_verified=1 AND u.account_disabled=0 AND i.consumed_at IS NOT NULL
          AND NOT EXISTS (SELECT 1 FROM principal_school_review_assignment a WHERE a.current_subject_id=u.userID)
          AND NOT EXISTS (SELECT 1 FROM school_authority_reconciliation r
              WHERE r.open_subject_id=u.userID AND r.authority_kind='principal_review')
        ORDER BY u.surName,u.firstName,u.userID",[$actor,$org,ROLE_PRINCIPAL])->fetchAll(PDO::FETCH_ASSOC);
    $choices = [];
    foreach ($rows as $row) {
        $choices[(int)$row['userID']] = trim($row['firstName'].' '.$row['surName']);
    }
    return $choices;
}

function school_appointments(PDO $db, int $school): array
{
    return school_query($db,'SELECT p.principal_id,u.firstName,u.surName,u.account_disabled,u.email_verified
        FROM principal_school_review_assignment p JOIN usertable u ON u.userID=p.principal_id
        WHERE p.school_id=? AND p.effective_to IS NULL ORDER BY p.period_id',[$school])->fetchAll(PDO::FETCH_ASSOC);
}

function school_office_record(PDO $db, int $school): array
{
    $office = school_query($db,'SELECT * FROM academic_school_office WHERE school_id=?',[$school])->fetch(PDO::FETCH_ASSOC);
    if ($office) {
        return $office;
    }
    return school_query($db,'SELECT phone,email,office_hours,confirmed_on FROM academic_school_contact
        WHERE school_id=? ORDER BY contact_id DESC LIMIT 1',[$school])->fetch(PDO::FETCH_ASSOC) ?: [];
}

/** The caller owns the locked, verified school and transaction. Only confirmed details reach public readers. */
function school_office_save(PDO $db, int $actor, int $org, int $id, array $input, ?int $nominee): void
{
    $fax = academic_value($input,'fax',30,false);
    $date = academic_value($input,'confirmed_on',10,false);
    [$phone,$email,$hours] = academic_office_fields($input);
    if ($fax !== null && (!preg_match('/\A\+?[0-9(). -]+\z/',$fax)
        || !preg_match('/\A\d{7,15}\z/',preg_replace('/\D/','',$fax)))) {
        throw new InvalidArgumentException('Check the fax number. Include 7 to 15 digits.');
    }
    if ($date !== null) {
        [$contact,$details] = academic_contact_write($db,$id,$actor,$input);
        academic_audit($db,$org,$id,$actor,'contact-confirm',$contact,$details);
    }
    school_query($db,'INSERT INTO academic_school_office
        (school_id,fax,phone,email,office_hours,confirmed_on,proposed_principal,changed_by,changed_at)
        VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6)) ON DUPLICATE KEY UPDATE fax=VALUES(fax),phone=VALUES(phone),
        email=VALUES(email),office_hours=VALUES(office_hours),confirmed_on=VALUES(confirmed_on),
        proposed_principal=VALUES(proposed_principal),changed_by=VALUES(changed_by),changed_at=VALUES(changed_at)',
        [$id,$fax,$phone,$email,$hours,$date,$nominee,$actor]);
    academic_audit($db,$org,$id,$actor,'school-office-save',$id,['confirmed'=>$date!==null,'nominee'=>$nominee]);
}

/** Names, contacts and a changed appointment share the same district lock and rollback boundary. */
function admin_school_profile(PDO $db, int $actor, int $anchor, bool $create, array $input): int
{
    $principal = auth_positive_id($input['principal'] ?? null);
    $previous = auth_positive_id($input['previous'] ?? null);
    if (!in_array($input['principal'] ?? '',['','0'],true) && !$principal) {
        throw new InvalidArgumentException('Choose an active principal.');
    }
    if (($input['previous'] ?? '0') !== '0' && !$previous) {
        throw new InvalidArgumentException('Reopen this school and check the principal.');
    }
    return school_transaction($db,array_filter([$actor,$principal,$previous]),static function () use (
        $db,$actor,$anchor,$create,$input,$principal,$previous
    ): int {
        $scope = academic_scope($db,$actor,$anchor);
        if (!$scope) {
            throw new SchoolScopeDenied();
        }
        $org = (int)$scope['organization_id'];
        school_query($db,'SELECT organization_id FROM authority_organization WHERE organization_id=? FOR UPDATE',[$org]);
        $verified = academic_scope($db,$actor,$anchor,true);
        if (!$verified || (int)$verified['organization_id'] !== $org) {
            throw new SchoolScopeDenied();
        }
        $id = $anchor;
        $governance = admin_school_governance_enabled() && academic_district_granted($db,$actor,$org,true);
        $name = academic_value($input,'name',255);
        $address = academic_value($input,'address',255);
        $identityChanged = $create || $name !== $verified['schoolName'] || $address !== $verified['location'];
        $appointmentChanged = $principal !== $previous;
        if ($create && $previous !== null) {
            throw new SchoolScopeDenied();
        }
        if ($identityChanged || $appointmentChanged) {
            if (!$governance || ($input['confirm'] ?? null) !== '1') {
                throw new SchoolScopeDenied();
            }
            $reference = academic_approval_reference($input);
            if ($principal !== null && $appointmentChanged && !isset(school_principal_options($db,$actor,$org)[$principal])) {
                throw new SchoolScopeDenied();
            }
            if ($identityChanged) {
                $id = admin_write_school_identity($db,$actor,$anchor,$org,$verified,$create?'school-create':'school-identity',$input,$reference);
            }
            if ($appointmentChanged && !$create) {
                $grant = school_query($db,'SELECT grant_id FROM active_verified_school_grant
                    WHERE school_id=? AND administrator_id=? AND organization_id=? ORDER BY grant_id LIMIT 1',
                    [$id,$actor,$org])->fetchColumn();
                if (!$grant || !$principal) {
                    throw new SchoolScopeDenied();
                }
                admin_write_principal_assignment($db,$actor,$id,$org,(int)$grant,$principal,$previous,$reference);
            }
        }
        $site = ['schoolID'=>$id,'website'=>$create?'':$verified['website']];
        [$entity,$detail] = academic_school_details_write($db,$site,['website'=>$input['website'] ?? '']);
        academic_audit($db,$org,$id,$actor,'school-details-save',$entity,$detail);
        school_office_save($db,$actor,$org,$id,$input,$create ? $principal : null);
        return $id;
    });
}
