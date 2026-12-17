<?php
declare(strict_types=1);

require_once __DIR__.'/attendance_session.php';

function intake_id(array $input, string $key): int
{
    $id = auth_positive_id($input[$key] ?? null);
    if ($id === null) {
        throw new InvalidArgumentException('Invalid identifier.');
    }
    return $id;
}

function intake_ref(array $input, string $key): string
{
    $value = $input[$key] ?? null;
    if (!is_string($value) || !preg_match('/\A[A-Za-z0-9][A-Za-z0-9._:-]{0,95}\z/',$value)) {
        throw new InvalidArgumentException('An evidence reference is required.');
    }
    return $value;
}

function intake_label(array $input, string $key, int $limit): string
{
    $value = $input[$key] ?? null;
    if (!is_string($value) || trim($value)==='' || mb_strlen($value)>$limit) {
        throw new InvalidArgumentException('Invalid reviewed label.');
    }
    return trim($value);
}

function intake_time(array $input, string $key): DateTimeImmutable
{
    $value = $input[$key] ?? null;
    $time = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z',$value,new DateTimeZone('UTC')) : false;
    if (!$time || $time->format('Y-m-d\TH:i:s\Z')!==$value) {
        throw new InvalidArgumentException('Use a valid UTC timestamp.');
    }
    return $time;
}

function intake_verified_session(PDO $db, int $reviewer, array $input): int
{
    $school = intake_id($input,'school_id');
    $teacher = intake_id($input,'teacher_id');
    $start = intake_time($input,'starts_at');
    $end = intake_time($input,'ends_at');
    $timezone = $input['timezone']??null;
    $roster = $input['roster']??null;
    if (!is_string($timezone) || !in_array($timezone,DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC),true)
        || $end<=$start || !is_array($roster) || !array_is_list($roster) || $roster===[]) {
        throw new InvalidArgumentException('Reviewed session is incomplete.');
    }
    $zone = new DateTimeZone($timezone);
    $day = $start->setTimezone($zone)->format('Y-m-d');
    if ($end->setTimezone($zone)->format('Y-m-d')!==$day) {
        throw new InvalidArgumentException('Session must belong to one school day.');
    }
    $args = [
        intake_ref($input,'class_ref'),intake_ref($input,'subject_ref'),intake_label($input,'lesson_label',120),
        intake_label($input,'period_label',32),$day,$timezone,$start->format('Y-m-d H:i:s'),$end->format('Y-m-d H:i:s'),
        intake_ref($input,'calendar_ref'),intake_ref($input,'timetable_ref'),intake_ref($input,'assignment_ref'),$reviewer,
    ];
    $people = [];
    foreach ($roster as $member) {
        if (!is_array($member)) {
            throw new InvalidArgumentException('Invalid roster entry.');
        }
        $student = intake_id($member,'student_id');
        if (isset($people[$student])) {
            throw new InvalidArgumentException('Duplicate roster student.');
        }
        $people[$student] = [intake_id($member,'placement_period_id'),intake_ref($member,'enrollment_ref')];
    }
    return school_transaction($db,[$reviewer,$teacher,...array_keys($people)],
        static function () use ($db,$reviewer,$school,$teacher,$args,$people,$start,$end,$day): int {
            verified_record_scope($db,$reviewer,ROLE_PRINCIPAL,$school);
            $scope = school_query($db,'SELECT scope_id FROM organization_school_scope
                WHERE current_school_id=? AND confirmed_at<=UTC_TIMESTAMP(6) FOR UPDATE',[$school])->fetchColumn();
            if (!$scope || !school_query($db,'SELECT 1 FROM usertable WHERE userID=? AND categoryID=3 AND email_verified=1',[$teacher])->fetchColumn()) {
                throw new SchoolScopeDenied();
            }
            if (academic_day_status($db,$school,$day) === 'closed') {
                throw new SchoolStateConflict('A lesson cannot be scheduled on a closed school day.');
            }
            $from=$start->format('Y-m-d H:i:s');
            $to=$end->format('Y-m-d H:i:s');
            $ids=array_keys($people);
            $markers=implode(',',array_fill(0,count($ids),'?'));
            if (school_query($db,"SELECT 1 FROM verified_class_session v
                WHERE v.scope_id=? AND v.revoked_at IS NULL AND v.reviewed_at IS NOT NULL
                AND v.starts_at<? AND v.ends_at>?
                AND (v.teacher_id=? OR v.class_ref=? OR EXISTS (
                    SELECT 1 FROM verified_class_roster r WHERE r.session_id=v.session_id AND r.student_id IN ($markers)))
                LIMIT 1",[$scope,$to,$from,$teacher,$args[0],...$ids])->fetchColumn()) {
                throw new SchoolStateConflict();
            }
            school_query($db,'INSERT INTO verified_class_session(scope_id,teacher_id,class_ref,subject_ref,lesson_label,period_label,
                school_day,timezone,starts_at,ends_at,calendar_ref,timetable_ref,assignment_ref,reviewed_by,reviewed_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6))',[$scope,$teacher,...$args]);
            $id = (int)$db->lastInsertId();
            foreach ($people as $student=>[$placement,$evidence]) {
                school_query($db,'INSERT INTO verified_class_roster(session_id,student_id,placement_period_id,enrollment_ref)
                    VALUES (?,?,?,?)',[$id,$student,$placement,$evidence]);
            }
            // Validate every linked placement against the scheduled instant before committing.
            verified_attendance_session($db,$id,$reviewer,ROLE_PRINCIPAL);
            return $id;
        });
}

function intake_verified_report(PDO $db, int $reviewer, array $input): int
{
    $school = intake_id($input,'school_id');
    $student = intake_id($input,'student_id');
    $args = [intake_ref($input,'period_ref'),intake_id($input,'version'),intake_label($input,'title',160),
        intake_ref($input,'evidence_ref'),$reviewer];
    $lines = $input['grades']??null;
    if (!is_array($lines) || !array_is_list($lines) || $lines===[]) {
        throw new InvalidArgumentException('Reviewed grade publications are required.');
    }
    $grades = [];
    foreach ($lines as $line) {
        if (!is_array($line)) {
            throw new InvalidArgumentException('Invalid report line.');
        }
        $grade = intake_id($line,'grade_id');
        if (isset($grades[$grade])) {
            throw new InvalidArgumentException('Duplicate report line.');
        }
        $grades[$grade] = intake_ref($line,'publication_ref');
    }
    return school_transaction($db,[$reviewer,$student],static function () use ($db,$reviewer,$school,$student,$args,$grades): int {
        verified_record_scope($db,$reviewer,ROLE_PRINCIPAL,$school);
        if (!school_query($db,'SELECT 1 FROM usertable WHERE userID=? AND categoryID=5',[$student])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        foreach ($grades as $grade=>$reference) {
            if (!school_query($db,'SELECT 1 FROM verified_grade_record g JOIN student_grades s
                    ON s.gradeID=g.grade_id AND s.studentID=g.student_id AND s.assignmentID=g.assignment_id
                WHERE g.grade_id=? AND g.school_id=? AND g.student_id=? AND BINARY g.publication_ref=BINARY ?
                AND g.published_at<=UTC_TIMESTAMP(6) AND g.withdrawn_at IS NULL
                AND s.gradedDate=g.graded_day AND (s.pointsEarned <=> g.points_earned)
                AND (s.percentage <=> g.percentage) AND (BINARY s.letterGrade <=> BINARY g.letter_grade)',
                [$grade,$school,$student,$reference])->fetchColumn()) {
                throw new SchoolStateConflict();
            }
        }
        school_query($db,'INSERT INTO verified_academic_report(school_id,student_id,period_ref,version_no,title,evidence_ref,reviewed_by,reviewed_at)
            VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6))',[$school,$student,...$args]);
        $id = (int)$db->lastInsertId();
        foreach ($grades as $grade=>$reference) {
            school_query($db,'INSERT INTO verified_academic_report_grade(report_id,grade_id,grade_publication_ref) VALUES (?,?,?)',
                [$id,$grade,$reference]);
        }
        return $id;
    });
}

function intake_reviewed_period(PDO $db, int $reviewer, array $input): int
{
    $school = intake_id($input,'school_id');
    $calendar = intake_ref($input,'calendar_ref');
    $source = intake_ref($input,'opportunity_source_ref');
    $timezone = $input['timezone']??null;
    $sessionIds = $input['session_ids']??null;
    if (!is_string($timezone) || !in_array($timezone,DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC),true)
        || !is_array($sessionIds) || !array_is_list($sessionIds) || $sessionIds===[]) {
        throw new InvalidArgumentException('An explicit reviewed session list is required.');
    }
    $zone = new DateTimeZone($timezone);
    $bounds = [];
    foreach (['start_day','end_day'] as $field) {
        $day = $input[$field]??null;
        $parsed = is_string($day) ? DateTimeImmutable::createFromFormat('!Y-m-d',$day,$zone) : false;
        if (!$parsed || $parsed->format('Y-m-d')!==$day) {
            throw new InvalidArgumentException('Invalid school day.');
        }
        $bounds[]=$day;
    }
    [$start,$end]=$bounds;
    if ($end<$start || $end>=(new DateTimeImmutable('now',$zone))->format('Y-m-d')) {
        throw new InvalidArgumentException('Reporting period must have elapsed.');
    }
    $ids = array_map('auth_positive_id',$sessionIds);
    if (in_array(null,$ids,true) || count(array_unique($ids))!==count($ids)) {
        throw new InvalidArgumentException('Invalid or repeated session identifier.');
    }
    sort($ids,SORT_NUMERIC);
    return school_transaction($db,[$reviewer],static function () use ($db,$reviewer,$school,$timezone,$start,$end,$calendar,$source,$ids): int {
        verified_record_scope($db,$reviewer,ROLE_PRINCIPAL,$school);
        foreach ($ids as $id) {
            $session = verified_attendance_session($db,$id,$reviewer,ROLE_PRINCIPAL);
            if (!$session['elapsed'] || $session['timezone']!==$timezone || $session['school_day']<$start || $session['school_day']>$end
                || !school_query($db,'SELECT 1 FROM verified_class_session v JOIN organization_school_scope s ON s.scope_id=v.scope_id
                    WHERE v.session_id=? AND s.current_school_id=? AND BINARY v.calendar_ref=BINARY ?',
                    [$id,$school,$calendar])->fetchColumn()) {
                throw new SchoolStateConflict();
            }
        }
        school_query($db,'INSERT INTO verified_attendance_period(school_id,timezone,start_day,end_day,academic_calendar_ref,opportunity_source_ref,reviewed_by,reviewed_at)
            VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(6))',[$school,$timezone,$start,$end,$calendar,$source,$reviewer]);
        $period = (int)$db->lastInsertId();
        foreach ($ids as $id) {
            school_query($db,'INSERT INTO verified_attendance_period_session(period_id,session_id) VALUES (?,?)',[$period,$id]);
        }
        return $period;
    });
}
