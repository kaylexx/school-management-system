<?php
declare(strict_types=1);

require_once __DIR__ . '/../../portal/lib/attendance_reporting.php';

$opportunities = [];
foreach (['present', 'late', 'absent', null] as $key => $status) {
    $opportunities[] = ['key' => $key, 'school_day' => '2026-12-07', 'finalized_mark' => $status];
}
$report = attendance_report($opportunities);
$totals = $report['totals'];
$unmarked = attendance_report([$opportunities[3]]);
$checks = [
    'present and late count while absent stays in the denominator' => $totals['attended'] === 2
        && $totals['absent'] === 1 && $totals['rate'] === 2 / 3,
    'unmarked opportunities reduce coverage separately' => $totals['coverage'] === 0.75
        && $totals['missing'] === 1 && $unmarked['totals']['rate'] === null,
    'daily totals reconcile with overall totals' => $report['days']['2026-12-07'] === $totals,
    'verified empty period is distinct from unavailable data' => attendance_report([]) === ['state' => 'empty']
        && attendance_report(null) === ['state' => 'unavailable'],
    'duplicate opportunities do not inflate metrics' => attendance_report([$opportunities[0], $opportunities[0]])
        === ['state' => 'unavailable'],
];
foreach ($checks as $description => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $description . PHP_EOL;
}
exit(in_array(false, $checks, true) ? 1 : 0);
