<?php
declare(strict_types=1);

if (!defined('BS2_TEMPLATE')) {
    http_response_code(404);
    exit;
}

if (!$scope && !$loadFailed) {
    shell_state(['kind'=>'denied', 'title'=>'You cannot open this page',
        'text'=>'Only administrators with access to this school can open it.',
        'action'=>['href'=>bs2_url('portal/v2/account-home.php'), 'label'=>'Go to dashboard']]);
    return;
}

$requests = $dashboard['requests'] ?? [];
$schoolPage = bs2_url('portal/v2/admin/academic-setup.php?view=schools');
$missing = $dashboard['missing'] ?? [];
$counts = $dashboard['counts'] ?? [];
$studentSchools = $dashboard['studentSchools'] ?? 0;
$metrics = [
    ['Schools', $dashboard['schools'] ?? null, count($missing).' '.(count($missing) === 1 ? 'needs' : 'need').' a principal', 'school'],
    ['Staff accounts', array_sum(array_intersect_key($counts, array_flip([ROLE_ADMIN, ROLE_PRINCIPAL, ROLE_TEACHER]))),
        'Principals, teachers, staff', 'people'],
    ['Family accounts', $counts[ROLE_PARENT] ?? 0, 'Parents', 'user'],
    ['Student accounts', $counts[ROLE_STUDENT] ?? 0, 'In '.$studentSchools.($studentSchools === 1 ? ' school' : ' schools'), 'graduation-cap'],
];
?>
<div class="ui-stack admin-overview">
    <section class="ui-grid admin-totals" aria-label="Account and school totals">
        <?php foreach ($metrics as [$label,$value,$detail,$icon]) {
            ui_metric(['label'=>$label, 'value'=>$dashboard === null ? 'Not available' : $value,
                'detail'=>$dashboard === null ? '' : $detail, 'icon'=>$icon]);
        } ?>
    </section>
    <div class="ui-grid admin-columns">
        <?php
        ui_card_start(['title'=>'Needs attention','id'=>'attention']);
        if ($dashboard === null) {
            ui_state(['kind'=>'unavailable','title'=>'Counts not available','text'=>'Users and Schools still work.',
                'action'=>['label'=>'Try again','href'=>$base.'?view=dashboard']]);
        } elseif (!$missing && !$dashboard['attention'] && !$requests) {
            ui_state(['kind'=>'empty','title'=>'Nothing needs attention','text'=>'All schools have a principal.']);
        } else {
            echo '<ul class="ui-list">';
            foreach ($missing as $id=>$name) {
                ui_list_row(['title'=>$name,'detail'=>'No principal. Nobody can approve family requests',
                    'status'=>['kind'=>'warning','label'=>'Needs a principal'],'href'=>$schoolPage.'&school='.(int)$id]);
            }
            foreach ($dashboard['attention'] as $id=>$item) {
                $invited = $item['date'] !== null;
                $detail = $roleLabels[$item['role']].', '.$item['schoolName'].'. ';
                $detail .= $invited ? 'Invited '.(new DateTimeImmutable($item['date']))->format('j F') : 'Cannot sign in';
                ui_list_row(['title'=>$item['name'] ?: 'Account','detail'=>$detail,
                    'href'=>$base.'?view=users&school='.$item['school'].'&account='.(int)$id,
                    'status'=>$invited ? ['kind'=>'info','label'=>'Invited'] : ['kind'=>'neutral','label'=>'Turned off','icon'=>'minus-circle']]);
            }
            foreach ($requests as $request) {
                ui_list_row(['title'=>$request['name'],
                    'detail'=>'Teacher, '.$request['schoolName'].'. Pending district review',
                    'href'=>$base.'?view=users&school='.$request['school'].'&invite=1','status'=>['kind'=>'warning','label'=>'Pending']]);
            }
            echo '</ul>';
        }
        ui_card_end();
        ?>
        <div class="ui-stack">
            <?php ui_card_start(['title'=>'What you can do','id'=>'actions']); ?>
            <ul class="ui-list">
                <?php
                ui_list_row(['title'=>'Users','detail'=>'Create accounts and turn them off','href'=>$base.'?view=users'.$schoolQuery]);
                ui_list_row(['title'=>'Schools','detail'=>'Add a school and choose its principal','href'=>$schoolPage.$schoolQuery]);
                ?>
            </ul>
            <?php ui_card_end();
            ui_card_start(['title'=>'What you cannot see here','id'=>'privacy']); ?>
            <p class="ui-card__sub">Grades, attendance and messages stay with the school.</p>
            <?php ui_card_end(); ?>
        </div>
    </div>
</div>
