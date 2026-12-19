<?php
declare(strict_types=1);
require_once __DIR__.'/record_authority.php';
require_once __DIR__.'/attendance_reporting.php';
require_once __DIR__.'/academic_setup.php';

function verified_attendance_session(PDO $db, int $sessionId, int $actor, int $role): array
{
    $session = school_query($db, "SELECT v.*,s.school_id FROM verified_class_session v
        JOIN organization_school_scope s ON s.scope_id=v.scope_id AND s.current_school_id=s.school_id
        JOIN usertable viewer ON viewer.userID=? AND viewer.categoryID=? AND viewer.email_verified=1
        WHERE v.session_id=? AND v.revoked_at IS NULL AND v.reviewed_at<=UTC_TIMESTAMP(6)
        AND s.confirmed_at<=v.reviewed_at FOR UPDATE", [$actor,$role,$sessionId])->fetch(PDO::FETCH_ASSOC);
    if (!$session || ($role === ROLE_TEACHER && (int)$session['teacher_id'] !== $actor)) {
        throw new SchoolScopeDenied();
    }
    if ($role !== ROLE_TEACHER) {
        verified_record_scope($db,$actor,$role,(int)$session['school_id']);
    }
    if (!in_array($session['timezone'],DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC),true)) {
        throw new SchoolStateConflict();
    }
    $start = new DateTimeImmutable($session['starts_at'],new DateTimeZone('UTC'));
    $end = new DateTimeImmutable($session['ends_at'],new DateTimeZone('UTC'));
    $zone = new DateTimeZone($session['timezone']);
    if ($start->setTimezone($zone)->format('Y-m-d') !== $session['school_day']
        || $end->setTimezone($zone)->format('Y-m-d') !== $session['school_day']) {
        throw new SchoolStateConflict();
    }
    $roster = school_query($db, "SELECT r.student_id,u.firstName AS first_name,u.surName AS last_name,
           (p.school_id=? AND p.student_id=r.student_id AND p.effective_from<=?
            AND (p.effective_to IS NULL OR p.effective_to>?) AND (p.expires_at IS NULL OR p.expires_at>?)
            AND NOT EXISTS(SELECT 1 FROM school_authority_reconciliation c
              WHERE c.open_subject_id=r.student_id AND c.authority_kind='student_placement')) AS verified
        FROM verified_class_roster r JOIN student_school_placement p ON p.period_id=r.placement_period_id
        JOIN usertable u ON u.userID=r.student_id AND u.categoryID=5
        WHERE r.session_id=? ORDER BY u.surName,u.firstName,r.student_id",
        [$session['school_id'],$session['starts_at'],$session['starts_at'],$session['starts_at'],$sessionId])->fetchAll(PDO::FETCH_ASSOC);
    $expected = (int)school_query($db,'SELECT COUNT(*) FROM verified_class_roster WHERE session_id=?',[$sessionId])->fetchColumn();
    if (count($roster) !== $expected || in_array(0,array_map('intval',array_column($roster,'verified')),true)) {
        throw new SchoolStateConflict();
    }
    $head = school_query($db,'SELECT revision_id,revision_no,change_kind FROM attendance_session_revision
        WHERE session_id=? ORDER BY revision_no DESC LIMIT 1',[$sessionId])->fetch(PDO::FETCH_ASSOC) ?: null;
    $marks = $head ? school_query($db,'SELECT student_id,mark FROM attendance_session_mark WHERE revision_id=?',
        [$head['revision_id']])->fetchAll(PDO::FETCH_KEY_PAIR) : [];
    $people = array_map(static fn(array $row): array => [
        'student_id'=>(int)$row['student_id'],'first_name'=>$row['first_name'],'last_name'=>$row['last_name'],
        'mark'=>$marks[$row['student_id']]??null,
    ],$roster);
    $now = new DateTimeImmutable('now',new DateTimeZone('UTC'));
    $state = $head === null ? 'unmarked' : ($head['change_kind']==='draft' ? 'draft' : 'finalized');
    $reporting = attendance_report($state==='finalized' && $end<=$now
        ? array_map(static fn(array $row): array => [
            'key'=>$row['student_id'],'school_day'=>$session['school_day'],'finalized_mark'=>$row['mark'],
        ],$people) : null);
    return [
        'session_id'=>$sessionId,'label'=>$session['lesson_label'],'period'=>$session['period_label'],
        'school_day'=>$session['school_day'],'timezone'=>$session['timezone'],
        'started'=>$start<=$now,'elapsed'=>$end<=$now,'state'=>$state,
        'revision'=>(int)($head['revision_no']??0),'roster'=>$people,'reporting'=>$reporting,
    ];
}

function reviewed_session_period_report(PDO $db, int $school, ?int $periodId, int $principal): array
{
    $base = verified_attendance_report($db,$school,$periodId);
    if ($periodId===null || $base['state']==='unavailable') {
        return $base;
    }
    $members = school_query($db,'SELECT link.session_id,
            (s.current_school_id=p.school_id AND BINARY v.calendar_ref=BINARY p.academic_calendar_ref
                AND v.reviewed_at<=p.reviewed_at) AS matches_review
        FROM verified_attendance_period_session link
        JOIN verified_attendance_period p ON p.period_id=link.period_id
        JOIN verified_class_session v ON v.session_id=link.session_id
        JOIN organization_school_scope s ON s.scope_id=v.scope_id
        WHERE link.period_id=? ORDER BY link.session_id',[$periodId])->fetchAll(PDO::FETCH_ASSOC);
    if ($members===[]) {
        return $base;
    }
    if ($base['state']!=='empty') {
        return attendance_report(null);
    }
    $period = $base['period'];
    $opportunities = [];
    foreach ($members as $member) {
        if ((int)$member['matches_review']!==1) {
            return attendance_report(null);
        }
        $id = $member['session_id'];
        try {
            $session = verified_attendance_session($db,(int)$id,$principal,ROLE_PRINCIPAL);
        } catch (SchoolScopeDenied | SchoolStateConflict) {
            return attendance_report(null);
        }
        if (!$session['elapsed'] || $session['timezone']!==$period['timezone']
            || $session['school_day']<$period['start'] || $session['school_day']>$period['end']) {
            return attendance_report(null);
        }
        foreach ($session['roster'] as $student) {
            $opportunities[] = [
                'key'=>$id.':'.$student['student_id'],'school_day'=>$session['school_day'],
                'finalized_mark'=>$session['state']==='finalized'?$student['mark']:null,
            ];
        }
    }
    return attendance_report($opportunities)+['period'=>$period];
}

/** Calendar decisions apply to every route that writes a verified attendance revision. */
function attendance_check_day_status(string $status, string $kind): void
{
    if ($status === 'closed') {
        throw new SchoolStateConflict('closed');
    }
    if ($status !== 'open' && $kind === 'finalized') {
        throw new SchoolStateConflict('calendar_unconfirmed');
    }
}

function write_attendance_revision(PDO $db, array $session, int $actor, int $role, string $kind, int $expected, array $marks, ?string $reason): int
{
    if (($kind === 'correction' && $role !== ROLE_PRINCIPAL)
        || (in_array($kind,['draft','finalized'],true) && $role !== ROLE_TEACHER)) {
        throw new SchoolScopeDenied();
    }
    if (!$db->inTransaction()) {
        throw new LogicException('Attendance revisions require a transaction.');
    }
    $scope = school_query($db, 'SELECT s.school_id,v.school_day,v.timezone FROM verified_class_session v
        JOIN organization_school_scope s ON s.scope_id=v.scope_id AND s.current_school_id=s.school_id
        WHERE v.session_id=? AND v.revoked_at IS NULL FOR UPDATE', [$session['session_id']])->fetch(PDO::FETCH_ASSOC);
    if (!$scope) {
        throw new SchoolScopeDenied();
    }
    $dayStatus = academic_day_status($db,(int)$scope['school_id'],$scope['school_day']);
    attendance_check_day_status($dayStatus,$kind);
    $session = verified_attendance_session($db,(int)$session['session_id'],$actor,$role);
    $today = (new DateTimeImmutable('now',new DateTimeZone($session['timezone'])))->format('Y-m-d');
    if (!$session['started'] || $session['school_day'] > $today) {
        throw new SchoolStateConflict('not_started');
    }
    $permission = null;
    if ($kind === 'finalized' && $session['school_day'] < $today) {
        $permission = school_query($db,'SELECT permission_id FROM attendance_late_permission
            WHERE session_id=? AND school_id=? AND teacher_id=? AND open_permission=1
            AND valid_until>=? AND granted_at<=UTC_TIMESTAMP(6) FOR UPDATE',
            [$session['session_id'],$scope['school_id'],$actor,$today])->fetchColumn();
        if (!$permission) {
            throw new SchoolStateConflict('not_today');
        }
    }
    if ($session['revision'] !== $expected || $session['roster'] === []
        || ($session['state']==='finalized') !== ($kind==='correction')) {
        throw new SchoolStateConflict();
    }
    if (!in_array($kind,['draft','finalized','correction'],true)
        || ($kind === 'correction' && ($reason === null || !preg_match('/\A[A-Za-z0-9._:-]{1,96}\z/',$reason)))) {
        throw new InvalidArgumentException('Invalid attendance transition.');
    }
    $roster = array_column($session['roster'],'mark','student_id');
    if (array_diff_key($marks,$roster) !== [] || array_diff_key($roster,$marks) !== []) {
        throw new InvalidArgumentException('A complete roster snapshot is required.');
    }
    foreach ($marks as $mark) {
        if (!in_array($mark,[null,'present','absent','late'],true)) {
            throw new InvalidArgumentException('Invalid attendance mark.');
        }
    }
    if ($kind === 'finalized' && ($session['state'] !== 'draft'
        || in_array(null,$marks,true) || $marks != $roster)) {
        throw new SchoolStateConflict('Save the complete attendance draft before finalizing.');
    }
    if ($kind === 'correction') {
        if (!preg_match('/\Acorrection:([1-9][0-9]*)\z/',$reason,$match)) {
            throw new SchoolScopeDenied();
        }
        $request = school_query($db,"SELECT student_id,previous_mark,requested_mark FROM attendance_correction
            WHERE correction_id=? AND session_id=? AND status='waiting' FOR UPDATE",
            [$match[1],$session['session_id']])->fetch(PDO::FETCH_ASSOC);
        $changed = array_filter($marks,static fn($mark,$id): bool => $mark!==$roster[$id],ARRAY_FILTER_USE_BOTH);
        if (!$request || $changed !== [(int)$request['student_id'] => $request['requested_mark']]
            || $roster[$request['student_id']] !== $request['previous_mark']) {
            throw new SchoolStateConflict('The correction no longer matches the saved attendance.');
        }
    }
    $next = $expected+1;
    school_query($db,'INSERT INTO attendance_session_revision(session_id,revision_no,changed_by,change_kind,reason_ref,changed_at)
        VALUES (?,?,?,?,?,UTC_TIMESTAMP(6))',[$session['session_id'],$next,$actor,$kind,$kind==='correction'?$reason:null]);
    $revision = (int)$db->lastInsertId();
    foreach ($marks as $student=>$mark) {
        if ($mark !== null) {
            school_query($db,'INSERT INTO attendance_session_mark(session_id,revision_id,student_id,mark) VALUES (?,?,?,?)',
                [$session['session_id'],$revision,$student,$mark]);
        }
    }
    if ($permission !== null) {
        $used = school_query($db,'UPDATE attendance_late_permission SET used_revision=?,used_at=UTC_TIMESTAMP(6)
            WHERE permission_id=? AND open_permission=1 AND valid_until>=?',
            [$next,$permission,$today])->rowCount();
        if ($used !== 1) {
            throw new SchoolStateConflict('not_today');
        }
    }
    return $next;
}
