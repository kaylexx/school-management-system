<?php
declare(strict_types=1);
defined('BS2_TEMPLATE') || exit;

/*
 * A-09 Rooms (281:4673, 281:5150; panel 281:6370; Notes 284:2751, D-057).
 * One school at a time, as Grades and classes. Add room and Open use a 440 side panel with
 * Room name, Places and Shared use; Edit adds Archive room with the usual confirm.
 */
$sharedLabel = static fn(array $room): string => (int)$room['shared_use_allowed'] ? 'Up to two classes' : 'One class at a time';
$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']),0,60) : '';
$status = in_array($_GET['status_filter'] ?? null,['active','archived'],true) ? $_GET['status_filter'] : '';
$visible = array_values(array_filter($rooms, static fn(array $room): bool =>
    (!$status || ($status === 'archived') === ($room['archived_at'] !== null))
    && ($search === '' || mb_stripos($room['room_name'],$search) !== false)));
$shared = count(array_filter($visible, static fn(array $room): bool => (bool)(int)$room['shared_use_allowed']));
$filters = array_filter(['q'=>$search,'status_filter'=>$status], static fn($v): bool => $v !== '');
$return = $url.($filters ? '&'.http_build_query($filters) : '');
$roomsLabel = static fn(int $n): string => $n.($n === 1 ? ' room' : ' rooms');
?>
<form class="room-search" method="get" action="<?= bs2_e($base) ?>">
  <input type="hidden" name="view" value="rooms">
  <div class="room-query">
    <?php ui_field(['id'=>'q','label'=>'Search rooms','placeholder'=>'Room name','type'=>'search','value'=>$search,'maxlength'=>60]); ?>
    <?= bs2_icon_svg('search') ?>
  </div>
  <div class="room-filters" id="room-filters">
    <?php if (count($schools) > 1) { ui_select(['id'=>'school','label'=>'School','options'=>$schools,'selected'=>$school]); }
    else { echo '<input type="hidden" name="school" value="'.(int)$school.'">'; } ?>
    <?php ui_select(['id'=>'status_filter','label'=>'Status','options'=>[''=>'All','active'=>'In use','archived'=>'Archived'],'selected'=>$status]); ?>
    <?php ui_button(['type'=>'submit','label'=>'Show rooms','variant'=>'secondary']); ?>
  </div>
  <button class="room-extra ui-btn ui-btn--secondary" type="button" aria-expanded="false" aria-controls="room-filters" hidden><?= bs2_icon_svg('filter') ?> Filters</button>
</form>
<p class="room-summary" role="status"><?= $roomsLabel(count($visible)) ?> · <?= $shared ?> can be shared</p>
<?php if ($visible): ?>
<div class="room-list">
  <table aria-label="Rooms">
    <thead><tr>
      <?php foreach (['Room','Shared use','Places','Status','Actions'] as $heading): ?>
      <th scope="col"><?= $heading ?></th>
      <?php endforeach; ?>
    </tr></thead>
    <tbody>
    <?php foreach ($visible as $room):
        $archived = $room['archived_at'] !== null; ?>
      <tr>
        <th scope="row"><?= bs2_e($room['room_name']) ?>
          <small class="room-phone"><?= (int)$room['places'] ?> places · <?= $sharedLabel($room) ?></small>
        </th>
        <td><?= $sharedLabel($room) ?></td>
        <td><?= (int)$room['places'] ?></td>
        <td><?php ui_status($archived ? ['label'=>'Archived','kind'=>'neutral','icon'=>'info'] : ['label'=>'In use','kind'=>'success']); ?></td>
        <td><a href="<?= bs2_e($return.'&room='.(int)$room['room_id']) ?>" aria-label="Open <?= bs2_e($room['room_name']) ?>"><span>Open</span><?= bs2_icon_svg('chevron-right') ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php else:
    if (!$rooms) {
        shell_state(['kind'=>'empty','title'=>'No rooms in this school yet','text'=>'Add the rooms that lessons can use.']);
    } else {
        shell_state(['kind'=>'empty','title'=>'No room matches','text'=>'Check the name or clear the filters.',
            'action'=>['label'=>'Clear filters','href'=>$url]]);
    }
endif;

$panel = is_string($_GET['panel'] ?? null) ? $_GET['panel'] : '';
$roomId = auth_positive_id($_GET['room'] ?? null);
$editing = null;
foreach ($rooms as $record) {
    if ((int)$record['room_id'] === $roomId) {
        $editing = $record;
        break;
    }
}
if ($roomId !== null && !$editing) {
    shell_state(['kind'=>'not_found','title'=>'Room unavailable','text'=>'Choose a room from this school.']);
    return;
}
if (!$editing && $panel !== 'room-add') {
    return;
}
$target = $editing ? $return.'&room='.$roomId : $return.'&panel=room-add';
$hidden = static function (string $action, array $extra = []) use ($school): void {
    ui_csrf_input('csrf',account_csrf_token('academic-setup'));
    foreach (['school'=>$school,'action'=>$action]+$extra as $name=>$value) {
        echo '<input type="hidden" name="'.bs2_e($name).'" value="'.bs2_e((string)$value).'">';
    }
};
if ($editing && $editing['archived_at'] !== null) {
    // Archived rooms are kept for the record and cannot be changed.
    ui_dialog_start(['id'=>'room-panel','title'=>$editing['room_name'],'return'=>$return,'panel'=>true]);
    echo '<div class="ui-sidepanel__body">';
    ui_facts(['Places'=>(string)(int)$editing['places'],'Shared use'=>$sharedLabel($editing),'Status'=>'Archived']);
    echo '<p class="room-note">Archived rooms are kept for the record. They are not offered for new lessons.</p></div>';
    echo '<div class="ui-sidepanel__actions">';
    ui_link_button(['href'=>$return,'label'=>'Close','variant'=>'secondary']);
    echo '</div>';
    ui_dialog_end();
    return;
}
if ($editing && $panel === 'room-archive') {
    ui_dialog_start(['id'=>'room-archive','title'=>'Archive '.$editing['room_name'].'?','return'=>$target,
        'text'=>'It will not be offered for new lessons. Its record stays.']);
    echo '<form method="post" action="'.bs2_e($target.'&panel=room-archive').'">';
    $hidden('room-archive',['room'=>$roomId,'confirm'=>1]);
    echo '<div class="ui-dialog__actions">';
    ui_link_button(['href'=>$target,'label'=>'Keep room','variant'=>'secondary']);
    ui_button(['label'=>'Archive room','type'=>'submit','variant'=>'danger']);
    echo '</div></form>';
    ui_dialog_end();
    return;
}
$value = static fn(string $field, string $fallback): string => is_string($_POST[$field] ?? null) ? $_POST[$field] : $fallback;
ui_dialog_start(['id'=>'room-panel','title'=>$editing ? 'Edit room' : 'Add room','return'=>$return,'panel'=>true]);
echo '<form method="post" action="'.bs2_e($target).'" class="ui-sidepanel__form"><div class="ui-sidepanel__body">';
$hidden($editing ? 'room-save' : 'room-add',$editing ? ['room'=>$roomId] : []);
ui_field(['id'=>'room-name','name'=>'name','label'=>'Room name','maxlength'=>80,'required'=>true,
    'value'=>$value('name',$editing['room_name'] ?? '')]);
ui_field(['id'=>'room-places','name'=>'places','label'=>'Places','inputmode'=>'numeric','pattern'=>'[0-9]*','required'=>true,
    'hint'=>'How many students the room holds.','value'=>$value('places',isset($editing['places']) ? (string)(int)$editing['places'] : '')]);
ui_select(['id'=>'room-shared','name'=>'shared_use_allowed','label'=>'Shared use','options'=>['0'=>'One class at a time','1'=>'Up to two classes'],
    'selected'=>$value('shared_use_allowed',(string)(int)($editing['shared_use_allowed'] ?? 0)),
    'hint'=>'A shared room, such as the gym, can hold two classes at the same time.']);
if ($editing) {
    echo '<div class="room-archive-action">';
    ui_link_button(['href'=>$target.'&panel=room-archive','label'=>'Archive room','variant'=>'danger']);
    echo '</div>';
}
echo '</div><div class="ui-sidepanel__actions">';
ui_link_button(['href'=>$return,'label'=>'Cancel','variant'=>'secondary']);
ui_button(['label'=>$editing ? 'Save room' : 'Add room','type'=>'submit']);
echo '</div></form>';
ui_dialog_end();
