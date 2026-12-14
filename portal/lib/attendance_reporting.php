<?php
declare(strict_types=1);

/**
 * Each item represents one verified, elapsed attendance opportunity at the
 * authorized school. Null marks are unmarked or not yet finalized.
 * A null collection means the expected roster or calendar is unavailable.
 */
function attendance_report(?array $opportunities): array
{
    if ($opportunities === null) {
        return ['state' => 'unavailable'];
    }
    if ($opportunities === []) {
        return ['state' => 'empty'];
    }

    $days = [];
    $seen = [];
    foreach ($opportunities as $opportunity) {
        $key = $opportunity['key'];
        $day = $opportunity['school_day'];
        $mark = $opportunity['finalized_mark'];
        if (isset($seen[$key]) || !in_array($mark, [null, 'present', 'late', 'absent'], true)) {
            return ['state' => 'unavailable'];
        }
        $seen[$key] = true;
        $daily = $days[$day] ?? ['expected' => 0, 'recorded' => 0, 'attended' => 0];
        ++$daily['expected'];
        $daily['recorded'] += (int)($mark !== null);
        $daily['attended'] += (int)in_array($mark, ['present', 'late'], true);
        $days[$day] = $daily;
    }
    ksort($days);

    $summarize = static function (array $counts): array {
        return $counts + [
            'absent' => $counts['recorded'] - $counts['attended'],
            'missing' => $counts['expected'] - $counts['recorded'],
            'rate' => $counts['recorded'] ? $counts['attended'] / $counts['recorded'] : null,
            'coverage' => $counts['recorded'] / $counts['expected'],
        ];
    };
    $weekly = [
        'expected' => array_sum(array_column($days, 'expected')),
        'recorded' => array_sum(array_column($days, 'recorded')),
        'attended' => array_sum(array_column($days, 'attended')),
    ];
    return [
        'state' => 'ready',
        'totals' => $summarize($weekly),
        'days' => array_map($summarize, $days),
    ];
}

/**
 * Only a reviewed, closed period can return aggregates. Linked marks must
 * still match the independently verified source snapshot.
 */
function verified_attendance_report(PDO $db, int $school, ?int $periodId): array
{
    if ($periodId === null) {
        return attendance_report(null);
    }
    $period = school_query($db, 'SELECT timezone,start_day,end_day,reviewed_at FROM verified_attendance_period
        WHERE period_id=? AND school_id=? AND reviewed_at<=UTC_TIMESTAMP(6) AND revoked_at IS NULL',
        [$periodId,$school])->fetch(PDO::FETCH_ASSOC);
    if (!$period) {
        return attendance_report(null);
    }
    $zone = new DateTimeZone($period['timezone']);
    $utc = new DateTimeZone('UTC');
    $now = new DateTimeImmutable('now',$zone);
    $reviewed = new DateTimeImmutable($period['reviewed_at'],$utc);
    if (!in_array($period['timezone'],DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC),true)
        || $period['end_day'] >= $reviewed->setTimezone($zone)->format('Y-m-d')) {
        return attendance_report(null);
    }
    $rows = school_query($db, 'SELECT o.opportunity_key AS `key`,o.school_day,o.elapsed_at,o.attendance_id,member.categoryID,
            CASE WHEN p.school_id=? AND p.student_id=o.student_id AND p.attendance_day=o.school_day
                    AND p.revoked_at IS NULL AND p.verified_at<=v.reviewed_at
                    AND a.studentID=p.student_id AND a.date=p.attendance_day
                    AND BINARY a.period=BINARY p.recorded_period AND a.status=p.recorded_status
                 THEN p.recorded_status END AS finalized_mark
        FROM verified_attendance_opportunity o
        JOIN verified_attendance_period v ON v.period_id=o.period_id
        JOIN usertable member ON member.userID=o.student_id
        LEFT JOIN attendance_record_provenance p ON p.attendance_id=o.attendance_id
        LEFT JOIN attendance a ON a.attendanceID=p.attendance_id
        WHERE o.period_id=?', [$school,$periodId])->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $elapsed = new DateTimeImmutable($row['elapsed_at'],$utc);
        if ((int)$row['categoryID'] !== ROLE_STUDENT
            || $row['school_day'] < $period['start_day'] || $row['school_day'] > $period['end_day']
            || $row['elapsed_at'] > $period['reviewed_at'] || $elapsed>$now
            || $elapsed->setTimezone($zone)->format('Y-m-d') !== $row['school_day']
            || ($row['attendance_id'] !== null && $row['finalized_mark'] === null)) {
            return attendance_report(null);
        }
    }
    return attendance_report($rows) + ['period'=>[
        'start'=>$period['start_day'],'end'=>$period['end_day'],'timezone'=>$period['timezone'],
    ]];
}
