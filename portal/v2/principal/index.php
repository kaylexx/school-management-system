<?php
declare(strict_types=1);

// P-01 Dashboard: Figma 107:180 (desktop), 107:292 (tablet), 116:9065 (mobile), Notes 116:9739.
require_once dirname(__DIR__, 3).'/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3).'/portal/lib/principal_attendance.php';

principal_precheck();
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
$context = principal_context(require_role(ROLE_PRINCIPAL));
$database = $context['db'];
$periods = [];
$period = $report = $state = null;
$requested = $_GET['period'] ?? null;
try {
    $periods = principal_periods($database, $context['school']);
    $period = principal_pick_period($periods, $requested);
    if ($requested !== null && ($period === null || auth_positive_id($requested) !== (int)$period['period_id'])) {
        throw new SchoolScopeDenied();
    }
    $report = principal_period_view($database, $context, $period)['report'];
    if ($period === null) {
        $state = 'unreviewed';
    } elseif ($report['state'] === 'empty' || ($report['state'] === 'ready' && $report['totals']['recorded'] === 0)) {
        $state = 'empty';
    } elseif ($report['state'] !== 'ready') {
        http_response_code(503);
        $state = 'unavailable';
    }
} catch (SchoolScopeDenied) {
    http_response_code(404);
    $state = 'denied';
} catch (Throwable) {
    http_response_code(503);
    error_log('[principal] Reviewed dashboard figures unavailable.');
    $state = 'unavailable';
}

$tools = static function () use ($periods, $period, $state): void {
    if ($periods === [] || $state === 'denied') {
        return;
    }
    $options = [];
    foreach ($periods as $option) {
        $options[(string)$option['period_id']] = principal_range_label($option['start_day'], $option['end_day']);
    }
    ?>
    <form class="p01-period" data-principal-period method="get" action="<?= bs2_e(principal_url('dashboard')) ?>">
        <div class="p01-period__select<?= count($options) === 1 ? ' p01-period__select--single' : '' ?>">
            <?php ui_select(['id'=>'period','name'=>'period','label'=>'Reporting period','options'=>$options,'selected'=>(string)($period['period_id'] ?? '')]); ?>
            <span class="p01-period__icon" aria-hidden="true"><?= bs2_icon_svg('calendar', null, 18) ?></span>
        </div>
        <span data-principal-period-submit><?php ui_button(['label'=>'Show','variant'=>'secondary','type'=>'submit']); ?></span>
    </form>
    <?php
};
principal_page_start($context, 'Principal Dashboard', 'dashboard', [
    'description'=>'Weekly attendance and recording coverage for '.$context['school_name'].'.',
    'tools'=>$tools,
    'css'=>['css/bs2-principal-dashboard.css'],
]);
?>
<div data-principal-dashboard>
    <template data-principal-dashboard-loading>
        <?php ui_state(['kind'=>'loading','title'=>'Loading attendance','text'=>'Fetching attendance for the selected reporting period.']); ?>
        <div class="p01-skeleton" aria-hidden="true"><span></span><span></span></div>
    </template>
    <div data-principal-dashboard-pending hidden></div>
    <div data-principal-dashboard-content>
<?php if ($state !== null): ?>
    <?php
    shell_state(match ($state) {
        'denied' => ['kind'=>'denied','title'=>'You cannot open this page',
            'text'=>'It may not exist, or your account may not have access.',
            'action'=>['href'=>principal_url('dashboard'),'label'=>'Go to dashboard']],
        'empty' => ['kind'=>'empty','title'=>'No recorded attendance','text'=>'There are no recorded marks for the selected period.'],
        'unavailable' => ['kind'=>'unavailable','title'=>'Attendance unavailable',
            'text'=>'Reporting data is unavailable for the selected school and period.',
            'action'=>['href'=>principal_url('dashboard', ['period'=>$period['period_id'] ?? null]),'label'=>'Try again']],
        default => ['kind'=>'empty','title'=>'No reviewed attendance yet',
            'text'=>'Figures appear after the district office reviews a closed reporting period for your school.'],
    });
    ?>
<?php else: ?>
    <?php
    $totals = $report['totals'];
    $days = $report['days'];
    $rates = array_filter(array_column($days, 'rate'), static fn($rate): bool => $rate !== null);
    $lowest = null;
    if ($rates !== [] && min($rates) < max($rates)) {
        $minimum = min($rates);
        $lowestDates = array_keys(array_filter($days, static fn(array $day): bool => $day['rate'] === $minimum));
        if (count($lowestDates) === 1) {
            $lowest = $lowestDates[0];
        }
    }
    $bars = [];
    foreach ($days as $date => $figures) {
        $bars[] = ['label'=>(new DateTimeImmutable($date))->format('D'), 'ratio'=>$figures['rate'], 'highlight'=>$date === $lowest];
    }
    $range = principal_range_label($period['start_day'], $period['end_day']);
    $legend = static function (): void {
        echo '<span class="p01-legend"><span aria-hidden="true"></span>Lowest day</span>';
    };
    ?>
    <div class="ui-grid p01-top">
        <?php ui_card_start(['title'=>'Attendance overview','id'=>'overview','class'=>'p01-overview']); ?>
        <?php
        ui_feature_metric(['label'=>'Weekly attendance rate','value'=>bs2_percent($totals['rate']),
            'detail'=>number_format($totals['attended']).' of '.number_format($totals['recorded']).' recorded marks']);
        ?>
        <div class="ui-meter">
            <p class="ui-meter__head p01-coverage"><span>Recording coverage</span><span class="p01-coverage__value"><?= bs2_e(number_format($totals['recorded']).' / '.number_format($totals['expected'])) ?></span></p>
            <div class="ui-meter__track" aria-hidden="true"><span class="ui-pct-<?= (int) round($totals['coverage'] * 100) ?>"></span></div>
            <p class="p01-coverage__text"><?= bs2_e(number_format($totals['recorded']).' of '.number_format($totals['expected']).' expected marks recorded.') ?></p>
            <p class="ui-meter__note">Missing marks are excluded from the rate.</p>
        </div>
        <?php ui_card_end(); ?>

        <section class="p01-metrics" aria-label="Attendance marks">
            <?php
            ui_metric(['label'=>'Absent marks','value'=>bs2_count($totals['absent']),'icon'=>'minus-circle',
                'detail'=>'Of '.number_format($totals['recorded']).' recorded marks']);
            ui_metric(['label'=>'Missing marks','value'=>bs2_count($totals['missing']),'icon'=>'note','tone'=>'warning',
                'detail'=>'Of '.number_format($totals['expected']).' expected marks']);
            ?>
        </section>

        <?php ui_card_start(['title'=>'Daily attendance','sub'=>'Present or late as a share of recorded marks','id'=>'daily-chart',
            'class'=>'p01-daily','aside'=>$lowest === null ? null : $legend]); ?>
        <figure class="p01-chart" aria-labelledby="daily-chart-title">
            <figcaption class="bs2-visually-hidden">Daily attendance, <?= bs2_e($range) ?>. The Daily records table gives the same values.</figcaption>
            <?php ui_column_chart(['bars'=>$bars,'table_visible'=>true]); ?>
        </figure>
        <?php if ($lowest !== null): ?><div class="p01-legend--mobile"><?php $legend(); ?></div><?php endif; ?>
        <?php ui_card_end(); ?>
    </div>

    <div class="ui-grid p01-bottom">
        <?php ui_card_start(['title'=>'Daily records','id'=>'daily-records','class'=>'p01-records',
            'aside'=>static fn() => print(bs2_e(count($days).(count($days) === 1 ? ' school day' : ' school days')))]); ?>
        <div class="ui-table-wrap">
            <table class="ui-table">
                <caption class="bs2-visually-hidden">Attendance by school day, <?= bs2_e($range) ?></caption>
                <thead><tr><th scope="col">School day</th><th scope="col" class="ui-num p01-table-wide">Present or late</th>
                    <th scope="col" class="ui-num p01-table-wide">Recorded marks</th><th scope="col" class="ui-num p01-table-compact">Present / recorded</th>
                    <th scope="col" class="ui-num">Rate</th></tr></thead>
                <tbody>
                <?php foreach ($days as $date => $figures): ?>
                    <?php $day = new DateTimeImmutable($date); ?>
                    <tr<?= $date === $lowest ? ' class="ui-row--exception"' : '' ?>>
                        <th scope="row"><span class="p01-day--long"><?= bs2_e($day->format('l · j M')) ?></span><span class="p01-day--short" aria-hidden="true"><?= bs2_e($day->format('D · j M')) ?></span>
                            <?php if ($date === $lowest): ?><span class="bs2-visually-hidden"> (lowest)</span><?php endif; ?></th>
                        <td class="ui-num p01-table-wide"><?= $figures['recorded'] === 0 ? '—' : bs2_e(number_format($figures['attended'])) ?></td>
                        <td class="ui-num p01-table-wide"><?= bs2_e(number_format($figures['recorded'])) ?></td>
                        <td class="ui-num p01-table-compact"><?= $figures['recorded'] === 0 ? '—' : bs2_e(number_format($figures['attended']).' / '.number_format($figures['recorded'])) ?></td>
                        <td class="ui-num p01-rate"><?= $figures['rate'] === null ? '—' : '<strong>'.bs2_e(bs2_percent($figures['rate'])).'</strong>' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php ui_card_end(); ?>

        <?php ui_card_start(['title'=>'Week in review','id'=>'week-review','class'=>'p01-review']); ?>
        <?php if ($lowest !== null): ?>
            <div class="ui-insight">
                <p class="ui-insight__label p01-insight-label"><?= bs2_icon_svg('clock', null, 16) ?><span>Lowest recorded day</span></p>
                <p class="ui-insight__value"><?= bs2_e(bs2_percent($days[$lowest]['rate'])) ?></p>
                <p class="ui-text-strong"><?= bs2_e((new DateTimeImmutable($lowest))->format('l, j F')) ?></p>
                <p class="ui-text-muted"><?= bs2_e(number_format($days[$lowest]['attended'])) ?> present or late out of <?= bs2_e(number_format($days[$lowest]['recorded'])) ?> recorded marks.</p>
            </div>
        <?php else: ?>
            <div class="ui-insight ui-insight--neutral">
                <p class="ui-insight__label">Daily rates</p>
                <p><?= count($rates) === 1 ? 'One day has a recorded attendance rate.' : 'There is no single lowest recorded day.' ?></p>
            </div>
        <?php endif; ?>
        <p class="ui-text-strong"><?= $totals['missing'] === 0 ? 'Every expected mark is recorded.'
            : bs2_e(ucfirst(principal_number_words($totals['missing'])).' expected '.($totals['missing'] === 1 ? 'mark is' : 'marks are').' missing.') ?></p>
        <p class="ui-text-muted">Review attendance for the selected reporting period.</p>
        <a class="ui-btn ui-btn--primary ui-btn--block" href="<?= bs2_e(principal_url('attendance',['period'=>$period['period_id']])) ?>">
            <span class="ui-btn__label">View attendance</span><?= bs2_icon_svg('arrow-right', null, 18) ?>
        </a>
        <?php ui_card_end(); ?>
    </div>
<?php endif; ?>
    </div>
</div>
<?php principal_page_end(['bs2-principal-dashboard.js']); ?>