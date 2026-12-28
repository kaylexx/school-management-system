<?php
declare(strict_types=1);

/*
 * F-01 Parent Overview: the week of one verified child, read only from records the school has released.
 * Every reader goes through family_record_scope() (account, epoch, placement and verified link under lock),
 * so a section shows nothing unless the same checks as Attendance, Grades and Schedule pass.
 * Each section is read on its own: one failing section does not hide the others (spec: "The rest of the page still works").
 */

require_once __DIR__ . '/family_lesson_release.php';
require_once __DIR__ . '/grade_work.php';

/** Monday and Friday of the school week that holds $day (a weekend shows the week just ended). */
function family_week(string $day): array
{
    $monday = (new DateTimeImmutable($day))->modify('monday this week');
    return [$monday->format('Y-m-d'), $monday->modify('+4 days')->format('Y-m-d')];
}

/** "7–11 December 2026", "30 November – 4 December 2026" or across a year. */
function family_week_label(string $from, string $to): string
{
    $a = new DateTimeImmutable($from);
    $b = new DateTimeImmutable($to);
    if ($a->format('Y-m') === $b->format('Y-m')) {
        return $a->format('j') . '–' . $b->format('j F Y');
    }
    return $a->format($a->format('Y') === $b->format('Y') ? 'j F' : 'j F Y') . ' – ' . $b->format('j F Y');
}

/** "Period 3" from a label that may be only "3". */
function family_period_label(string $period): string
{
    $period = trim($period);
    return ctype_digit($period) ? 'Period ' . $period : $period;
}

/** "A", "A and B", "A, B and C". */
function family_join(array $words): string
{
    $words = array_values(array_unique($words));
    if (count($words) < 2) {
        return (string) ($words[0] ?? '');
    }
    $last = array_pop($words);
    return implode(', ', $words) . ' and ' . $last;
}

/** "Period 1, Monday and Tuesday" (one period) or "Period 1, Monday; Period 3, Thursday". Rows need period and date. */
function family_mark_detail(array $rows): string
{
    $byPeriod = [];
    usort($rows, static fn(array $a, array $b): int => [$a['date'], $a['period']] <=> [$b['date'], $b['period']]);
    foreach ($rows as $row) {
        $byPeriod[family_period_label((string) $row['period'])][] = (new DateTimeImmutable((string) $row['date']))->format('l');
    }
    $parts = [];
    foreach ($byPeriod as $period => $days) {
        $parts[] = $period . ', ' . family_join($days);
    }
    return implode('; ', $parts);
}

/**
 * Released marks of the week: lesson marks published by the school plus older released day records.
 * Returns counts per status (D-030: present, absent, late only) with the rows behind each.
 */
function family_week_attendance(PDO $db, int $actor, int $role, int $student, int $epoch, string $from, string $to): array
{
    $rows = [];
    foreach (family_lesson_releases($db, $actor, $role, $student, $epoch, 'attendance', $from, $to) as $row) {
        if (in_array($row['status'], ['present', 'absent', 'late'], true)) {
            $rows[] = ['date' => $row['date'], 'period' => (string) $row['period'], 'status' => $row['status']];
        }
    }
    foreach (family_released_attendance($db, $actor, $role, $student, $epoch) as $row) {
        $status = strtolower((string) $row['status']);
        if ($row['date'] >= $from && $row['date'] <= $to && in_array($status, ['present', 'absent', 'late'], true)) {
            $rows[] = ['date' => $row['date'], 'period' => (string) $row['period'], 'status' => $status];
        }
    }
    $by = ['present' => [], 'late' => [], 'absent' => []];
    foreach ($rows as $row) {
        $by[$row['status']][] = $row;
    }
    return ['total' => count($rows), 'by' => $by];
}

/**
 * Released timetable lessons between two days, earliest first: day, period, local time, subject,
 * teacher and the room of the timetable slot (null when the lesson has no confirmed room).
 */
function family_lessons_between(PDO $db, int $actor, int $role, int $student, int $epoch, string $from, string $to): array
{
    $utc = new DateTimeZone('UTC');
    $now = new DateTimeImmutable('now', $utc);
    $lessons = [];
    foreach (family_lesson_releases($db, $actor, $role, $student, $epoch, 'timetable', $from, $to, 500) as $row) {
        $zone = new DateTimeZone((string) $row['timezone']);
        $start = new DateTimeImmutable((string) $row['starts_at'], $utc);
        $end = new DateTimeImmutable((string) $row['ends_at'], $utc);
        $room = trim((string) ($row['room'] ?? ''));
        $lessons[] = [
            'date' => (string) $row['date'],
            'period' => family_period_label((string) $row['period']),
            'time' => $start->setTimezone($zone)->format('g:i') . '–' . $end->setTimezone($zone)->format('g:i'),
            'clock' => $start->setTimezone($zone)->format('H:i'),
            'lesson' => (string) $row['lesson'],
            'teacher' => (string) $row['teacher'],
            'room' => $room === '' ? null : $room,
            'now' => $start <= $now && $now < $end,
            'sort' => $start->getTimestamp(),
        ];
    }
    usort($lessons, static fn(array $a, array $b): int => $a['sort'] <=> $b['sort']);
    return $lessons;
}

/** "Noor Haddad · Room 210", or the teacher alone when the room is not confirmed. */
function family_lesson_detail(array $lesson): string
{
    return implode(' · ', array_filter([(string) $lesson['teacher'], $lesson['room'] ?? null], static fn($v): bool => $v !== null && $v !== ''));
}

/** Released lessons of one day, earliest first; 'now' marks the lesson in progress. */
function family_day_lessons(PDO $db, int $actor, int $role, int $student, int $epoch, string $day): array
{
    return family_lessons_between($db, $actor, $role, $student, $epoch, $day, $day);
}

/** Published work of the child at the current school (scores the school released), newest due first. */
function family_published_work(PDO $db, int $actor, int $role, int $student, int $epoch): array
{
    return school_transaction($db, [$actor, $student], static function () use ($db, $actor, $role, $student, $epoch): array {
        $scope = family_record_scope($db, $actor, $role, $student, $epoch);
        return grade_published_for_student($db, $student, null, $scope['school']);
    });
}

/** Current class names of the child ("Class 7B"), from verified enrollment only. */
function family_class_names(PDO $db, int $student, string $day): array
{
    $rows = school_query($db, "SELECT DISTINCT c.class_name FROM student_school_placement p
        JOIN verified_class_enrollment e ON e.placement_period_id=p.period_id
        JOIN academic_class c ON c.class_id=e.class_id AND c.school_id=p.school_id AND c.archived_at IS NULL
        WHERE p.current_subject_id=? AND p.effective_from<=UTC_TIMESTAMP(6) AND (p.expires_at IS NULL OR p.expires_at>UTC_TIMESTAMP(6))
          AND e.begins_on<=? AND (e.ends_before IS NULL OR e.ends_before>?) AND e.revoked_at IS NULL AND e.reviewed_at<=UTC_TIMESTAMP(6)
        ORDER BY c.class_name", [$student, $day, $day])->fetchAll(PDO::FETCH_COLUMN);
    return array_map(static fn($name): string => preg_match('/^class\b/i', (string) $name) ? (string) $name : 'Class ' . $name, $rows);
}

/**
 * Every released mark of the child (F-02): lesson marks with lesson and teacher, and older released day records.
 * Present, Late and Absent only (D-030). Newest first.
 */
function family_attendance_records(PDO $db, int $actor, int $role, int $student, int $epoch): array
{
    $rows = [];
    foreach (family_lesson_releases($db, $actor, $role, $student, $epoch, 'attendance', null, null, 2000) as $row) {
        if (in_array($row['status'], ['present', 'absent', 'late'], true)) {
            $rows[] = ['date' => (string) $row['date'], 'period' => family_period_label((string) $row['period']), 'status' => $row['status'],
                'lesson' => (string) $row['lesson'], 'teacher' => (string) $row['teacher'], 'subject_ref' => (string) $row['subject_ref'], 'sort' => (string) $row['starts_at']];
        }
    }
    foreach (family_released_attendance($db, $actor, $role, $student, $epoch) as $row) {
        $status = strtolower((string) $row['status']);
        if (in_array($status, ['present', 'absent', 'late'], true)) {
            $rows[] = ['date' => (string) $row['date'], 'period' => family_period_label((string) $row['period']), 'status' => $status,
                'lesson' => '', 'teacher' => '', 'sort' => (string) $row['date']];
        }
    }
    usort($rows, static fn(array $a, array $b): int => [$b['date'], $b['sort']] <=> [$a['date'], $a['sort']]);
    return $rows;
}

/** Month totals, newest first: lessons, present, late, absent, attended (present or late) as a whole percentage. */
function family_attendance_months(array $records, string $today): array
{
    $months = [];
    foreach ($records as $r) {
        $key = substr($r['date'], 0, 7);
        $months[$key] ??= ['lessons' => 0, 'present' => 0, 'late' => 0, 'absent' => 0];
        $months[$key]['lessons']++;
        $months[$key][$r['status']]++;
    }
    krsort($months);
    foreach ($months as $key => &$m) {
        $m['label'] = (new DateTimeImmutable($key . '-01'))->format('F') . ($key === substr($today, 0, 7) ? ', so far' : '');
        $m['attended'] = (int) round(($m['present'] + $m['late']) / $m['lessons'] * 100);
    }
    return $months;
}

/** The school office phone the school confirmed (A-03), or null. */
function family_school_phone(PDO $db, int $school): ?string
{
    $phone = school_query($db, 'SELECT phone FROM academic_school_contact WHERE school_id=? ORDER BY contact_id DESC LIMIT 1', [$school])->fetchColumn();
    return is_string($phone) && trim($phone) !== '' ? trim($phone) : null;
}

/**
 * F-03: the child's subjects at the current school. Subjects of released lessons and of published work,
 * by catalogue id => name, in name order.
 */
function family_subjects(PDO $db, int $actor, int $role, int $student, int $epoch, array $work): array
{
    $subjects = array_column($work, 'subject_name', 'subject_id');
    $ids = [];
    foreach (family_lesson_releases($db, $actor, $role, $student, $epoch, 'timetable', null, null, 2000) as $lesson) {
        if (preg_match('/^academic-subject:(\d+)$/D', (string) $lesson['subject_ref'], $m) === 1) {
            $ids[(int) $m[1]] = true;
        }
    }
    $placement = school_current_period($db, 'student', $student);
    $missing = array_diff(array_keys($ids), array_map('intval', array_keys($subjects)));
    if ($placement && $missing !== []) {
        $marks = implode(',', array_fill(0, count($missing), '?'));
        foreach (school_query($db, "SELECT subject_id, subject_name FROM academic_subject_catalogue WHERE school_id=? AND subject_id IN ($marks)",
            [(int) $placement['school_id'], ...array_values($missing)])->fetchAll(PDO::FETCH_KEY_PAIR) as $id => $name) {
            $subjects[(int) $id] = (string) $name;
        }
    }
    asort($subjects, SORT_NATURAL | SORT_FLAG_CASE);
    return $subjects;
}

/** Name and dates of a school year and of the term that holds $day, from the year of the work (or null). */
function family_year_and_term(PDO $db, ?int $year, string $day): array
{
    if ($year === null) {
        return [null, null];
    }
    // "2026–27" from the year's own dates, so the label does not depend on how the year was named.
    $dates = school_query($db, 'SELECT begins, ends FROM academic_year WHERE year_id=?', [$year])->fetch(PDO::FETCH_ASSOC);
    $name = $dates ? substr((string) $dates['begins'], 0, 4) . (substr((string) $dates['begins'], 0, 4) === substr((string) $dates['ends'], 0, 4)
        ? '' : '–' . substr((string) $dates['ends'], 2, 2)) : null;
    $term = school_query($db, 'SELECT term_name, begins, ends FROM academic_term WHERE year_id=? AND ? BETWEEN begins AND ends ORDER BY begins LIMIT 1',
        [$year, $day])->fetch(PDO::FETCH_ASSOC) ?: null;
    return [is_string($name) ? $name : null, $term];
}

/** Mean of a list of numbers, or null. */
function family_mean(array $values): ?float
{
    return $values === [] ? null : array_sum($values) / count($values);
}

/** "92" or "84.5": a percentage without trailing zeros. */
function family_percent(float $value): string
{
    return rtrim(rtrim(number_format(round($value, 1), 1, '.', ''), '0'), '.');
}

/** F-04 status of a published piece of work: kind, label, icon. Due today is a word, not only a colour. */
function family_work_status(array $w, string $today): array
{
    if ($w['points'] !== null) {
        return ['success', 'Graded: ' . grade_points_label((string) $w['points']), 'check', 'graded'];
    }
    $due = (string) $w['due_day'];
    if ($due < $today) {
        return ['neutral', 'Waiting for a grade', 'info', 'waiting'];
    }
    return $due === $today ? ['warning', 'Due today', 'alert-triangle', 'due'] : ['info', 'Open', 'info', 'due'];
}

/** The teacher who set each published piece of work, by work id (names only). */
function family_work_teachers(PDO $db, array $workIds): array
{
    $workIds = array_values(array_unique(array_map('intval', $workIds)));
    if ($workIds === []) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($workIds), '?'));
    return array_map('strval', school_query($db, "SELECT w.work_id, TRIM(CONCAT(u.firstName,' ',u.surName)) FROM grade_work w
        JOIN usertable u ON u.userID=w.created_by WHERE w.work_id IN ($marks) AND w.published_at IS NOT NULL", $workIds)->fetchAll(PDO::FETCH_KEY_PAIR));
}
