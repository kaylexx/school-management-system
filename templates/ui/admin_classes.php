<?php
declare(strict_types=1);
defined('BS2_TEMPLATE') || exit;

$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']),0,60) : '';
$grade = auth_positive_id($_GET['grade_filter'] ?? null);
$yearFilter = $chosen ?? $defaultYear;
$status = in_array($_GET['status_filter'] ?? null,['active','archived','closed'],true) ? $_GET['status_filter'] : '';
$visible = [];
$totals = [];
$now = new DateTimeImmutable('now');
$day = $now->format('Y-m-d');
$teachers = admin_class_teachers($db,$actor,$school);
foreach ($classes as $row) {
    $state = $row['archived_at'] ? 'archived' : ($row['status']==='closed' ? 'closed' : 'active');
    if (($yearFilter && (int)$row['year_id'] !== $yearFilter) || ($status && $state !== $status)) {
        continue;
    }
    $gid = (int)$row['grade_id'];
    $totals[$gid] = ($totals[$gid] ?? 0)+1;
    if (($grade && $gid !== $grade) || ($search !== '' && mb_stripos($row['class_name'],$search)===false)) {
        continue;
    }
    $id = (int)$row['class_id'];
    $count = null;
    if ($state==='active' && $row['status']==='current' && $day >= $row['begins'] && $day <= $row['ends']) {
        try {
            $count = count(academic_class_roster_on($db,$school,$id,$day,$now));
        } catch (SchoolStateConflict) {
            // An unresolved roster cannot be reported as empty.
        }
    }
    $row['count'] = $count;
    $row['teacher'] = $teachers[$id] ?? 'Not chosen';
    $row['editable'] = $state==='active';
    $row['badge'] = match ($state) {
        'closed'=>'Closed year', 'archived'=>'Archived',
        default=>match ($count) {0=>'No students yet', null=>'Count unavailable', default=>'In use'},
    };
    $visible[] = $row;
}
$filters = array_filter(['q'=>$search,'grade_filter'=>$grade,'year_filter'=>$yearFilter,'status_filter'=>$status],static fn($v)=>$v!==null && $v!=='');
$return = $url.($filters ? '&'.http_build_query($filters) : '');
$gradeCount = count(array_unique(array_column($visible,'grade_id')));
$classesLabel = static fn(int $n):string=>$n.($n===1?' class':' classes');
?>
<form class="class-search" method="get" action="<?= bs2_e($base) ?>">
  <input type="hidden" name="view" value="classes">
  <div class="class-query">
    <?php ui_field(['id'=>'q','label'=>'Search classes','placeholder'=>'Class name','type'=>'search','value'=>$search,'maxlength'=>60]); ?>
    <?= bs2_icon_svg('search') ?>
  </div>
  <div class="class-filters" id="class-filters">
      <?php ui_select(['id'=>'school','label'=>'School','options'=>$schools,'selected'=>$school]); ?>
      <?php ui_select(['id'=>'grade_filter','label'=>'Grade','options'=>[''=>'All grades']+$gradeOptions,'selected'=>$grade]); ?>
      <?php ui_select(['id'=>'year_filter','label'=>'School year','options'=>$yearOptions ?: [''=>'No school years'],'selected'=>$yearFilter]); ?>
      <?php ui_select(['id'=>'status_filter','label'=>'Status','options'=>[''=>'All','active'=>'Active','archived'=>'Archived','closed'=>'Closed year'],'selected'=>$status]); ?>
      <?php ui_button(['type'=>'submit','label'=>'Show classes','variant'=>'secondary']); ?>
  </div>
  <button class="class-extra ui-btn ui-btn--secondary" type="button" aria-expanded="false" aria-controls="class-filters" hidden><?= bs2_icon_svg('filter') ?> Filters</button>
  <noscript><?php ui_button(['type'=>'submit','label'=>'Search']); ?></noscript>
</form>
<p class="class-summary"><?= $classesLabel(count($visible)) ?> in <?= $gradeCount ?> <?= $gradeCount===1?'grade':'grades' ?></p>
<?php if ($visible): ?>
<div class="class-list">
  <table role="table" aria-label="Classes">
    <thead role="rowgroup"><tr role="row">
      <?php foreach (['Class','Grade','Class teacher','Students','Status','Actions'] as $heading): ?>
      <th role="columnheader" scope="col"><?= $heading ?></th>
      <?php endforeach; ?>
    </tr></thead>
    <tbody role="rowgroup">
    <?php foreach ($visible as $row):
        $id = (int)$row['class_id'];
        $students = $row['count'] ?? 'Not available';
        $detail = !isset($teachers[$id]) ? 'class teacher not chosen' :
            ($row['count']===null ? 'count unavailable' : $students.($students===1?' student':' students'));
    ?>
      <tr role="row">
        <th role="rowheader" scope="row"><span class="class-phone">Class </span><?= bs2_e($row['class_name']) ?>
          <small class="class-phone"><?= bs2_e($row['grade_name'].' · '.$detail) ?></small>
        </th>
        <td role="cell"><?= bs2_e($row['grade_name']) ?></td>
        <td role="cell"><?= bs2_e($row['teacher']) ?></td>
        <td role="cell"><?= bs2_e((string)$students) ?></td>
        <td role="cell"><?php ui_status(['label'=>$row['badge'],'kind'=>match ($row['badge']) {'In use'=>'success','No students yet'=>'info',default=>'neutral'}]); ?></td>
        <td role="cell">
          <?php if ($row['editable']): ?>
          <a href="<?= bs2_e($return.'&class='.$id) ?>" aria-label="Open class <?= bs2_e($row['class_name']) ?>"><span>Open</span><?= bs2_icon_svg('chevron-right') ?></a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php else:
    if (!$classes && !$grade && !$status && $search==='') {
        shell_state(['kind'=>'empty','title'=>'No classes in this school yet','text'=>'Add a grade first, then a class.']);
    } else {
        shell_state(['kind'=>'empty','title'=>'No class matches','text'=>'Check the name or clear the filters.',
            'action'=>['label'=>'Clear filters','href'=>$url]]);
    }
endif; ?>
<section class="class-grades">
  <h2>Grades in this school</h2>
  <?php if ($grades): ?>
  <ul>
  <?php foreach ($grades as $g):
      $gid = (int)$g['grade_id'];
      $gradeLink = $url.'&'.http_build_query(array_filter(['grade_filter'=>$gid,'year_filter'=>$yearFilter,'status_filter'=>$status],static fn($v)=>$v!==null && $v!==''));
  ?>
    <li><a href="<?= bs2_e($gradeLink) ?>" aria-label="Show classes in <?= bs2_e($g['grade_name']) ?>"><span><strong><?= bs2_e($g['grade_name']) ?></strong><small><?= $classesLabel($totals[$gid] ?? 0) ?></small></span><?= bs2_icon_svg('chevron-right', null, 18) ?></a></li>
  <?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <?php if ($district) { ui_link_button(['href'=>$return.'&panel=grade-add','label'=>'Add grade','variant'=>'secondary']); } ?>
</section>
<?php
$panel = is_string($_GET['panel'] ?? null) ? $_GET['panel'] : '';
if ($panel==='grade-add' && $district) {
    ui_dialog_start(['id'=>'add-grade','title'=>'Add grade','return'=>$return]);
    class_editor_start($return.'&panel=grade-add',$school,'grade-add');
    academic_field('grade','name','Grade name',['maxlength'=>40,'value'=>class_editor_value('name')]);
    academic_field('grade','order','Place in the list',['inputmode'=>'numeric','hint'=>'1 is the lowest grade.','value'=>class_editor_value('order')]);
    class_editor_end($return,'Add grade');
    return;
}
$classId = auth_positive_id($_GET['class'] ?? null);
$editing = null;
foreach ($classes as $record) {
    if ((int)$record['class_id']===$classId && !$record['archived_at'] && $record['status']!=='closed') {
        $editing=$record;
        break;
    }
}
if (!$editing && $classId!==null) {
    shell_state(['kind'=>'not_found','title'=>'Class unavailable','text'=>'Choose a class from this school.']);
    return;
}
if (!$editing && $panel!=='class-add') {
    return;
}
$target = $editing ? $return.'&class='.$classId : $return.'&panel=class-add';
if ($editing && $panel==='class-archive') {
    ui_dialog_start(['id'=>'archive-class','title'=>'Archive class '.$editing['class_name'].'?','return'=>$target,
        'text'=>'It will not be in lists for new work. Attendance and grades that are already saved stay.']);
    class_editor_start($target.'&panel=class-archive',$school,'class-archive',['class'=>$classId,'confirm'=>1]);
    class_editor_end($target,'Archive class','Keep class');
    return;
}
ui_dialog_start(['id'=>'edit-class','title'=>$editing ? 'Edit class' : 'Add class','return'=>$return]);
if (!$editing && (!$activeYears || !$gradeOptions)) {
    echo '<p>Add a grade and an open school year first.</p>';
    ui_link_button(['href'=>$return,'label'=>'Cancel','variant'=>'secondary']);
    ui_dialog_end();
    return;
}
class_editor_start($target,$school,$editing?'class-save':'class-add',$editing?['class'=>$classId]:[]);
ui_select(['id'=>'class-school','label'=>'School','options'=>[$school=>$schools[$school]],'selected'=>$school,'disabled'=>true]);
academic_options('class','grade','Grade',$editing ? [$editing['grade_id']=>$editing['grade_name']] : $gradeOptions,
    (int)($editing['grade_id'] ?? auth_positive_id($_POST['grade'] ?? null) ?? $grade));
academic_field('class','name','Class name',['maxlength'=>60,'value'=>class_editor_value('name',$editing['class_name'] ?? '')]);
academic_options('class','year','School year',$editing ? [$editing['year_id']=>$editing['year_name']] : $activeYears,
    (int)($editing['year_id'] ?? auth_positive_id($_POST['year'] ?? null) ?? $yearFilter));
ui_select(['id'=>'class-teacher','label'=>'Class teacher (optional)','options'=>[''=>$teachers[$classId] ?? 'Not chosen'],
    'disabled'=>true,'hint'=>'The principal chooses the class teacher.']);
if ($editing) {
    ui_link_button(['href'=>$target.'&panel=class-archive','label'=>'Archive class','variant'=>'secondary']);
}
class_editor_end($return,$editing?'Save':'Add class');
