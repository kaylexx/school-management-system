<?php
declare(strict_types=1);

require_once __DIR__.'/academic_setup.php';
require_once __DIR__.'/account_flow.php';

/** Attach one independently checked intake record to a scoped student for Principal review. */
function admin_reconcile_student_reference(PDO $db, int $actor, int $school, int $parent, int $student,
    string $reference, string $evidence): void
{
    if ($parent === $student || account_student_reference($reference) !== $reference) {
        throw new InvalidArgumentException('Enter the original school-issued Student ID.');
    }
    $evidence = academic_approval_reference(['approval'=>$evidence]);
    school_transaction($db,[$actor,$parent,$student],static function () use ($db,$actor,$school,$parent,$student,$reference,$evidence): void {
        $scope = academic_scope($db,$actor,$school,true);
        $placement = school_current_period($db,'student',$student);
        if (!$scope || !$placement || (int)$placement['school_id'] !== $school
            || !school_query($db,'SELECT 1 FROM usertable WHERE userID=? AND categoryID=? AND email_verified=1 AND account_disabled=0',
                [$parent,ROLE_PARENT])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        $request = school_query($db,'SELECT relationship FROM pending_student_references
            WHERE parent_id=? AND BINARY student_reference=? FOR UPDATE',[$parent,$reference])->fetchColumn();
        if ($request === false || !in_array($request,ACCOUNT_PARENT_RELATIONSHIPS,true)) {
            throw new SchoolScopeDenied();
        }
        $existing = school_query($db,'SELECT requestID,status FROM parent_link_requests
            WHERE parentID=? AND studentID=? FOR UPDATE',[$parent,$student])->fetch(PDO::FETCH_ASSOC);
        if ($existing && $existing['status'] !== 'pending') {
            throw new SchoolStateConflict('This relationship already has a recorded decision.');
        }
        if (!$existing) {
            school_query($db,'INSERT INTO parent_link_requests(parentID,studentID,relationship) VALUES (?,?,?)',
                [$parent,$student,$request]);
        }
        $id = $existing ? (int)$existing['requestID'] : (int)$db->lastInsertId();
        school_query($db,'DELETE FROM pending_student_references WHERE parent_id=?',[$parent]);
        academic_audit($db,(int)$scope['organization_id'],$school,$actor,'family-reference-reconcile',$id,
            ['placement_id'=>(int)$placement['period_id'],'evidence_ref'=>$evidence]);
    });
}
