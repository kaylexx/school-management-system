<?php
declare(strict_types=1);

/** Shared shell navigation for Administrator pages. School context is only a selection hint. */
function admin_portal_navigation(string $current, ?int $school = null): array
{
    $base = bs2_url('portal/v2/admin/');
    $groups = [
        'Workspace'=>[
            'dashboard'=>['Dashboard','accounts.php?view=dashboard','home'],
            'users'=>['Users','accounts.php?view=users','people'],
            'schools'=>['Schools','academic-setup.php?view=schools','book'],
            'documents'=>['Documents','documents.php','file-text'],
            'reports'=>['District reports','reports.php','book'],
        ],
        'Academic setup'=>[
            'years'=>['School years','academic-setup.php?view=years','calendar'],
            'classes'=>['Grades and classes','academic-setup.php?view=classes','book'],
            'subjects'=>['Subjects','subjects.php','book'],
            'rooms'=>['Rooms','academic-setup.php?view=rooms','book'],
            'bell'=>['Bell periods','academic-setup.php?view=bell','clock'],
        ],
        'Account'=>['password'=>['Change password','change-password.php','lock']],
    ];
    $nav = [];
    foreach ($groups as $label=>$links) {
        $items = [];
        foreach ($links as $key=>[$name,$path,$icon]) {
            $query = $school && $key !== 'password' ? (str_contains($path,'?') ? '&' : '?').'school='.$school : '';
            $items[] = ['label'=>$name,'href'=>$base.$path.$query,'icon'=>$icon,'current'=>$key === $current];
        }
        $nav[] = ['label'=>$label,'items'=>$items];
    }
    return $nav;
}
