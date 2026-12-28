<?php
declare(strict_types=1);
if (!defined('BS2_TEMPLATE')) {
    http_response_code(404);
    exit;
}

if (!$year) {
    ui_state(['kind'=>'empty','title'=>'No school year selected','text'=>'Create or select a school year to set its scale.',
        'action'=>['label'=>'School years','href'=>$base.'?view=years&school='.$school]]);
    return;
}
$yearId = (int)$year['year_id'];
$districtUrl = $url.'&scale=district&year='.$yearId;
$openYear = $year['status'] !== 'closed';
$approved = !empty($scale['approved_at']);
$canWrite = $openYear && !$approved && ($exception || $district);
$canApprove = $canWrite && $scale !== null;
$canAdd = $openYear && $eligible;
$inUse = $approved && $scale['effective_on'] <= date('Y-m-d')
    && date('Y-m-d') >= $year['begins'] && date('Y-m-d') <= $year['ends'];
$inherited = $exception && !$inUse && $defaultScale && $defaultScale['approved_at']
    && $defaultScale['effective_on'] <= date('Y-m-d') && date('Y-m-d') >= $year['begins'] && date('Y-m-d') <= $year['ends'];
$active = $inUse ? $scale : ($inherited ? $defaultScale : null);
$example = ['A'=>93,'A-'=>90,'B'=>83,'B-'=>80,'C'=>70,'D'=>60,'F'=>0];
$grades = $scale ? json_decode($scale['bands'],true,512,JSON_THROW_ON_ERROR) : $example;
$limits = [];
$last = 100;
foreach ($grades as $letter=>$start) {
    $limits[] = ['label'=>$letter,'minimum'=>$start,'end'=>$last];
    $last = (int)$start-1;
}
$prefix = $exception ? 'school-scale' : 'district-scale';
$saving = ($_POST['action'] ?? null) === $prefix.'-save';
if ($saving && $error && is_array($_POST['band_rows'] ?? null)) {
    $limits = array_slice(array_values($_POST['band_rows']),0,101);
}
if ($canWrite && count($limits)<101) {
    $limits[] = [];
}
$inputs = ['year'=>$yearId,'revision'=>admin_scale_revision($scale)];
$approval = is_string($_POST['approval'] ?? null) ? $_POST['approval'] : '';
$reason = is_string($_POST['reason'] ?? null) ? $_POST['reason'] : ($scale['reason'] ?? '');
$preview = [];
try {
    $preview = $canWrite ? academic_bands(['band_rows'=>array_map(static fn($row)=>[
        'label'=>(string)($row['label'] ?? ''),'minimum'=>(string)($row['minimum'] ?? '')],$limits)]) : $grades;
} catch (InvalidArgumentException) {
    $preview = [];
}
?>
<div class="schools-page school-scale">
    <form action="<?= bs2_e($base) ?>" method="get" class="scale-switch">
        <input type="hidden" name="view" value="schools">
        <input type="hidden" name="school" value="<?= $school ?>">
        <input type="hidden" name="scale" value="<?= $exception?'school':'district' ?>">
        <?php ui_select(['id'=>'scale-year','name'=>'year','label'=>'School year',
            'options'=>array_column($years,'year_name','year_id'),'selected'=>(string)$yearId]);
        ui_button(['type'=>'submit','label'=>'Show year','variant'=>'secondary']); ?>
    </form>
    <div class="ui-grid school-scale-grid">
        <div class="ui-stack">
            <?php ui_card_start(['title'=>'Letters','id'=>'scale-letters','sub'=>$scale ?
                'Change the start of a letter; the end follows by itself' :
                'Example values. Change the start of a letter; the end follows by itself']); ?>
            <?php if ($canWrite) { admin_school_post($scaleUrl,$school,$prefix.'-save',$inputs); } ?>
            <div class="school-fields">
                <?php
                ui_select(['id'=>'scale-format','label'=>'How grades are shown','options'=>['both'=>'Percentage and letter'],'disabled'=>true]);
                ui_select(['id'=>'scale-rounding','label'=>'Round percentages','options'=>['whole'=>'To a whole number'],'disabled'=>true]);
                if ($exception && $canWrite) {
                    ui_field(['id'=>'scale-reason','name'=>'reason','label'=>'Reason','required'=>true,'maxlength'=>240,'value'=>$reason]);
                } ?>
            </div>
            <table class="scale-table" aria-label="Grading thresholds">
                <thead><tr><th scope="col">Letter</th><th scope="col">Starts at</th><th scope="col">Ends at</th></tr></thead>
                <tbody>
                <?php foreach ($limits as $index=>$entry):
                    $letter = is_scalar($entry['label'] ?? null) ? (string)$entry['label'] : '';
                    $start = is_scalar($entry['minimum'] ?? null) ? (string)$entry['minimum'] : '';
                    ?>
                    <tr>
                        <td><?php if ($canWrite): ?>
                            <input aria-label="Letter <?= $index+1 ?>" name="band_rows[<?= $index ?>][label]" maxlength="10" value="<?= bs2_e($letter) ?>">
                        <?php else: ?><strong><?= bs2_e($letter) ?></strong><?php endif; ?></td>
                        <td><?php if ($canWrite): ?>
                            <label><input aria-label="Start percentage for row <?= $index+1 ?>" name="band_rows[<?= $index ?>][minimum]"
                                value="<?= bs2_e($start) ?>" type="number" min="0" max="100" step="1" inputmode="numeric">%</label>
                        <?php else: ?><?= bs2_e($start) ?>%<?php endif; ?></td>
                        <td><?= isset($entry['end']) ? 'up to '.(int)$entry['end'].'%' : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($canWrite): ?>
                <p class="scale-validation" role="status"></p>
                <button type="button" class="scale-more" hidden>Add letter</button>
                <div class="scale-bar">
                    <div><strong data-changes aria-live="polite">Draft scale</strong>
                        <small>Only an approved scale can be used.</small></div>
                    <?php ui_button(['label'=>'Save draft','type'=>'submit']); ?>
                </div>
                </form>
            <?php endif; ?>
            <?php ui_card_end();
            ui_card_start(['title'=>'How grades will look','id'=>'examples']); ?>
            <dl class="scale-preview" aria-live="polite">
                <?php foreach ([92,86,74,61] as $score): ?>
                    <div><dt>A score of <?= $score ?>%</dt>
                        <dd data-score="<?= $score ?>"><?= $score ?>% <?= bs2_e(admin_scale_letter($preview,$score)) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
            <?php ui_card_end(); ?>
        </div>
        <div class="ui-stack">
            <?php ui_card_start(['title'=>'Approval','id'=>'scale-approval']);
            ui_status($approved ? ['kind'=>'success','label'=>'Approved'] : ['kind'=>'warning','label'=>'Draft']); ?>
            <dl class="scale-facts">
                <div><dt>In use now</dt><dd><?= $active ? ($inUse ? 'Percentage and letter' : 'District scale') : 'Percentages only' ?></dd></div>
                <div><dt>Starts on</dt><dd><?= $approved ? bs2_e((new DateTimeImmutable($scale['effective_on']))->format('j F Y')) : 'Not set' ?></dd></div>
                <?php if ($approved): ?><div><dt>Approval document</dt><dd><?= bs2_e($scale['approval_ref']) ?></dd></div><?php endif; ?>
                <?php if ($exception && !$canWrite && $reason !== ''): ?><div><dt>Reason</dt><dd><?= bs2_e($reason) ?></dd></div><?php endif; ?>
            </dl>
            <p>Principals and teachers can read the scale. Old grades keep the scale that was in use when they were saved.</p>
            <?php if ($canApprove) {
                ui_link_button(['href'=>$scaleUrl.'&panel=approve','label'=>'Approve scale','variant'=>'secondary']);
            } elseif (!$openYear || $approved) { ?>
                <p>This version is read-only.</p>
            <?php } elseif (!$exception && !$district) { ?>
                <p>Only a district administrator can change this scale.</p>
            <?php }
            ui_card_end();
            ui_card_start(['title'=>'Exceptions for a school','id'=>'scale-exceptions','sub'=>'All other schools use the district scale']); ?>
            <ul class="ui-list">
                <?php foreach ($versions as $version) {
                    ui_list_row(['title'=>$version['schoolName'],'detail'=>'Own scale · from '.$year['year_name'],
                        'href'=>$base.'?view=schools&school='.(int)$version['schoolID'].'&scale=school&year='.$yearId,
                        'status'=>$version['approved_at'] ? ['kind'=>'success','label'=>'Approved'] : ['kind'=>'warning','label'=>'Draft']]);
                } ?>
            </ul>
            <?php if ($canAdd) {
                ui_link_button(['label'=>'Add an exception','href'=>$scaleUrl.'&panel=exception','variant'=>'secondary']);
            }
            ui_card_end(); ?>
        </div>
    </div>
</div>
<?php
if ($panel === 'approve' && $canApprove) {
    ui_dialog_start(['id'=>'approve-scale','title'=>'Approve scale','return'=>$scaleUrl]);
    if ($error) {
        ui_alert(['kind'=>'error','title'=>'Scale not approved','text'=>$error]);
    }
    admin_school_post($scaleUrl.'&panel=approve',$school,$prefix.'-approve',$inputs);
    ui_field(['id'=>'scale-approval-ref','name'=>'approval','label'=>'Approval document','value'=>$approval,'maxlength'=>96,'required'=>true]);
    $first = is_string($_POST['effective_on'] ?? null) ? $_POST['effective_on'] : '';
    ?>
    <label class="ui-field" for="scale-first-day"><span class="ui-field__label">First day</span>
        <input class="ui-field__control" name="effective_on" id="scale-first-day" type="date" required
            min="<?= bs2_e($year['begins']) ?>" max="<?= bs2_e($year['ends']) ?>" value="<?= bs2_e($first) ?>">
    </label>
    <p>Approved scales cannot be edited. Confirm the saved letters and start date.</p>
    <div class="ui-dialog__actions">
        <?php ui_link_button(['label'=>'Cancel','href'=>$scaleUrl,'variant'=>'secondary']);
        ui_button(['label'=>'Approve scale','type'=>'submit']); ?>
    </div></form>
    <?php ui_dialog_end();
} elseif ($panel === 'exception' && $canAdd) {
    ui_dialog_start(['id'=>'new-exception','title'=>'Add an exception','return'=>$scaleUrl]);
    if ($error) {
        ui_alert(['kind'=>'error','title'=>'Exception not added','text'=>$error]);
    }
    ?>
    <form method="post" action="<?= bs2_e($scaleUrl.'&panel=exception') ?>">
        <?php ui_csrf_input('csrf',account_csrf_token('academic-setup')); ?>
        <input type="hidden" name="action" value="school-exception-start">
        <?php
        ui_select(['id'=>'exception-school','name'=>'school','label'=>'School','options'=>$eligible,'selected'=>$school,'required'=>true]);
        ui_select(['id'=>'exception-year','name'=>'year','label'=>'School year','options'=>$openYears,'selected'=>$yearId,'required'=>true]);
        ui_field(['id'=>'exception-ref','name'=>'approval','label'=>'Approval document','placeholder'=>'Name or number','required'=>true,'maxlength'=>96,'value'=>$approval]);
        ui_field(['id'=>'exception-reason','name'=>'reason','label'=>'Reason','placeholder'=>'Why does this school need its own scale?',
            'required'=>true,'maxlength'=>240,'value'=>$reason]);
        ui_link_button(['label'=>'Cancel','href'=>$scaleUrl,'variant'=>'secondary']);
        ui_button(['label'=>'Add exception','type'=>'submit']); ?>
    </form>
    <?php ui_dialog_end();
}
