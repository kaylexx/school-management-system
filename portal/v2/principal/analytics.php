<?php
declare(strict_types=1);

// P-02 Analytics: Figma 120:30125 (desktop), 120:30965 (mobile), 120:31466 (notes).
require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_analytics.php';

principal_precheck();
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
$context = principal_context(require_role(ROLE_PRINCIPAL));
$filters = [];
$invalid = false;
foreach (['grade', 'class', 'subject'] as $filter) {
    $raw = $_GET[$filter] ?? '';
    $filters[$filter] = auth_positive_id($raw);
    $invalid = $invalid || ($raw !== '' && $filters[$filter] === null);
}
$report = null;
$state = null;
try {
    $report = principal_analytics($context['db'], $context, $filters);
    if ($invalid || !empty($report['invalid'])) {
        http_response_code(404);
        $state = 'no_results';
    } elseif ($report['year'] === null || ($report['score_count'] === 0 && $report['missing'] === 0)) {
        $state = 'no_results';
    }
} catch (SchoolScopeDenied) {
    http_response_code(404);
    $state = 'denied';
} catch (Throwable $error) {
    http_response_code(503);
    error_log('[principal] Analytics unavailable (' . get_class($error) . ').');
    $state = 'unavailable';
}
$url = principal_url('analytics');
$description = ($report['year'] ?? null) !== null
    ? 'Grades, school year ' . $report['year']['year_name'] . ', up to ' . (new DateTimeImmutable(grade_today()))->format('j F Y')
    : '';
principal_page_start($context, 'Analytics', 'analytics', [
    'description'=>$description, 'css'=>['css/bs2-principal-analytics.css'],
]);
$amount = static fn(int $n, string $one, string $many): string => number_format($n) . ' ' . ($n === 1 ? $one : $many);
$percent = static fn(?float $n): string => $n === null ? '—' : number_format($n) . '%';
?>
<div class="p02" data-principal-analytics>
    <template data-analytics-loading>
        <?php ui_state(['kind'=>'loading','title'=>'Loading grades','text'=>'Counting scores for the selected classes.']); ?>
    </template>
    <div data-analytics-pending hidden></div>
    <div data-analytics-content>
        <?php if ($report !== null): ?>
            <form class="ui-card p02-filter" action="<?= bs2_e($url) ?>" method="get" aria-label="Filter analytics" data-analytics-filters>
                <div class="p02-filter__fields">
                    <?php foreach (['grade'=>['Grade','All grades'], 'class'=>['Class','All classes'], 'subject'=>['Subject','All subjects']] as $filter => [$label, $all]): ?>
                        <?php ui_select(['id'=>'p02-'.$filter, 'name'=>$filter, 'label'=>$label,
                            'options'=>[''=>$all] + $report['options'][$filter],
                            'selected'=>(string)($filters[$filter] ?? '')]); ?>
                    <?php endforeach; ?>
                </div>
                <noscript><?php ui_button(['label'=>'Apply filters','variant'=>'secondary','type'=>'submit']); ?></noscript>
                <?php if ($state === null): ?>
                    <p class="p02-filter__note"><?= bs2_icon_svg('clock', null, 16) ?>
                        <span><?= bs2_e('Based on ' . $amount($report['score_count'], 'score', 'scores') . '. '
                            . $amount($report['missing'], 'piece', 'pieces') . ' of work ' . ($report['missing'] === 1 ? 'is' : 'are') . ' not graded yet.') ?></span></p>
                <?php endif; ?>
            </form>
        <?php endif; ?>

        <?php if ($state !== null): ?>
            <?php shell_state(match ($state) {
                'no_results' => ['kind'=>'no_results','title'=>'No grades for this choice','text'=>'Choose another class or subject.',
                    'action'=>['href'=>$url,'label'=>'Clear filters']],
                'denied' => ['kind'=>'denied','title'=>'Analytics not available','text'=>'You do not have access to these grades.'],
                'unavailable' => ['kind'=>'unavailable','title'=>'Analytics not available','text'=>'We could not load the grades. Try again in a few minutes.',
                    'action'=>['href'=>principal_url('analytics', $filters),'label'=>'Try again']],
            }); ?>
        <?php else: ?>
            <?php $support = $report['support']; $below = count($support); ?>
            <section class="ui-grid p02-metrics" aria-label="Grade summary">
                <?php
                ui_metric(['label'=>'Average score','value'=>$percent($report['average']), 'icon'=>'chart',
                    'detail'=>$amount($report['score_count'], 'score', 'scores')]);
                ui_metric(['label'=>'Students with grades','value'=>number_format($report['graded']),'icon'=>'people',
                    'detail'=>'Of '.$amount($report['student_count'], 'student', 'students')]);
                ui_metric(['label'=>'Not graded yet','value'=>number_format($report['missing']),'icon'=>'note',
                    'detail'=>'In '.$amount($report['incomplete'], 'assignment', 'assignments')]);
                ui_metric(['label'=>'Below 70%','value'=>$report['graded'] >= REPORT_MIN_GROUP ? number_format($below) : '—',
                    'icon'=>'alert-triangle','detail'=>'Of '.$amount($report['graded'], 'student', 'students')]);
                ?>
            </section>
            <div class="ui-grid p02-panels">
                <div class="ui-stack p02-panels__main">
                    <?php ui_card_start(['title'=>'Grade distribution','id'=>'p02-distribution',
                        'sub'=>$amount($report['graded'], 'student', 'students').' with at least one grade']); ?>
                    <?php if ($report['graded'] === 0): ?>
                        <?php ui_state(['kind'=>'empty','title'=>'No graded work yet','text'=>'Scores will appear here after approval.','heading_level'=>3]); ?>
                    <?php elseif ($report['graded'] < REPORT_MIN_GROUP): ?>
                        <?php ui_state(['kind'=>'empty','title'=>'Too few students to show a chart','heading_level'=>3,
                            'text'=>'The distribution is hidden for fewer than 5 students, so nobody can be recognised.']); ?>
                    <?php elseif ($report['bands'] === []): ?>
                        <?php ui_state(['kind'=>'unavailable','title'=>'No approved grading scale','heading_level'=>3,
                            'text'=>'The grade distribution appears once the grading scale is approved.']); ?>
                    <?php else: ?>
                        <table class="p02-distribution" aria-labelledby="p02-distribution-title">
                            <thead class="bs2-visually-hidden"><tr><th scope="col">Grade band</th><th scope="col">Students and share</th></tr></thead>
                            <tbody>
                            <?php $upper = null; foreach ($report['bands'] as $label => $lower):
                                $count = $report['distribution'][$label];
                                $share = (int) round($count * 100 / $report['graded']);
                                $range = $upper === null ? $lower.' and over' : ((float) $lower === 0.0 ? 'below '.$upper : $lower.' to '.($upper - 1)); ?>
                                <tr><th scope="row"><?= bs2_e($label . ' · ' . $range) ?></th>
                                    <td><div class="p02-distribution__entry">
                                        <span class="p02-distribution__track" aria-hidden="true"><span class="ui-pct-<?= $share ?>"></span></span>
                                        <strong><?= bs2_e(number_format($count)) ?><span class="p02-distribution__unit"><?= $count === 1 ? ' student' : ' students' ?></span><?= bs2_e(' (' . $share . '%)') ?></strong>
                                    </div></td></tr>
                            <?php $upper = $lower; endforeach; ?>
                            </tbody>
                        </table>
                        <p class="p02-scale"><?= bs2_e('Scale in use: '.implode(', ', array_keys($report['bands'])).'. The district or school administration sets the scale.') ?></p>
                    <?php endif; ?>
                    <?php ui_card_end(); ?>

                    <?php ui_card_start(['title'=>'By subject','id'=>'p02-subjects']); ?>
                    <div class="ui-table-wrap p02-subjects-table"><table class="ui-table p02-subjects" aria-labelledby="p02-subjects-title">
                        <thead><tr><th scope="col">Subject</th><th scope="col" class="ui-num">Assignments</th>
                            <th scope="col" class="ui-num">Average</th><th scope="col" class="ui-num">Not graded yet</th></tr></thead>
                        <tbody>
                        <?php foreach ($report['groups'] as $row): ?>
                            <tr><th scope="row"><?= bs2_e($row['name']) ?>
                                    <?php if ($row['teachers'] !== []): ?><small><?= bs2_e(implode(', ', array_keys($row['teachers']))) ?></small><?php endif; ?></th>
                                <td class="ui-num"><?= number_format($row['assignments']) ?></td>
                                <td class="ui-num ui-text-strong"><?= bs2_e($percent($row['mean'])) ?></td>
                                <td class="ui-num"><?= number_format($row['missing']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                    <ul class="p02-subjects-list" aria-labelledby="p02-subjects-title">
                        <?php foreach ($report['groups'] as $row): ?>
                            <li><strong><?= bs2_e($row['name']) ?></strong>
                                <small><?= bs2_e(($row['mean'] === null ? 'Average unavailable' : 'Average '.$percent($row['mean']))
                                    .' · '.$amount($row['assignments'], 'assignment', 'assignments')
                                    .' · '.number_format($row['missing']).' not graded yet') ?></small></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php ui_card_end(); ?>
                </div>
                <div class="ui-stack p02-panels__aside">
                    <?php ui_card_start(['title'=>'Students to support','sub'=>'Average below 70%','id'=>'p02-support']); ?>
                    <?php if ($below === 0): ?>
                        <p class="ui-text-muted"><?= $report['graded'] < REPORT_MIN_GROUP ? 'Too few students to show this list.' : 'No students average below 70%.' ?></p>
                    <?php else: ?>
                        <?php $all = ($_GET['support'] ?? '') === 'all'; ?>
                        <ul class="p02-support">
                            <?php foreach (array_slice($support, 0, $all ? $below : 3) as $student): ?>
                                <li><a href="<?= bs2_e(principal_url('student', ['id'=>$student['id']])) ?>">
                                    <span><strong><?= bs2_e($student['name']) ?></strong><small><?= bs2_e('Class '.$student['class'].' · '.$percent($student['average']).' average') ?></small></span>
                                    <?= bs2_icon_svg('chevron-right', null, 18) ?>
                                </a></li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if ($below > 3): ?>
                            <?php ui_link_button(['href'=>principal_url('analytics', $filters + ['support'=>$all ? null : 'all']).'#p02-support',
                                'label'=>$all ? 'Show fewer students' : 'See all '.number_format($below).' students','variant'=>'secondary','block'=>true]); ?>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php ui_card_end(); ?>

                    <?php ui_card_start(['title'=>'How this is counted','id'=>'p02-method']); ?>
                    <dl class="p02-method">
                        <div><dt>Average</dt><dd>All scores, equal weight</dd></div>
                        <div><dt>Students counted</dt><dd>At least one score</dd></div>
                        <div><dt>Last updated</dt><dd><?= $report['updated'] === null ? '—' : bs2_e((new DateTimeImmutable(
                            $report['updated'], new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j M Y, g:i A')) ?></dd></div>
                    </dl>
                    <?php ui_card_end(); ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php principal_page_end(['bs2-principal-analytics.js']); ?>
