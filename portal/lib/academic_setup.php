<?php

declare(strict_types=1);

require_once __DIR__ . '/academic_subjects.php';

/** Resolve school scope from current independently verified grants. */
function academic_scope(PDO $db, int $actor, int $school, bool $lock = false): ?array
{
    $row = school_query($db, 'SELECT s.schoolID,s.schoolName,s.location,s.website,g.organization_id
        FROM active_verified_school_grant g JOIN schooltable s ON s.schoolID=g.school_id
        WHERE g.administrator_id=? AND g.school_id=? AND EXISTS(SELECT 1 FROM usertable u WHERE u.userID=g.administrator_id AND u.account_disabled=0) ORDER BY g.grant_id LIMIT 1' . ($lock ? ' FOR UPDATE' : ''),
        [$actor, $school])->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/** A district mutation affects every school in its current scope. Check every affected grant. */
function academic_district_granted(PDO $db, int $actor, int $org, bool $lock = false): bool
{
    $schools = school_query($db, 'SELECT school_id FROM organization_school_scope
        WHERE organization_id=? AND revoked_at IS NULL AND confirmed_at<=UTC_TIMESTAMP(6) ORDER BY school_id' . ($lock ? ' FOR UPDATE' : ''), [$org])->fetchAll(PDO::FETCH_COLUMN);
    foreach ($schools as $school) {
        if (academic_scope($db, $actor, (int)$school, $lock) === null) {
            return false;
        }
    }
    return $schools !== [];
}

function academic_value(array $input, string $key, int $length, bool $required = true): ?string
{
    $value = $input[$key] ?? '';
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        throw new InvalidArgumentException('Check the form fields.');
    }
    $value = trim($value);
    if (mb_strlen($value, 'UTF-8') > $length || ($required && $value === '')) {
        throw new InvalidArgumentException('Check the required fields and their lengths.');
    }
    return $value === '' ? null : $value;
}

function academic_approval_reference(array $input): string
{
    $reference = academic_value($input,'approval',96);
    if (!preg_match('/\A[A-Za-z0-9._:-]{1,96}\z/',$reference)) {
        throw new InvalidArgumentException('Enter the approval reference using letters, numbers, dots, underscores, colons or hyphens.');
    }
    return $reference;
}

function academic_date(array $input, string $key): string
{
    $value = academic_value($input, $key, 10);
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$parsed || $parsed->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException('Enter a valid date in YYYY-MM-DD format.');
    }
    return $value;
}

function academic_range(array $input, ?array $year = null): array
{
    $start = academic_date($input, 'begins');
    $end = academic_date($input, 'ends');
    if ($end < $start || ($year !== null && ($start < $year['begins'] || $end > $year['ends']))) {
        throw new InvalidArgumentException('Enter dates in order and inside the school year.');
    }
    return [$start, $end];
}

function academic_id(array $input, string $key): int
{
    return auth_positive_id($input[$key] ?? null) ?? throw new InvalidArgumentException('Choose a valid record.');
}

function academic_year_for_write(PDO $db, int $org, array $input): array
{
    $year = school_query($db, 'SELECT * FROM academic_year WHERE year_id=? AND organization_id=? FOR UPDATE',
        [academic_id($input, 'year'), $org])->fetch(PDO::FETCH_ASSOC);
    if (!$year || $year['status'] === 'closed') {
        throw new SchoolStateConflict('This school year is unavailable for changes.');
    }
    return $year;
}

function academic_audit(PDO $db, int $org, ?int $school, int $actor, string $action, int $entity, array $detail = []): void
{
    school_query($db, 'INSERT INTO academic_setup_audit
        (organization_id,school_id,actor_id,action_code,entity_id,detail,occurred_at)
        VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6))', [$org,$school,$actor,$action,$entity,json_encode($detail, JSON_THROW_ON_ERROR)]);
}

function academic_bands(array $input): array
{
    if (isset($input['band_rows'])) {
        if (!is_array($input['band_rows']) || count($input['band_rows']) > 101) {
            throw new InvalidArgumentException('Enter a valid set of grading bands.');
        }
        $lines = [];
        foreach ($input['band_rows'] as $row) {
            if (!is_array($row) || !is_string($row['label'] ?? null) || !is_string($row['minimum'] ?? null)) {
                throw new InvalidArgumentException('Enter a letter and starting percentage for each row.');
            }
            $label = trim($row['label']);
            $minimum = trim($row['minimum']);
            if ($label === '' && $minimum === '') {
                continue;
            }
            if (!preg_match('/\A[A-Za-z][A-Za-z0-9+-]{0,9}\z/',$label) || !preg_match('/\A(?:100|[0-9]{1,2})\z/',$minimum)) {
                throw new InvalidArgumentException('Enter a letter and a whole starting percentage from 0 to 100.');
            }
            $lines[] = $label.': '.$minimum;
        }
        $input['bands'] = implode("\n",$lines);
    }
    $value = academic_value($input, 'bands', 500);
    $bands = [];
    foreach (preg_split('/\r?\n/', $value) ?: [] as $line) {
        if (!preg_match('/\A\s*([A-Za-z][A-Za-z0-9+-]{0,9})\s*:\s*(100|[0-9]{1,2})\s*\z/', $line, $match)) {
            throw new InvalidArgumentException('Enter each grade as a label and minimum percentage, for example A: 90.');
        }
        $label = strtoupper($match[1]);
        $threshold = (int)$match[2];
        if (isset($bands[$label]) || in_array($threshold, $bands, true)) {
            throw new InvalidArgumentException('Labels and minimum percentages must be unique.');
        }
        $bands[$label] = $threshold;
    }
    if (count($bands) < 2 || !in_array(0, $bands, true)) {
        throw new InvalidArgumentException('Add at least two grades, including a minimum of 0.');
    }
    arsort($bands, SORT_NUMERIC);
    return $bands;
}

function academic_setup_change(PDO $db, int $actor, int $school, string $action, array $input, ?DateTimeImmutable $now = null): void
{
    $district = in_array($action, ['year-add','year-current','year-delete','term-add','closed-day-add','grade-add','district-scale-save','district-scale-approve'], true);
    school_transaction($db, [$actor], static function () use ($db,$actor,$school,$action,$input,$district,$now): void {
        $scope = academic_scope($db, $actor, $school);
        if ($scope === null) {
            throw new SchoolScopeDenied();
        }
        $org = (int)$scope['organization_id'];
        // Acquire the district parent before any scope rows so concurrent administrators use one lock order.
        school_query($db, 'SELECT organization_id FROM authority_organization WHERE organization_id=? FOR UPDATE', [$org]);
        $verified = academic_scope($db, $actor, $school, true);
        if ($verified === null || (int)$verified['organization_id'] !== $org
            || ($district && !academic_district_granted($db, $actor, $org, true))) {
            throw new SchoolScopeDenied();
        }
        [$entity, $detail] = match ($action) {
            'school-details-save' => academic_school_details_write($db, $verified, $input),
            'contact-confirm' => academic_contact_write($db, $school, $actor, $input),
            'year-add','year-current','year-delete','term-add','closed-day-add','calendar-exception-add'
                => academic_calendar_write($db, $org, $school, $action, $input, $now),
            'grade-add','class-add','class-save','class-archive' => academic_class_write($db, $org, $school, $action, $input),
            'room-add','room-save','room-archive' => academic_room_write($db,$school,$actor,$action,$input),
            'district-scale-save','district-scale-approve','school-scale-save','school-scale-approve'
                => academic_scale_write($db, $org, $district ? null : $school, $action, $input),
            default => throw new InvalidArgumentException('Choose a valid academic setup action.'),
        };
        academic_audit($db, $org, $district ? null : $school, $actor, $action, $entity, $detail);
    });
}

function academic_school_details_write(PDO $db, array $school, array $input): array
{
    foreach (['name'=>'schoolName','address'=>'location'] as $field=>$column) {
        if (array_key_exists($field,$input) && $input[$field] !== $school[$column]) {
            throw new SchoolScopeDenied();
        }
    }
    $site = academic_value($input, 'website', 255, false);
    if ($site !== null && (!filter_var($site, FILTER_VALIDATE_URL) || parse_url($site, PHP_URL_SCHEME) !== 'https')) {
        throw new InvalidArgumentException('Enter an HTTPS website address.');
    }
    $id = (int)$school['schoolID'];
    school_query($db, 'UPDATE schooltable SET website=? WHERE schoolID=?', [$site ?? '',$id]);
    return [$id, ['previous_website'=>$school['website'],'website'=>$site]];
}

function academic_office_fields(array $input): array
{
    $phone = academic_value($input, 'phone', 30, false);
    $email = academic_value($input, 'email', 254, false);
    $hours = academic_value($input, 'hours', 120, false);
    if (($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL))
        || ($phone !== null && (!preg_match('/\A\+?[0-9(). -]+\z/', $phone) || !preg_match('/\A\d{7,15}\z/', preg_replace('/\D/', '', $phone))))) {
        throw new InvalidArgumentException('Check the contact email, phone and confirmation date.');
    }
    return [$phone,$email,$hours];
}

function academic_contact_write(PDO $db, int $school, int $actor, array $input): array
{
    [$phone,$email,$hours] = academic_office_fields($input);
    $date = academic_date($input,'confirmed_on');
    if ($date > date('Y-m-d')) {
        throw new InvalidArgumentException('The confirmation date cannot be in the future.');
    }
    school_query($db, 'INSERT INTO academic_school_contact
        (school_id,phone,email,office_hours,confirmed_on,confirmed_by,confirmed_at)
        VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6))', [$school,$phone,$email,$hours,$date,$actor]);
    return [(int)$db->lastInsertId(), ['confirmed_on' => $date]];
}

/** Resolve a dated verified calendar; school exceptions take precedence over district entries. */
function academic_day_status(PDO $db, int $school, string $day): string
{
    academic_date(['day'=>$day],'day');
    $result = school_query($db, "SELECT COALESCE(school_day.kind,district_day.kind,'open')
        FROM organization_school_scope s
        JOIN academic_year y ON y.organization_id=s.organization_id AND y.status IN ('current','closed') AND ? BETWEEN y.begins AND y.ends
        LEFT JOIN academic_calendar_day school_day ON school_day.year_id=y.year_id AND school_day.school_id=s.school_id
            AND ? BETWEEN school_day.begins AND school_day.ends
        LEFT JOIN academic_calendar_day district_day ON district_day.year_id=y.year_id AND district_day.school_id IS NULL
            AND ? BETWEEN district_day.begins AND district_day.ends
        WHERE s.current_school_id=? AND s.confirmed_at<=UTC_TIMESTAMP(6)", [$day,$day,$day,$school])->fetchColumn();
    return $result === false ? 'unknown' : (string)$result;
}

function academic_calendar_write(PDO $db, int $org, int $school, string $action, array $input, ?DateTimeImmutable $now = null): array
{
    if ($action === 'year-add') {
        [$start,$end] = academic_range($input);
        $name = academic_value($input, 'name', 60);
        if ($start === $end || school_query($db, 'SELECT 1 FROM academic_year WHERE organization_id=? AND begins<=? AND ends>=?',
            [$org,$end,$start])->fetchColumn()) {
            throw new SchoolStateConflict('School years must span more than one day and cannot overlap.');
        }
        school_query($db, 'INSERT INTO academic_year (organization_id,year_name,begins,ends) VALUES (?,?,?,?)', [$org,$name,$start,$end]);
        return [(int)$db->lastInsertId(), ['name'=>$name, 'begins'=>$start, 'ends'=>$end]];
    }
    $year = academic_year_for_write($db, $org, $input);
    $id = (int)$year['year_id'];
    if ($action === 'year-current') {
        if ($year['status'] !== 'planned' || ($input['confirm'] ?? null) !== '1') {
            throw new SchoolStateConflict('Confirm a planned year to make it current.');
        }
        $zone = new DateTimeZone(date_default_timezone_get());
        $today = ($now ?? new DateTimeImmutable('now',$zone))->setTimezone($zone)->format('Y-m-d');
        if ($today < $year['begins'] || $today > $year['ends']) {
            throw new SchoolStateConflict('A planned school year can become current only within its dates.');
        }
        $previous = school_query($db, "SELECT year_id FROM academic_year WHERE organization_id=? AND status='current'", [$org])->fetchColumn();
        if ($previous && school_query($db, 'SELECT ends FROM academic_year WHERE year_id=?', [$previous])->fetchColumn() >= $year['begins']) {
            throw new SchoolStateConflict('Choose a year after the current school year.');
        }
        school_query($db, "UPDATE academic_year SET status='closed' WHERE organization_id=? AND status='current'", [$org]);
        school_query($db, "UPDATE academic_year SET status='current' WHERE year_id=?", [$id]);
        return [$id, ['closed_year'=>$previous ? (int)$previous : null]];
    }
    if ($action === 'year-delete') {
        if ($year['status'] !== 'planned' || ($input['confirm'] ?? null) !== '1') {
            throw new SchoolStateConflict('Only an unused planned year can be deleted.');
        }
        foreach (['academic_term','academic_calendar_day','academic_class','academic_grading_scale'] as $table) {
            if (school_query($db, "SELECT 1 FROM $table WHERE year_id=? LIMIT 1", [$id])->fetchColumn()) {
                throw new SchoolStateConflict('This planned year already has records.');
            }
        }
        school_query($db, 'DELETE FROM academic_year WHERE year_id=?', [$id]);
        return [$id, ['name'=>$year['year_name']]];
    }
    [$start,$end] = academic_range($input, $year);
    $name = academic_value($input, 'name', $action === 'term-add' ? 60 : 100);
    if ($action === 'term-add') {
        if ($start === $end) {
            throw new InvalidArgumentException('The last day of a term must be after its first day.');
        }
        if (school_query($db, 'SELECT 1 FROM academic_term WHERE year_id=? AND begins<=? AND ends>=?',
            [$id,$end,$start])->fetchColumn()) {
            throw new SchoolStateConflict('Terms within a school year cannot overlap.');
        }
        school_query($db, 'INSERT INTO academic_term (year_id,term_name,begins,ends) VALUES (?,?,?,?)', [$id,$name,$start,$end]);
        return [(int)$db->lastInsertId(), ['year'=>$id,'begins'=>$start,'ends'=>$end]];
    }
    $isException = $action === 'calendar-exception-add';
    $kind = $isException ? ($input['kind'] ?? null) : 'closed';
    if (!in_array($kind, ['open','closed'], true)) {
        throw new InvalidArgumentException('Choose a calendar exception type.');
    }
    $target = $isException ? $school : null;
    $approval = $isException ? academic_approval_reference($input) : null;
    $reason = $isException ? academic_value($input, 'reason', 240) : null;
    if (school_query($db, 'SELECT 1 FROM academic_calendar_day WHERE year_id=? AND school_id <=> ? AND begins<=? AND ends>=?',
        [$id,$target,$end,$start])->fetchColumn()) {
        throw new SchoolStateConflict('A calendar entry already overlaps those dates.');
    }
    $revoked = [];
    if ($kind === 'closed') {
        $lessons = school_query($db, "SELECT c.session_id,c.starts_at<=UTC_TIMESTAMP(6) AS started,
            EXISTS(SELECT 1 FROM attendance_session_revision r WHERE r.session_id=c.session_id) AS recorded
            FROM verified_class_session c
            JOIN organization_school_scope s ON s.scope_id=c.scope_id
            WHERE s.organization_id=? AND s.current_school_id=s.school_id
              AND (? IS NULL OR s.school_id=?) AND c.school_day BETWEEN ? AND ?
              AND (c.revoked_at IS NULL OR EXISTS(SELECT 1 FROM attendance_session_revision r WHERE r.session_id=c.session_id))
              AND (? IS NOT NULL OR NOT EXISTS(
                SELECT 1 FROM academic_calendar_day d WHERE d.year_id=? AND d.school_id=s.school_id
                  AND d.kind='open' AND c.school_day BETWEEN d.begins AND d.ends))
            ORDER BY c.session_id FOR UPDATE",[$org,$target,$target,$start,$end,$target,$id])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($lessons as $lesson) {
            if ((int)$lesson['started'] || (int)$lesson['recorded']) {
                throw new SchoolStateConflict('A day with a started lesson or saved attendance cannot be closed.');
            }
        }
        foreach ($lessons as $lesson) {
            if (school_query($db,'UPDATE verified_class_session SET revoked_at=UTC_TIMESTAMP(6)
                WHERE session_id=? AND revoked_at IS NULL AND starts_at>UTC_TIMESTAMP(6)',[$lesson['session_id']])->rowCount() !== 1) {
                throw new SchoolStateConflict('A scheduled lesson changed during calendar reconciliation.');
            }
            $revoked[] = (int)$lesson['session_id'];
        }
    }
    school_query($db, 'INSERT INTO academic_calendar_day (year_id,school_id,event_name,begins,ends,kind,approval_ref,reason)
        VALUES (?,?,?,?,?,?,?,?)', [$id,$target,$name,$start,$end,$kind,$approval,$reason]);
    return [(int)$db->lastInsertId(), ['year'=>$id,'kind'=>$kind,'begins'=>$start,'ends'=>$end,'revoked_session_ids'=>$revoked]];
}

function academic_class_write(PDO $db, int $org, int $school, string $action, array $input): array
{
    if ($action === 'grade-add') {
        $name = academic_value($input, 'name', 40);
        $order = academic_id($input, 'order');
        if ($order > 999) {
            throw new InvalidArgumentException('Enter a grade order from 1 to 999.');
        }
        school_query($db, 'INSERT INTO academic_grade (organization_id,grade_name,display_order) VALUES (?,?,?)', [$org,$name,$order]);
        return [(int)$db->lastInsertId(), ['name'=>$name,'order'=>$order]];
    }
    $existing = null;
    if ($action !== 'class-add') {
        $id = academic_id($input, 'class');
        $existing = school_query($db, 'SELECT c.* FROM academic_class c JOIN academic_year y ON y.year_id=c.year_id
            WHERE c.class_id=? AND c.school_id=? AND y.organization_id=? AND y.status<>\'closed\' AND c.archived_at IS NULL FOR UPDATE',
            [$id,$school,$org])->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            throw new SchoolStateConflict('This class is unavailable for changes.');
        }
        if ($action === 'class-archive') {
            if (($input['confirm'] ?? null) !== '1') {
                throw new InvalidArgumentException('Confirm archiving the class.');
            }
            $scope = school_query($db,'SELECT scope_id FROM organization_school_scope
                WHERE current_school_id=? AND organization_id=? FOR UPDATE',[$school,$org])->fetchColumn();
            if (school_query($db,'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',
                ['teacher_assignment'])->fetchColumn()
                && school_query($db,'SELECT 1 FROM teacher_assignment WHERE class_id=? AND school_id=?
                    AND (last_day IS NULL OR last_day>=CURDATE()) LIMIT 1',[$id,$school])->fetchColumn()) {
                throw new SchoolStateConflict('End the active teaching assignments before archiving this class.');
            }
            if (school_query($db,'SELECT 1 FROM verified_class_session WHERE scope_id=? AND class_ref=? AND revoked_at IS NULL
                AND starts_at>UTC_TIMESTAMP(6) LIMIT 1',[$scope,'academic-class:'.$id])->fetchColumn()) {
                throw new SchoolStateConflict('Resolve scheduled lessons before archiving this class.');
            }
            school_query($db, 'UPDATE academic_class SET archived_at=UTC_TIMESTAMP(6) WHERE class_id=?', [$id]);
            return [$id, ['name'=>$existing['class_name']]];
        }
    }
    $year = academic_year_for_write($db, $org, $input);
    $grade = academic_id($input, 'grade');
    $name = academic_value($input, 'name', 60);
    if (!school_query($db, 'SELECT 1 FROM academic_grade WHERE grade_id=? AND organization_id=?', [$grade,$org])->fetchColumn()) {
        throw new InvalidArgumentException('Choose a grade in this district.');
    }
    if ($existing) {
        if ((int)$existing['year_id'] !== (int)$year['year_id'] || (int)$existing['grade_id'] !== $grade) {
            throw new SchoolStateConflict('A saved class keeps its grade and school year.');
        }
        school_query($db, 'UPDATE academic_class SET class_name=? WHERE class_id=?', [$name,$existing['class_id']]);
        $id = (int)$existing['class_id'];
    } else {
        school_query($db, 'INSERT INTO academic_class (school_id,year_id,grade_id,class_name) VALUES (?,?,?,?)', [$school,$year['year_id'],$grade,$name]);
        $id = (int)$db->lastInsertId();
    }
    return [$id, ['year'=>(int)$year['year_id'],'grade'=>$grade,'name'=>$name]];
}

/** Bind Save and Approve to the snapshot the administrator actually reviewed. */
function admin_scale_revision(?array $scale): string
{
    return hash('sha256',json_encode($scale,JSON_THROW_ON_ERROR));
}

function academic_scale_write(PDO $db, int $org, ?int $school, string $action, array $input): array
{
    $year = academic_year_for_write($db, $org, $input);
    $id = (int)$year['year_id'];
    $scale = school_query($db, 'SELECT * FROM academic_grading_scale WHERE year_id=? AND school_id <=> ? FOR UPDATE', [$id,$school])->fetch(PDO::FETCH_ASSOC);
    if (isset($input['revision']) && (!is_string($input['revision'])
        || !hash_equals(admin_scale_revision($scale ?: null),$input['revision']))) {
        throw new SchoolStateConflict('The scale changed. Open it again to review the saved version.');
    }
    if ($scale && $scale['approved_at'] !== null) {
        throw new SchoolStateConflict('An approved scale is read only. Use the next school year for a new version.');
    }
    if (str_ends_with($action, '-approve')) {
        if (!$scale) {
            throw new SchoolStateConflict('Save a draft grading scale first.');
        }
        $date = academic_date($input, 'effective_on');
        if ($date < $year['begins'] || $date > $year['ends']) {
            throw new InvalidArgumentException('The first day must be inside the school year.');
        }
        $approval = academic_approval_reference($input);
        school_query($db, 'UPDATE academic_grading_scale SET approval_ref=?,effective_on=?,approved_at=UTC_TIMESTAMP(6) WHERE scale_id=?',
            [$approval,$date,$scale['scale_id']]);
        return [(int)$scale['scale_id'], ['year'=>$id,'effective_on'=>$date,'approval'=>$approval]];
    }
    $bands = json_encode(academic_bands($input), JSON_THROW_ON_ERROR);
    $reason = $school === null ? null : academic_value($input, 'reason', 240);
    if ($scale) {
        school_query($db, 'UPDATE academic_grading_scale SET bands=?,reason=? WHERE scale_id=?', [$bands,$reason,$scale['scale_id']]);
        return [(int)$scale['scale_id'], ['year'=>$id,'previous_bands'=>json_decode($scale['bands'],true,512,JSON_THROW_ON_ERROR),
            'bands'=>json_decode($bands,true,512,JSON_THROW_ON_ERROR)]];
    }
    school_query($db, 'INSERT INTO academic_grading_scale (year_id,school_id,bands,reason) VALUES (?,?,?,?)', [$id,$school,$bands,$reason]);
    return [(int)$db->lastInsertId(), ['year'=>$id]];
}
/** Resolve a school-approved exception first, then the effective district version. */
function academic_effective_scale(PDO $db, int $actor, int $school, int $year, string $day): ?array
{
    $scope = academic_scope($db, $actor, $school);
    if ($scope === null) {
        return null;
    }
    return academic_scale_for_scope($db,(int)$scope['organization_id'],$school,$year,$day);
}

/** Principal school and academic year are resolved from current verified authority. */
function principal_effective_grading_scale(PDO $db, int $principal, int $epoch, string $day): ?array
{
    academic_date(['day'=>$day],'day');
    return school_transaction($db,[$principal],static function () use ($db,$principal,$epoch,$day): ?array {
        $period = school_current_period($db,'principal',$principal);
        if (!$period || !school_query($db,'SELECT 1 FROM usertable WHERE userID=? AND categoryID=? AND account_disabled=0 AND auth_epoch=?',
            [$principal,ROLE_PRINCIPAL,$epoch])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        $school = (int)$period['school_id'];
        $year = school_query($db,"SELECT y.year_id,y.organization_id FROM academic_year y
            JOIN organization_school_scope s ON s.organization_id=y.organization_id AND s.current_school_id=?
            WHERE y.status='current' AND ? BETWEEN y.begins AND y.ends AND s.confirmed_at<=UTC_TIMESTAMP(6)",
            [$school,$day])->fetch(PDO::FETCH_ASSOC);
        return $year ? academic_scale_for_scope($db,(int)$year['organization_id'],$school,(int)$year['year_id'],$day) : null;
    });
}

function academic_scale_for_scope(PDO $db, int $organization, int $school, int $year, string $day): ?array
{
    $row = school_query($db, 'SELECT g.scale_id,g.bands,g.effective_on FROM academic_grading_scale g
        JOIN academic_year y ON y.year_id=g.year_id
        WHERE g.year_id=? AND y.organization_id=? AND ? BETWEEN y.begins AND y.ends
        AND (g.school_id=? OR g.school_id IS NULL) AND g.approved_at IS NOT NULL AND g.effective_on<=?
        ORDER BY g.school_id IS NOT NULL DESC LIMIT 1',
        [$year,$organization,$day,$school,$day])->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/** School-scoped room reads for the Administrator and Principal portals. */
function academic_rooms(PDO $db, int $school, int $actor, int $role): array
{
    $active = school_query($db,'SELECT 1 FROM usertable WHERE userID=? AND categoryID=? AND account_disabled=0',
        [$actor,$role])->fetchColumn();
    $allowed = match ($role) {
        ROLE_ADMIN => academic_scope($db,$actor,$school) !== null,
        ROLE_PRINCIPAL => (int)(school_current_period($db,'principal',$actor)['school_id'] ?? 0) === $school,
        default => false,
    };
    if (!$active || !$allowed) {
        throw new SchoolScopeDenied();
    }
    return school_query($db,'SELECT room_id,room_name,places,shared_use_allowed,confirmation_ref,archived_at
        FROM school_room WHERE school_id=? ORDER BY archived_at,room_name,room_id',[$school])->fetchAll(PDO::FETCH_ASSOC);
}

/** Timetable can be absent on an independent Academic Setup checkout. */
function academic_room_has_future_use(PDO $db, int $school, int $room): bool
{
    if (!school_query($db,"SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='timetable_slot'",[])->fetchColumn()) {
        return false;
    }
    return (bool)school_query($db,'SELECT slot_id FROM timetable_slot
        WHERE school_id=? AND room_id=? AND (ends_before IS NULL OR ends_before>?) LIMIT 1',
        [$school,$room,date('Y-m-d')])->fetchColumn();
}

/** Stored in school_room.confirmation_ref when an administrator saves a room on A-09 (D-057). */
const ACADEMIC_ROOM_ADMIN_CONFIRMATION = 'administrator';

/** Called inside the verified academic setup transaction, which also records the audit event. */
function academic_room_write(PDO $db, int $school, int $actor, string $action, array $input): array
{
    $existing = null;
    if ($action !== 'room-add') {
        $existing = school_query($db,'SELECT room_id,room_name,places,shared_use_allowed FROM school_room
            WHERE school_id=? AND room_id=? AND archived_at IS NULL FOR UPDATE',
            [$school,academic_id($input,'room')])->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            throw new SchoolScopeDenied();
        }
    }
    if ($action === 'room-archive') {
        if (($input['confirm'] ?? null) !== '1') {
            throw new InvalidArgumentException('Confirm archiving this room.');
        }
        if (academic_room_has_future_use($db,$school,(int)$existing['room_id'])) {
            throw new SchoolStateConflict('Move or end the scheduled room use before archiving.');
        }
        school_query($db,'UPDATE school_room SET archived_at=UTC_TIMESTAMP(6) WHERE room_id=?',[$existing['room_id']]);
        return [(int)$existing['room_id'],['room_name'=>$existing['room_name']]];
    }
    $name = academic_value($input,'name',80);
    $places = academic_id($input,'places');
    if ($places > 10000) {
        throw new InvalidArgumentException('Enter a capacity from 1 to 10,000.');
    }
    // A-09 asks for no reference (D-057): the administrator's own confirmation is recorded,
    // with confirmed_by and confirmed_at, because the column is required.
    $evidence = ACADEMIC_ROOM_ADMIN_CONFIRMATION;
    $shared = (int)(($input['shared_use_allowed'] ?? null) === '1');
    if ($existing) {
        if (($places < (int)$existing['places'] || (!$shared && (int)$existing['shared_use_allowed']))
            && academic_room_has_future_use($db,$school,(int)$existing['room_id'])) {
            throw new SchoolStateConflict('Review scheduled room use before reducing capacity or removing shared use.');
        }
        school_query($db,'UPDATE school_room SET room_name=?,places=?,shared_use_allowed=?,confirmation_ref=?,confirmed_by=?,confirmed_at=UTC_TIMESTAMP(6)
            WHERE room_id=?',[$name,$places,$shared,$evidence,$actor,$existing['room_id']]);
    } else {
        school_query($db,'INSERT INTO school_room(school_id,room_name,places,shared_use_allowed,confirmation_ref,confirmed_by,confirmed_at)
            VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6))',[$school,$name,$places,$shared,$evidence,$actor]);
    }
    return [(int)($existing['room_id'] ?? $db->lastInsertId()),[
        'name'=>$name,'places'=>$places,'shared_use_allowed'=>$shared,'confirmation_ref'=>$evidence,
    ]];
}

/** P-10 changes an existing confirmed room only, without issuing a timetable sharing exception. */
function principal_update_school_room(PDO $db, int $principal, int $epoch, int $room, int $places, bool $shared, string $reference): void
{
    $reference = academic_approval_reference(['approval'=>$reference]);
    if ($places < 1 || $places > 10000) {
        throw new InvalidArgumentException('Enter a capacity from 1 to 10,000.');
    }
    school_transaction($db,[$principal],static function () use ($db,$principal,$epoch,$room,$places,$shared,$reference): void {
        $live = school_query($db,'SELECT auth_epoch FROM usertable WHERE userID=? AND categoryID=? AND account_disabled=0',
            [$principal,ROLE_PRINCIPAL])->fetchColumn();
        $period = school_current_period($db,'principal',$principal);
        if ($live === false || (int)$live !== $epoch || !$period) {
            throw new SchoolScopeDenied();
        }
        $school = (int)$period['school_id'];
        $org = school_query($db,'SELECT organization_id FROM organization_school_scope WHERE current_school_id=?',[$school])->fetchColumn();
        if ($org === false) {
            throw new SchoolScopeDenied();
        }
        school_query($db,'SELECT organization_id FROM authority_organization WHERE organization_id=? FOR UPDATE',[$org]);
        if (!school_query($db,'SELECT scope_id FROM organization_school_scope WHERE current_school_id=? AND organization_id=? FOR UPDATE',
            [$school,$org])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
        $current = school_query($db,'SELECT places,shared_use_allowed FROM school_room
            WHERE room_id=? AND school_id=? AND archived_at IS NULL FOR UPDATE',[$room,$school])->fetch(PDO::FETCH_ASSOC);
        if (!$current) {
            throw new SchoolScopeDenied();
        }
        if (($places < (int)$current['places'] || (!$shared && (int)$current['shared_use_allowed']))
            && academic_room_has_future_use($db,$school,$room)) {
            throw new SchoolStateConflict('Review scheduled room use before reducing capacity or removing shared use.');
        }
        school_query($db,'UPDATE school_room SET places=?,shared_use_allowed=?,confirmation_ref=?,confirmed_by=?,confirmed_at=UTC_TIMESTAMP(6)
            WHERE room_id=?',[$places,(int)$shared,$reference,$principal,$room]);
        academic_audit($db,(int)$org,$school,$principal,'room-save',$room,[
            'places'=>$places,'shared_use_allowed'=>$shared,'confirmation_ref'=>$reference,
        ]);
    });
}
