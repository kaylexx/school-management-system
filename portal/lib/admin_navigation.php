<?php
declare(strict_types=1);

/** Shared shell navigation for Administrator pages. School context is only a selection hint. */
function admin_portal_navigation(string $current, ?int $school = null): array
{
    $base = bs2_url('portal/v2/admin/');
    $groups = [
        'Workspace'=>[
            'dashboard'=>['Dashboard','accounts.php?view=dashboard','home'],
            'users'=>['Users','accounts.php?view=users','user'],
            'schools'=>['Schools','academic-setup.php?view=schools','book'],
            'documents'=>['Documents','documents.php','file-text'],
        ],
        'Academic setup'=>[
            'years'=>['School years','academic-setup.php?view=years','calendar'],
            'classes'=>['Grades and classes','academic-setup.php?view=classes','building'],
            'subjects'=>['Subjects','subjects.php','layers'],
        ],
    ];
    $nav = [];
    foreach ($groups as $label=>$links) {
        $items = [];
        foreach ($links as $key=>[$name,$path,$icon]) {
            $query = $school && !in_array($key,['users'],true) ? (str_contains($path,'?') ? '&' : '?').'school='.$school : '';
            $items[] = ['label'=>$name,'href'=>$base.$path.$query,'icon'=>$icon,'current'=>$key === $current];
        }
        $nav[] = ['label'=>$label,'items'=>$items];
    }
    return $nav;
}


/** Keep secondary tools accessible from the account dropdown on desktop and mobile. */
function admin_account_links(?int $school): array
{
    $base = bs2_url('portal/v2/admin/');
    $query = $school ? '&school='.$school : '';
    return [
        ['label'=>'Change password','href'=>$base.'change-password.php','icon'=>'lock'],
        ['label'=>'District reports','href'=>$base.'reports.php'.($school ? '?school='.$school : ''),'icon'=>'chart'],
        ['label'=>'Rooms','href'=>$base.'academic-setup.php?view=rooms'.$query,'icon'=>'building'],
        ['label'=>'Bell periods','href'=>$base.'academic-setup.php?view=bell'.$query,'icon'=>'clock'],
    ];
}
