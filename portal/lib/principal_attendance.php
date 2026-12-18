<?php
declare(strict_types=1);

/*
 * V2-05 attendance for the Principal portal (P-01, P-03) and correction requests (DR-18).
 *
 * Reads only reviewed periods and verified lessons through the existing services
 * (reviewed_session_period_report, verified_attendance_session). A figure that the services cannot
 * vouch for is null and is shown as "Not available", never as 0.
 *
 * Corrections never overwrite a mark: write_attendance_revision() adds a revision; the request row
 * keeps the old mark, the new mark, the reason, the person and the time (migration 040).
 */

require_once __DIR__ . '/attendance_session.php';

const ATTENDANCE_MARKS = ['present', 'late', 'absent'];
const ATTENDANCE_REASON_MAX = 500;

/** Reviewed, unrevoked periods of the school, newest first. */
function principal_periods(PDO $db, int $school): array
{
    return school_query($db, 'SELECT period_id, start_day, end_day FROM verified_attendance_period
        WHERE school_id=? AND revoked_at IS NULL AND reviewed_at<=UTC_TIMESTAMP(6)
        ORDER BY end_day DESC, period_id DESC LIMIT 52', [$school])->fetchAll(PDO::FETCH_ASSOC);
}

/** The requested period when it belongs to the school, else the newest one, else null. */
function principal_pick_period(array $periods, mixed $requested): ?array
{
    $id = auth_positive_id($requested);
    foreach ($periods as $period) {
        if ($id !== null && (int) $period['period_id'] === $id) {
            return $period;
        }
    }
    return $periods[0] ?? null;
}

/** Lesson facts that verified_attendance_session() does not return. Call after it has verified the lesson. */
function principal_lesson_facts(PDO $db, int $session): array
{
    return school_query($db, 'SELECT v.class_ref, v.subject_ref, v.teacher_id, v.starts_at, v.ends_at, v.timezone,
            t.firstName AS teacher_first, t.surName AS teacher_last,
            (SELECT MAX(r.changed_at) FROM attendance_session_revision r WHERE r.session_id=v.session_id) AS saved_at
        FROM verified_class_session v JOIN usertable t ON t.userID=v.teacher_id WHERE v.session_id=?', [$session])->fetch(PDO::FETCH_ASSOC) ?: [];
}

/**
 * Everything P-01 and P-03 show for one period, read in one transaction.
 * Returns ['report' => reviewed report, 'lessons' => [...], 'state' => ready|empty|unavailable].
 */
function principal_period_view(PDO $db, array $context, ?array $period): array
{
    if ($period === null) {
        return ['state' => 'none', 'report' => ['state' => 'unavailable'], 'lessons' => []];
    }
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    $periodId = (int) $period['period_id'];
    return school_transaction($db, [$actor], static function () use ($db, $actor, $school, $periodId): array {
        verified_record_scope($db, $actor, ROLE_PRINCIPAL, $school);
        $report = reviewed_session_period_report($db, $school, $periodId, $actor);
        $lessons = [];
        if ($report['state'] !== 'unavailable') {
            $ids = school_query($db, 'SELECT session_id FROM verified_attendance_period_session WHERE period_id=? ORDER BY session_id',
                [$periodId])->fetchAll(PDO::FETCH_COLUMN);
            foreach ($ids as $id) {
                $lesson = verified_attendance_session($db, (int) $id, $actor, ROLE_PRINCIPAL);
                $lessons[] = $lesson + principal_lesson_facts($db, (int) $id);
            }
        }
        return ['state' => $report['state'], 'report' => $report, 'lessons' => $lessons];
    });
}

/** Figures of P-03 derived from the verified lessons of the period. Null where they cannot be known. */
function principal_period_breakdown(array $view, ?string $classFilter = null): array
{
    $lessons = array_values(array_filter($view['lessons'], static fn(array $l): bool => $classFilter === null || $l['class_ref'] === $classFilter));
    $out = ['late' => null, 'absent' => null, 'recorded' => null, 'attended' => null, 'expected' => null,
        'classes' => [], 'missing' => [], 'absences' => [], 'days' => []];
    if ($view['state'] !== 'ready' || $lessons === []) {
        return $out;
    }
    $late = $absent = $recorded = $attended = $expected = 0;
    $students = [];
    foreach ($lessons as $lesson) {
        $class = (string) $lesson['class_ref'];
        $c = $out['classes'][$class] ?? ['class' => $class, 'students' => [], 'recorded' => 0, 'attended' => 0];
        $d = $out['days'][$lesson['school_day']] ?? ['recorded' => 0, 'attended' => 0];
        $missing = 0;
        foreach ($lesson['roster'] as $row) {
            ++$expected;
            $c['students'][$row['student_id']] = true;
            $mark = $lesson['state'] === 'finalized' ? $row['mark'] : null;
            if ($mark === null) {
                ++$missing;
                continue;
            }
            ++$recorded;
            ++$c['recorded'];
            ++$d['recorded'];
            if ($mark === 'absent') {
                ++$absent;
                $s = $students[$row['student_id']] ?? ['student_id' => $row['student_id'], 'name' => principal_person_name($row['first_name'], $row['last_name']), 'class' => $class, 'count' => 0];
                ++$s['count'];
                $students[$row['student_id']] = $s;
            } else {
                ++$attended;
                ++$c['attended'];
                ++$d['attended'];
                $late += (int) ($mark === 'late');
            }
        }
        $out['classes'][$class] = $c;
        $out['days'][$lesson['school_day']] = $d;
        if ($missing > 0) {
            $out['missing'][] = ['lesson' => $lesson, 'count' => $missing];
        }
    }
    ksort($out['classes'], SORT_NATURAL);
    ksort($out['days']);
    foreach ($out['classes'] as &$c) {
        $c['students'] = count($c['students']);
        $c['rate'] = $c['recorded'] > 0 ? $c['attended'] / $c['recorded'] : null;
    }
    unset($c);
    $out['absences'] = array_values(array_filter($students, static fn(array $s): bool => $s['count'] >= 3));
    usort($out['absences'], static fn(array $a, array $b): int => [$b['count'], $a['name']] <=> [$a['count'], $b['name']]);
    return ['late' => $late, 'absent' => $absent, 'recorded' => $recorded, 'attended' => $attended, 'expected' => $expected] + $out;
}

/** Waiting correction requests for lessons of the school, oldest first. */
function principal_waiting_requests(PDO $db, int $school, int $limit = 50): array
{
    return school_query($db, "SELECT c.correction_id, c.session_id, c.student_id, c.previous_mark, c.requested_mark,
            v.class_ref, v.period_label, s.firstName, s.surName
        FROM attendance_correction c
        JOIN verified_class_session v ON v.session_id=c.session_id AND v.revoked_at IS NULL
        JOIN organization_school_scope o ON o.scope_id=v.scope_id AND o.school_id=? AND o.current_school_id=o.school_id
        JOIN usertable s ON s.userID=c.student_id
        WHERE c.status='waiting' ORDER BY c.requested_at, c.correction_id LIMIT " . max(1, min(200, $limit)), [$school])->fetchAll(PDO::FETCH_ASSOC);
}

/** One lesson for P-03 (lesson page): the verified roster, requests and the correction history. */
function principal_lesson(PDO $db, array $context, int $sessionId): array
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$actor], static function () use ($db, $actor, $school, $sessionId): array {
        $lesson = verified_attendance_session($db, $sessionId, $actor, ROLE_PRINCIPAL);
        principal_assert_lesson_school($db, $sessionId, $school);
        $lesson += principal_lesson_facts($db, $sessionId);
        $lesson['history'] = school_query($db, "SELECT c.*, s.firstName AS student_first, s.surName AS student_last,
                r.firstName AS by_first, r.surName AS by_last, d.firstName AS decided_first, d.surName AS decided_last
            FROM attendance_correction c JOIN usertable s ON s.userID=c.student_id
            JOIN usertable r ON r.userID=c.requested_by LEFT JOIN usertable d ON d.userID=c.decided_by
            WHERE c.session_id=? ORDER BY c.requested_at DESC, c.correction_id DESC", [$sessionId])->fetchAll(PDO::FETCH_ASSOC);
        $lesson['waiting'] = [];
        foreach ($lesson['history'] as $row) {
            if ($row['status'] === 'waiting') {
                $lesson['waiting'][(int) $row['student_id']] = $row;
            }
        }
        return $lesson;
    });
}

/** A lesson belongs to the principal's school now (the shared service already checked the assignment). */
function principal_assert_lesson_school(PDO $db, int $sessionId, int $school): void
{
    $found = school_query($db, 'SELECT 1 FROM verified_class_session v JOIN organization_school_scope o ON o.scope_id=v.scope_id
        WHERE v.session_id=? AND o.school_id=? AND o.current_school_id=o.school_id AND v.revoked_at IS NULL', [$sessionId, $school])->fetchColumn();
    if (!$found) {
        throw new SchoolScopeDenied();
    }
}

function attendance_reason(mixed $reason): string
{
    $text = is_string($reason) && mb_check_encoding($reason, 'UTF-8') ? trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $reason)) : '';
    if ($text === '' || mb_strlen($text, 'UTF-8') > ATTENDANCE_REASON_MAX) {
        throw new InvalidArgumentException('Give a reason of up to ' . ATTENDANCE_REASON_MAX . ' characters.');
    }
    return $text;
}

function attendance_new_mark(mixed $mark): string
{
    if (!is_string($mark) || !in_array($mark, ATTENDANCE_MARKS, true)) {
        throw new InvalidArgumentException('Choose Present, Late or Absent.');
    }
    return $mark;
}

/** The current saved mark of a student in a finalized lesson, or a conflict. */
function attendance_current_mark(array $lesson, int $student): ?string
{
    foreach ($lesson['roster'] as $row) {
        if ($row['student_id'] === $student) {
            return $row['mark'];
        }
    }
    throw new SchoolScopeDenied();
}

/** Apply a new mark as a correction revision; returns the revision id. */
function attendance_apply_correction(PDO $db, array $lesson, int $principal, int $student, string $mark, int $correctionId): int
{
    $marks = array_column($lesson['roster'], 'mark', 'student_id');
    $marks[$student] = $mark;
    $next = write_attendance_revision($db, $lesson, $principal, ROLE_PRINCIPAL, 'correction', $lesson['revision'], $marks, 'correction:' . $correctionId);
    return (int) school_query($db, 'SELECT revision_id FROM attendance_session_revision WHERE session_id=? AND revision_no=?',
        [$lesson['session_id'], $next])->fetchColumn();
}

/**
 * A principal corrects a saved mark directly. $expected is the revision the principal saw; a newer
 * revision, a waiting request for the same mark or an unchanged mark is refused.
 */
function principal_correct_mark(PDO $db, array $context, int $sessionId, int $student, mixed $mark, mixed $reason, int $expected): int
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    $mark = attendance_new_mark($mark);
    $reason = attendance_reason($reason);
    return school_transaction($db, [$actor], static function () use ($db, $actor, $school, $sessionId, $student, $mark, $reason, $expected): int {
        $lesson = verified_attendance_session($db, $sessionId, $actor, ROLE_PRINCIPAL);
        principal_assert_lesson_school($db, $sessionId, $school);
        if ($lesson['state'] !== 'finalized' || $lesson['revision'] !== $expected) {
            throw new SchoolStateConflict('The marks changed. Open the lesson again.');
        }
        $previous = attendance_current_mark($lesson, $student);
        if ($previous === $mark) {
            throw new InvalidArgumentException('Choose a mark that is different from the saved one.');
        }
        if (school_query($db, "SELECT 1 FROM attendance_correction WHERE session_id=? AND student_id=? AND status='waiting' FOR UPDATE",
            [$sessionId, $student])->fetchColumn()) {
            throw new SchoolStateConflict('A teacher asked for a correction of this mark. Review the request first.');
        }
        // Inserted as waiting and applied in the same transaction: the table requires an applied row to name its revision.
        school_query($db, "INSERT INTO attendance_correction(session_id,student_id,base_revision_no,previous_mark,requested_mark,reason,
                requested_by,requested_at,status)
            VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6),'waiting')",
            [$sessionId, $student, $expected, $previous, $mark, $reason, $actor]);
        $id = (int) $db->lastInsertId();
        $revision = attendance_apply_correction($db, $lesson, $actor, $student, $mark, $id);
        school_query($db, "UPDATE attendance_correction SET status='applied', decided_by=?, decided_at=UTC_TIMESTAMP(6), applied_revision_id=?
            WHERE correction_id=?", [$actor, $revision, $id]);
        return $id;
    });
}

/** A teacher asks for a correction of a saved mark in their own lesson (T-02 saved view). */
function teacher_request_correction(PDO $db, int $teacher, int $sessionId, int $student, mixed $mark, mixed $reason): int
{
    $mark = attendance_new_mark($mark);
    $reason = attendance_reason($reason);
    return school_transaction($db, [$teacher], static function () use ($db, $teacher, $sessionId, $student, $mark, $reason): int {
        $lesson = verified_attendance_session($db, $sessionId, $teacher, ROLE_TEACHER);
        if ($lesson['state'] !== 'finalized') {
            throw new SchoolStateConflict('Only saved marks can be corrected.');
        }
        $previous = attendance_current_mark($lesson, $student);
        if ($previous === $mark) {
            throw new InvalidArgumentException('Choose a mark that is different from the saved one.');
        }
        try {
            school_query($db, "INSERT INTO attendance_correction(session_id,student_id,base_revision_no,previous_mark,requested_mark,reason,
                    requested_by,requested_at,status)
                VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6),'waiting')",
                [$sessionId, $student, $lesson['revision'], $previous, $mark, $reason, $teacher]);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) {
                throw new SchoolStateConflict('A request for this mark is already waiting.');
            }
            throw $error;
        }
        return (int) $db->lastInsertId();
    });
}

/** A teacher takes back their own waiting request. */
function teacher_withdraw_correction(PDO $db, int $teacher, int $correctionId): void
{
    school_transaction($db, [$teacher], static function () use ($db, $teacher, $correctionId): void {
        $row = school_query($db, 'SELECT requested_by, status FROM attendance_correction WHERE correction_id=? FOR UPDATE', [$correctionId])->fetch(PDO::FETCH_ASSOC);
        if (!$row || (int) $row['requested_by'] !== $teacher) {
            throw new SchoolScopeDenied();
        }
        if ($row['status'] !== 'waiting') {
            throw new SchoolStateConflict('This request was already decided or taken back.');
        }
        school_query($db, "UPDATE attendance_correction SET status='withdrawn', decided_by=?, decided_at=UTC_TIMESTAMP(6) WHERE correction_id=?",
            [$teacher, $correctionId]);
    });
}

/**
 * The principal applies or declines a waiting request. A request made on an older revision than the
 * saved one is refused (the mark changed since), and a decided request cannot be decided again.
 */
function principal_decide_request(PDO $db, array $context, int $correctionId, string $decision, mixed $note): void
{
    if (!in_array($decision, ['apply', 'decline'], true)) {
        throw new InvalidArgumentException('Choose to apply or decline the request.');
    }
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    $note = is_string($note) && trim($note) !== '' ? attendance_reason($note) : null;
    if ($decision === 'decline' && $note === null) {
        throw new InvalidArgumentException('Say why the request is declined, so the teacher knows.');
    }
    school_transaction($db, [$actor], static function () use ($db, $actor, $school, $correctionId, $decision, $note): void {
        // Lock order, the same in every correction path: the lesson first, then the request row.
        // The lesson of a request never changes, so it is read before any lock is taken.
        $sessionId = (int) school_query($db, 'SELECT session_id FROM attendance_correction WHERE correction_id=?', [$correctionId])->fetchColumn();
        if ($sessionId === 0) {
            throw new SchoolScopeDenied();
        }
        $lesson = verified_attendance_session($db, $sessionId, $actor, ROLE_PRINCIPAL);
        principal_assert_lesson_school($db, $sessionId, $school);
        $row = school_query($db, 'SELECT * FROM attendance_correction WHERE correction_id=? AND session_id=? FOR UPDATE',
            [$correctionId, $sessionId])->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new SchoolScopeDenied();
        }
        if ($row['status'] !== 'waiting') {
            throw new SchoolStateConflict('This request was already decided or taken back.');
        }
        if ($decision === 'apply') {
            if ($lesson['state'] !== 'finalized' || $lesson['revision'] !== (int) $row['base_revision_no']
                || attendance_current_mark($lesson, (int) $row['student_id']) !== $row['previous_mark']) {
                throw new SchoolStateConflict('The mark changed after the request. Decline it and ask the teacher to look again.');
            }
            $revision = attendance_apply_correction($db, $lesson, $actor, (int) $row['student_id'], $row['requested_mark'], $correctionId);
            school_query($db, "UPDATE attendance_correction SET status='applied', decided_by=?, decided_at=UTC_TIMESTAMP(6),
                decision_note=?, applied_revision_id=? WHERE correction_id=?", [$actor, $note, $revision, $correctionId]);
            return;
        }
        school_query($db, "UPDATE attendance_correction SET status='declined', decided_by=?, decided_at=UTC_TIMESTAMP(6), decision_note=?
            WHERE correction_id=?", [$actor, $note, $correctionId]);
    });
}

/** A school day as the frames write it: short "Monday · 7 Dec", long "Thursday, 10 December", full "Friday, 11 December 2026". */
function principal_day_label(string $day, string $style = 'short'): string
{
    return (new DateTimeImmutable($day))->format(match ($style) { 'long' => 'l, j F', 'full' => 'l, j F Y', default => 'l · j M' });
}

/** "9:15–10:15" in the lesson's time zone. */
function principal_lesson_time(array $lesson): string
{
    if (empty($lesson['starts_at']) || empty($lesson['ends_at']) || empty($lesson['timezone'])) {
        return '';
    }
    $zone = new DateTimeZone($lesson['timezone']);
    $utc = new DateTimeZone('UTC');
    $a = (new DateTimeImmutable($lesson['starts_at'], $utc))->setTimezone($zone);
    $b = (new DateTimeImmutable($lesson['ends_at'], $utc))->setTimezone($zone);
    return $a->format('G:i') . '–' . $b->format('G:i');
}

/** "Present", "Late", "Absent" or "Not marked". */
function principal_mark_label(?string $mark): string
{
    return $mark !== null && isset(BS2_MARKS[$mark]) ? BS2_MARKS[$mark][0] : 'Not marked';
}

/*
 * Late finalization (owner policy of 2026-12-18, migration 042). Attendance of a previous day that the
 * school calendar confirms as open can be completed and made final by the lesson teacher only while a
 * Principal's permission is open: given with a reason, valid for ATTENDANCE_LATE_DAYS days, used once by
 * the final revision, or withdrawn. The permission row is the audit record.
 */
const ATTENDANCE_LATE_DAYS = 7;

/** The school day "today" in the lesson's time zone. */
function attendance_lesson_today(string $timezone): string
{
    return (new DateTimeImmutable('now', new DateTimeZone($timezone)))->format('Y-m-d');
}

/** The open permission of a lesson that is still valid on $today, with the name of who gave it, or null. */
function attendance_late_permission(PDO $db, int $sessionId, string $today, bool $lock = false): ?array
{
    $row = school_query($db, 'SELECT p.permission_id, p.teacher_id, p.granted_by, p.reason, p.granted_at, p.valid_until,
            g.firstName AS granted_first, g.surName AS granted_last
        FROM attendance_late_permission p JOIN usertable g ON g.userID=p.granted_by
        WHERE p.session_id=? AND p.open_permission=1 AND p.valid_until>=?' . ($lock ? ' FOR UPDATE' : ''), [$sessionId, $today])->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * The Principal allows the lesson teacher to complete and finalize attendance of a previous confirmed
 * open day. Refused (SchoolStateConflict) for a final lesson, today or a later day, a day that is not
 * confirmed open, or a permission that is already open. Returns ['permission', 'valid_until'].
 */
function principal_allow_late_finalization(PDO $db, array $context, int $sessionId, mixed $reason): array
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    $reason = attendance_reason($reason);
    if (mb_strlen($reason, 'UTF-8') > 240) {
        throw new InvalidArgumentException('Give a reason of up to 240 characters.');
    }
    return school_transaction($db, [$actor], static function () use ($db, $actor, $school, $sessionId, $reason): array {
        $lesson = verified_attendance_session($db, $sessionId, $actor, ROLE_PRINCIPAL);
        principal_assert_lesson_school($db, $sessionId, $school);
        $teacher = (int) principal_lesson_facts($db, $sessionId)['teacher_id'];
        school_query($db, 'SELECT session_id FROM verified_class_session WHERE session_id=? FOR UPDATE', [$sessionId]);
        $today = attendance_lesson_today($lesson['timezone']);
        if ($lesson['state'] === 'finalized') {
            throw new SchoolStateConflict('This attendance is already final. Use a correction to change a mark.');
        }
        if ($lesson['school_day'] >= $today) {
            throw new SchoolStateConflict('Attendance of today is made final by the teacher on the day; a later lesson cannot be recorded yet.');
        }
        require_once __DIR__ . '/academic_setup.php';
        if (academic_day_status($db, $school, $lesson['school_day']) !== 'open') {
            throw new SchoolStateConflict('Only a day that the school calendar confirms as open can be made final late.');
        }
        // An expired permission that was never used is closed first, so a new one can be given.
        school_query($db, 'UPDATE attendance_late_permission SET withdrawn_by=?, withdrawn_at=UTC_TIMESTAMP(6)
            WHERE session_id=? AND open_permission=1 AND valid_until<?', [$actor, $sessionId, $today]);
        if (attendance_late_permission($db, $sessionId, $today, true) !== null) {
            throw new SchoolStateConflict('Late finalization is already allowed for this lesson.');
        }
        if ($teacher === $actor) {
            throw new SchoolScopeDenied();
        }
        $until = (new DateTimeImmutable($today))->modify('+' . ATTENDANCE_LATE_DAYS . ' days')->format('Y-m-d');
        school_query($db, 'INSERT INTO attendance_late_permission(session_id,school_id,teacher_id,granted_by,reason,granted_at,valid_until)
            VALUES (?,?,?,?,?,UTC_TIMESTAMP(6),?)', [$sessionId, $school, $teacher, $actor, $reason, $until]);
        return ['permission' => (int) $db->lastInsertId(), 'valid_until' => $until];
    });
}

/** The Principal withdraws an open permission; marks saved under it stay a draft. */
function principal_withdraw_late_finalization(PDO $db, array $context, int $sessionId): void
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    school_transaction($db, [$actor], static function () use ($db, $actor, $school, $sessionId): void {
        verified_attendance_session($db, $sessionId, $actor, ROLE_PRINCIPAL);
        principal_assert_lesson_school($db, $sessionId, $school);
        school_query($db, 'SELECT session_id FROM verified_class_session WHERE session_id=? FOR UPDATE', [$sessionId]);
        $done = school_query($db, 'UPDATE attendance_late_permission SET withdrawn_by=?, withdrawn_at=UTC_TIMESTAMP(6)
            WHERE session_id=? AND school_id=? AND open_permission=1', [$actor, $sessionId, $school])->rowCount();
        if ($done !== 1) {
            throw new SchoolStateConflict('There is no open permission for this lesson.');
        }
    });
}

/** Every permission of a lesson, newest first, for the lesson pages. */
function attendance_late_history(PDO $db, int $sessionId): array
{
    return school_query($db, 'SELECT p.*, g.firstName AS granted_first, g.surName AS granted_last, w.firstName AS withdrawn_first, w.surName AS withdrawn_last
        FROM attendance_late_permission p JOIN usertable g ON g.userID=p.granted_by LEFT JOIN usertable w ON w.userID=p.withdrawn_by
        WHERE p.session_id=? ORDER BY p.granted_at DESC, p.permission_id DESC', [$sessionId])->fetchAll(PDO::FETCH_ASSOC);
}
