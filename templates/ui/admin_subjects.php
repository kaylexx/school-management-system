<?php
declare(strict_types=1);
defined('BS2_TEMPLATE') || exit;

$missing = count(array_filter($filtered,static fn(array $item): bool =>
    $item['archived_at'] === null && empty($assigned[$item['subject_id']])));
$total = count($filtered);
?>
<form method="get" action="<?= bs2_e($actionUrl) ?>" class="subject-search">
    <div class="subject-query">
        <?php ui_field(['id'=>'q','label'=>'Search subjects','type'=>'search','placeholder'=>'Name or code','value'=>$query,'maxlength'=>100]); ?>
        <?= bs2_icon_svg('search') ?>
    </div>
    <div class="subject-filters" id="subject-filters">
            <?php ui_select(['id'=>'school','label'=>'School','options'=>$schools,'selected'=>$school]); ?>
            <?php ui_select(['id'=>'filter-grade','name'=>'grade','label'=>'Grade','options'=>['all'=>'All grades']+$grades,'selected'=>$gradeFilter ?? 'all']); ?>
            <?php ui_button(['label'=>'Show subjects','type'=>'submit','variant'=>'secondary']); ?>
    </div>
    <button class="subject-extra ui-btn ui-btn--secondary" type="button" aria-expanded="false" aria-controls="subject-filters" hidden><?= bs2_icon_svg('filter') ?> Filters</button>
    <noscript><?php ui_button(['label'=>'Search','type'=>'submit']); ?></noscript>
</form>
<div class="subject-loading" hidden><?php ui_state(['kind'=>'loading','title'=>'Loading subjects','text'=>'Fetching the list.']); ?></div>
<p class="subject-count" role="status"><?= $total ?> <?= $total===1?'subject':'subjects' ?>.<?= $missing ? ' '.$missing.($missing===1?' needs':' need').' a teacher' : '' ?></p>
<?php if (!$filtered):
    $empty = $query==='' && (!$subjects || $gradeFilter!==null);
    ui_state(['kind'=>$empty?'empty':'no_results','title'=>$empty?'No subjects in this grade yet':'No subject matches',
        'text'=>$empty?'Add the first subject.':'Check the name or clear the filters.',
        'action'=>$empty?null:['href'=>$base,'label'=>'Clear filters']]);
else: ?>
<div class="subject-list">
  <table role="table" aria-label="Subjects">
    <thead role="rowgroup"><tr role="row">
      <?php foreach (['Subject','Grade','Teacher','Credits','Status','Actions'] as $heading): ?>
        <th scope="col" role="columnheader"><?= $heading ?></th>
      <?php endforeach; ?>
    </tr></thead>
    <tbody role="rowgroup">
    <?php foreach ($filtered as $subject):
        $id = (int)$subject['subject_id'];
        $archived = $subject['archived_at'] !== null;
        $teacher = implode(', ',$assigned[$id] ?? []) ?: 'No teacher';
        $credits = (string)$subject['credits'];
        if (str_contains($credits,'.')) {
            $credits = rtrim(rtrim($credits,'0'),'.');
        }
    ?>
      <tr role="row">
        <th scope="row" role="rowheader"><?= bs2_e($subject['subject_name']) ?>
          <small><?= bs2_e($subject['subject_code']) ?><span> · <?= bs2_e($teacher) ?></span></small>
        </th>
        <td role="cell"><?= bs2_e((string)$subject['gradeName']) ?></td>
        <td role="cell"><?= bs2_e($teacher) ?></td>
        <td role="cell"><?= bs2_e($credits) ?></td>
        <td role="cell">
          <?php ui_status($archived ? ['kind'=>'neutral','label'=>'Archived'] :
              (empty($assigned[$id]) ? ['kind'=>'warning','label'=>'Needs a teacher'] : ['kind'=>'success','label'=>'In use'])); ?>
        </td>
        <td role="cell">
          <?php if (!$archived): ?>
            <a href="<?= bs2_e($return.'&subject='.$id) ?>" aria-label="Open <?= bs2_e($subject['subject_name']) ?>"><span>Open</span><?= bs2_icon_svg('chevron-right') ?></a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php if ($panel):
    $target = $return.($editing ? '&subject='.(int)$editing['subject_id'] : '&add=1');
    $back = $archive ? $target : $return;
    ui_dialog_start(['id'=>'subject-editor','title'=>$archive ? 'Archive '.$editing['subject_name'].'?' : ($editing?'Edit subject':'Add subject'),
        'return'=>$back,'text'=>$archive ? 'It will not be in lists for new work. Grades that are already saved stay.' : '']);
    $value = static fn(string $key,string $fallback):string=>is_string($_POST[$key] ?? null) ? $_POST[$key] : $fallback;
?>
  <form class="subject-editor" method="post" action="<?= bs2_e($target.($archive?'&archive=1':'')) ?>">
    <?php ui_csrf_input('csrf',account_csrf_token('academic-subject')); ?>
    <input type="hidden" name="school" value="<?= (int)$school ?>">
    <input type="hidden" name="action" value="<?= $archive?'archive':($editing?'update':'create') ?>">
    <?php if ($editing): ?><input type="hidden" name="subject" value="<?= (int)$editing['subject_id'] ?>"><?php endif; ?>
    <?php if ($error!==null) { ui_alert(['kind'=>'error','title'=>'Subject not saved','text'=>$error]); } ?>
    <?php if (!$archive): ?>
      <?php ui_select(['id'=>'subject-school','label'=>'School','options'=>[$school=>$schools[$school]],'selected'=>$school,'disabled'=>true]); ?>
      <?php ui_field(['id'=>'name','label'=>'Subject name','required'=>true,'maxlength'=>100,'value'=>$value('name',$editing['subject_name'] ?? '')]); ?>
      <div class="subject-pair">
        <?php ui_field(['id'=>'code','label'=>'Code','required'=>true,'maxlength'=>10,'value'=>$value('code',$editing['subject_code'] ?? '')]); ?>
        <?php if ($grades):
            ui_select(['id'=>'grade','label'=>'Grade','required'=>true,'options'=>$grades,'placeholder'=>'Choose a grade',
                'selected'=>auth_positive_id($_POST['grade'] ?? null) ?? $editing['catalogue_grade_id'] ?? $gradeFilter]);
        else: ?>
          <p>Add a grade in Grades and classes first.</p>
        <?php endif; ?>
      </div>
      <?php ui_field(['id'=>'credits','label'=>'Credits','required'=>true,'inputmode'=>'decimal','value'=>$value('credits',(string)($editing['credits'] ?? '1'))]); ?>
      <?php ui_alert(['kind'=>'info','title'=>'The principal assigns the teacher',
          'text'=>empty($assigned[$editId]) ? 'The subject is listed as “Needs a teacher” until then.' : implode(', ',$assigned[$editId])]); ?>
    <?php endif; ?>
    <div class="subject-actions">
      <?php if ($editing && !$archive) {
          ui_link_button(['label'=>'Archive subject','href'=>$target.'&archive=1','variant'=>'quiet']);
      }
      ui_link_button(['label'=>$archive?'Keep subject':'Cancel','href'=>$back,'variant'=>'secondary']);
      ui_button(['type'=>'submit','label'=>$archive?'Archive subject':($editing?'Save':'Add subject'),
          'variant'=>$archive?'danger':'primary','disabled'=>!$archive && !$grades]); ?>
    </div>
  </form>
  <?php ui_dialog_end(); ?>
<?php elseif ($editId!==null): ?>
  <?php shell_state(['kind'=>'not_found','title'=>'Subject unavailable','text'=>'Choose a current subject in this school.']); ?>
<?php endif; ?>
<script src="<?= bs2_e(bs2_asset('js/bs2-portal.js')) ?>" defer></script>
<script src="<?= bs2_e(bs2_asset('js/bs2-admin-subjects.js')) ?>" defer></script>
