<?php
declare(strict_types=1);

require_once __DIR__.'/admin_school_profile.php';
require_once __DIR__.'/admin_accounts.php';

/** The directory uses the same verified assignments as Users. The old schooltable principal is not authority. */
function admin_schools_list(PDO $db, int $actor, array $schools, string $search): array
{
    $list = [];
    foreach ($schools as $id=>$name) {
        if ($search !== '' && mb_stripos($name,$search) === false) {
            continue;
        }
        $row = academic_scope($db,$actor,(int)$id);
        if (!$row) {
            continue;
        }
        $counts = admin_managed_accounts($db,$actor,(int)$id,totals:true);
        $active = array_column($counts,'active','categoryID');
        $appointments = school_appointments($db,(int)$id);
        $hasPrincipal = (int)($active[ROLE_PRINCIPAL] ?? 0) === 1 && count($appointments) === 1;
        $office = school_office_record($db,(int)$id);
        $list[] = [
            'id'=>(int)$id, 'name'=>$name, 'address'=>$row['location'], 'phone'=>$office['phone'] ?? '',
            'principal'=>$hasPrincipal ? trim($appointments[0]['firstName'].' '.$appointments[0]['surName']) : null,
            'count'=>array_sum(array_column($counts,'total')),
            'review'=>count($appointments)>1, 'draft'=>!empty($office['phone']) && empty($office['confirmed_on']),
        ];
    }
    return $list;
}

function admin_school_years(PDO $db, int $org): array
{
    return school_query($db,"SELECT year_id,year_name,begins,ends,status FROM academic_year
        WHERE organization_id=? ORDER BY (status='current') DESC,begins DESC,year_id DESC",
        [$org])->fetchAll(PDO::FETCH_ASSOC);
}

function admin_school_panel(PDO $db, int $actor, array $scope, bool $create, bool $district): array
{
    $school = (int)$scope['schoolID'];
    $office = $create ? [] : school_office_record($db,$school);
    $current = $create ? [] : school_appointments($db,$school);
    $previous = (int)($current[0]['principal_id'] ?? 0);
    $identity = $district && admin_school_governance_enabled();
    $principals = $identity ? school_principal_options($db,$actor,(int)$scope['organization_id']) : [];
    if ($previous) {
        $name = trim($current[0]['firstName'].' '.$current[0]['surName']);
        $principals[$previous] = $name.($current[0]['account_disabled'] || !$current[0]['email_verified'] ? ' (inactive)' : '');
    }
    $selected = $previous ?: (int)($office['proposed_principal'] ?? 0);
    $values = [
        'name'=>$create?'':$scope['schoolName'], 'address'=>$create?'':$scope['location'],
        'website'=>$create?'':$scope['website'], 'principal'=>isset($principals[$selected])?$selected:0,
        'phone'=>$office['phone'] ?? '', 'fax'=>$office['fax'] ?? '', 'email'=>$office['email'] ?? '',
        'hours'=>$office['office_hours'] ?? '', 'confirmed_on'=>$office['confirmed_on'] ?? '', 'approval'=>'',
    ];
    return compact('identity','principals','previous','values') + ['conflict'=>count($current)>1];
}

function admin_scale_read(PDO $db, int $year, ?int $school): ?array
{
    return school_query($db,'SELECT * FROM academic_grading_scale WHERE year_id=? AND school_id <=> ?',
        [$year,$school])->fetch(PDO::FETCH_ASSOC) ?: null;
}

function admin_scale_versions(PDO $db, int $actor, int $org, int $year): array
{
    return school_query($db,'SELECT DISTINCT s.schoolID,s.schoolName,g.scale_id,g.approved_at
        FROM academic_grading_scale g JOIN academic_year y ON y.year_id=g.year_id
        JOIN schooltable s ON s.schoolID=g.school_id
        JOIN active_verified_school_grant a ON a.school_id=s.schoolID AND a.organization_id=y.organization_id
        WHERE a.administrator_id=? AND y.organization_id=? AND g.year_id=? ORDER BY s.schoolName,s.schoolID',
        [$actor,$org,$year])->fetchAll(PDO::FETCH_ASSOC);
}

/** A preview is always an explicit draft. It does not determine the scale used on a report. */
function admin_scale_letter(array $bands, int $score): string
{
    foreach ($bands as $letter=>$minimum) {
        if ($score >= $minimum) {
            return (string)$letter;
        }
    }
    return '';
}

function admin_school_post(string $url, int $school, string $action, array $hidden=[], string $class=''): void
{
    echo '<form method="post" action="'.bs2_e($url).'"'.($class !== '' ? ' class="'.bs2_e($class).'"' : '').'>';
    ui_csrf_input('csrf',account_csrf_token('academic-setup'));
    foreach (['school'=>$school,'action'=>$action]+$hidden as $key=>$value) {
        echo '<input type="hidden" name="'.bs2_e($key).'" value="'.bs2_e((string)$value).'">';
    }
}

function admin_scale_target(PDO $db, int $school, int $org, array $input): void
{
    $year = academic_id($input,'year');
    if (!school_query($db,"SELECT 1 FROM academic_year WHERE year_id=? AND organization_id=? AND status<>'closed'",
            [$year,$org])->fetchColumn() || admin_scale_read($db,$year,$school)) {
        throw new SchoolStateConflict('Choose an open school year without an existing exception.');
    }
    academic_value($input,'reason',240);
    academic_approval_reference($input);
}

function admin_scale_eligible(PDO $db, int $actor, int $org, array $schools, array $versions): array
{
    $eligible = [];
    $assigned = array_map('intval',array_column($versions,'schoolID'));
    foreach ($schools as $id=>$name) {
        if (in_array((int)$id,$assigned,true)) {
            continue;
        }
        $scope = academic_scope($db,$actor,(int)$id);
        if ($scope && (int)$scope['organization_id']===$org) {
            $eligible[$id]=$name;
        }
    }
    return $eligible;
}
