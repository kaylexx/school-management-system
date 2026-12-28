<?php

declare(strict_types=1);

require_once __DIR__ . '/school_authority.php';

/** Recheck both account and placement under the same locks used by link and transfer writes. */
function family_record_scope(PDO $db, int $actor, int $role, int $student, int $epoch): array
{
    if (!$db->inTransaction() || !in_array($role,[ROLE_PARENT,ROLE_STUDENT],true)
        || ($role === ROLE_STUDENT && $actor !== $student)) {
        throw new SchoolScopeDenied();
    }
    $viewer = school_query($db,'SELECT 1 FROM usertable WHERE userID=? AND categoryID=? AND account_disabled=0 AND email_verified=1 AND auth_epoch=?',
        [$actor,$role,$epoch])->fetchColumn();
    $placement = school_current_period($db,'student',$student);
    if (!$viewer || !$placement) {
        throw new SchoolScopeDenied();
    }
    $school = (int)$placement['school_id'];
    if ($role === ROLE_PARENT && !school_parent_children($db,$actor,$student,$school)) {
        throw new SchoolScopeDenied();
    }
    return ['school'=>$school,'placement'=>(int)$placement['period_id']];
}

/** Historical attendance already released through the approved record provenance service. */
function family_released_attendance(PDO $db, int $actor, int $role, int $student, int $epoch, ?int $record = null): array
{
    return school_transaction($db,[$actor,$student],static function () use ($db,$actor,$role,$student,$epoch,$record): array {
        $scope = family_record_scope($db,$actor,$role,$student,$epoch);
        $rows = school_query($db,"SELECT a.attendanceID AS record_id,a.studentID,a.date,a.period,a.status,p.school_id
            FROM attendance a JOIN attendance_record_provenance p ON p.attendance_id=a.attendanceID
            WHERE p.school_id=? AND p.student_id=? AND a.studentID=p.student_id AND p.attendance_day=a.date
              AND BINARY p.recorded_period=BINARY a.period AND p.recorded_status=a.status
              AND p.revoked_at IS NULL AND p.verified_at<=UTC_TIMESTAMP(6) AND p.family_released_at<=UTC_TIMESTAMP(6)
              AND (? IS NULL OR a.attendanceID=?)
            ORDER BY a.date DESC,a.attendanceID DESC LIMIT 50",[$scope['school'],$student,$record,$record])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            school_query($db,'INSERT INTO attendance_record_access(attendance_id,viewer_id,scope_ref,accessed_at)
                VALUES (?,?,?,UTC_TIMESTAMP(6))',[$row['record_id'],$actor,$role === ROLE_PARENT ? 'verified-parent-pair' : 'student-self']);
        }
        return $rows;
    });
}


/** Shell links for the current verified child or the signed-in Student. Call after the shell loads. */
function family_portal_nav(string $portal, ?int $child, string $current): array
{
    $base = bs2_url('portal/v2/'.$portal.'/');
    if ($portal === 'student') {
        $item = static fn(string $route, string $label, string $icon): array =>
            ['label'=>$label, 'href'=>$base.$route.'.php', 'icon'=>$icon, 'current'=>$route === $current];
        return [
            ['label'=>'My school', 'items'=>[
                $item('index','Overview','home'),
                $item('grades','Grades','chart'),
                $item('attendance','Attendance','calendar-check'),
                $item('assignments','Assignments','note'),
            ]],
            // S-08: Documents under Learning, below Courses (Icon/File text in the frames; Assignments is Icon/Note).
            ['label'=>'Learning', 'items'=>[
                $item('schedule','Schedule','calendar'),
                $item('courses','Courses','book'),
                $item('documents','Documents','file-text'),
            ]],
        ];
    }
    $query = $portal === 'parent' && $child ? '?child='.$child : '';
    $icons = ['index'=>'home','attendance'=>'calendar-check','grades'=>'chart','assignments'=>'file-text',
        'schedule'=>'calendar','documents'=>'book','reports'=>'note','messages'=>'message','courses'=>'bookshelf'];
    $item = static fn(string $route, string $label): array => ['label'=>$label,'href'=>$base.$route.'.php'.$query,
        'icon'=>$icons[$route],'current'=>$route === $current];
    if ($portal === 'parent') {
        // F-01 to F-08 navigation: Family and School groups. School holds Schedule, Documents and Messages as in
        // the frozen frames; Parent has no Reports page (the owner, 2026-12-19: Messages was wrongly replaced by Reports).
        $family = [$item('index','Overview')];
        if ($child === null) {
            return [['label'=>'Family','items'=>$family]];
        }
        $family[] = $item('attendance','Attendance');
        $family[] = $item('grades','Grades');
        $family[] = $item('assignments','Assignments');
        return [['label'=>'Family','items'=>$family],
            ['label'=>'School','items'=>[$item('schedule','Schedule'),$item('documents','Documents'),$item('messages','Messages')]]];
    }
    $links = ['index'=>'Overview','grades'=>'Grades','attendance'=>'Attendance','assignments'=>'Assignments',
        'schedule'=>'Schedule','documents'=>'Documents','reports'=>'Reports','courses'=>'Courses'];
    $items = [];
    foreach ($links as $route=>$label) {
        $items[] = $item($route,$label);
    }
    return [['label'=>'My school','items'=>$items]];
}
