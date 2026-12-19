<?php

declare(strict_types=1);

// @public
if (!defined('BS2_TEMPLATE')) {
    http_response_code(404);
    exit;
}

function academic_form(string $url, int $school, string $action, string $title, array $hidden = []): void
{
    echo '<section class="academic-panel academic-editor"><h2>' . bs2_e($title) . '</h2>';
    echo '<form method="post" action="' . bs2_e($url) . '">';
    ui_csrf_input('csrf', account_csrf_token('academic-setup'));
    foreach (['school'=>$school,'action'=>$action]+$hidden as $key=>$value) {
        echo '<input type="hidden" name="' . bs2_e($key) . '" value="' . bs2_e((string)$value) . '">';
    }
}

function academic_submit(string $label): void
{
    ui_button(['label'=>$label,'type'=>'submit']);
    echo '</form></section>';
}

function academic_field(string $form, string $key, string $label, array $options = []): void
{
    ui_field($options + ['id'=>$form.'-'.$key,'name'=>$key,'label'=>$label,'required'=>true]);
}

function academic_options(string $form, string $key, string $label, array $options, ?int $selected = null): void
{
    if ($options === []) {
        echo '<p>No options available.</p>';
        return;
    }
    ui_select(['id'=>$form.'-'.$key,'name'=>$key,'label'=>$label,'options'=>$options,'selected'=>$selected,'required'=>true]);
}

function academic_dates(string $form): void
{
    echo '<div class="ui-field-row">';
    foreach (['begins'=>'First day','ends'=>'Last day'] as $key=>$label) {
        $id = bs2_e($form . '-' . $key);
        echo '<div class="ui-field"><label class="ui-field__label" for="' . $id . '">' . bs2_e($label)
            . '</label><input class="ui-field__control" id="' . $id . '" name="' . $key . '" type="date" required></div>';
    }
    echo '</div>';
}

function academic_confirm(string $form, string $label): void
{
    ui_checkbox(['id'=>$form.'-confirm','name'=>'confirm','label'=>$label,'required'=>true]);
}

function academic_table(array $headings, array $rows): void
{
    if ($rows === []) {
        ui_state(['kind'=>'empty','title'=>'No records yet','text'=>'There are no records for this selection.']);
        return;
    }
    echo '<div class="academic-table-wrap"><table class="academic-table" role="table"><thead role="rowgroup"><tr role="row">';
    foreach ($headings as $heading) {
        echo '<th scope="col">' . bs2_e($heading) . '</th>';
    }
    echo '</tr></thead><tbody role="rowgroup">';
    foreach ($rows as $row) {
        echo '<tr role="row">';
        foreach ($row as $index=>$value) {
            if ($index === 0) {
                echo '<th scope="row" role="rowheader">';
                if (is_array($value)) {
                    echo '<a href="' . bs2_e(bs2_href($value[1])) . '">' . bs2_e($value[0]) . '</a>';
                } else {
                    echo bs2_e((string)$value);
                }
                echo '</th>';
            } else {
                echo '<td role="cell" data-label="' . bs2_e($headings[$index]) . '">';
                if (is_array($value)) {
                    ui_status($value);
                } else {
                    echo bs2_e((string)$value);
                }
                echo '</td>';
            }
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

function academic_year_links(array $years, string $url): void
{
    academic_table(['Year','First day','Last day','Status'], array_map(static fn(array $y): array=>[
        [$y['year_name'],$url.'&year='.$y['year_id']],$y['begins'],$y['ends'],ucfirst($y['status']),
    ],$years));
}

function academic_school_view(PDO $db, int $school, array $scope, array $years, ?array $year, bool $district, string $url): void
{
    $contact = school_query($db, 'SELECT * FROM academic_school_contact WHERE school_id=? ORDER BY contact_id DESC LIMIT 1', [$school])->fetch(PDO::FETCH_ASSOC);
    echo '<section class="academic-panel"><h2>' . bs2_e($scope['schoolName']) . '</h2><p>' . bs2_e($scope['location']) . '</p>';
    if ($contact) {
        echo '<p>Contact details confirmed on ' . bs2_e($contact['confirmed_on']) . '.</p>';
    }
    echo '</section>';
    academic_form($url,$school,'school-details-save','School website');
    academic_field('school-details','website','Website',['type'=>'url','required'=>false,'value'=>$scope['website']]);
    academic_submit('Save website');
    academic_form($url,$school,'contact-confirm','Confirm contact details');
    academic_field('contact','phone','Phone',['type'=>'tel','required'=>false,'value'=>$contact['phone'] ?? '']);
    academic_field('contact','email','Email',['type'=>'email','required'=>false,'value'=>$contact['email'] ?? '']);
    academic_field('contact','hours','Office hours',['required'=>false,'value'=>$contact['office_hours'] ?? '']);
    academic_field('contact','confirmed_on','Date confirmed',['placeholder'=>'YYYY-MM-DD']);
    academic_submit('Confirm contact details');

    echo '<section class="academic-panel"><h2>Grading scales by school year</h2>';
    academic_year_links($years,$url);
    echo '</section>';
    if (!$year) {
        return;
    }
    foreach ([null,$school] as $target) {
        $label = $target === null ? 'District grading scale' : 'School exception';
        $prefix = $target === null ? 'district-scale' : 'school-scale';
        $scale = school_query($db, 'SELECT * FROM academic_grading_scale WHERE year_id=? AND school_id <=> ?', [$year['year_id'],$target])->fetch(PDO::FETCH_ASSOC);
        echo '<section class="academic-panel"><h2>' . bs2_e($label) . '</h2>';
        if (!$scale || !$scale['approved_at']) {
            echo '<p>Percentages only until a scale is approved.</p>';
        }
        if ($scale) {
            $bands = json_decode($scale['bands'], true, 512, JSON_THROW_ON_ERROR);
            $rows = [];
            foreach ($bands as $name=>$minimum) {
                $rows[] = [$name,$minimum.'%'];
            }
            academic_table(['Grade','Minimum'], $rows);
            if ($scale['approved_at']) {
                echo '<p>Approved from ' . bs2_e($scale['effective_on']) . '.</p>';
            }
        }
        echo '</section>';
        if ($year['status'] === 'closed' || ($scale && $scale['approved_at']) || ($target === null && !$district)) {
            continue;
        }
        academic_form($url,$school,$prefix.'-save','Save '.$label.' draft',['year'=>$year['year_id']]);
        echo '<label for="' . bs2_e($prefix) . '-bands">Grades and minimum percentages</label>';
        echo '<p>Use one entry per line, for example A: 90.</p>';
        $text = [];
        foreach ($scale ? json_decode($scale['bands'], true, 512, JSON_THROW_ON_ERROR) : [] as $name=>$minimum) {
            $text[] = $name . ': ' . $minimum;
        }
        echo '<textarea id="' . bs2_e($prefix) . '-bands" name="bands" required rows="5" maxlength="500">' . bs2_e(implode("\n", $text)) . '</textarea>';
        if ($target !== null) {
            academic_field($prefix,'reason','Reason',['value'=>$scale['reason'] ?? '']);
        }
        academic_submit('Save draft');
        if ($scale) {
            academic_form($url,$school,$prefix.'-approve','Approve '.$label,['year'=>$year['year_id']]);
            academic_field($prefix,'approval','Approval document');
            academic_field($prefix,'effective_on','First day',['placeholder'=>'YYYY-MM-DD']);
            academic_submit('Approve scale');
        }
    }
}

function academic_display_date(string $value): string
{
    return (new DateTimeImmutable($value))->format('M j, Y');
}

function academic_calendar_view(PDO $db, int $school, array $years, ?array $year, bool $district, string $url, ?string $panel): void
{
    $details = $year ? $url . '&year=' . (int)$year['year_id'] : $url;
    $actions = [];
    if (!$year) {
        echo '<section class="academic-panel"><h2>District school years</h2>';
        academic_table(['School year','First day','Last day','Terms','Status'],array_map(static fn(array $entry): array => [
            [$entry['year_name'],$url.'&year='.$entry['year_id']],
            academic_display_date($entry['begins']),academic_display_date($entry['ends']),$entry['term_count'],
            ['label'=>ucfirst($entry['status']),'kind'=>$entry['status'] === 'current' ? 'success' : 'neutral'],
        ],$years));
        if ($district) {
            $actions['year-add'] = 'Add school year';
        } else {
            echo '<p>District changes require a current grant covering every school in the district.</p>';
        }
        echo '</section>';
    } else {
        $id = (int)$year['year_id'];
        ui_link_button(['href'=>$url,'label'=>'Back to school years','variant'=>'secondary']);
        echo '<section class="academic-panel"><h2>' . bs2_e($year['year_name']) . '</h2><h3>Terms</h3>';
        $terms = school_query($db,'SELECT term_name,begins,ends FROM academic_term WHERE year_id=? ORDER BY begins',[$id])->fetchAll(PDO::FETCH_NUM);
        academic_table(['Term','First day','Last day'],array_map(static fn(array $t): array => [$t[0],academic_display_date($t[1]),academic_display_date($t[2])],$terms));
        echo '<h3>Days without lessons and school exceptions</h3>';
        $days = school_query($db,"SELECT event_name,begins,ends,kind,IF(school_id IS NULL,'District','Selected school')
            FROM academic_calendar_day WHERE year_id=? AND (school_id IS NULL OR school_id=?) ORDER BY begins,day_id",[$id,$school])->fetchAll(PDO::FETCH_NUM);
        academic_table(['Entry','First day','Last day','Status','Applies to'],array_map(static fn(array $d): array =>
            [$d[0],academic_display_date($d[1]),academic_display_date($d[2]),ucfirst($d[3]),$d[4]],$days));
        echo '<h3>Where this is used</h3><p>School calendars set dates for terms, classes and scheduled lessons.</p></section>';
        if ($year['status'] !== 'closed') {
            $actions['calendar-exception-add'] = 'Add school exception';
            if ($district) {
                $actions += ['term-add'=>'Add term','closed-day-add'=>'Add days without lessons'];
                if ($year['status'] === 'planned') {
                    $actions += ['year-current'=>'Make current','year-delete'=>'Delete planned year'];
                }
            }
        }
    }
    if ($actions) {
        echo '<div class="academic-toolbar">';
        foreach ($actions as $action=>$label) {
            ui_link_button(['href'=>$details.'&panel='.$action,'label'=>$label,'variant'=>'secondary']);
        }
        echo '</div>';
    }
    if (!isset($actions[$panel])) {
        return;
    }
    $title = $panel === 'year-current' ? 'Make ' . $year['year_name'] . ' the current year?' : $actions[$panel];
    echo '<dialog open class="academic-panel academic-editor academic-dialog" aria-labelledby="academic-calendar-dialog-title" data-academic-dialog-dismiss="'
        . bs2_e($details) . '"><h2 id="academic-calendar-dialog-title">' . bs2_e($title) . '</h2><form method="post" action="'
        . bs2_e($details.'&panel='.$panel) . '">';
    ui_csrf_input('csrf',account_csrf_token('academic-setup'));
    foreach (['school'=>$school,'action'=>$panel] + ($year ? ['year'=>$year['year_id']] : []) as $key=>$value) {
        echo '<input type="hidden" name="' . bs2_e($key) . '" value="' . bs2_e((string)$value) . '">';
    }
    if ($panel === 'year-current' || $panel === 'year-delete') {
        academic_confirm($panel,$panel === 'year-current' ? 'Confirm closing the previous year.' : 'Confirm deleting this unused year.');
    } else {
        academic_field($panel,'name','Name');
        academic_dates($panel);
        if ($panel === 'calendar-exception-add') {
            academic_options($panel,'kind','Exception type',['closed'=>'Day without lessons','open'=>'School day']);
            academic_field($panel,'approval','Approval reference');
            academic_field($panel,'reason','Reason');
        }
    }
    ui_link_button(['href'=>$details,'label'=>'Cancel','variant'=>'secondary']);
    ui_button(['label'=>$actions[$panel],'type'=>'submit','variant'=>$panel === 'year-delete' ? 'danger' : 'primary']);
    echo '</form></dialog><script defer src="' . bs2_e(bs2_url('portal/v2/admin/academic-setup.js')) . '"></script>';
}

function academic_classes_view(PDO $db, int $org, int $school, array $years, bool $district, string $url): void
{
    $grades = school_query($db, 'SELECT grade_id,grade_name,display_order FROM academic_grade WHERE organization_id=? ORDER BY display_order', [$org])->fetchAll(PDO::FETCH_ASSOC);
    $classes = school_query($db, 'SELECT c.*,g.grade_name,y.year_name,y.status,y.begins,y.ends FROM academic_class c
        JOIN academic_grade g ON g.grade_id=c.grade_id JOIN academic_year y ON y.year_id=c.year_id
        WHERE c.school_id=? AND g.organization_id=? AND y.organization_id=? ORDER BY c.archived_at IS NOT NULL,y.begins DESC,g.display_order,c.class_name',
        [$school,$org,$org])->fetchAll(PDO::FETCH_ASSOC);
    echo '<section class="academic-panel"><h2>Grades</h2>';
    academic_table(['Grade','Order'],array_map(static fn(array $g):array=>[$g['grade_name'],$g['display_order']],$grades));
    echo '<h2>Classes</h2>';
    $search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']),0,60) : '';
    $grade = auth_positive_id($_GET['grade_filter'] ?? null);
    $yearFilter = auth_positive_id($_GET['year_filter'] ?? null);
    $status = in_array($_GET['status_filter'] ?? null,['active','archived','closed'],true) ? $_GET['status_filter'] : '';
    $classStatus = static fn(array $row): string => $row['archived_at'] ? 'archived' : ($row['status']==='closed' ? 'closed' : 'active');
    $visible = array_filter($classes,static fn(array $row): bool =>
        ($search==='' || mb_stripos($row['class_name'],$search)!==false)
        && ($grade===null || (int)$row['grade_id']===$grade)
        && ($yearFilter===null || (int)$row['year_id']===$yearFilter)
        && ($status==='' || $classStatus($row)===$status));
    echo '<form method="get" class="academic-toolbar"><input type="hidden" name="view" value="classes">'
        .'<input type="hidden" name="school" value="'.$school.'">';
    ui_field(['id'=>'q','label'=>'Class name','type'=>'search','value'=>$search,'maxlength'=>60]);
    ui_select(['id'=>'grade_filter','label'=>'Grade','options'=>[''=>'All grades']+array_column($grades,'grade_name','grade_id'),'selected'=>$grade]);
    ui_select(['id'=>'year_filter','label'=>'Year','options'=>[''=>'All years']+array_column($years,'year_name','year_id'),'selected'=>$yearFilter]);
    ui_select(['id'=>'status_filter','label'=>'Status','options'=>[''=>'All statuses','active'=>'Active','archived'=>'Archived','closed'=>'Closed year'],'selected'=>$status]);
    ui_button(['label'=>'Apply filters','type'=>'submit','variant'=>'secondary']);
    ui_link_button(['label'=>'Clear filters','href'=>$url,'variant'=>'secondary']);
    echo '</form>';
    if ($visible === []) {
        echo '<p>'.($classes === [] ? 'No classes in this school yet.' : 'No class matches. Clear the filters to see all classes.').'</p>';
    } else {
        require_once __DIR__.'/academic_enrollment.php';
        $now = new DateTimeImmutable('now');
        $day = $now->format('Y-m-d');
        $data = [];
        foreach ($visible as $class) {
            $count = 'Not available';
            if ($class['status'] === 'current' && !$class['archived_at'] && $day >= $class['begins'] && $day <= $class['ends']) {
                try {
                    $count = count(academic_class_roster_on($db,$school,(int)$class['class_id'],$day,$now));
                } catch (SchoolStateConflict) {
                    // Unreconciled enrollment is unknown, not zero.
                }
            }
            $state = $classStatus($class);
            $data[] = [$state==='active' ? [$class['class_name'],$url.'&class='.$class['class_id']] : $class['class_name'],
                $class['grade_name'],$class['year_name'],$count,$state==='closed' ? 'Closed year' : ucfirst($state)];
        }
        academic_table(['Class','Grade','School year','Verified students','Status'],$data);
    }
    echo '</section>';
    if ($district) {
        academic_form($url,$school,'grade-add','Add grade');
        academic_field('grade','name','Grade name');
        academic_field('grade','order','Order',['inputmode'=>'numeric']);
        academic_submit('Add grade');
    }
    $activeYears = array_column(array_filter($years, static fn(array $y):bool=>$y['status']!=='closed'),'year_name','year_id');
    $gradeOptions = array_column($grades,'grade_name','grade_id');
    if ($gradeOptions === [] || $activeYears === []) {
        echo '<section class="academic-panel"><p>Add a grade and an open school year before creating a class.</p></section>';
        return;
    }
    $editing = null;
    $classId = auth_positive_id($_GET['class'] ?? null);
    foreach ($classes as $record) {
        if ((int)$record['class_id']===$classId && !$record['archived_at'] && $record['status']!=='closed') {
            $editing=$record;
            break;
        }
    }
    $action = $editing ? 'class-save' : 'class-add';
    $hidden = $editing ? ['class'=>$editing['class_id'],'grade'=>$editing['grade_id'],'year'=>$editing['year_id']] : [];
    academic_form($url,$school,$action,$editing ? 'Edit class' : 'Add class',$hidden);
    academic_field('class','name','Class name',['value'=>$editing['class_name'] ?? '']);
    if (!$editing) {
        academic_options('class','grade','Grade',$gradeOptions);
        academic_options('class','year','School year',$activeYears);
    } else {
        echo '<p>' . bs2_e($editing['grade_name'].' · '.$editing['year_name']) . '</p>';
    }
    academic_submit($editing ? 'Save class' : 'Add class');
    if ($editing) {
        academic_form($url,$school,'class-archive','Archive class',['class'=>$editing['class_id']]);
        academic_confirm('class-archive','Keep this class and its history as archived.');
        academic_submit('Archive class');
    }
}
function academic_rooms_view(PDO $db, int $school, int $actor, string $url): void
{
    $rooms = academic_rooms($db,$school,$actor,ROLE_ADMIN);
    $id = auth_positive_id($_GET['room'] ?? null);
    $selected = null;
    foreach ($rooms as $room) {
        if ((int)$room['room_id'] === $id && $room['archived_at'] === null) {
            $selected = $room;
        }
    }
    echo '<section class="academic-panel"><h2>Rooms at this school</h2>';
    academic_table(['Room','Places','Shared use','Status'],array_map(static fn(array $room): array => [
        $room['archived_at'] === null ? [$room['room_name'],$url.'&room='.$room['room_id']] : $room['room_name'],
        $room['places'],(int)$room['shared_use_allowed'] ? 'Eligible' : 'Single use',$room['archived_at'] === null ? 'Confirmed' : 'Archived',
    ],$rooms));
    echo '</section>';
    academic_form($url,$school,$selected ? 'room-save' : 'room-add',$selected ? 'Edit room' : 'Add room',
        $selected ? ['room'=>$selected['room_id']] : []);
    academic_field('room','name','Room name',['value'=>$selected['room_name'] ?? '','maxlength'=>80]);
    academic_field('room','places','Places',['value'=>$selected['places'] ?? '','inputmode'=>'numeric']);
    ui_checkbox(['id'=>'room-sharing','name'=>'shared_use_allowed','label'=>'Eligible for shared use','checked'=>(bool)($selected['shared_use_allowed'] ?? false)]);
    academic_field('room','approval','Confirmation reference',['hint'=>'Use the independently verified room record reference.']);
    academic_submit($selected ? 'Save room' : 'Add room');
    if ($selected) {
        academic_form($url,$school,'room-archive','Archive room',['room'=>$selected['room_id']]);
        academic_confirm('room-archive','Confirm archiving this room. Its record will be retained.');
        ui_button(['label'=>'Archive room','type'=>'submit','variant'=>'danger']);
        echo '</form></section>';
    }
}
