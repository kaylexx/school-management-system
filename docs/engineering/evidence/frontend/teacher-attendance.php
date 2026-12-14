<?php
declare(strict_types=1);
require_once __DIR__.'/pilot-shell.php';

$icons = ['school'=>'School','workspace'=>'School1','menu'=>'Menu','chevron'=>'Chevron',
    'signout'=>'Logout','attendance'=>'Check','period'=>'Calendar','present'=>'Check1','late'=>'Clock','unmarked'=>'Minus'];
$icon = static fn(string $name): string => '<img class="pilot-icon" alt="" src="?principal-icon='.$icons[$name].'">';
$navigation = static function () use ($icon): void { ?>
  <nav aria-label="Teacher navigation">
    <p>Workspace</p><a href="#main" aria-current="page"><?= $icon('attendance') ?>Attendance</a>
  </nav>
  <a class="signout" href="development_preview.php"><?= $icon('signout') ?>Sign out</a>
<?php };
$students = [
  ['Avery Quinn','present','Manual',false],['Jordan Vale','late','Manual',false],
  ['Casey Rowan','absent','Auto-marked',true],['Morgan Ellis','present','Unsaved change',false],
  ['Alma Verity','present','Manual',false],['Bryn Calloway','present','Manual',false],
  ['Cato Lindqvist','present','Manual',false],['Dara Whitlock','present','Manual',false],
  ['Ellis Fenwick','present','Manual',false],['Farah Oduya','present','Manual',false],
  ['Gideon Marsh','absent','Manual',false],['Hana Brightwell','present','Manual',false],
  ['Idris Penhallow','present','Manual',false],['Juno Castellane','present','Unsaved change',false],
  ['Kit Abernathy','present','Manual',false],['Lior Maddox','unmarked','Not marked yet',false],
  ['Mira Sandoval-Beckett','present','Manual',false],['Nico Thistlewood','present','Manual',false],
  ['Orla Finch','present','Manual',false],['Pax Underhill','late','Unsaved change',false],
  ['Quill Ashdown','present','Manual',false],['Remy Duquesne','unmarked','Not marked yet',false],
  ['Saffron Leigh','present','Manual',false],['Tobin Harrowgate','present','Manual',false],
  ['Uma Pryce','present','Manual',false],['Vesper Holloway','unmarked','Not marked yet',false],
  ['Wren Ito','present','Manual',false],['Zuri Okafor-Lane','present','Manual',false],
];
$options = ['present'=>'Present','late'=>'Late','absent'=>'Absent','unmarked'=>'Unmarked'];
$states = [
  'loading'=>['Loading the class','Fetching students and saved marks.'],
  'empty'=>['No students in this class','Ask the school office to add students to Class 7B.'],
  'unavailable'=>['You cannot open this class','You can take attendance only for your own lessons.'],
  'error'=>['Class list not available','Nothing has been changed. Try again in a few minutes.'],
];
$state = is_string($_GET['state']??null) && isset($states[$_GET['state']]) ? $_GET['state'] : 'ready';
$simulateSaveError = ($_GET['save']??null)==='error';
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Teacher Attendance | Fictional pilot</title>
<link rel="stylesheet" href="?asset=tokens"><link rel="stylesheet" href="?asset=principal-css"><link rel="stylesheet" href="?asset=teacher-css">
</head><body class="teacher-pilot">
<?php pilot_shell_open('Teacher','Alex Rivera','AR',$icon,$navigation); ?>
<div class="title-row"><div><h1>Take attendance</h1><p><time datetime="2026-12-11">Friday, 11 December 2026</time></p></div></div>
<section class="panel lesson-context" aria-label="Selected attendance context">
  <div><label for="class">Class</label><select class="outline" id="class"><option>Class 7B &middot; Science</option></select></div>
  <div><label for="period">Period</label><select class="outline" id="period"><option>Period 2 &middot; 9:15&ndash;10:15</option></select></div>
  <p>Only your own classes and lessons are listed.</p>
</section>
<?php if ($state !== 'ready'): ?>
<section class="panel state-panel" role="<?= $state==='error'?'alert':'status' ?>" aria-busy="<?= $state==='loading'?'true':'false' ?>">
  <h2><?= $states[$state][0] ?></h2><p><?= $states[$state][1] ?></p>
  <?php if ($state==='loading'): ?><div class="skeleton" aria-hidden="true"></div><div class="skeleton short" aria-hidden="true"></div><?php endif; ?>
  <?php if ($state==='error'): ?><a class="outline" href="?view=teacher-attendance">Retry</a><?php endif; ?>
</section>
<?php else: ?>
<section class="teacher-counts" aria-label="Attendance counts">
<?php foreach ($options as $key=>$label): ?>
  <div class="panel"><strong data-count="<?= $key ?>"><?= count(array_filter($students,static fn($row)=>$row[1]===$key)) ?></strong><span data-mark="<?= $key ?>"><?= $label ?></span></div>
<?php endforeach; ?>
</section>
<section class="panel teacher-roster" aria-labelledby="roster-heading">
  <div class="section-head"><h2 id="roster-heading">Class roster</h2><p><?= count($students) ?> students</p></div>
  <div class="roster-tools">
    <label>Search students<input class="outline" id="roster-search" type="search" placeholder="Search by name or ID"></label>
    <button class="outline" type="button" id="mark-present">Mark all present</button>
    <button class="outline" type="button" id="reset-marks">Reset</button>
    <small>No SMS</small>
  </div>
  <p class="roster-note" id="fill-detail">Mark all present fills only students without a mark.</p>
  <div class="roster-header" aria-hidden="true"><span>Student</span><span>Attendance mark</span><span>Record source</span></div>
  <?php foreach ($students as $index=>[$name,$mark,$source,$locked]): ?>
  <article class="roster-row" data-roster-row data-name="<?= $name ?> QA-<?= 701+$index ?>" data-initial="<?= $mark ?>" data-source="<?= $source ?>"
    data-dirty="<?= $source==='Unsaved change'?'true':'false' ?>" data-locked="<?= $locked?'true':'false' ?>">
    <strong class="student-name"><?= $name ?></strong>
    <fieldset class="mark-options" <?= $locked?'disabled':'' ?>><legend class="sr-only">Attendance mark for <?= $name ?></legend>
    <?php foreach ($options as $key=>$label): ?>
      <label><input class="sr-only" type="radio" name="mark-<?= $index ?>" value="<?= $key ?>" <?= $key===$mark?'checked':'' ?>>
        <span class="outline" data-mark="<?= $key ?>"><?php if ($key==='absent'): ?><span aria-hidden="true">&times;</span><?php else: ?><?= $icon($key) ?><?php endif; ?><?= $label ?></span>
      </label>
    <?php endforeach; ?>
    </fieldset>
    <small class="record-source"><?= $source ?></small>
  </article>
  <?php endforeach; ?>
  <p class="no-results" hidden>No students match your search.</p>
  <p class="roster-note">Auto-marked attendance is shown for reference.</p>
</section>
<section class="panel teacher-save" aria-label="Attendance changes">
  <div><strong id="save-count">3 unsaved changes</strong><p id="save-context">Class 7B &middot; Period 2</p><p id="save-feedback" role="status"></p></div>
  <button type="button" class="primary" id="save-attendance">Save attendance</button>
</section>
<dialog class="teacher-confirm" id="confirm-reset" aria-labelledby="reset-title">
  <h2 id="reset-title">Reset the marks?</h2><p>Unsaved marks go back to the last saved ones.</p>
  <div><button type="button" class="outline" id="keep-marks" autofocus>Keep marks</button>
    <button type="button" class="primary" id="confirm-reset-marks">Reset marks</button></div>
</dialog>
<?php endif; ?>
<?php pilot_shell_close('Teacher',$icon,$navigation); ?>
<?php if ($state==='ready'): ?>
<script>
const rows = [...document.querySelectorAll('[data-roster-row]')];
const save = document.getElementById('save-attendance');
const feedback = document.getElementById('save-feedback');
const checked = row => row.querySelector('input:checked');
const resetDialog = document.getElementById('confirm-reset');
let failNextSave = <?= $simulateSaveError?'true':'false' ?>;
for (const row of rows) {
    row.dataset.baseline = row.dataset.dirty === 'true' ? 'unmarked' : row.dataset.initial;
}
function refresh() {
    const counts = {present:0,late:0,absent:0,unmarked:0};
    let dirty = 0;
    for (const row of rows) {
        const mark = checked(row).value;
        const changed = mark !== row.dataset.baseline;
        counts[mark]++;
        if (changed) dirty++;
        row.dataset.dirty = String(changed);
        row.querySelector('.record-source').textContent = changed ? 'Unsaved change' : (mark==='unmarked'?'Not marked yet':row.dataset.source);
    }
    for (const [mark,count] of Object.entries(counts)) document.querySelector('[data-count="'+mark+'"]').textContent = count;
    document.getElementById('save-count').textContent = dirty ? dirty+' unsaved change'+(dirty===1?'':'s') : 'No unsaved changes';
    document.getElementById('save-context').textContent = counts.unmarked+' student'+(counts.unmarked===1?'':'s')+' without a mark';
    document.getElementById('fill-detail').textContent = 'Mark all present fills '+counts.unmarked+' unmarked. Marks already chosen stay.';
    save.disabled = dirty === 0;
}
document.querySelector('.teacher-roster').addEventListener('change', () => { feedback.textContent=''; refresh(); });
document.getElementById('roster-search').addEventListener('input', event => {
    const query = event.currentTarget.value.trim().toLowerCase();
    for (const row of rows) row.hidden = !row.dataset.name.toLowerCase().includes(query);
    document.querySelector('.no-results').hidden = rows.some(row => !row.hidden);
});
document.getElementById('mark-present').addEventListener('click', () => {
    for (const row of rows) if (row.dataset.locked==='false' && checked(row).value==='unmarked') row.querySelector('[value="present"]').checked=true;
    feedback.textContent=''; refresh();
});
document.getElementById('reset-marks').addEventListener('click', () => resetDialog.showModal());
document.getElementById('keep-marks').addEventListener('click', () => resetDialog.close());
document.getElementById('confirm-reset-marks').addEventListener('click', () => {
    for (const row of rows) row.querySelector('[value="'+row.dataset.baseline+'"]').checked=true;
    feedback.textContent=''; resetDialog.close(); refresh();
});
save.addEventListener('click', () => {
    if (failNextSave) {
        failNextSave = false;
        feedback.textContent = 'Attendance not saved. Your marks are still on this page. Try again.';
        return;
    }
    for (const row of rows) {
        row.dataset.baseline = checked(row).value;
        if (row.dataset.locked==='false') row.dataset.source='Manual';
    }
    refresh();
    feedback.textContent='Saved in this fictional preview. No school records were updated.';
});
refresh();
</script>
<?php endif; ?>
</body></html>
