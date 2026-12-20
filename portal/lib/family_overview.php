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

/** Released lessons of one day, in time order, with "now" set for the lesson under way. */
function family_day_lessons(PDO $db, int $actor, int $role, int $student, int $epoch, string $day): array
{
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $lessons = [];
    foreach (family_lesson_releases($db, $actor, $role, $student, $epoch, 'timetable', $day, $day) as $row) {
        $utc = new DateTimeZone('UTC');
        $zone = new DateTimeZone((string) $row['timezone']);
        $start = new DateTimeImmutable((string) $row['starts_at'], $utc);
        $end = new DateTimeImmutable((string) $row['ends_at'], $utc);
        $lessons[] = [
            'period' => family_period_label((string) $row['period']),
            'time' => $start->setTimezone($zone)->format('g:i') . '–' . $end->setTimezone($zone)->format('g:i'),
            'lesson' => (string) $row['lesson'],
            'teacher' => (string) $row['teacher'],
            'now' => $start <= $now && $now < $end,
            'sort' => $start->getTimestamp(),
        ];
    }
    usort($lessons, static fn(array $a, array $b): int => $a['sort'] <=> $b['sort']);
    return $lessons;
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
                'lesson' => (string) $row['lesson'], 'teacher' => (string) $row['teacher'], 'sort' => (string) $row['starts_at']];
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
