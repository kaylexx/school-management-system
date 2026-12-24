<?php
declare(strict_types=1);

// P-03 Attendance: Figma desktop 116:11374, mobile 116:12361, Notes 116:12927.
require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_attendance.php';

principal_precheck();
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
$context = principal_context(require_role(ROLE_PRINCIPAL));
$db = $context['db'];
$url = principal_url('attendance');
$periods = $grades = $classes = $requests = [];
$period = $grade = $class = $breakdown = $figures = null;
$dayFigures = [];
$state = null;

try {
    $periods = principal_periods($db, $context['school']);
    $period = principal_pick_period($periods, $_GET['period'] ?? null);
    if (isset($_GET['period']) && auth_positive_id($_GET['period']) !== (int) ($period['period_id'] ?? 0)) {
        throw new SchoolScopeDenied();
    }
    $view = principal_period_view($db, $context, $period);
    $references = array_unique(array_column($view['lessons'], 'class_ref'));
    $gradeByClass = [];
    if ($references !== []) {
        // Canonical IDs come from already verified lessons, and the class and grade must belong to this school's academic year.
        $rows = school_query($db, "SELECT CONCAT('academic-class:', c.class_id) AS class_ref, c.class_name, g.grade_id, g.grade_name
            FROM academic_class c JOIN academic_year y ON y.year_id=c.year_id
            JOIN academic_grade g ON g.grade_id=c.grade_id AND g.organization_id=y.organization_id
            WHERE c.school_id=? AND y.begins<=? AND y.ends>=? ORDER BY g.display_order, c.class_name",
            [$context['school'], $period['end_day'], $period['start_day']])->fetchAll(PDO::FETCH_ASSOC);
        $classes = array_combine($references, array_map(static fn(string $ref): string => 'Class ' . $ref, $references));
        foreach ($rows as $row) {
            $ref = $row['class_ref'];
            if (isset($classes[$ref])) {
                $classes[$ref] = 'Class ' . $row['class_name'];
                $gradeByClass[$ref] = (int) $row['grade_id'];
                $grades[(int) $row['grade_id']] = $row['grade_name'];
            }
        }
        // An unverified canonical label never becomes an option or enters a grade subset.
        foreach ($classes as $ref => $label) {
            if (str_starts_with($ref, 'academic-class:') && !isset($gradeByClass[$ref])) {
                unset($classes[$ref]);
            }
        }
        natcasesort($classes);
    }
    $gradeInput = $_GET['grade'] ?? '';
    $classInput = $_GET['class'] ?? '';
    $grade = auth_positive_id($gradeInput);
    if (($gradeInput !== '' && ($grade === null || !isset($grades[$grade])))
        || ($classInput !== '' && (!is_string($classInput) || !isset($classes[$classInput])))) {
        throw new SchoolScopeDenied();
    }
    if ($grade !== null) {
        $classes = array_intersect_key($classes, array_filter($gradeByClass, static fn(int $id): bool => $id === $grade));
        $view['lessons'] = array_values(array_filter($view['lessons'], static fn(array $lesson): bool => isset($classes[$lesson['class_ref']])));
    }
    $class = $classInput === '' ? null : $classInput;
    if ($class !== null && !isset($classes[$class])) {
        throw new SchoolScopeDenied();
    }
    $report = $view['report'];

    if ($period === null || $report['state'] === 'empty') {
        $state = 'empty';
    } elseif ($report['state'] !== 'ready') {
        $state = 'unavailable';
        http_response_code(503);
    } else {
        $breakdown = principal_period_breakdown($view, $class);
        $filtered = $grade !== null || $class !== null;
        $totals = $report['totals'];
        $figures = $filtered ? [
            'rate' => $breakdown['recorded'] ? $breakdown['attended'] / $breakdown['recorded'] : null,
            'attended' => $breakdown['attended'], 'absent' => $breakdown['absent'], 'late' => $breakdown['late'],
            'recorded' => $breakdown['recorded'], 'expected' => $breakdown['expected'],
            'missing' => $breakdown['expected'] - $breakdown['recorded'],
        ] : $totals + ['late' => $breakdown['late']];
        $dayFigures = $filtered ? array_map(static fn(array $d): array =>
            $d + ['rate' => $d['recorded'] ? $d['attended'] / $d['recorded'] : null], $breakdown['days']) : $report['days'];
        $state = $figures['recorded'] ? null : 'empty';
    }
    // Keep existing DR-18 requests reachable. Narrow the queue when the report is filtered.
    $requests = principal_waiting_requests($db, $context['school']);
    if ($grade !== null || $class !== null) {
        $ids = array_column($view['lessons'], 'class_ref', 'session_id');
        $requests = array_values(array_filter($requests, static fn(array $r): bool =>
            isset($ids[$r['session_id']]) && ($class === null || $ids[$r['session_id']] === $class)));
    }
} catch (SchoolScopeDenied) {
    http_response_code(403);
    $state = 'denied';
} catch (Throwable $error) {
    http_response_code(503);
    error_log('[principal] Attendance is unavailable (' . get_class($error) . ').');
    $state = 'unavailable';
}

$range = $period !== null ? principal_range_label($period['start_day'], $period['end_day']) : null;
$filterQuery = ['period' => $period['period_id'] ?? null, 'grade' => $grade];
$notice = principal_flash();
principal_page_start($context, 'Attendance', 'attendance', [
    'description' => $context['school_name'] . ($range === null ? '' : ', ' . $range),
    'alerts' => $notice === null ? [] : [['kind'=>'success','title'=>$notice]],
    'css' => ['css/bs2-principal-attendance.css'],
]);
?>
<div class="p03" data-p03>
  <template data-p03-loading>
    <?php ui_state(['kind'=>'loading','title'=>'Loading attendance','text'=>'Fetching marks for the selected period.']); ?>
    <div class="p03-skeleton" aria-hidden="true"><span></span><span></span></div>
  </template>
  <div data-p03-pending hidden></div>
  <div data-p03-content>
<?php if ($periods !== [] && $state !== 'denied'): ?>
    <form class="ui-card p03-filters" method="get" action="<?= bs2_e($url) ?>" data-p03-filters>
      <div class="p03-filters__fields">
<?php
$options = [];
foreach ($periods as $entry) {
    $options[$entry['period_id']] = principal_range_label($entry['start_day'], $entry['end_day']);
}
ui_select(['id'=>'period','name'=>'period','label'=>'Reporting period','options'=>$options,'selected'=>(string) $period['period_id']]);
ui_select(['id'=>'grade','name'=>'grade','label'=>'Grade','options'=>[''=>'All grades'] + $grades,
    'selected'=>(string) $grade,'disabled'=>$grades === []]);
ui_select(['id'=>'class','name'=>'class','label'=>'Class','options'=>[''=>'All classes'] + $classes,
    'selected'=>$class,'disabled'=>$classes === []]);
?>
      </div>
      <noscript><?php ui_button(['label'=>'Show','variant'=>'secondary','type'=>'submit']); ?></noscript>
      <p class="p03-filters__note"><?= bs2_icon_svg('clock', null, 16) ?><span>Rate counts Present and Late as attending. Lessons without marks are left out.</span></p>
    </form>
<?php endif; ?>
<?php if ($state !== null): ?>
    <?php ui_state(match ($state) {
        'denied' => ['kind'=>'denied','title'=>'You cannot open this page','text'=>'You can only see the schools you are responsible for.'],
        'empty' => ['kind'=>'empty','title'=>'No recorded attendance','text'=>'Nobody has marked attendance in this period.'],
        'unavailable' => ['kind'=>'unavailable','title'=>'Attendance unavailable','text'=>'We could not load the report. Try again in a few minutes.',
            'action'=>['href'=>principal_url('attendance', $filterQuery + ['class'=>$class]), 'label'=>'Try again']],
    }); ?>
    <?php if ($state === 'empty' && $requests !== []):
        // Waiting requests stay reachable when the period has no figures.
        ui_card_start(['title'=>'Correction requests','id'=>'requests','class'=>'p03-requests']);
        echo '<ul class="ui-list">';
        foreach ($requests as $request) {
            ui_list_row(['title'=>principal_person_name($request['firstName'], $request['surName']),
                'detail'=>principal_mark_label($request['previous_mark']).' to '.principal_mark_label($request['requested_mark']).' · '.bs2_class_label((string) $request['class_ref']).', '.$request['period_label'],
                'status'=>['kind'=>'warning','label'=>'Waiting'],
                'href'=>principal_url('lesson', ['session'=>$request['session_id'],'request'=>$request['correction_id']])]);
        }
        echo '</ul>';
        ui_card_end();
    endif; ?>
<?php elseif ($figures !== null): ?>
    <section class="ui-grid p03-metrics" aria-label="Attendance summary">
      <?php
      ui_metric(['label'=>'Attendance rate','value'=>bs2_percent($figures['rate']),'icon'=>'calendar-check',
          'detail'=>number_format($figures['attended']).' of '.number_format($figures['recorded']).' marks']);
      ui_metric(['label'=>'Absent','value'=>bs2_count($figures['absent']),'icon'=>'minus-circle','tone'=>'neutral',
          'detail'=>'Of '.number_format($figures['recorded']).' marks']);
      ui_metric(['label'=>'Late','value'=>bs2_count($figures['late']),'icon'=>'clock',
          'detail'=>$figures['late'] === null ? 'Not counted for this period' : 'Of '.number_format($figures['recorded']).' marks']);
      ui_metric(['label'=>'Not recorded','value'=>bs2_count($figures['missing']),'icon'=>'note','tone'=>'warning',
          'detail'=>'Of '.number_format($figures['expected']).' expected marks']);
      ?>
    </section>
    <div class="ui-grid p03-panels">
      <div class="ui-stack">
        <?php ui_card_start(['title'=>'Daily attendance','sub'=>'Present or late as a share of recorded marks','id'=>'daily-chart']); ?>
        <?php
        $rates = array_values(array_filter(array_column($dayFigures, 'rate'), static fn(?float $rate): bool => $rate !== null));
        $low = count($rates) > 1 && count(array_keys($rates, min($rates), true)) === 1 ? min($rates) : null;
        $bars = [];
        foreach ($dayFigures as $day => $figuresForDay) {
            $bars[] = ['label'=>(new DateTimeImmutable($day))->format('D'), 'ratio'=>$figuresForDay['rate'],
                'highlight'=>$low !== null && $figuresForDay['rate'] === $low];
        }
        ?>
        <div class="p03-chart<?= count($bars) > 7 ? ' p03-chart--wide' : '' ?>"><?php ui_column_chart(['bars'=>$bars,'table_visible'=>true]); ?></div>
        <table class="bs2-visually-hidden">
          <caption>Daily attendance, <?= bs2_e($range) ?></caption>
          <thead><tr><th scope="col">School day</th><th scope="col">Present or late</th><th scope="col">Recorded marks</th><th scope="col">Rate</th></tr></thead>
          <tbody>
          <?php foreach ($dayFigures as $day => $d): ?>
            <tr><th scope="row"><?= bs2_e(principal_day_label($day, 'long')) ?></th><td><?= number_format($d['attended']) ?></td>
              <td><?= number_format($d['recorded']) ?></td><td><?= bs2_e(bs2_percent($d['rate'])) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php ui_card_end(); ?>

        <?php ui_card_start(['title'=>$class === null ? 'By class' : 'Lessons of ' . $classes[$class],'id'=>'by-class',
            'sub'=>$class === null ? 'Choose a class to see its lessons and students' : 'Open a lesson to see its marks']); ?>
        <?php if ($view['lessons'] === []): ?>
          <?php ui_state(['kind'=>'unavailable','heading_level'=>3,'title'=>'Class figures are not available',
              'text'=>'This period was reviewed as daily records, without lesson details.']); ?>
        <?php elseif ($class === null): ?>
          <div class="ui-table-wrap p03-classes-table">
            <table class="ui-table" aria-labelledby="by-class-title">
              <thead><tr><th scope="col">Class</th><th scope="col" class="ui-num">Students</th><th scope="col" class="ui-num">Recorded marks</th><th scope="col" class="ui-num">Present or late</th><th scope="col" class="ui-num">Rate</th></tr></thead>
              <tbody>
              <?php foreach ($classes as $ref => $label): if (!isset($breakdown['classes'][$ref])) continue; $c = $breakdown['classes'][$ref]; ?>
                <tr><th scope="row"><a href="<?= bs2_e(principal_url('attendance', $filterQuery + ['class'=>$ref])) ?>"><?= bs2_e($label) ?></a></th>
                  <td class="ui-num"><?= number_format($c['students']) ?></td><td class="ui-num"><?= number_format($c['recorded']) ?></td>
                  <td class="ui-num"><?= number_format($c['attended']) ?></td><td class="ui-num ui-text-strong"><?= bs2_e(bs2_percent($c['rate'])) ?></td></tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <ul class="ui-list p03-classes-list">
          <?php foreach ($classes as $ref => $label): if (!isset($breakdown['classes'][$ref])) continue; $c = $breakdown['classes'][$ref];
              ui_list_row(['title'=>$label,'detail'=>bs2_percent($c['rate']).' · '.number_format($c['attended']).' of '.number_format($c['recorded']).' recorded marks',
                  'href'=>principal_url('attendance', $filterQuery + ['class'=>$ref])]);
          endforeach; ?>
          </ul>
        <?php else: ?>
          <ul class="ui-list">
          <?php foreach ($view['lessons'] as $lesson): if ($lesson['class_ref'] !== $class) continue;
              ui_list_row(['title'=>$lesson['label'].' · '.$lesson['period'],
                  'detail'=>principal_day_label($lesson['school_day'], 'long').' · '.count($lesson['roster']).' students',
                  'status'=>$lesson['state'] === 'finalized' ? ['kind'=>'success','label'=>'Saved'] : ['kind'=>'warning','label'=>'Not recorded'],
                  'href'=>principal_url('lesson', ['session'=>$lesson['session_id']])]);
          endforeach; ?>
          </ul>
        <?php endif; ?>
        <?php ui_card_end(); ?>
      </div>
      <div class="ui-stack p03-side">
        <?php
        // P-03 update (159:42720, DR-18): Correction requests is the first card on the right. Two requests are
        // shown; "See all requests" opens the full list on the same page.
        $allRequests = isset($_GET['requests']);
        $shownRequests = $allRequests ? $requests : array_slice($requests, 0, 2);
        $nr = count($requests);
        ui_card_start(['title'=>'Correction requests','id'=>'requests','class'=>'p03-requests',
            'sub'=>$nr === 0 ? '' : $nr.($nr === 1 ? ' request' : ' requests').' from teachers']);
        if ($requests === []):
            ui_state(['kind'=>'empty','heading_level'=>3,'title'=>'No requests waiting','text'=>'Requests from teachers appear here.']);
        else: ?>
          <ul class="ui-list">
          <?php foreach ($shownRequests as $request):
              ui_list_row(['title'=>principal_person_name($request['firstName'], $request['surName']),
                  'detail'=>principal_mark_label($request['previous_mark']).' to '.principal_mark_label($request['requested_mark']).' · '
                      .($classes[$request['class_ref']] ?? bs2_class_label((string) $request['class_ref'])).', '.$request['period_label'],
                  'status'=>['kind'=>'warning','label'=>'Waiting'],
                  'href'=>principal_url('lesson', ['session'=>$request['session_id'],'request'=>$request['correction_id']])]);
          endforeach; ?>
          </ul>
          <?php if (!$allRequests && $nr > 2): ?>
          <div class="ui-card__foot"><?php ui_link_button(['href'=>principal_url('attendance', array_filter(['period'=>$period['period_id'] ?? null,'grade'=>$grade,'class'=>$class,'requests'=>'all'], static fn($v): bool => $v !== null)).'#requests-title','label'=>'See all requests','variant'=>'secondary']); ?></div>
          <?php endif; ?>
        <?php endif;
        ui_card_end();
        $missing = $breakdown['missing'];
        $n = array_sum(array_column($missing, 'count'));
        $lessons = count($missing);
        ui_card_start(['title'=>'Not recorded','id'=>'not-recorded','sub'=>$n > 0
            ? number_format($n).($n === 1 ? ' mark' : ' marks').' in '.$lessons.($lessons === 1 ? ' lesson' : ' lessons') : '']);
        ?>
        <?php if ($view['lessons'] === []): ?>
          <p class="ui-text-muted">Lesson details are unavailable for this period.</p>
        <?php elseif ($missing === []): ?>
          <p class="ui-text-muted">Every lesson has saved marks.</p>
        <?php else: ?>
          <ul class="ui-list p03-missing">
          <?php foreach ($missing as $entry): $lesson = $entry['lesson']; ?>
            <li class="ui-list__row"><a class="ui-list__link" href="<?= bs2_e(principal_url('lesson', ['session'=>$lesson['session_id']])) ?>">
              <span class="ui-list__text"><strong><?= bs2_e(($classes[$lesson['class_ref']] ?? 'Class not recorded').' · '.$lesson['period']) ?></strong>
                <small><?= bs2_e(principal_day_label($lesson['school_day'], 'long').' · '.$entry['count'].($entry['count'] === 1 ? ' student' : ' students')) ?></small></span>
              <span class="p03-missing__chip"><?= bs2_icon_svg('minus-circle', null, 14) ?><?= number_format($entry['count']) ?> missing</span>
              <span class="ui-list__chevron"><?= bs2_icon_svg('chevron-right', null, 16) ?></span>
            </a></li>
          <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <?php ui_card_end(); ?>

        <?php ui_card_start(['title'=>'Absent three times or more','sub'=>'Counted in lessons, not days','id'=>'absences']); ?>
        <?php if ($view['lessons'] === []): ?>
          <p class="ui-text-muted">Student totals are unavailable for this period.</p>
        <?php elseif ($breakdown['absences'] === []): ?>
          <p class="ui-text-muted">No student was absent three times or more in this period.</p>
        <?php else: ?>
          <ul class="ui-list">
          <?php foreach ($breakdown['absences'] as $student):
              ui_list_row(['title'=>$student['name'],'detail'=>($classes[$student['class']] ?? 'Class not recorded').' · '.$student['count'].' absent marks in this period',
                  'href'=>principal_url('student', ['id'=>$student['student_id']]).'#attendance-title']);
          endforeach; ?>
          </ul>
        <?php endif; ?>
        <?php ui_card_end(); ?>
      </div>
    </div>
<?php endif; ?>
  </div>
</div>
<?php principal_page_end(['bs2-principal-attendance.js']); ?>
