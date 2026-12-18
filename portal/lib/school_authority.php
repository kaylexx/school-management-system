<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

final class SchoolScopeDenied extends RuntimeException {}
final class SchoolStateConflict extends RuntimeException {}

function school_query(PDO $db, string $sql, array $parameters): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($parameters);
    return $statement;
}

function school_transaction(PDO $db, array $accounts, callable $operation): mixed
{
    $accounts = array_values(array_unique($accounts));
    sort($accounts, SORT_NUMERIC);
    $db->beginTransaction();
    try {
        foreach ($accounts as $account) {
            if (!school_query($db, 'SELECT userID FROM usertable WHERE userID=? FOR UPDATE', [$account])->fetchColumn()) {
                throw new SchoolScopeDenied();
            }
        }
        $result = $operation();
        $db->commit();
        return $result;
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
    }
}

function school_current_period(PDO $db, string $kind, int $id, bool $requireVerified = true): ?array
{
    [$table, $column, $role, $case] = match ($kind) {
        'principal' => ['principal_school_review_assignment', 'principal_id', ROLE_PRINCIPAL, 'principal_review'],
        'student' => ['student_school_placement', 'student_id', ROLE_STUDENT, 'student_placement'],
    };
    $provenance = $kind === 'principal' ? " AND EXISTS(SELECT 1 FROM school_administration_grant g
        JOIN school_grant_provenance proof ON proof.grant_id=g.grant_id
        JOIN organization_school_scope scope ON scope.scope_id=proof.scope_id AND scope.current_school_id=p.school_id
        WHERE g.school_id=p.school_id AND p.confirmation_scope_ref=CONCAT('school-grant:',g.grant_id)
            AND scope.confirmed_at<=UTC_TIMESTAMP(6))" : '';
    return school_query($db, "SELECT p.period_id,p.school_id FROM $table p
        JOIN usertable u ON u.userID=p.$column AND u.categoryID=?
        WHERE p.current_subject_id=? AND p.effective_from<=UTC_TIMESTAMP(6)
          AND (p.expires_at IS NULL OR p.expires_at>UTC_TIMESTAMP(6))
          AND (u.categoryID=5 OR u.email_verified=1 OR ?=0)
          AND NOT EXISTS(SELECT 1 FROM school_authority_reconciliation r
            WHERE r.open_subject_id=u.userID AND r.authority_kind=?) $provenance",
        [$role, $id, (int)$requireVerified, $case])->fetch(PDO::FETCH_ASSOC) ?: null;
}

function school_certify(PDO $db, string $kind, int $actor, int $subject, int $school, string $reference): void
{
    school_transaction($db, [$actor, $subject], function () use ($db, $kind, $actor, $subject, $school, $reference): void {
        if ($actor === $subject) {
            throw new SchoolScopeDenied();
        }
        if ($kind === 'principal') {
            $grant = school_query($db, 'SELECT grant_id FROM active_verified_school_grant WHERE administrator_id=? AND school_id=? ORDER BY grant_id LIMIT 1 FOR UPDATE', [$actor,$school])->fetchColumn();
        if (!$grant) {
                throw new SchoolScopeDenied();
            }
            [$table, $column, $role, $case, $evidence, $scope] = [
                'principal_school_review_assignment', 'principal_id', ROLE_PRINCIPAL, 'principal_review',
                'organizational_assignment', 'school-grant:' . $grant,
            ];
        } else {
            $assignment = school_current_period($db, 'principal', $actor);
            if (!$assignment || (int) $assignment['school_id'] !== $school
                || !school_query($db, 'SELECT studentID FROM student WHERE studentID=? FOR UPDATE', [$subject])->fetchColumn()) {
                throw new SchoolScopeDenied();
            }
            [$table, $column, $role, $case, $evidence, $scope] = [
                'student_school_placement', 'student_id', ROLE_STUDENT, 'student_placement',
                'enrollment_record', 'principal-period:' . $assignment['period_id'],
            ];
        }
        if (!school_query($db, 'SELECT 1 FROM usertable WHERE userID=? AND categoryID=?', [$subject, $role])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        if (school_query($db, "SELECT 1 FROM $table WHERE $column=? LIMIT 1", [$subject])->fetchColumn()
            || school_query($db, 'SELECT 1 FROM school_authority_reconciliation WHERE open_subject_id=? AND authority_kind=?',
                [$subject, $case])->fetchColumn()) {
            // Existing periods and unresolved evidence need a separate transition, never a silent overwrite.
            throw new SchoolStateConflict();
        }
        school_query($db, "INSERT INTO $table ($column,school_id,effective_from,confirmed_at,confirmed_by,
          confirmation_scope_ref,evidence_kind,evidence_ref,confirmation_reason)
          VALUES (?,?,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6),?,?,?,?,'initial')",
            [$subject, $school, $actor, $scope, $evidence, $reference]);
    });
}

function school_review(PDO $db, int $actor, int $request, string $decision, string $evidence, string $reference): void
{
    $pair = school_query($db, 'SELECT parentID,studentID FROM parent_link_requests WHERE requestID=?', [$request])->fetch(PDO::FETCH_ASSOC);
    if (!$pair) {
        throw new SchoolScopeDenied();
    }
    school_transaction($db, [$actor, (int) $pair['parentID'], (int) $pair['studentID']],
        function () use ($db, $actor, $request, $decision, $evidence, $reference, $pair): void {
            $assignment = school_current_period($db, 'principal', $actor);
            $placement = school_current_period($db, 'student', (int) $pair['studentID']);
            if (!$assignment || !$placement || (int) $assignment['school_id'] !== (int) $placement['school_id']
                || !school_query($db, 'SELECT 1 FROM usertable WHERE userID=? AND categoryID=4 AND email_verified=1',
                    [$pair['parentID']])->fetchColumn()) {
                throw new SchoolScopeDenied();
            }
            $state = school_query($db, 'SELECT status FROM parent_link_requests WHERE requestID=? AND parentID=? AND studentID=? FOR UPDATE',
                [$request, $pair['parentID'], $pair['studentID']])->fetchColumn();
            if ($decision === 'revoked') {
                $change = school_query($db, "UPDATE parent_relationship_verification SET revoked_at=UTC_TIMESTAMP(6),
                  revoked_by=?,revocation_assignment_id=?,revocation_placement_id=?,revocation_ref=?
                  WHERE request_id=? AND decision='approved' AND revoked_at IS NULL",
                    [$actor, $assignment['period_id'], $placement['period_id'], $reference, $request]);
                if ($change->rowCount() !== 1) {
                    throw new SchoolStateConflict();
                }
                school_query($db, 'DELETE FROM studentparenttable WHERE parentid=? AND studentID=?', [$pair['parentID'], $pair['studentID']]);
                return;
            }
            if (!in_array($state, ['pending', 'approved'], true)
                || school_query($db, 'SELECT 1 FROM parent_relationship_verification WHERE request_id=?', [$request])->fetchColumn()) {
                throw new SchoolStateConflict();
            }
            school_query($db, 'INSERT INTO parent_relationship_verification
                (request_id,reviewer_id,review_assignment_id,placement_id,decision,evidence_kind,evidence_ref,decided_at)
                VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6))',
                [$request, $actor, $assignment['period_id'], $placement['period_id'], $decision, $evidence, $reference]);
            school_query($db, 'UPDATE parent_link_requests SET status=?,decided_by=?,decided_at=NOW() WHERE requestID=?',
                [$decision, $actor, $request]);
            if ($decision === 'approved') {
                school_query($db, 'INSERT INTO studentparenttable(studentID,parentid) VALUES (?,?)
                    ON DUPLICATE KEY UPDATE parentid=VALUES(parentid)', [$pair['studentID'], $pair['parentID']]);
            } else {
                school_query($db, 'DELETE FROM studentparenttable WHERE parentid=? AND studentID=?', [$pair['parentID'], $pair['studentID']]);
            }
        });
}

function school_parent_children(PDO $db, int $parent, ?int $student, ?int $school = null): array
{
    $filter = $student === null ? '' : ' AND child.userID=?';
    $parameters = $student === null ? [$parent] : [$parent, $student];
    if ($school !== null) {
        $filter .= ' AND p.school_id=?';
        $parameters[] = $school;
    }
    return school_query($db, "SELECT child.userID AS studentID, child.firstName, child.surName, s.schoolName
      FROM parent_link_requests r
      JOIN parent_relationship_verification v ON v.request_id=r.requestID AND v.decision='approved' AND v.revoked_at IS NULL
      JOIN studentparenttable l ON l.parentid=r.parentID AND l.studentID=r.studentID
      JOIN usertable guardian ON guardian.userID=r.parentID AND guardian.categoryID=4 AND guardian.email_verified=1
      JOIN usertable child ON child.userID=r.studentID AND child.categoryID=5
      JOIN student_school_placement p ON p.current_subject_id=child.userID AND p.effective_from<=UTC_TIMESTAMP(6)
        AND (p.expires_at IS NULL OR p.expires_at>UTC_TIMESTAMP(6))
      JOIN schooltable s ON s.schoolID=p.school_id
      WHERE r.parentID=? AND r.status='approved' AND NOT EXISTS(
        SELECT 1 FROM school_authority_reconciliation c WHERE c.open_subject_id=child.userID
        AND c.authority_kind='student_placement') $filter ORDER BY child.userID", $parameters)->fetchAll(PDO::FETCH_ASSOC);
}

function school_queue_legacy_pair(PDO $db, int $actor, int $parent, int $student): void
{
    school_transaction($db, [$actor, $parent, $student], function () use ($db, $actor, $parent, $student): void {
        $assignment = school_current_period($db, 'principal', $actor);
        $placement = school_current_period($db, 'student', $student);
        if (!$assignment || !$placement || (int) $assignment['school_id'] !== (int) $placement['school_id']
            || !school_query($db, 'SELECT 1 FROM studentparenttable l
                JOIN usertable u ON u.userID=l.parentid AND u.categoryID=4 AND u.email_verified=1
                WHERE l.parentid=? AND l.studentID=?', [$parent, $student])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        school_query($db, 'INSERT INTO parent_link_requests(parentID,studentID) VALUES (?,?)
            ON DUPLICATE KEY UPDATE parentID=VALUES(parentID)', [$parent, $student]);
    });
}

function school_start_transfer(PDO $db, int $actor, int $student, int $destination, string $reference): int
{
    return school_transaction($db, [$actor, $student], function () use ($db, $actor, $student, $destination, $reference): int {
        $assignment = school_current_period($db, 'principal', $actor);
        $placement = school_current_period($db, 'student', $student);
        if (!$assignment || !$placement || (int)$assignment['school_id'] !== (int)$placement['school_id']
            || (int)$placement['school_id'] === $destination
            || !school_query($db, 'SELECT 1 FROM schooltable WHERE schoolID=?', [$destination])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        if (school_query($db, 'SELECT 1 FROM student_placement_transfer WHERE source_placement_id=?
            AND completed_at IS NULL AND expires_at>UTC_TIMESTAMP(6)', [$placement['period_id']])->fetchColumn()) {
            throw new SchoolStateConflict();
        }
        school_query($db, 'INSERT INTO student_placement_transfer(student_id,source_placement_id,
            sending_assignment_id,destination_school_id,sending_reference,initiated_at,expires_at)
            VALUES (?,?,?,?,?,UTC_TIMESTAMP(6),DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 DAY))',
            [$student,$placement['period_id'],$assignment['period_id'],$destination,$reference]);
        return (int)$db->lastInsertId();
    });
}

function school_accept_transfer(PDO $db, int $actor, int $id, string $reference): void
{
    $original = school_query($db, 'SELECT t.student_id,p.principal_id
        FROM student_placement_transfer t JOIN principal_school_review_assignment p ON p.period_id=t.sending_assignment_id
        WHERE transfer_id=?', [$id])->fetch(PDO::FETCH_ASSOC);
    if (!$original || $actor === (int)$original['principal_id']) {
        throw new SchoolScopeDenied();
    }
    $student = (int)$original['student_id'];
    $sender = (int)$original['principal_id'];
    school_transaction($db, [$actor, $sender, $student], function () use ($db, $actor, $id, $reference, $student, $sender): void {
        $transfer = school_query($db, 'SELECT * FROM student_placement_transfer
            WHERE transfer_id=? AND student_id=? FOR UPDATE', [$id,$student])->fetch(PDO::FETCH_ASSOC);
        $receiver = school_current_period($db, 'principal', $actor);
        if (!$transfer || !$receiver || (int)$transfer['destination_school_id'] !== (int)$receiver['school_id']) {
            throw new SchoolScopeDenied();
        }
        if ($transfer['completed_at'] !== null) {
            throw new SchoolStateConflict();
        }
        $sendingAssignment = school_current_period($db, 'principal', $sender);
        $placement = school_current_period($db, 'student', $student);
        if (!$sendingAssignment || !$placement || (int)$transfer['sending_assignment_id'] !== (int)$sendingAssignment['period_id']
            || (int)$transfer['source_placement_id'] !== (int)$placement['period_id']
            || (int)$sendingAssignment['school_id'] !== (int)$placement['school_id']) {
            throw new SchoolScopeDenied();
        }
        $time = $db->query('SELECT UTC_TIMESTAMP(6)')->fetchColumn();
        if ($time >= $transfer['expires_at']) {
            throw new SchoolStateConflict();
        }
        $scope = 'principal-period:' . $receiver['period_id'];
        $closureRef = 'transfer:' . $id;
        school_query($db, "UPDATE student_school_placement SET effective_to=?,closed_by=?,
            closure_scope_ref=?,closure_ref=?,closure_reason='transferred' WHERE period_id=?",
            [$time,$actor,$scope,$closureRef,$placement['period_id']]);
        school_query($db, "INSERT INTO student_school_placement(student_id,school_id,effective_from,confirmed_at,
            confirmed_by,confirmation_scope_ref,evidence_kind,evidence_ref,confirmation_reason)
            VALUES (?,?,?,?,?,?,'enrollment_record',?,'transfer')",
            [$student,$receiver['school_id'],$time,$time,$actor,$scope,$reference]);
        $destinationPeriod = (int)$db->lastInsertId();
        school_query($db, 'UPDATE student_placement_transfer SET receiving_assignment_id=?,
            destination_placement_id=?,receiving_reference=?,completed_at=? WHERE transfer_id=?',
            [$receiver['period_id'],$destinationPeriod,$reference,$time,$id]);
    });
}

function school_manage_grant(PDO $db, int $actor, int $target, int $school, string $reference, bool $revoke): void
{
    if ($actor === $target) {
        throw new SchoolScopeDenied();
    }
    school_transaction($db, [$actor, $target], function () use ($db, $actor, $target, $school, $reference, $revoke): void {
        $delegation = school_query($db, 'SELECT d.delegation_id,d.expires_at,s.scope_id FROM organization_grant_issuer d
            JOIN organization_school_scope s ON s.organization_id=d.organization_id
            JOIN usertable u ON u.userID=d.administrator_id AND u.categoryID=1 AND u.email_verified=1
            WHERE d.administrator_id=? AND s.current_school_id=? AND s.confirmed_at<=UTC_TIMESTAMP(6)
            AND d.revoked_at IS NULL AND d.confirmed_at<=UTC_TIMESTAMP(6) AND d.expires_at>UTC_TIMESTAMP(6)
            ORDER BY d.expires_at, d.delegation_id LIMIT 1 FOR UPDATE', [$actor,$school])->fetch(PDO::FETCH_ASSOC);
        if (!$delegation) {
            throw new SchoolScopeDenied();
        }
        if ($revoke) {
            $grant = school_query($db, 'SELECT g.grant_id FROM school_administration_grant g
                JOIN school_grant_provenance p ON p.grant_id=g.grant_id
                JOIN active_verified_school_grant active_grant ON active_grant.grant_id=g.grant_id
                WHERE g.administrator_id=? AND g.school_id=? AND p.scope_id=? AND g.revoked_at IS NULL
                AND (g.expires_at IS NULL OR g.expires_at>UTC_TIMESTAMP(6))
                ORDER BY g.grant_id LIMIT 1 FOR UPDATE', [$target,$school,$delegation['scope_id']])->fetchColumn();
            if (!$grant) {
                throw new SchoolScopeDenied();
            }
            school_query($db, 'UPDATE school_administration_grant SET revoked_at=UTC_TIMESTAMP(6) WHERE grant_id=?', [$grant]);
            school_query($db, 'UPDATE school_grant_provenance SET revoked_by=?,revocation_delegation_id=?,revocation_ref=?
                WHERE grant_id=?', [$actor,$delegation['delegation_id'],$reference,$grant]);
            return;
        }
        if (!school_query($db, 'SELECT 1 FROM usertable WHERE userID=? AND categoryID=1 AND email_verified=1', [$target])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        if (school_query($db, 'SELECT 1 FROM active_verified_school_grant WHERE administrator_id=? AND school_id=?',
            [$target,$school])->fetchColumn()) {
            throw new SchoolStateConflict();
        }
        school_query($db, 'INSERT INTO school_administration_grant(administrator_id,school_id,evidence_ref,granted_at,expires_at)
            VALUES (?,?,?,UTC_TIMESTAMP(6),LEAST(?,DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 30 DAY)))',
            [$target,$school,$reference,$delegation['expires_at']]);
        school_query($db, 'INSERT INTO school_grant_provenance(grant_id,scope_id,delegation_id) VALUES (?,?,?)',
            [(int)$db->lastInsertId(),$delegation['scope_id'],$delegation['delegation_id']]);
    });
}
