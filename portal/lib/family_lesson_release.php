<?php
declare(strict_types=1);

require_once __DIR__.'/family_attendance.php';
require_once __DIR__.'/attendance_session.php';

/** Publish or withdraw one reviewed lesson. Attendance is bound to its exact finalized revision. */
function family_lesson_publication(PDO $db, int $actor, int $epoch, int $session, string $kind, bool $withdraw = false): void
{
    if (!in_array($kind,['timetable','attendance'],true)) {
        throw new InvalidArgumentException('Choose an academic release type.');
    }
    school_transaction($db,[$actor],static function () use ($db,$actor,$epoch,$session,$kind,$withdraw): void {
        $school = school_current_period($db,'principal',$actor);
        if (!$school || !school_query($db,'SELECT 1 FROM usertable WHERE userID=? AND categoryID=? AND
            auth_epoch=? AND account_disabled=0 AND email_verified=1',[$actor,ROLE_PRINCIPAL,$epoch])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        $scope = school_query($db,'SELECT s.school_id FROM verified_class_session v
            JOIN organization_school_scope s ON s.scope_id=v.scope_id AND s.current_school_id=s.school_id
            WHERE v.session_id=? AND v.reviewed_at<=UTC_TIMESTAMP(6) FOR UPDATE',[$session])->fetchColumn();
        if ((int)$scope !== (int)$school['school_id']) {
            throw new SchoolScopeDenied();
        }
        if ($withdraw) {
            school_query($db,'UPDATE family_lesson_release SET withdrawn_at=UTC_TIMESTAMP(6),withdrawn_by=?
                WHERE session_id=? AND current_kind=?',[$actor,$session,$kind]);
            return;
        }
        $lesson = verified_attendance_session($db,$session,$actor,ROLE_PRINCIPAL);
        if ($lesson['roster'] === [] || academic_day_status($db,(int)$scope,$lesson['school_day']) !== 'open') {
            throw new SchoolStateConflict('Release requires a verified roster and an open school day.');
        }
        $revision = null;
        if ($kind === 'attendance') {
            if ($lesson['state'] !== 'finalized' || !$lesson['elapsed']) {
                throw new SchoolStateConflict('Only elapsed, finalized attendance can be released.');
            }
            $revision = (int)school_query($db,'SELECT revision_id FROM attendance_session_revision WHERE session_id=?
                AND revision_no=?',[$session,$lesson['revision']])->fetchColumn();
        }
        $active = school_query($db,'SELECT release_id,revision_id FROM family_lesson_release
            WHERE session_id=? AND current_kind=? FOR UPDATE',[$session,$kind])->fetch(PDO::FETCH_ASSOC);
        if ($active && ($active['revision_id'] === null ? null : (int)$active['revision_id']) === $revision) {
            return;
        }
        if ($active) {
            school_query($db,'UPDATE family_lesson_release SET withdrawn_at=UTC_TIMESTAMP(6),withdrawn_by=?
                WHERE release_id=?',[$actor,$active['release_id']]);
        }
        school_query($db,'INSERT INTO family_lesson_release(session_id,release_kind,revision_id,published_by,published_at)
            VALUES (?,?,?,?,UTC_TIMESTAMP(6))',[$session,$kind,$revision,$actor]);
    });
}

function family_lesson_releases(PDO $db, int $actor, int $role, int $student, int $epoch, string $kind, ?string $from = null, ?string $to = null, int $limit = 50): array
{
    if (!in_array($kind,['timetable','attendance'],true)) {
        throw new InvalidArgumentException('Choose an academic release type.');
    }
    $limit = max(1,min(2000,$limit));
    return school_transaction($db,[$actor,$student],static function () use ($db,$actor,$role,$student,$epoch,$kind,$from,$to,$limit): array {
        $scope = family_record_scope($db,$actor,$role,$student,$epoch);
        $rows = school_query($db,"SELECT v.school_day AS date,v.lesson_label AS lesson,v.period_label AS period,v.subject_ref,
            v.starts_at,v.ends_at,v.timezone,m.mark AS status,TRIM(CONCAT(t.firstName,' ',t.surName)) AS teacher,rm.room_name AS room
            FROM family_lesson_release f JOIN verified_class_session v ON v.session_id=f.session_id
            JOIN usertable t ON t.userID=v.teacher_id
            JOIN organization_school_scope s ON s.scope_id=v.scope_id AND s.current_school_id=s.school_id
            JOIN verified_class_roster r ON r.session_id=v.session_id AND r.student_id=? AND r.placement_period_id=?
            LEFT JOIN attendance_session_mark m ON m.revision_id=f.revision_id AND m.session_id=v.session_id AND m.student_id=r.student_id
            LEFT JOIN timetable_slot ts ON v.timetable_ref=CONCAT('timetable-slot:',ts.slot_id) AND ts.school_id=s.school_id
            LEFT JOIN school_room rm ON rm.school_id=ts.school_id AND rm.room_id=ts.room_id AND rm.archived_at IS NULL
            WHERE f.current_kind=? AND f.published_at<=UTC_TIMESTAMP(6) AND s.school_id=? AND v.revoked_at IS NULL
            AND (f.revision_id IS NULL OR (m.mark IS NOT NULL AND f.revision_id=
                (SELECT h.revision_id FROM attendance_session_revision h WHERE h.session_id=v.session_id
                    ORDER BY h.revision_no DESC LIMIT 1)))
            AND (? IS NULL OR v.school_day>=?) AND (? IS NULL OR v.school_day<=?)
            ORDER BY v.school_day DESC,v.starts_at DESC LIMIT " . $limit,
            [$student,$scope['placement'],$kind,$scope['school'],$from,$from,$to,$to])->fetchAll(PDO::FETCH_ASSOC);
        return array_values(array_filter($rows,static fn(array $row): bool =>
            academic_day_status($db,$scope['school'],$row['date']) === 'open'));
    });
}
