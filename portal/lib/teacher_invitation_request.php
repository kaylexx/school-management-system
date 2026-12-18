<?php

declare(strict_types=1);

require_once __DIR__ . '/school_authority.php';
require_once __DIR__ . '/notify.php';

function teacher_invitation_request(PDO $db, int $principal, string $first, string $last, string $email, int $epoch, ?int $subject = null, ?string $employeeReference = null): int
{
    $first = trim($first);
    $last = trim($last);
    $email = strtolower(trim($email));
    foreach ([$first,$last] as $name) {
        if ($name === '' || !mb_check_encoding($name,'UTF-8') || mb_strlen($name)>50 || preg_match('/[\p{C}<>]/u',$name)) {
            throw new InvalidArgumentException('Enter valid first and last names.');
        }
    }
    if (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL) || !str_ends_with($email,'@example.test')) {
        throw new InvalidArgumentException('Enter a fictional email address.');
    }
    $employeeReference = $employeeReference === null ? null : trim($employeeReference);
    if ($employeeReference !== null && !preg_match('/\A[A-Za-z0-9._-]{1,40}\z/',$employeeReference)) {
        throw new InvalidArgumentException('Use the employee reference from the district record.');
    }
    return school_transaction($db,[$principal],static function () use ($db,$principal,$first,$last,$email,$epoch,$subject,$employeeReference): int {
        $period = school_current_period($db,'principal',$principal);
        if (!notify_is_simulated() || !$period || !school_query($db,'SELECT 1 FROM usertable
            WHERE userID=? AND categoryID=? AND account_disabled=0 AND auth_epoch=?',[$principal,ROLE_PRINCIPAL,$epoch])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        $school = (int)$period['school_id'];
        if ($subject !== null && !school_query($db,'SELECT subject_id FROM academic_subject_catalogue
            WHERE subject_id=? AND school_id=? AND archived_at IS NULL FOR UPDATE',[$subject,$school])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        try {
            school_query($db,'INSERT INTO teacher_invitation_request
                (school_id,principal_id,first_name,last_name,email,requested_subject_id,employee_reference,requested_at)
                VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6))',[$school,$principal,$first,$last,$email,$subject,$employeeReference]);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null)===1062) {
                throw new SchoolStateConflict('An invitation request for this address is already pending.');
            }
            throw $error;
        }
        return (int)$db->lastInsertId();
    });
}

function teacher_invitation_pending(PDO $db, int $actor, int $school): array
{
    return school_query($db,"SELECT r.request_id,r.first_name,r.last_name,r.email,r.requested_subject_id,r.employee_reference,r.requested_at
        FROM teacher_invitation_request r WHERE r.school_id=? AND r.state='pending'
        AND EXISTS(SELECT 1 FROM active_verified_school_grant g WHERE g.school_id=r.school_id AND g.administrator_id=?)
        ORDER BY r.requested_at,r.request_id LIMIT 100",[$school,$actor])->fetchAll(PDO::FETCH_ASSOC);
}

function teacher_invitation_decline(PDO $db, int $actor, int $school, int $request): void
{
    school_transaction($db,[$actor],static function () use ($db,$actor,$school,$request): void {
        if (!school_query($db,'SELECT g.grant_id FROM active_verified_school_grant g
            JOIN usertable u ON u.userID=g.administrator_id AND u.account_disabled=0
            WHERE g.administrator_id=? AND g.school_id=? LIMIT 1 FOR UPDATE',[$actor,$school])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        $changed = school_query($db,"UPDATE teacher_invitation_request SET state='declined',decided_by=?,decided_at=UTC_TIMESTAMP(6)
            WHERE request_id=? AND school_id=? AND state='pending'",[$actor,$request,$school])->rowCount();
        if ($changed !== 1) {
            throw new SchoolStateConflict('The request is unavailable for review.');
        }
    });
}
