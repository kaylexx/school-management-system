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

function academic_school_directory(PDO $db, int $actor, array $schools, string $base): void
{
    require_once __DIR__.'/admin_accounts.php';
    $search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']),0,100) : '';
    echo '<section class="academic-panel"><h2>Schools covered by your grants</h2>';
    echo '<form method="get" action="'.bs2_e($base).'" class="academic-toolbar"><input type="hidden" name="view" value="schools">';
    ui_field(['id'=>'q','label'=>'Search schools','type'=>'search','value'=>$search,'maxlength'=>100]);
    ui_button(['label'=>'Search','type'=>'submit','variant'=>'secondary']);
    if ($search !== '') {
        ui_link_button(['href'=>$base.'?view=schools','label'=>'Clear search','variant'=>'secondary']);
    }
    echo '</form>';
    $rows = [];
    try {
        foreach ($schools as $id=>$name) {
            if ($search !== '' && mb_stripos($name,$search) === false) {
                continue;
            }
            $active = array_column(admin_managed_accounts($db,$actor,(int)$id,totals:true),'active','categoryID');
            $contact = school_query($db,'SELECT phone FROM academic_school_contact WHERE school_id=?
                ORDER BY confirmed_on DESC, contact_id DESC LIMIT 1',[$id])->fetchColumn();
            $rows[] = [[$name,$base.'?view=schools&school='.(int)$id],
                $contact ?: 'Not confirmed',
                (int)($active[ROLE_PRINCIPAL] ?? 0) > 0
                    ? ['kind'=>'success','label'=>'Principal assigned']
                    : ['kind'=>'warning','label'=>'Needs a Principal']];
        }
        if ($rows === []) {
            echo '<p>'.($schools === [] ? 'No verified schools available.' : 'No schools match this search.').'</p>';
        } else {
            academic_table(['School','Confirmed phone','Status'],$rows);
        }
    } catch (Throwable) {
        echo '<p>The school list could not be loaded. Try again.</p>';
        error_log('[academic setup] Scoped school directory unavailable.');
    }
    echo '</section>';
}

function academic_school_view(PDO $db, int $school, array $scope, array $years, ?array $year, bool $district, string $url): void
{
    $contact = school_query($db, 'SELECT * FROM academic_school_contact WHERE school_id=? ORDER BY contact_id DESC LIMIT 1', [$school])->fetch(PDO::FETCH_ASSOC);
    echo '<section class="academic-panel"><h2>' . bs2_e($scope['schoolName']) . '</h2><p>' . bs2_e($scope['location']) . '</p>';
    if ($contact) {
        echo '<p>Contact details confirmed on ' . bs2_e($contact['confirmed_on']) . '.</p>';
    } else {
        echo '<p>Contact details are unconfirmed. The public website does not show them.</p>';
    }
    ui_facts(['Website'=>$scope['website'] ?: null,'Confirmed phone'=>$contact['phone'] ?? null,
        'Confirmed email'=>$contact['email'] ?? null,'Office hours'=>$contact['office_hours'] ?? null]);
    $panel = is_string($_GET['panel'] ?? null) ? $_GET['panel'] : '';
    ui_link_button(['href'=>$url.'&panel=school-edit','label'=>'Edit website','variant'=>'secondary']);
    ui_link_button(['href'=>$url.'&panel=contact-confirm','label'=>'Confirm contact details','variant'=>'secondary']);
    echo '</section>';
    if ($panel === 'school-edit') {
        ui_dialog_start(['id'=>'school-website','title'=>'Edit school website','return'=>$url]);
        academic_form($url.'&panel=school-edit',$school,'school-details-save','Website');
        academic_field('school-details','website','Website',['type'=>'url','required'=>false,'value'=>$scope['website']]);
        academic_submit('Save website');
        ui_dialog_end();
    } elseif ($panel === 'contact-confirm') {
        ui_dialog_start(['id'=>'school-contact','title'=>'Confirm contact details','return'=>$url]);
        academic_form($url.'&panel=contact-confirm',$school,'contact-confirm','School office details');
        academic_field('contact','phone','Phone',['type'=>'tel','required'=>false,'value'=>$contact['phone'] ?? '']);
        academic_field('contact','email','Email',['type'=>'email','required'=>false,'value'=>$contact['email'] ?? '']);
        academic_field('contact','hours','Office hours',['required'=>false,'value'=>$contact['office_hours'] ?? '']);
        academic_field('contact','confirmed_on','Date confirmed',['placeholder'=>'YYYY-MM-DD']);
        academic_submit('Confirm contact details');
        ui_dialog_end();
    }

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
            require_once __DIR__.'/grade_work.php';
            echo '<h3>'.($scale['approved_at'] ? 'Approved scale examples' : 'Draft examples').'</h3><ul>';
            foreach ([92,86,74,61] as $percent) {
                echo '<li>'.(int)$percent.'% ? '.bs2_e(grade_letter((float)$percent,$bands) ?? 'Percentage only').'</li>';
            }
            echo '</ul>';
            if ($scale['approved_at']) {
                echo '<p>Approved from ' . bs2_e($scale['effective_on']) . '.</p>';
            }
        }
        echo '</section>';
        if ($year['status'] === 'closed' || ($scale && $scale['approved_at']) || ($target === null && !$district)) {
            continue;
        }
        academic_form($url,$school,$prefix.'-save','Save '.$label.' draft',['year'=>$year['year_id']]);
        $bands = $scale ? json_decode($scale['bands'],true,512,JSON_THROW_ON_ERROR) : [];
        $entries = [];
        $end = 100;
        foreach ($bands as $name=>$minimum) {
            $entries[] = [$name,(string)$minimum,$end.'%'];
            $end = (int)$minimum-1;
        }
        $entries = array_pad($entries,max(8,count($entries)+1),['','','Determined after saving']);
        echo '<p>Enter the letter and its starting percentage. The next band determines where it ends.</p>';
        echo '<div class="academic-table-wrap"><table class="academic-table"><thead><tr><th scope="col">Letter</th>'
            .'<th scope="col">Starts at</th><th scope="col">Ends at</th></tr></thead><tbody>';
        foreach ($entries as $index=>[$letter,$minimum,$maximum]) {
            $row = $index+1;
            echo '<tr><td data-label="Letter"><input name="band_rows['.$index.'][label]" aria-label="Letter '.$row
                .'" maxlength="10" value="'.bs2_e($letter).'"></td><td data-label="Starts at">'
                .'<input name="band_rows['.$index.'][minimum]" type="number" min="0" max="100" aria-label="Starting percentage '.$row
                .'" value="'.bs2_e($minimum).'"></td><td data-label="Ends at">'.bs2_e($maximum).'</td></tr>';
        }
        echo '</tbody></table></div>';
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

function admin_school_governance_view(PDO $db, int $school, array $scope, bool $district, string $url): void
{
    if (!$district || !admin_school_governance_enabled()) {
        return;
    }
    $actions = ['school-create'=>'Register a school','school-identity'=>'Update verified school identity',
        'principal-appoint'=>'Appoint or replace Principal'];
    echo '<div class="academic-toolbar">';
    foreach ($actions as $action=>$label) {
        ui_link_button(['label'=>$label,'href'=>$url.'&panel='.$action,'variant'=>'secondary']);
    }
    echo '</div>';
    $panel = is_string($_GET['panel'] ?? null) ? $_GET['panel'] : '';
    if (!isset($actions[$panel])) {
        return;
    }
    ui_dialog_start(['id'=>'school-governance','title'=>$actions[$panel],'return'=>$url]);
    $hidden = [];
    if ($panel === 'principal-appoint') {
        $current = school_query($db,'SELECT p.principal_id,u.firstName,u.surName FROM principal_school_review_assignment p
            JOIN usertable u ON u.userID=p.principal_id WHERE p.school_id=? AND p.effective_to IS NULL',[$school])->fetchAll(PDO::FETCH_ASSOC);
        if (count($current)>1) {
            ui_alert(['kind'=>'warning','title'=>'Appointment reconciliation required','text'=>'Resolve the overlapping assignments before proceeding.']);
            ui_dialog_end();
            return;
        }
        $hidden = ['previous'=>$current[0]['principal_id'] ?? 0];
        echo '<p>Current appointment: '.bs2_e($current ? trim($current[0]['firstName'].' '.$current[0]['surName']) : 'None').'</p>';
    }
    academic_form($url.'&panel='.$panel,$school,$panel,'Verified district record',$hidden);
    if ($panel === 'principal-appoint') {
        academic_field('principal','principal','Verified Principal account reference');
    } else {
        academic_field('school-governance','name','School name',['value'=>$panel==='school-identity' ? $scope['schoolName'] : '']);
        academic_field('school-governance','address','School address',['value'=>$panel==='school-identity' ? $scope['location'] : '']);
    }
    academic_field('school-governance','approval','District evidence reference');
    academic_confirm('school-governance','I verified the district record and confirm this change.');
    academic_submit($actions[$panel]);
    ui_dialog_end();
}

function academic_display_date(string $value): string
{
    return (new DateTimeImmutable($value))->format('M j, Y');
}

/** 31 August 2026, as the A-05 frames. */
function academic_long_date(string $value): string
{
    return (new DateTimeImmutable($value))->format('j F Y');
}

/** 26 to 27 November 2026; 29 March to 2 April 2027; 21 December 2026 to 1 January 2027. */
function academic_date_range(string $begins, string $ends): string
{
    $a = new DateTimeImmutable($begins);
    $b = new DateTimeImmutable($ends);
    if ($a->format('Y-m-d') === $b->format('Y-m-d')) {
        return $a->format('j F Y');
    }
    $first = $a->format('Y') !== $b->format('Y') ? $a->format('j F Y') : ($a->format('m') !== $b->format('m') ? $a->format('j F') : $a->format('j'));
    return $first . ' to ' . $b->format('j F Y');
}

function academic_calendar_view(PDO $db, int $school, array $years, ?array $year, bool $district, string $url, ?string $panel, string $schoolName = ''): void
{
    $details = $year ? $url . '&year=' . (int)$year['year_id'] : $url;
    $actions = [];
    if (!$year) {
        // A-05 list (140:2624; phone 140:3552): the current year first, then planned, then closed.
        $order = ['current'=>0,'planned'=>1,'closed'=>2];
        usort($years, static fn(array $a, array $b): int => [$order[$a['status']] ?? 3, $b['begins']] <=> [$order[$b['status']] ?? 3, $a['begins']]);
        if ($years === []) {
            ui_state(['kind'=>'empty','title'=>'No school years yet','text'=>$district ? 'Add the first school year.' : 'The district office adds school years.']);
        } else {
            $kinds = ['current'=>'success','planned'=>'info','closed'=>'neutral'];
            echo '<div class="admin-years"><table aria-label="School years"><thead><tr><th scope="col">School year</th><th scope="col">Dates</th>'
                . '<th scope="col">Terms</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody>';
            foreach ($years as $entry) {
                $terms = (int)$entry['term_count'];
                $dates = academic_long_date($entry['begins']) . ' to ' . academic_long_date($entry['ends']);
                echo '<tr><th scope="row"><strong>' . bs2_e($entry['year_name']) . '</strong><span class="admin-years__mobile">' . bs2_e($dates) . '</span></th>'
                    . '<td>' . bs2_e($dates) . '</td><td>' . bs2_e($terms === 0 ? 'No terms yet' : ($terms === 1 ? '1 term' : $terms . ' terms')) . '</td><td>';
                ui_status(['kind'=>$kinds[$entry['status']] ?? 'neutral','label'=>ucfirst($entry['status'])] + ($entry['status'] === 'closed' ? ['icon'=>'info'] : []));
                echo '</td><td><a href="' . bs2_e(bs2_href($url . '&year=' . (int)$entry['year_id'])) . '" aria-label="' . bs2_e('Open ' . $entry['year_name']) . '">'
                    . '<span>Open</span>' . bs2_icon_svg('chevron-right', null, 18) . '</a></td></tr>';
            }
            echo '</tbody></table></div>';
        }
        echo '<section class="ui-card admin-years__note"><h2 class="ui-card__title">One year is current</h2>'
            . '<p>Teachers mark attendance and grades in the current year. A closed year can be read, but not changed.</p>'
            . ($district ? '' : '<p>Only the district office can add or change school years.</p>') . '</section>';
        if ($district) {
            $actions['year-add'] = 'Add school year';
        }
    } else {
        // A-05 school year record (140:3691, 140:4249; exceptions 160:52863, 160:53172): the year name
        // is the page heading, its facts sit in the summary, the calendar in cards below.
        $id = (int)$year['year_id'];
        $open = $year['status'] !== 'closed';
        if ($open) {
            $actions['calendar-exception-add'] = 'Add an exception';
            if ($district) {
                $actions += ['term-add'=>'Add term','closed-day-add'=>'Add days'];
                if ($year['status'] === 'planned') {
                    $actions += ['year-current'=>'Make current','year-delete'=>'Delete year'];
                }
            }
        }
        $terms = school_query($db,'SELECT term_name,begins,ends FROM academic_term WHERE year_id=? ORDER BY begins',[$id])->fetchAll(PDO::FETCH_NUM);
        $days = school_query($db,'SELECT event_name,begins,ends FROM academic_calendar_day WHERE year_id=? AND school_id IS NULL ORDER BY begins,day_id',[$id])->fetchAll(PDO::FETCH_NUM);
        $exceptions = school_query($db,'SELECT event_name,begins,ends,kind FROM academic_calendar_day WHERE year_id=? AND school_id=? ORDER BY begins,day_id',[$id,$school])->fetchAll(PDO::FETCH_NUM);
        $button = static function (string $action) use ($actions,$details): void {
            if (isset($actions[$action])) {
                ui_link_button(['href'=>$details.'&panel='.$action,'label'=>$actions[$action],'variant'=>'secondary']);
            }
        };
        $items = static function (array $rows, callable $line): void {
            echo '<ul class="admin-items">';
            foreach ($rows as $row) {
                [$title,$text] = $line($row);
                echo '<li><strong>' . bs2_e($title) . '</strong><span>' . bs2_e($text) . '</span></li>';
            }
            echo '</ul>';
        };
        echo '<div class="admin-record-page">';
        echo '<a class="bs2-back" href="' . bs2_e(admin_back_href('setup',$url,'year')) . '">' . bs2_icon_svg('chevron-left') . '<span>Back</span></a>';
        echo '<section class="ui-card ui-record admin-record"><div class="ui-record__top"><div class="ui-identity"><span class="ui-identity__text">'
            . '<h1 class="ui-record__title">' . bs2_e($year['year_name']) . '</h1><span class="ui-record__sub">School year</span></span></div>'
            . '<div class="admin-record__side">';
        ui_status(match ($year['status']) {
            'current' => ['kind'=>'success','label'=>'Current'],
            'planned' => ['kind'=>'info','label'=>'Planned'],
            default => ['kind'=>'neutral','label'=>'Closed'],
        });
        if (isset($actions['year-current']) || isset($actions['year-delete'])) {
            echo '<div class="admin-record__actions">';
            $button('year-current');
            $button('year-delete');
            echo '</div>';
        }
        echo '</div></div>';
        ui_facts(['First day'=>academic_long_date($year['begins']),'Last day'=>academic_long_date($year['ends']),
            'Terms'=>(string)count($terms),'Days without lessons'=>count($days) === 1 ? '1 entry' : count($days).' entries'],
            'ui-facts--row admin-record__facts');
        echo '</section><div class="ui-grid admin-columns"><div class="ui-stack">';
        echo '<section class="ui-card admin-card"><h2 class="ui-card__title">Days without lessons</h2>';
        if ($days) {
            $items($days,static fn(array $d): array => [$d[0],academic_date_range($d[1],$d[2])]);
        } else {
            echo '<p class="admin-card__note">No days without lessons yet.</p>';
        }
        $button('closed-day-add');
        echo '</section></div><div class="ui-stack">';
        echo '<section class="ui-card admin-card"><h2 class="ui-card__title">Terms</h2>';
        if ($terms) {
            $items($terms,static fn(array $t): array => [$t[0],academic_date_range($t[1],$t[2])]);
        } else {
            echo '<p class="admin-card__note">No terms yet.</p>';
        }
        $button('term-add');
        echo '</section>';
        echo '<section class="ui-card admin-card"><h2 class="ui-card__title">Exceptions for a school</h2><p class="ui-card__sub">All other schools use these dates</p>';
        if ($exceptions) {
            $items($exceptions,static fn(array $e): array => [$schoolName !== '' ? $schoolName : $e[0],
                ($e[3] === 'open' ? 'School day ' : 'Closed ') . academic_date_range($e[1],$e[2]) . ($schoolName !== '' ? ' · ' . $e[0] : '')]);
        } else {
            echo '<p class="admin-card__note">No exceptions' . ($schoolName !== '' ? ' for ' . bs2_e($schoolName) : '') . '.</p>';
        }
        $button('calendar-exception-add');
        echo '</section>';
        echo '<section class="ui-card admin-card"><h2 class="ui-card__title">Where this is used</h2><p class="admin-card__note">'
            . 'Attendance, grades, reports and timetables use these dates. Marks that are already saved do not change when you edit them.</p></section>';
        echo '</div></div></div>';
    }
    if (!isset($actions[$panel])) {
        return;
    }
    $hidden = static function () use ($school,$panel,$year): void {
        ui_csrf_input('csrf',account_csrf_token('academic-setup'));
        foreach (['school'=>$school,'action'=>$panel] + ($year ? ['year'=>$year['year_id']] : []) as $key=>$value) {
            echo '<input type="hidden" name="' . bs2_e($key) . '" value="' . bs2_e((string)$value) . '">';
        }
    };
    $postUrl = bs2_e($details.'&panel='.$panel);
    if ($panel === 'year-current' || $panel === 'year-delete') {
        // A-05 confirmations are dialogs (Notes 140:4613): the dialog itself is the confirmation.
        $current = null;
        foreach ($years as $entry) {
            if ($entry['status'] === 'current') {
                $current = $entry['year_name'];
            }
        }
        $make = $panel === 'year-current';
        ui_dialog_start(['id'=>'academic-confirm','title'=>$make ? 'Make '.$year['year_name'].' the current year?' : 'Delete '.$year['year_name'].'?',
            'return'=>$details,'text'=>$make
                ? ($current !== null ? $current.' will be closed. Teachers can read it, but they cannot change its attendance or grades.' : 'Teachers use its dates for attendance and grades.')
                : 'The year has no records. This cannot be undone.']);
        echo '<form method="post" action="' . $postUrl . '">';
        $hidden();
        echo '<input type="hidden" name="confirm" value="1"><div class="ui-dialog__actions">';
        ui_link_button(['href'=>$details,'label'=>$make ? ($current !== null ? 'Keep '.$current : 'Cancel') : 'Keep year','variant'=>'secondary']);
        ui_button(['label'=>$make ? 'Make current' : 'Delete year','type'=>'submit','variant'=>$make ? 'primary' : 'danger']);
        echo '</div></form>';
        ui_dialog_end();
    } else {
        // Create forms are 440 side panels (Notes 140:4613 and 160:53399).
        ui_dialog_start(['id'=>'academic-panel','title'=>$panel === 'closed-day-add' ? 'Add days without lessons' : $actions[$panel],'return'=>$details,'panel'=>true]);
        echo '<form method="post" action="' . $postUrl . '" class="ui-sidepanel__form"><div class="ui-sidepanel__body">';
        $hidden();
        academic_field($panel,'name','Name',$panel === 'year-add' ? ['hint'=>'For example 2027–28.'] : []);
        echo '<div class="ui-sidepanel__pair">';
        foreach (['begins'=>'First day','ends'=>'Last day'] as $key=>$label) {
            $id = bs2_e($panel.'-'.$key);
            echo '<div class="ui-field"><label class="ui-field__label" for="'.$id.'">'.bs2_e($label).'</label>'
                .'<input class="ui-field__control" id="'.$id.'" name="'.$key.'" type="date" required></div>';
        }
        echo '</div>';
        if ($panel === 'year-add') {
            ui_alert(['kind'=>'info','title'=>'Starts as Planned','text'=>'Nothing changes for teachers until you make it current.']);
        }
        if ($panel === 'calendar-exception-add') {
            academic_options($panel,'kind','What is different?',['closed'=>'No lessons','open'=>'A school day']);
            academic_field($panel,'approval','Approval document',['hint'=>'Name or number']);
            academic_field($panel,'reason','Reason');
        }
        echo '</div><div class="ui-sidepanel__actions">';
        ui_link_button(['href'=>$details,'label'=>'Cancel','variant'=>'secondary']);
        ui_button(['label'=>$panel === 'closed-day-add' ? 'Add days' : ($panel === 'calendar-exception-add' ? 'Add exception' : $actions[$panel]),'type'=>'submit']);
        echo '</div></form>';
        ui_dialog_end();
    }
    echo '<script defer src="' . bs2_e(bs2_asset('js/bs2-portal.js')) . '"></script>';
}

function class_editor_value(string $field, string $fallback=''): string
{
    return is_string($_POST[$field] ?? null) ? $_POST[$field] : $fallback;
}

function class_editor_start(string $url, int $school, string $action, array $extra=[]): void
{
    echo '<form method="post" class="class-editor" action="'.bs2_e($url).'">';
    ui_csrf_input('csrf',account_csrf_token('academic-setup'));
    foreach (['school'=>$school,'action'=>$action]+$extra as $name=>$value) {
        echo '<input type="hidden" name="'.bs2_e($name).'" value="'.bs2_e((string)$value).'">';
    }
}

function class_editor_end(string $url, string $label, string $cancel='Cancel'): void
{
    echo '<div class="class-actions">';
    ui_link_button(['href'=>$url,'label'=>$cancel,'variant'=>'secondary']);
    ui_button(['label'=>$label,'type'=>'submit','variant'=>$label==='Archive class'?'danger':'primary']);
    echo '</div></form>';
    ui_dialog_end();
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
