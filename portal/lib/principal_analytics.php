<?php
declare(strict_types=1);

require_once __DIR__ . '/academic_reports.php';
require_once __DIR__ . '/principal_directory.php';

/** P-02 counts the latest approved scores for this school, with equal weight per score. */
function principal_analytics(PDO $db, array $context, array $filters): array
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$actor], static function () use ($db, $context, $filters, $actor, $school): array {
        grade_assert_principal($db, $context);
        $day = grade_today();
        $year = timetable_year($db, $school, $day);
        if ($year === null) {
            return ['year' => null, 'options' => ['grade'=>[], 'class'=>[], 'subject'=>[]]];
        }
        $classes = school_query($db, 'SELECT c.class_id, c.class_name, g.grade_id, g.grade_name
            FROM academic_class c JOIN academic_grade g ON g.grade_id=c.grade_id AND g.organization_id=?
            WHERE c.school_id=? AND c.year_id=? AND c.archived_at IS NULL ORDER BY g.display_order, c.class_name',
            [$year['organization_id'], $school, $year['year_id']])->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
        $subjects = school_query($db, 'SELECT s.subject_id, s.subject_name FROM academic_subject_catalogue s
            WHERE s.school_id=? AND s.archived_at IS NULL ORDER BY s.subject_name, s.subject_id', [$school])->fetchAll(PDO::FETCH_KEY_PAIR);
        $options = ['grade'=>array_column($classes, 'grade_name', 'grade_id'),
            'class'=>array_map(static fn(array $c): string => $c['class_name'], $classes), 'subject'=>array_unique($subjects)];

        foreach ($filters as $key => $id) {
            if ($id !== null && !isset($options[$key][$id])) {
                return ['year'=>$year, 'options'=>$options, 'invalid'=>true];
            }
        }
        if ($filters['grade'] !== null) {
            $classes = array_filter($classes, static fn(array $c): bool => $filters['grade'] === (int) $c['grade_id']);
            $options['class'] = array_intersect_key($options['class'], $classes);
        }
        if ($filters['class'] !== null) {
            $classes = array_intersect_key($classes, [$filters['class']=>true]);
        }

        $works = school_query($db, 'SELECT w.*, u.firstName, u.surName
            FROM grade_work w JOIN usertable u ON u.userID=w.created_by
            WHERE w.school_id=? AND w.year_id=? AND w.due_day<=?
              AND w.closed_at IS NULL AND w.withdrawn_at IS NULL ORDER BY w.work_id',
            [$school, $year['year_id'], $day])->fetchAll(PDO::FETCH_ASSOC);
        $selectedSubject = $subjects[$filters['subject']] ?? null;
        $works = array_filter($works, static fn(array $work): bool =>
            isset($classes[$work['class_id']], $subjects[$work['subject_id']])
            && ($selectedSubject === null || $subjects[$work['subject_id']] === $selectedSubject));
        $rosters = $students = [];
        $now = new DateTimeImmutable('now', timetable_zone());
        foreach ($classes as $classId => $class) {
            $rosters[$classId] = array_column(academic_class_roster_on($db, $school, $classId, $day, $now), null, 'student_id');
            if ($filters['subject'] === null) {
                foreach ($rosters[$classId] as $student => $_) {
                    $students[$student] = $class['class_name'];
                }
            }
        }
        $scores = $groups = $perStudent = [];
        $missing = $incomplete = 0;
        $updated = null;
        foreach ($works as $work) {
            $class = (int) $work['class_id'];
            $subject = $subjects[$work['subject_id']];
            $teacher = trim($work['firstName'] . ' ' . $work['surName']);
            $group = $groups[$subject] ?? ['name'=>$subject, 'teachers'=>[], 'assignments'=>0, 'scores'=>[], 'students'=>[], 'missing'=>0];
            if ($teacher !== '') {
                $group['teachers'][$teacher] = true;
            }
            ++$group['assignments'];
            $saved = grade_current_scores($db, (int) $work['work_id']);
            $at = new DateTimeImmutable($work['due_day'] . ' 23:59:59', timetable_zone());
            $eligible = array_intersect_key($rosters[$class], array_column(
                academic_class_roster_on($db, $school, $class, $work['due_day'], min($at, $now)), null, 'student_id'));
            $ungraded = 0;
            foreach ($eligible as $student => $_) {
                $students[$student] = $classes[$class]['class_name'];
                $points = $saved['points'][$student] ?? null;
                if ($points === null) {
                    ++$ungraded;
                } elseif ($work['review_state'] === 'approved') {
                    $percent = grade_percent($points, (string) $work['max_points']);
                    $scores[] = $group['scores'][] = $perStudent[$student][] = $percent;
                    $group['students'][$student] = true;
                }
            }
            $group['missing'] += $ungraded;
            $groups[$subject] = $group;
            $missing += $ungraded;
            $incomplete += (int) ($ungraded > 0);
            $updated = max($updated, $work['created_at'], $work['approved_at'], $saved['saved_at']);
        }

        $scale = grade_scale_for($db, ['year_id'=>$year['year_id'], 'school_id'=>$school], $day);
        $bands = $scale['bands'] ?? [];
        arsort($bands, SORT_NUMERIC);
        $distribution = array_fill_keys(array_keys($bands), 0);
        $support = [];
        $below = [];
        if (count($perStudent) >= REPORT_MIN_GROUP) {
            foreach ($perStudent as $student => $marks) {
                $average = array_sum($marks) / count($marks);
                $band = grade_letter($average, $bands);
                if ($band !== null) {
                    ++$distribution[$band];
                }
                if ($average < 70) {
                    $below[$student] = $average;
                }
            }
            if ($below !== []) {
                $scope = verified_record_scope($db, $actor, ROLE_PRINCIPAL, $school);
                $names = school_query($db, "SELECT s.userID, s.firstName, s.surName
                    FROM student_school_placement p JOIN usertable s ON s.userID=p.current_subject_id AND s.categoryID=5
                    WHERE " . principal_placement_sql() . ' ORDER BY s.surName, s.firstName, s.userID',
                    [$school])->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
                foreach (array_intersect_key($names, $below) as $student => $name) {
                    $support[] = ['id'=>$student, 'name'=>trim($name['firstName'].' '.$name['surName']),
                        'class'=>$students[$student], 'average'=>$below[$student]];
                }
                principal_log_directory_access($db, $actor, $school, $scope);
            }
        }
        foreach ($groups as &$group) {
            $group['mean'] = count($group['students']) >= REPORT_MIN_GROUP ? array_sum($group['scores']) / count($group['scores']) : null;
            unset($group['students'], $group['scores']);
        }
        unset($group);
        uasort($groups, static fn(array $a, array $b): int => (($b['mean'] ?? -1) <=> ($a['mean'] ?? -1))
            ?: strnatcasecmp($a['name'], $b['name']));
        return [
            'year'=>$year, 'day'=>$day, 'options'=>$options, 'student_count'=>count($students),
            'graded'=>count($perStudent), 'score_count'=>count($scores), 'missing'=>$missing, 'incomplete'=>$incomplete,
            'average'=>count($perStudent) >= REPORT_MIN_GROUP ? array_sum($scores) / count($scores) : null,
            'bands'=>$bands, 'distribution'=>$distribution, 'support'=>$support, 'groups'=>$groups, 'updated'=>$updated,
        ];
    });
}
