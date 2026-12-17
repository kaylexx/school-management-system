<?php

declare(strict_types=1);

require_once __DIR__ . '/school_authority.php';

function academic_subject_schools(PDO $db, int $actor): array
{
    return school_query($db, 'SELECT DISTINCT s.schoolID, s.schoolName FROM schooltable s
        JOIN active_verified_school_grant g ON g.school_id=s.schoolID
        WHERE g.administrator_id=? ORDER BY s.schoolName, s.schoolID', [$actor])->fetchAll(PDO::FETCH_ASSOC);
}

function academic_subjects(PDO $db, int $actor, int $school): array
{
    return school_query($db, 'SELECT c.*, COALESCE(grade.grade_name, legacy.gradeName) AS gradeName FROM academic_subject_catalogue c
        LEFT JOIN academic_grade grade ON grade.grade_id=c.catalogue_grade_id
        LEFT JOIN gradetable legacy ON legacy.gradeID=c.grade_id
        WHERE c.school_id=? AND EXISTS (SELECT 1 FROM active_verified_school_grant g
            WHERE g.school_id=c.school_id AND g.administrator_id=?)
        ORDER BY c.archived_at IS NOT NULL, c.subject_name, c.subject_id', [$school, $actor])->fetchAll(PDO::FETCH_ASSOC);
}

function academic_subject_change(PDO $db, int $actor, int $school, string $action, ?int $id, array $input): void
{
    if (!in_array($action, ['create', 'update', 'archive'], true) || ($action === 'create') !== ($id === null)) {
        throw new InvalidArgumentException('Choose a valid subject action.');
    }
    school_transaction($db, [$actor], static function () use ($db, $actor, $school, $action, $id, $input): void {
        $org = school_query($db, 'SELECT organization_id FROM active_verified_school_grant
            WHERE administrator_id=? AND school_id=? ORDER BY grant_id LIMIT 1 FOR UPDATE', [$actor, $school])->fetchColumn();
        if ($org === false) {
            throw new SchoolScopeDenied();
        }
        $before = $id === null ? null : school_query($db, 'SELECT * FROM academic_subject_catalogue
            WHERE subject_id=? AND school_id=? FOR UPDATE', [$id, $school])->fetch(PDO::FETCH_ASSOC);
        if ($id !== null && (!$before || $before['archived_at'] !== null)) {
            throw new SchoolStateConflict('This subject is unavailable or already archived.');
        }
        if ($action === 'archive') {
            school_query($db, 'UPDATE academic_subject_catalogue SET archived_at=UTC_TIMESTAMP(6) WHERE subject_id=? AND school_id=?', [$id, $school]);
        } else {
            $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
            $code = is_string($input['code'] ?? null) ? strtoupper(trim($input['code'])) : '';
            $grade = auth_positive_id($input['grade'] ?? null);
            $credit = is_string($input['credits'] ?? null) ? $input['credits'] : '';
            if ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name, 'UTF-8') > 100) {
                throw new InvalidArgumentException('Enter a subject name of up to 100 characters.');
            }
            if (!preg_match('/\A[A-Z0-9][A-Z0-9-]{0,9}\z/', $code)) {
                throw new InvalidArgumentException('Enter a code of up to 10 letters, numbers or hyphens.');
            }
            if ($grade === null || !school_query($db, 'SELECT 1 FROM academic_grade WHERE grade_id=? AND organization_id=?', [$grade,$org])->fetchColumn()) {
                throw new InvalidArgumentException('Choose a grade.');
            }
            if (!preg_match('/\A(?:10|[0-9])(?:\.[0-9]{1,2})?\z/', $credit) || (float)$credit > 10) {
                throw new InvalidArgumentException('Enter credits from 0 to 10.');
            }
            try {
                if ($action === 'create') {
                    school_query($db, 'INSERT INTO academic_subject_catalogue (school_id, catalogue_grade_id, subject_name, subject_code, credits)
                        VALUES (?,?,?,?,?)', [$school, $grade, $name, $code, $credit]);
                    $id = (int)$db->lastInsertId();
                } else {
                    school_query($db, 'UPDATE academic_subject_catalogue SET grade_id=NULL,catalogue_grade_id=?,subject_name=?,subject_code=?,credits=?
                        WHERE subject_id=? AND school_id=?', [$grade, $name, $code, $credit, $id, $school]);
                }
            } catch (PDOException $error) {
                if (($error->errorInfo[1] ?? null) === 1062) {
                    throw new SchoolStateConflict('That code is already in use at this school.');
                }
                throw $error;
            }
        }
        $after = school_query($db, 'SELECT * FROM academic_subject_catalogue WHERE subject_id=? AND school_id=?', [$id, $school])->fetch(PDO::FETCH_ASSOC);
        school_query($db, 'INSERT INTO academic_subject_audit
            (subject_id,actor_id,school_id,action,previous_value,new_value,occurred_at)
            VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6))',
            [$id, $actor, $school, $action, $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR), json_encode($after, JSON_THROW_ON_ERROR)]);
    });
}