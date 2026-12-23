<?php
declare(strict_types=1);

/*
 * T-06 Roster and student record: the teacher's own scores per student (notes 122:12864). Read only,
 * from the open, unwithdrawn work of the classes and subjects this teacher is assigned to now
 * (grade_teacher_classes()), drafts included, as on T-04: these are the teacher's own scores, which
 * families see only after the principal publishes them. The average uses the rule of
 * report_results(): weighted by the share of the term grade when every scored piece has one,
 * otherwise each piece counts equally (the T-05 helper text "Leave empty to count all work equally").
 */

require_once __DIR__ . '/grade_work.php';

/**
 * [student_id => ['average' => ?float, 'works' => [['title', 'type', 'due_day', 'percent', 'letter'], ...]]] for
 * the given students; with $withRoster, also each work of the student's classes that has no score yet
 * (percent null), so a record can say "Not graded yet". Works are newest due first.
 */
function teacher_student_scores(PDO $db, array $context, array $students, bool $withRoster = false): array
{
    $students = array_values(array_unique(array_map('intval', $students)));
    if ($students === []) {
        return [];
    }
    $school = (int) $context['school'];
    $wanted = array_flip($students);
    $out = [];
    foreach (grade_teacher_classes($db, (int) $context['viewer']['userID'], $school) as $p) {
        $works = school_query($db, 'SELECT * FROM grade_work WHERE school_id=? AND class_id=? AND subject_id=? AND closed_at IS NULL AND withdrawn_at IS NULL
            ORDER BY due_day DESC, work_id DESC', [$school, $p['class_id'], $p['subject_id']])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($works as $w) {
            $points = grade_current_scores($db, (int) $w['work_id'])['points'];
            $members = $withRoster ? array_map('intval', array_column(grade_work_roster($db, $w), 'student_id')) : [];
            $bands = null;
            foreach (array_unique(array_merge(array_map('intval', array_keys($points)), $members)) as $id) {
                if (!isset($wanted[$id])) {
                    continue;
                }
                $percent = grade_percent($points[$id] ?? null, (string) $w['max_points']);
                if ($percent === null && !in_array($id, $members, true)) {
                    continue;
                }
                $bands ??= grade_bands($db, $w);
                $out[$id]['works'][] = ['title' => $w['title'], 'type' => $w['work_type'], 'due_day' => $w['due_day'], 'share' => $w['term_share'],
                    'percent' => $percent, 'letter' => grade_letter($percent, $bands)];
            }
        }
    }
    foreach ($out as $id => $row) {
        usort($row['works'], static fn(array $a, array $b): int => strcmp($b['due_day'], $a['due_day']));
        $scored = array_values(array_filter($row['works'], static fn(array $w): bool => $w['percent'] !== null));
        $weighted = $scored !== [] && !in_array(null, array_column($scored, 'share'), true) && array_sum(array_map('floatval', array_column($scored, 'share'))) > 0;
        $weight = 0.0;
        $sum = 0.0;
        foreach ($scored as $w) {
            $k = $weighted ? (float) $w['share'] : 1.0;
            $weight += $k;
            $sum += $w['percent'] * $k;
        }
        $out[$id] = ['average' => $weight > 0 ? round($sum / $weight, 1) : null, 'works' => $row['works']];
    }
    return $out;
}
