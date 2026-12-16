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
    academic_field($form,'begins','First day',['placeholder'=>'YYYY-MM-DD']);
    academic_field($form,'ends','Last day',['placeholder'=>'YYYY-MM-DD']);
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
                echo '<td role="cell" data-label="' . bs2_e($headings[$index]) . '">' . bs2_e((string)$value) . '</td>';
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
    academic_form($url,$school,'school-details-save','School details');
    academic_field('school-details','name','School name',['value'=>$scope['schoolName']]);
    academic_field('school-details','address','Address',['value'=>$scope['location']]);
    academic_field('school-details','website','Website',['type'=>'url','required'=>false,'value'=>$scope['website']]);
    academic_submit('Save school details');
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

function academic_calendar_view(PDO $db, int $school, array $years, ?array $year, bool $district, string $url): void
{
    echo '<section class="academic-panel"><h2>District school years</h2>';
    academic_year_links($years,$url);
    if (!$district) {
        echo '<p>District changes require a current grant covering every school in the district.</p>';
    }
    echo '</section>';
    if ($district) {
        academic_form($url,$school,'year-add','Add school year');
        academic_field('year','name','Name');
        academic_dates('year');
        academic_submit('Add school year');
    }
    if (!$year) {
        return;
    }
    $id = $year['year_id'];
    echo '<section class="academic-panel"><h2>' . bs2_e($year['year_name']) . '</h2><h3>Terms</h3>';
    $terms = school_query($db, 'SELECT term_name,begins,ends FROM academic_term WHERE year_id=? ORDER BY begins', [$id])->fetchAll(PDO::FETCH_NUM);
    academic_table(['Term','First day','Last day'],$terms);
    echo '<h3>Days and school exceptions</h3>';
    $days = school_query($db, "SELECT event_name,begins,ends,kind,IF(school_id IS NULL,'District','Selected school')
        FROM academic_calendar_day WHERE year_id=? AND (school_id IS NULL OR school_id=?) ORDER BY begins,day_id", [$id,$school])->fetchAll(PDO::FETCH_NUM);
    academic_table(['Entry','First day','Last day','Kind','Applies to'],$days);
    echo '</section>';
    if ($year['status'] === 'closed') {
        return;
    }
    $actions = ['calendar-exception-add'=>'Add school exception'];
    if ($district) {
        $actions += ['term-add'=>'Add term','closed-day-add'=>'Add days without lessons'];
    }
    foreach ($actions as $action=>$title) {
        academic_form($url,$school,$action,$title,['year'=>$id]);
        academic_field($action,'name','Name');
        academic_dates($action);
        if ($action === 'calendar-exception-add') {
            academic_options($action,'kind','Exception type',['closed'=>'Day without lessons','open'=>'School day']);
            academic_field($action,'approval','Approval document');
            academic_field($action,'reason','Reason');
        }
        academic_submit($title);
    }
    if ($district && $year['status'] === 'planned') {
        academic_form($url,$school,'year-current','Make current',['year'=>$id]);
        academic_confirm('year-current','Close the old current year and make this year current.');
        academic_submit('Make current');
        academic_form($url,$school,'year-delete','Delete unused planned year',['year'=>$id]);
        academic_confirm('year-delete','Delete this planned year if it has no records.');
        academic_submit('Delete planned year');
    }
}

function academic_classes_view(PDO $db, int $org, int $school, array $years, bool $district, string $url): void
{
    $grades = school_query($db, 'SELECT grade_id,grade_name,display_order FROM academic_grade WHERE organization_id=? ORDER BY display_order', [$org])->fetchAll(PDO::FETCH_ASSOC);
    $classes = school_query($db, 'SELECT c.*,g.grade_name,y.year_name,y.status FROM academic_class c
        JOIN academic_grade g ON g.grade_id=c.grade_id JOIN academic_year y ON y.year_id=c.year_id
        WHERE c.school_id=? AND g.organization_id=? AND y.organization_id=? ORDER BY c.archived_at IS NOT NULL,y.begins DESC,g.display_order,c.class_name',
        [$school,$org,$org])->fetchAll(PDO::FETCH_ASSOC);
    echo '<section class="academic-panel"><h2>Grades</h2>';
    academic_table(['Grade','Order'],array_map(static fn(array $g):array=>[$g['grade_name'],$g['display_order']],$grades));
    echo '<h2>Classes</h2>';
    academic_table(['Class','Grade','School year','Status'],array_map(static fn(array $c):array=>[
        !$c['archived_at'] && $c['status']!=='closed' ? [$c['class_name'],$url.'&class='.$c['class_id']] : $c['class_name'],
        $c['grade_name'],$c['year_name'],$c['archived_at'] ? 'Archived' : ($c['status']==='closed' ? 'Closed year' : 'Active'),
    ],$classes));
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