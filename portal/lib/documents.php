<?php
declare(strict_types=1);

/*
 * V2-12 Documents (Claude; migration 046; DR-24, DR-25, D-044). The one document service for every role.
 * Screens: T-11 and P-12 (Claude); A-08, F-06 and S-08 consume the same functions (Codex).
 *
 * States: draft -> review -> released -> withdrawn. A returned document is a draft with a reason.
 * Every change to a version that was sent or released makes a new version; sealed versions are never
 * updated, and only the released version is visible to families and students.
 *
 * Access is checked on every request, for lists, details and files (document_*_open, document_list_*):
 *   Principal   documents of the own school (drafts only when a principal prepared them), and released
 *               district documents that concern the school, read only;
 *   Teacher     only the documents this teacher prepared, while a class of the document is assigned now;
 *   Administrator district documents of a district where every school is granted; never school documents;
 *   Parent      released, visibility both|parents, about a confirmed child or its class, grade or school;
 *   Student     released, visibility both|students, the own name, class, grade or school.
 * A refusal is SchoolScopeDenied, which pages answer exactly like a missing document.
 * Files are stored outside the public folders under random names and sent only through PHP
 * (document_send_file), with the stored type, as an attachment, without shared caching.
 */

require_once __DIR__ . '/grade_work.php';
require_once __DIR__ . '/academic_enrollment.php';

const DOCUMENT_VISIBILITY = ['both' => 'Students and parents', 'parents' => 'Only parents', 'students' => 'Only students'];
const DOCUMENT_AUDIENCES = ['students' => 'Chosen students', 'families' => 'Families of chosen students', 'classes' => 'Classes', 'grades' => 'Grades',
    'school' => 'Whole school', 'district' => 'District'];
const DOCUMENT_TEACHER_AUDIENCES = ['classes' => 'One class', 'students' => 'Chosen students of the class'];
const DOCUMENT_STATES = ['draft' => 'Draft', 'review' => 'Waiting for review', 'released' => 'Released', 'withdrawn' => 'Withdrawn'];

/** A refused document form: field => message, in the order of the form. */
final class DocumentInputInvalid extends InvalidArgumentException
{
    public function __construct(public readonly array $errors)
    {
        parent::__construct((string) reset($errors));
    }
}

/* ---------------------------------------------------------------- rules (A-08 sets them; example values until then) */

/** Example values of the designs (DR-25 point 12): settings, not decisions of the institution. */
function document_rule_defaults(): array
{
    $configured = config('documents.rules');
    return is_array($configured) ? $configured : [
        'types' => [
            'learning' => ['label' => 'Learning material', 'teacher' => true],
            'form' => ['label' => 'Form', 'teacher' => true],
            'school_info' => ['label' => 'School information', 'teacher' => false],
            'exam_schedule' => ['label' => 'Examination schedule', 'teacher' => false],
            'letter' => ['label' => 'Letter to families', 'teacher' => false],
        ],
        'file_types' => ['application/pdf' => ['pdf']],
        'max_bytes' => 10 * 1024 * 1024,
    ];
}

/** The rules of a district: the saved value, or the example values with example=true. */
function document_rules(PDO $db, int $org): array
{
    $row = school_query($db, 'SELECT rule_value, changed_at FROM document_rule WHERE organization_id=?', [$org])->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $value = json_decode((string) $row['rule_value'], true);
        if (is_array($value)) {
            return $value + ['example' => false, 'changed_at' => $row['changed_at']];
        }
    }
    return document_rule_defaults() + ['example' => true, 'changed_at' => null];
}

/** "PDF, up to 10 MB" for the file field. */
function document_rules_hint(array $rules): string
{
    $exts = [];
    foreach ($rules['file_types'] as $list) {
        foreach ((array) $list as $e) {
            $exts[] = strtoupper((string) $e);
        }
    }
    return implode(', ', array_unique($exts)) . ', up to ' . document_size_label((int) $rules['max_bytes']);
}

/**
 * A-08 (Codex): save the rules of a district. The administrator needs a verified grant at every school of
 * the district. The old and new values are recorded; released documents stay as they are.
 * $input: types [key => [label, teacher]], file_types [mime => [ext]], max_bytes.
 */
function document_rules_save(PDO $db, int $administrator, int $org, array $input): void
{
    $types = [];
    foreach ((array) ($input['types'] ?? []) as $key => $t) {
        $label = is_array($t) && is_string($t['label'] ?? null) ? trim($t['label']) : '';
        if (!is_string($key) || preg_match('/\A[a-z][a-z0-9_]{1,39}\z/', $key) !== 1 || $label === '' || mb_strlen($label, 'UTF-8') > 60) {
            throw new DocumentInputInvalid(['types' => 'Each type needs a short key and a name of at most 60 characters.']);
        }
        $types[$key] = ['label' => $label, 'teacher' => !empty($t['teacher'])];
    }
    $files = [];
    foreach ((array) ($input['file_types'] ?? []) as $mime => $exts) {
        $exts = array_values(array_filter((array) $exts, static fn($e): bool => is_string($e) && preg_match('/\A[a-z0-9]{1,8}\z/', $e) === 1));
        if (!is_string($mime) || preg_match('#\A[a-z]+/[a-z0-9.+-]+\z#', $mime) !== 1 || $exts === []) {
            continue;
        }
        $files[$mime] = $exts;
    }
    $max = (int) ($input['max_bytes'] ?? 0);
    $errors = array_filter([
        'types' => $types === [] ? 'Choose at least one type of document.' : null,
        'file_types' => $files === [] ? 'Choose at least one type of file.' : null,
        'max_bytes' => $max < 1024 || $max > 40 * 1024 * 1024 ? 'Choose a size between 1 KB and 40 MB.' : null,
    ]);
    if ($errors !== []) {
        throw new DocumentInputInvalid($errors);
    }
    school_transaction($db, [$administrator], static function () use ($db, $administrator, $org, $types, $files, $max): void {
        document_admin_actor($db, $administrator, $org, true);
        $old = school_query($db, 'SELECT rule_value FROM document_rule WHERE organization_id=? FOR UPDATE', [$org])->fetchColumn();
        $new = json_encode(['types' => $types, 'file_types' => $files, 'max_bytes' => $max], JSON_THROW_ON_ERROR);
        school_query($db, 'INSERT INTO document_rule(organization_id,rule_value,changed_by,changed_at) VALUES (?,?,?,UTC_TIMESTAMP(6))
            ON DUPLICATE KEY UPDATE rule_value=VALUES(rule_value), changed_by=VALUES(changed_by), changed_at=VALUES(changed_at)', [$org, $new, $administrator]);
        school_query($db, 'INSERT INTO document_rule_change(organization_id,old_value,new_value,changed_by,changed_at) VALUES (?,?,?,?,UTC_TIMESTAMP(6))',
            [$org, $old === false ? null : $old, $new, $administrator]);
    });
}

/* ---------------------------------------------------------------- actors */

/** The district of a school (confirmed, not revoked), or null. */
function document_school_org(PDO $db, int $school): ?int
{
    $org = school_query($db, 'SELECT organization_id FROM organization_school_scope WHERE current_school_id=? AND revoked_at IS NULL
        AND confirmed_at<=UTC_TIMESTAMP(6) ORDER BY scope_id LIMIT 1', [$school])->fetchColumn();
    return $org === false ? null : (int) $org;
}

/**
 * The checked actor of a Principal or Teacher page context: [id, role, school, org]. Principal: current
 * verified principal period at the school and an enabled account. Teacher: active verified staff of the school.
 */
function document_actor(PDO $db, array $context, int $role): array
{
    $id = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    if ($role === ROLE_PRINCIPAL) {
        grade_assert_principal($db, $context);
    } elseif ($role === ROLE_TEACHER) {
        $day = grade_today();
        if (!school_query($db, 'SELECT 1 FROM usertable u WHERE u.userID=? AND u.categoryID=3 AND ' . timetable_teacher_sql(),
            [$id, ...timetable_teacher_params($school, $day)])->fetchColumn()) {
            throw new SchoolScopeDenied();
        }
    } else {
        throw new SchoolScopeDenied();
    }
    $org = document_school_org($db, $school) ?? throw new SchoolScopeDenied();
    return ['id' => $id, 'role' => $role, 'school' => $school, 'org' => $org];
}

/** A-08 (Codex): an enabled, verified administrator with a verified grant at every school of $org. */
function document_admin_actor(PDO $db, int $administrator, int $org, bool $lock = false): array
{
    if (!school_query($db, 'SELECT 1 FROM usertable WHERE userID=? AND categoryID=1 AND email_verified=1 AND account_disabled=0', [$administrator])->fetchColumn()
        || !academic_district_granted($db, $administrator, $org, $lock)) {
        throw new SchoolScopeDenied();
    }
    return ['id' => $administrator, 'role' => ROLE_ADMIN, 'school' => null, 'org' => $org];
}

/** The name of the school's current principal (for "Sent to Morgan Reed for review"), or 'the principal'. */
function document_school_principal_name(PDO $db, int $school): string
{
    $row = school_query($db, 'SELECT u.firstName, u.surName FROM principal_school_review_assignment p JOIN usertable u ON u.userID=p.principal_id AND u.categoryID=2
        WHERE p.school_id=? AND p.current_subject_id IS NOT NULL AND p.effective_from<=UTC_TIMESTAMP(6) AND (p.expires_at IS NULL OR p.expires_at>UTC_TIMESTAMP(6))
        ORDER BY p.period_id LIMIT 1', [$school])->fetch(PDO::FETCH_ASSOC);
    return $row ? trim($row['firstName'] . ' ' . $row['surName']) : 'the principal';
}

/** True when the teacher has a current assignment (any subject) to $class at the actor's school. */
function document_teacher_has_class(PDO $db, array $actor, int $class): bool
{
    $day = grade_today();
    return (bool) school_query($db, 'SELECT 1 FROM teacher_assignment a JOIN usertable u ON u.userID=a.teacher_id
        JOIN academic_class c ON c.class_id=a.class_id AND c.archived_at IS NULL
        WHERE a.teacher_id=? AND a.school_id=? AND a.class_id=? AND a.first_day<=? AND (a.last_day IS NULL OR a.last_day>=?) AND ' . timetable_teacher_sql() . ' LIMIT 1',
        [$actor['id'], $actor['school'], $class, $day, $day, ...timetable_teacher_params((int) $actor['school'], $day)])->fetchColumn();
}

/** Classes the teacher teaches now: [class_id => 'Class 7B']. */
function document_teacher_classes(PDO $db, array $actor): array
{
    $out = [];
    foreach (grade_teacher_classes($db, (int) $actor['id'], (int) $actor['school']) as $r) {
        $out[(int) $r['class_id']] = 'Class ' . $r['class_name'];
    }
    return $out;
}

/** Classes of the current school year at the school: [class_id => 'Class 7B']. */
function document_school_classes(PDO $db, int $school): array
{
    $rows = school_query($db, "SELECT c.class_id, c.class_name FROM academic_class c JOIN academic_year y ON y.year_id=c.year_id AND y.status='current'
        WHERE c.school_id=? AND c.archived_at IS NULL ORDER BY c.class_name", [$school])->fetchAll(PDO::FETCH_KEY_PAIR);
    return array_map(static fn($n): string => 'Class ' . $n, $rows);
}

/** Grades with a class this school year at the school: [grade_id => grade name]. */
function document_school_grades(PDO $db, int $school): array
{
    return school_query($db, "SELECT DISTINCT g.grade_id, g.grade_name FROM academic_class c JOIN academic_year y ON y.year_id=c.year_id AND y.status='current'
        JOIN academic_grade g ON g.grade_id=c.grade_id WHERE c.school_id=? AND c.archived_at IS NULL ORDER BY g.display_order", [$school])->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Students of a class now (verified class place): [student_id => 'Last, First'] ordered by name. */
function document_class_students(PDO $db, int $school, int $class): array
{
    try {
        $roster = academic_class_roster_on($db, $school, $class, grade_today(), new DateTimeImmutable('now', timetable_zone()));
    } catch (Throwable) {
        return [];
    }
    $ids = array_map(static fn(array $r): int => (int) $r['student_id'], $roster);
    if ($ids === []) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $out = [];
    foreach (school_query($db, "SELECT userID, firstName, surName FROM usertable WHERE userID IN ($marks) ORDER BY surName, firstName, userID", $ids)->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[(int) $r['userID']] = trim($r['firstName'] . ' ' . $r['surName']);
    }
    return $out;
}

/** Students with a current verified placement at the school (no open reconciliation). */
function document_school_student_ids(PDO $db, int $school): array
{
    return array_map('intval', school_query($db, "SELECT p.student_id FROM student_school_placement p JOIN usertable u ON u.userID=p.student_id AND u.categoryID=5
        WHERE p.school_id=? AND p.current_subject_id IS NOT NULL AND p.effective_from<=UTC_TIMESTAMP(6) AND (p.expires_at IS NULL OR p.expires_at>UTC_TIMESTAMP(6))
          AND NOT EXISTS(SELECT 1 FROM school_authority_reconciliation r WHERE r.open_subject_id=p.student_id AND r.authority_kind='student_placement')", [$school])->fetchAll(PDO::FETCH_COLUMN));
}

/* ---------------------------------------------------------------- input and files */

/**
 * Validated fields of the Add / Change panel. $strict (send or release) also requires the audience,
 * its choices and the visibility. Returns [title, type, summary, audience, visibility, targets, all_schools, all_grades].
 * Teacher documents name their class in $input['class'] (fixed once created: pass $fixedClass).
 */
function document_input(PDO $db, array $actor, array $input, array $rules, bool $strict, ?int $fixedClass = null): array
{
    $errors = [];
    $text = static fn(string $k, int $max): string => is_string($input[$k] ?? null) ? trim(mb_substr($input[$k], 0, $max + 1, 'UTF-8')) : '';
    $title = $text('title', 120);
    $len = mb_strlen($title, 'UTF-8');
    if ($len < 3 || $len > 120) {
        $errors['title'] = 'Write a title of 3 to 120 characters.';
    }
    $type = is_string($input['type'] ?? null) ? $input['type'] : '';
    $types = $rules['types'] ?? [];
    if (!isset($types[$type]) || ($actor['role'] === ROLE_TEACHER && empty($types[$type]['teacher']))) {
        $errors['type'] = 'Choose a type of document.';
    }
    $summary = $text('summary', 500);
    if (mb_strlen($summary, 'UTF-8') > 500) {
        $errors['summary'] = 'Use at most 500 characters.';
    }
    $allowed = match ($actor['role']) {
        ROLE_TEACHER => array_keys(DOCUMENT_TEACHER_AUDIENCES),
        ROLE_PRINCIPAL => ['students', 'families', 'classes', 'grades', 'school'],
        default => ['district'],
    };
    $audience = is_string($input['audience'] ?? null) && in_array($input['audience'], $allowed, true) ? $input['audience'] : null;
    $visibility = is_string($input['visibility'] ?? null) && isset(DOCUMENT_VISIBILITY[$input['visibility']]) ? $input['visibility'] : null;
    $ids = static fn(string $k): array => array_values(array_unique(array_filter(array_map(static fn($v): ?int => auth_positive_id($v), (array) ($input[$k] ?? [])))));
    $targets = [];
    $allSchools = $allGrades = null;
    $class = null;

    if ($actor['role'] === ROLE_TEACHER) {
        $class = $fixedClass ?? auth_positive_id($input['class'] ?? null);
        if ($class === null || !document_teacher_has_class($db, $actor, $class)) {
            $errors['class'] = 'Choose one of the classes you teach now.';
            $class = null;
        }
        $audience ??= 'classes';
    }
    if ($audience === 'families') {
        $visibility = 'parents';
    }
    if ($audience === null) {
        if ($strict) {
            $errors['audience'] = 'Choose who the document is for.';
        }
    } elseif ($audience === 'classes') {
        if ($actor['role'] === ROLE_TEACHER) {
            $targets = $class !== null ? ['class' => [$class]] : [];
        } else {
            $chosen = array_values(array_intersect($ids('classes'), array_keys(document_school_classes($db, (int) $actor['school']))));
            $targets = $chosen !== [] ? ['class' => $chosen] : [];
            if ($chosen === [] && ($strict || $ids('classes') !== [])) {
                $errors['classes'] = 'Choose at least one class of this school year.';
            }
        }
    } elseif ($audience === 'grades') {
        $chosen = array_values(array_intersect($ids('grades'), array_keys(document_school_grades($db, (int) $actor['school']))));
        $targets = $chosen !== [] ? ['grade' => $chosen] : [];
        if ($chosen === [] && ($strict || $ids('grades') !== [])) {
            $errors['grades'] = 'Choose at least one grade.';
        }
    } elseif ($audience === 'students' || $audience === 'families') {
        $pool = $actor['role'] === ROLE_TEACHER
            ? ($class !== null ? array_keys(document_class_students($db, (int) $actor['school'], $class)) : [])
            : document_school_student_ids($db, (int) $actor['school']);
        $posted = $ids('students');
        $chosen = array_values(array_intersect($posted, $pool));
        if (count($chosen) !== count($posted)) {
            $errors['students'] = $actor['role'] === ROLE_TEACHER ? 'Choose students of this class only.' : 'Choose students of your school only.';
        } elseif ($chosen === [] && $strict) {
            $errors['students'] = 'Choose at least one student.';
        }
        $targets = $chosen !== [] ? ['student' => $chosen] : [];
    } elseif ($audience === 'district') {
        $allSchools = ($input['schools_all'] ?? '1') === '1' ? 1 : 0;
        $allGrades = ($input['grades_all'] ?? '1') === '1' ? 1 : 0;
        if (!$allSchools) {
            $scope = array_map('intval', school_query($db, 'SELECT current_school_id FROM organization_school_scope WHERE organization_id=? AND revoked_at IS NULL
                AND confirmed_at<=UTC_TIMESTAMP(6) AND current_school_id IS NOT NULL', [$actor['org']])->fetchAll(PDO::FETCH_COLUMN));
            $chosen = array_values(array_intersect($ids('schools'), $scope));
            $targets['school'] = $chosen;
            if ($chosen === []) {
                $errors['schools'] = 'Choose at least one school, or all schools.';
            }
        }
        if (!$allGrades) {
            $scope = array_map('intval', school_query($db, 'SELECT grade_id FROM academic_grade WHERE organization_id=?', [$actor['org']])->fetchAll(PDO::FETCH_COLUMN));
            $chosen = array_values(array_intersect($ids('grades'), $scope));
            $targets['grade'] = $chosen;
            if ($chosen === []) {
                $errors['grades'] = 'Choose at least one grade, or all grades.';
            }
        }
        $targets = array_filter($targets);
    }
    if ($visibility === null && $strict) {
        $errors['visibility'] = 'Choose who can see it.';
    }
    if ($errors !== []) {
        throw new DocumentInputInvalid($errors);
    }
    return ['title' => $title, 'type' => $type, 'summary' => $summary === '' ? null : $summary, 'audience' => $audience, 'visibility' => $visibility,
        'targets' => $targets, 'all_schools' => $allSchools, 'all_grades' => $allGrades, 'class' => $class];
}

/**
 * One file field of a web form ($_FILES[name]) as [tmp, name, size], null when no file was chosen.
 * Only real uploads pass (is_uploaded_file). Errors use the frames' words.
 */
function document_upload(mixed $file, array $rules): ?array
{
    if (!is_array($file) || !isset($file['error']) || is_array($file['error'])) {
        return null;
    }
    $code = (int) $file['error'];
    if ($code === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        throw new DocumentInputInvalid(['file' => 'This file is too large. Choose a file of ' . document_size_label((int) $rules['max_bytes']) . ' or less.']);
    }
    if ($code !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        throw new DocumentInputInvalid(['file' => 'The file could not be checked. It was not saved. Try again, or use another file.']);
    }
    return ['tmp' => $file['tmp_name'], 'name' => (string) ($file['name'] ?? ''), 'size' => (int) ($file['size'] ?? 0)];
}

/** The private folder of document files (outside the public folders; created with a deny-all rule). */
function document_storage_dir(): string
{
    $dir = config('documents.storage');
    $dir = is_string($dir) && $dir !== '' ? rtrim($dir, '/\\') : app_root() . '/storage/documents';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Document storage is not available.');
    }
    if (!is_file($dir . '/.htaccess')) {
        file_put_contents($dir . '/.htaccess', "Require all denied\n");
    }
    return $dir;
}

function document_storage_path(string $key): string
{
    if (preg_match('/\A[a-f0-9]{64}\z/', $key) !== 1) {
        throw new RuntimeException('Bad storage key.');
    }
    return document_storage_dir() . '/' . $key;
}

/**
 * Check a chosen file against the rules (size; type by content, and an ending that belongs to that type)
 * and store it under a random name. Returns the version's file fields.
 */
function document_store_file(array $file, array $rules): array
{
    $path = $file['tmp'];
    $size = is_file($path) ? (int) filesize($path) : 0;
    if ($size <= 0) {
        throw new DocumentInputInvalid(['file' => 'The file could not be checked. It was not saved. Try again, or use another file.']);
    }
    if ($size > (int) $rules['max_bytes']) {
        throw new DocumentInputInvalid(['file' => 'This file is too large. Choose a file of ' . document_size_label((int) $rules['max_bytes']) . ' or less.']);
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (!is_string($mime) || $mime === '') {
        throw new DocumentInputInvalid(['file' => 'The file could not be checked. It was not saved. Try again, or use another file.']);
    }
    $name = document_clean_name($file['name']);
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $allowed = $rules['file_types'][$mime] ?? null;
    $head = (string) file_get_contents($path, false, null, 0, 5);
    if (!is_array($allowed) || !in_array($ext, $allowed, true) || ($mime === 'application/pdf' && $head !== '%PDF-')) {
        throw new DocumentInputInvalid(['file' => 'This type of file is not allowed. Save the document as ' . document_rules_hint($rules) . ' and try again.']);
    }
    $key = bin2hex(random_bytes(32));
    $target = document_storage_path($key);
    if (!copy($path, $target)) {
        throw new RuntimeException('Document file not stored.');
    }
    @chmod($target, 0600);
    return ['file_name' => $name, 'file_mime' => $mime, 'file_bytes' => $size, 'file_sha256' => hash_file('sha256', $target), 'storage_key' => $key];
}

/** A safe display name: no folders, no control characters, at most 160 characters. */
function document_clean_name(string $name): string
{
    $name = basename(str_replace('\\', '/', $name));
    $name = preg_replace('/[\x00-\x1F\x7F"<>|:*?]+/u', '', $name) ?? '';
    $name = trim($name, " .");
    if ($name === '' || !mb_check_encoding($name, 'UTF-8')) {
        $name = 'document';
    }
    return mb_substr($name, -160, null, 'UTF-8');
}

function document_size_label(int $bytes): string
{
    return $bytes >= 1048576 ? rtrim(rtrim(number_format($bytes / 1048576, 1, '.', ''), '0'), '.') . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
}

/* ---------------------------------------------------------------- writes */

function document_event(PDO $db, int $doc, ?int $version, int $actor, string $action, ?string $reason = null): void
{
    school_query($db, 'INSERT INTO document_event(document_id,version_id,actor_id,action,reason,occurred_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP(6))',
        [$doc, $version, $actor, $action, $reason]);
}

function document_write_version(PDO $db, int $doc, int $no, array $fields, array $file, int $actor, bool $seal): int
{
    school_query($db, 'INSERT INTO document_version(document_id,version_no,title,doc_type,summary,audience,visibility,all_schools,all_grades,
            file_name,file_mime,file_bytes,file_sha256,storage_key,created_by,created_at,sealed_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6),' . ($seal ? 'UTC_TIMESTAMP(6)' : 'NULL') . ')',
        [$doc, $no, $fields['title'], $fields['type'], $fields['summary'], $fields['audience'], $fields['visibility'], $fields['all_schools'], $fields['all_grades'],
            $file['file_name'], $file['file_mime'], $file['file_bytes'], $file['file_sha256'], $file['storage_key'], $actor]);
    $id = (int) $db->lastInsertId();
    document_write_targets($db, $id, $fields['targets']);
    return $id;
}

function document_write_targets(PDO $db, int $version, array $targets): void
{
    school_query($db, 'DELETE FROM document_target WHERE version_id=?', [$version]);
    foreach ($targets as $kind => $list) {
        foreach ($list as $id) {
            school_query($db, 'INSERT INTO document_target(version_id,kind,target_id) VALUES (?,?,?)', [$version, $kind, (int) $id]);
        }
    }
}

/** The document row locked for a change, with the stored revision checked ('decided' when it moved on). */
function document_locked(PDO $db, int $id, int $revision): array
{
    $doc = school_query($db, 'SELECT * FROM document WHERE document_id=? FOR UPDATE', [$id])->fetch(PDO::FETCH_ASSOC);
    if (!$doc) {
        throw new SchoolScopeDenied();
    }
    return $doc + ['_revision_ok' => (int) $doc['revision'] === $revision];
}

/** Who may change this document now, by role (no state check): throws SchoolScopeDenied otherwise. */
function document_assert_owner(PDO $db, array $actor, array $doc): void
{
    $ok = match ($actor['role']) {
        ROLE_TEACHER => (int) $doc['prepared_by'] === $actor['id'] && (int) $doc['school_id'] === $actor['school'] && $doc['class_id'] !== null
            && document_teacher_has_class($db, $actor, (int) $doc['class_id']),
        ROLE_PRINCIPAL => $doc['school_id'] !== null && (int) $doc['school_id'] === $actor['school'],
        ROLE_ADMIN => $doc['school_id'] === null && (int) $doc['organization_id'] === $actor['org'],
        default => false,
    };
    if (!$ok) {
        throw new SchoolScopeDenied();
    }
}

function document_assert_revision(array $doc): void
{
    if (!$doc['_revision_ok']) {
        throw new SchoolStateConflict('decided');
    }
}

function document_touch(PDO $db, int $id, string $set = '', array $params = []): void
{
    school_query($db, 'UPDATE document SET ' . ($set !== '' ? $set . ', ' : '') . 'revision=revision+1, changed_at=UTC_TIMESTAMP(6) WHERE document_id=?', [...$params, $id]);
}

/** Strict check of a stored version before it is sent or released. */
function document_assert_complete(PDO $db, array $version): void
{
    $targets = school_query($db, 'SELECT COUNT(*) FROM document_target WHERE version_id=?', [(int) $version['version_id']])->fetchColumn();
    $errors = array_filter([
        'audience' => $version['audience'] === null || ($targets == 0 && !in_array($version['audience'], ['school', 'district'], true)) ? 'Choose who the document is for.' : null,
        'visibility' => $version['visibility'] === null ? 'Choose who can see it.' : null,
    ]);
    if ($errors !== []) {
        throw new DocumentInputInvalid($errors);
    }
}

/**
 * Add document (T-11, P-12, A-08). $then: null (save draft), 'send' (teacher), 'release' (principal or
 * administrator; release from the panel goes through the confirmation on the document page instead).
 * The file is stored first and removed again when nothing is saved.
 */
function document_create(PDO $db, array $actor, array $input, ?array $file, ?string $then = null): int
{
    $rules = document_rules($db, (int) $actor['org']);
    $errors = [];
    try {
        $fields = document_input($db, $actor, $input, $rules, $then !== null);
    } catch (DocumentInputInvalid $e) {
        $errors = $e->errors;
    }
    if ($file === null) {
        $errors['file'] = 'Choose a file.';
    }
    if ($errors !== []) {
        throw new DocumentInputInvalid(document_order_errors($errors));
    }
    $stored = document_store_file($file, $rules);
    try {
        return school_transaction($db, [$actor['id']], static function () use ($db, $actor, $fields, $stored, $then): int {
            school_query($db, 'INSERT INTO document(organization_id,school_id,class_id,prepared_by,prepared_role,state,created_at,changed_at)
                VALUES (?,?,?,?,?,\'draft\',UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))',
                [$actor['org'], $actor['school'], $actor['role'] === ROLE_TEACHER ? $fields['class'] : null, $actor['id'], $actor['role']]);
            $doc = (int) $db->lastInsertId();
            $version = document_write_version($db, $doc, 1, $fields, $stored, $actor['id'], false);
            school_query($db, 'UPDATE document SET current_version_id=? WHERE document_id=?', [$version, $doc]);
            document_event($db, $doc, $version, $actor['id'], 'created');
            if ($then === 'send') {
                document_send_locked($db, $actor, $doc, 0);
            } elseif ($then === 'release') {
                document_release_locked($db, $actor, $doc, 0);
            }
            return $doc;
        });
    } catch (Throwable $e) {
        @unlink(document_storage_path($stored['storage_key']));
        throw $e;
    }
}

/** Order errors like the form: title, type, file, class, audience, choices, visibility, summary. */
function document_order_errors(array $errors): array
{
    $order = array_flip(['title', 'type', 'file', 'class', 'audience', 'classes', 'grades', 'students', 'schools', 'visibility', 'summary']);
    uksort($errors, static fn($a, $b): int => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));
    return $errors;
}

/**
 * Change a document (T-11 Change, P-12 Change who can see it). Teacher: own draft (also when returned);
 * Principal: a draft a principal prepared, or a document waiting for review; Administrator: own district draft.
 * A sealed (sent) version is never updated: the change makes a new version. $file null keeps the file.
 */
function document_update(PDO $db, array $actor, int $id, int $revision, array $input, ?array $file): void
{
    $rules = document_rules($db, (int) $actor['org']);
    $stored = null;
    try {
        school_transaction($db, [$actor['id']], static function () use ($db, $actor, $id, $revision, $input, $file, $rules, &$stored): void {
            $doc = document_locked($db, $id, $revision);
            document_assert_owner($db, $actor, $doc);
            $allowed = match ($actor['role']) {
                ROLE_PRINCIPAL => $doc['state'] === 'review' || ($doc['state'] === 'draft' && (int) $doc['prepared_role'] === ROLE_PRINCIPAL),
                default => $doc['state'] === 'draft',
            };
            if (!$allowed) {
                throw new SchoolStateConflict('state');
            }
            document_assert_revision($doc);
            $current = school_query($db, 'SELECT * FROM document_version WHERE version_id=?', [(int) $doc['current_version_id']])->fetch(PDO::FETCH_ASSOC);
            // The principal may change who can see a teacher's document; its class stays the teacher's.
            $fields = document_input($db, $actor, $input, $rules, $doc['state'] === 'review', $doc['class_id'] !== null ? (int) $doc['class_id'] : null);
            if ($file !== null) {
                $stored = document_store_file($file, $rules);
            }
            $fileFields = $stored ?? array_intersect_key($current, array_flip(['file_name', 'file_mime', 'file_bytes', 'file_sha256', 'storage_key']));
            if ($current['sealed_at'] === null) {
                school_query($db, 'UPDATE document_version SET title=?, doc_type=?, summary=?, audience=?, visibility=?, all_schools=?, all_grades=?,
                    file_name=?, file_mime=?, file_bytes=?, file_sha256=?, storage_key=? WHERE version_id=? AND sealed_at IS NULL',
                    [$fields['title'], $fields['type'], $fields['summary'], $fields['audience'], $fields['visibility'], $fields['all_schools'], $fields['all_grades'],
                        $fileFields['file_name'], $fileFields['file_mime'], $fileFields['file_bytes'], $fileFields['file_sha256'], $fileFields['storage_key'], (int) $current['version_id']]);
                document_write_targets($db, (int) $current['version_id'], $fields['targets']);
                document_event($db, $id, (int) $current['version_id'], $actor['id'], 'changed');
                document_touch($db, $id);
                if ($stored !== null && !document_key_used($db, (string) $current['storage_key'])) {
                    @unlink(document_storage_path((string) $current['storage_key']));
                }
                return;
            }
            $version = document_write_version($db, $id, (int) $current['version_no'] + 1, $fields, $fileFields, $actor['id'], $doc['state'] === 'review');
            document_event($db, $id, $version, $actor['id'], 'new_version');
            document_touch($db, $id, 'current_version_id=?', [$version]);
        });
    } catch (Throwable $e) {
        if ($stored !== null) {
            @unlink(document_storage_path($stored['storage_key']));
        }
        throw $e;
    }
}

function document_key_used(PDO $db, string $key): bool
{
    return (bool) school_query($db, 'SELECT 1 FROM document_version WHERE storage_key=? LIMIT 1', [$key])->fetchColumn();
}

/** Send for review (teacher, own draft). The version is sealed: a later change makes a new version. */
function document_send(PDO $db, array $actor, int $id, int $revision): void
{
    school_transaction($db, [$actor['id']], static fn() => document_send_locked($db, $actor, $id, $revision));
}

function document_send_locked(PDO $db, array $actor, int $id, int $revision): void
{
    $doc = document_locked($db, $id, $revision);
    if ($actor['role'] !== ROLE_TEACHER) {
        throw new SchoolScopeDenied();
    }
    document_assert_owner($db, $actor, $doc);
    if ($doc['state'] !== 'draft') {
        throw new SchoolStateConflict('state');
    }
    document_assert_revision($doc);
    $version = school_query($db, 'SELECT * FROM document_version WHERE version_id=?', [(int) $doc['current_version_id']])->fetch(PDO::FETCH_ASSOC);
    document_assert_complete($db, $version);
    school_query($db, 'UPDATE document_version SET sealed_at=COALESCE(sealed_at, UTC_TIMESTAMP(6)) WHERE version_id=?', [(int) $version['version_id']]);
    document_touch($db, $id, "state='review', sent_by=?, sent_at=UTC_TIMESTAMP(6), returned_by=NULL, returned_at=NULL, return_reason=NULL", [$actor['id']]);
    document_event($db, $id, (int) $version['version_id'], $actor['id'], 'sent');
}

/** Take back (teacher): only while it waits for review; it becomes a draft again. */
function document_take_back(PDO $db, array $actor, int $id, int $revision): void
{
    school_transaction($db, [$actor['id']], static function () use ($db, $actor, $id, $revision): void {
        $doc = document_locked($db, $id, $revision);
        if ($actor['role'] !== ROLE_TEACHER) {
            throw new SchoolScopeDenied();
        }
        document_assert_owner($db, $actor, $doc);
        if ($doc['state'] !== 'review') {
            throw new SchoolStateConflict('decided');
        }
        document_assert_revision($doc);
        document_touch($db, $id, "state='draft', sent_by=NULL, sent_at=NULL");
        document_event($db, $id, (int) $doc['current_version_id'], $actor['id'], 'taken_back');
    });
}

/** Return to teacher (principal): needs a reason the teacher sees. */
function document_return(PDO $db, array $actor, int $id, int $revision, mixed $reason): void
{
    $reason = document_reason($reason);
    school_transaction($db, [$actor['id']], static function () use ($db, $actor, $id, $revision, $reason): void {
        $doc = document_locked($db, $id, $revision);
        if ($actor['role'] !== ROLE_PRINCIPAL) {
            throw new SchoolScopeDenied();
        }
        document_assert_owner($db, $actor, $doc);
        if ($doc['state'] !== 'review') {
            throw new SchoolStateConflict('decided');
        }
        document_assert_revision($doc);
        document_touch($db, $id, "state='draft', returned_by=?, returned_at=UTC_TIMESTAMP(6), return_reason=?", [$actor['id'], $reason]);
        document_event($db, $id, (int) $doc['current_version_id'], $actor['id'], 'returned', $reason);
    });
}

/** Release (principal: own school, waiting for review or a principal's draft; administrator: district draft). */
function document_release(PDO $db, array $actor, int $id, int $revision): void
{
    school_transaction($db, [$actor['id']], static fn() => document_release_locked($db, $actor, $id, $revision));
}

function document_release_locked(PDO $db, array $actor, int $id, int $revision): void
{
    $doc = document_locked($db, $id, $revision);
    if (!in_array($actor['role'], [ROLE_PRINCIPAL, ROLE_ADMIN], true)) {
        throw new SchoolScopeDenied();
    }
    if ($actor['role'] === ROLE_ADMIN) {
        document_admin_actor($db, $actor['id'], $actor['org'], true);
    }
    document_assert_owner($db, $actor, $doc);
    $ok = $doc['state'] === 'review' || ($doc['state'] === 'draft' && (int) $doc['prepared_role'] === $actor['role']);
    if (!$ok) {
        throw new SchoolStateConflict('decided');
    }
    document_assert_revision($doc);
    $version = school_query($db, 'SELECT * FROM document_version WHERE version_id=?', [(int) $doc['current_version_id']])->fetch(PDO::FETCH_ASSOC);
    document_assert_complete($db, $version);
    school_query($db, 'UPDATE document_version SET sealed_at=COALESCE(sealed_at, UTC_TIMESTAMP(6)) WHERE version_id=?', [(int) $version['version_id']]);
    document_touch($db, $id, "state='released', released_version_id=?, released_by=?, released_at=UTC_TIMESTAMP(6)", [(int) $version['version_id'], $actor['id']]);
    document_event($db, $id, (int) $version['version_id'], $actor['id'], 'released');
}

/** Withdraw (principal or administrator): stops access at once; needs a reason; the record stays. */
function document_withdraw(PDO $db, array $actor, int $id, int $revision, mixed $reason): void
{
    $reason = document_reason($reason);
    school_transaction($db, [$actor['id']], static function () use ($db, $actor, $id, $revision, $reason): void {
        $doc = document_locked($db, $id, $revision);
        if (!in_array($actor['role'], [ROLE_PRINCIPAL, ROLE_ADMIN], true)) {
            throw new SchoolScopeDenied();
        }
        if ($actor['role'] === ROLE_ADMIN) {
            document_admin_actor($db, $actor['id'], $actor['org'], true);
        }
        document_assert_owner($db, $actor, $doc);
        if ($doc['state'] !== 'released') {
            throw new SchoolStateConflict('decided');
        }
        document_assert_revision($doc);
        document_touch($db, $id, "state='withdrawn', released_version_id=NULL, withdrawn_by=?, withdrawn_at=UTC_TIMESTAMP(6), withdraw_reason=?", [$actor['id'], $reason]);
        document_event($db, $id, (int) $doc['released_version_id'], $actor['id'], 'withdrawn', $reason);
    });
}

/** Replace the file of a released document (principal or administrator): a new released version; the old one is kept. */
function document_replace_file(PDO $db, array $actor, int $id, int $revision, ?array $file): void
{
    if ($file === null) {
        throw new DocumentInputInvalid(['file' => 'Choose a file.']);
    }
    $stored = document_store_file($file, document_rules($db, (int) $actor['org']));
    try {
        school_transaction($db, [$actor['id']], static function () use ($db, $actor, $id, $revision, $stored): void {
            $doc = document_locked($db, $id, $revision);
            if (!in_array($actor['role'], [ROLE_PRINCIPAL, ROLE_ADMIN], true)) {
                throw new SchoolScopeDenied();
            }
            document_assert_owner($db, $actor, $doc);
            if ($doc['state'] !== 'released') {
                throw new SchoolStateConflict('decided');
            }
            document_assert_revision($doc);
            $old = school_query($db, 'SELECT * FROM document_version WHERE version_id=?', [(int) $doc['released_version_id']])->fetch(PDO::FETCH_ASSOC);
            $fields = document_version_fields($db, $old);
            $no = (int) school_query($db, 'SELECT MAX(version_no) FROM document_version WHERE document_id=?', [$id])->fetchColumn() + 1;
            $version = document_write_version($db, $id, $no, $fields, $stored, $actor['id'], true);
            document_touch($db, $id, 'current_version_id=?, released_version_id=?, released_by=?, released_at=UTC_TIMESTAMP(6)', [$version, $version, $actor['id']]);
            document_event($db, $id, $version, $actor['id'], 'file_replaced');
        });
    } catch (Throwable $e) {
        @unlink(document_storage_path($stored['storage_key']));
        throw $e;
    }
}

/** A withdrawn document is released again only as a new version: this makes that version as a draft. */
function document_new_version(PDO $db, array $actor, int $id, int $revision): void
{
    school_transaction($db, [$actor['id']], static function () use ($db, $actor, $id, $revision): void {
        $doc = document_locked($db, $id, $revision);
        if (!in_array($actor['role'], [ROLE_PRINCIPAL, ROLE_ADMIN], true)) {
            throw new SchoolScopeDenied();
        }
        document_assert_owner($db, $actor, $doc);
        if ($doc['state'] !== 'withdrawn') {
            throw new SchoolStateConflict('decided');
        }
        document_assert_revision($doc);
        $old = school_query($db, 'SELECT * FROM document_version WHERE version_id=?', [(int) $doc['current_version_id']])->fetch(PDO::FETCH_ASSOC);
        $no = (int) school_query($db, 'SELECT MAX(version_no) FROM document_version WHERE document_id=?', [$id])->fetchColumn() + 1;
        $version = document_write_version($db, $id, $no, document_version_fields($db, $old), $old, $actor['id'], false);
        // The principal owns the new draft, so it may be changed and released on P-12.
        document_touch($db, $id, "state='draft', current_version_id=?, prepared_role=?", [$version, $actor['role']]);
        document_event($db, $id, $version, $actor['id'], 'new_version');
    });
}

/** The fields of a stored version in document_input() form, with its targets. */
function document_version_fields(PDO $db, array $v): array
{
    $targets = [];
    foreach (school_query($db, 'SELECT kind, target_id FROM document_target WHERE version_id=? ORDER BY kind, target_id', [(int) $v['version_id']])->fetchAll(PDO::FETCH_ASSOC) as $t) {
        $targets[$t['kind']][] = (int) $t['target_id'];
    }
    return ['title' => $v['title'], 'type' => $v['doc_type'], 'summary' => $v['summary'], 'audience' => $v['audience'], 'visibility' => $v['visibility'],
        'all_schools' => $v['all_schools'], 'all_grades' => $v['all_grades'], 'targets' => $targets];
}

function document_reason(mixed $reason): string
{
    $reason = is_string($reason) ? trim($reason) : '';
    if ($reason === '' || mb_strlen($reason, 'UTF-8') > 400) {
        throw new DocumentInputInvalid(['reason' => 'Write a reason of at most 400 characters.']);
    }
    return $reason;
}

/* ---------------------------------------------------------------- staff reads */

const DOCUMENT_ROW_SQL = 'SELECT d.document_id, d.organization_id, d.school_id, d.class_id, d.prepared_by, d.prepared_role, d.state, d.revision, d.sent_at, d.returned_at, d.return_reason,
        d.released_at, d.withdrawn_at, d.changed_at, d.created_at, v.version_id, v.version_no, v.title, v.doc_type, v.summary, v.audience, v.visibility,
        v.all_schools, v.all_grades, v.file_name, v.file_bytes, v.file_mime, v.storage_key, u.firstName AS preparer_first, u.surName AS preparer_last, c.class_name
    FROM document d JOIN document_version v ON v.version_id=d.current_version_id JOIN usertable u ON u.userID=d.prepared_by
    LEFT JOIN academic_class c ON c.class_id=d.class_id';

/** The principal sees school documents except drafts that a teacher has not sent (or got back). */
const DOCUMENT_PRINCIPAL_SQL = "d.school_id=? AND (d.state<>'draft' OR d.prepared_role=2)";

/** T-11: documents this teacher prepared for classes taught now, newest change first. */
function document_teacher_list(PDO $db, array $actor): array
{
    $classes = document_teacher_classes($db, $actor);
    if ($classes === []) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($classes), '?'));
    return document_with_targets($db, school_query($db, DOCUMENT_ROW_SQL . " WHERE d.prepared_by=? AND d.school_id=? AND d.class_id IN ($marks) ORDER BY d.changed_at DESC, d.document_id DESC",
        [$actor['id'], $actor['school'], ...array_keys($classes)])->fetchAll(PDO::FETCH_ASSOC));
}

/** P-12 School documents (and To review with $state='review'). */
function document_school_list(PDO $db, array $actor, ?string $state = null): array
{
    return document_with_targets($db, school_query($db, DOCUMENT_ROW_SQL . ' WHERE ' . DOCUMENT_PRINCIPAL_SQL . ($state !== null ? ' AND d.state=?' : '')
        . ' ORDER BY ' . ($state === 'review' ? 'd.sent_at, d.document_id' : 'd.changed_at DESC, d.document_id DESC'),
        [$actor['school'], ...($state !== null ? [$state] : [])])->fetchAll(PDO::FETCH_ASSOC));
}

/** P-12 From the district: released district documents that concern the school (read only). */
function document_district_for_school(PDO $db, array $actor): array
{
    $grades = array_keys(document_school_grades($db, (int) $actor['school']));
    return document_with_targets($db, school_query($db, str_replace('v.version_id=d.current_version_id', 'v.version_id=d.released_version_id', DOCUMENT_ROW_SQL)
        . " WHERE d.school_id IS NULL AND d.organization_id=? AND d.state='released' AND (v.all_schools=1 OR EXISTS(SELECT 1 FROM document_target t
            WHERE t.version_id=v.version_id AND t.kind='school' AND t.target_id=?)) ORDER BY d.released_at DESC, d.document_id DESC",
        [$actor['org'], $actor['school']])->fetchAll(PDO::FETCH_ASSOC), $grades);
}

/** A-08 (Codex): the district documents of the administrator's district. */
function document_district_list(PDO $db, array $actor): array
{
    if ($actor['role'] !== ROLE_ADMIN) {
        throw new SchoolScopeDenied();
    }
    return document_with_targets($db, school_query($db, DOCUMENT_ROW_SQL . ' WHERE d.school_id IS NULL AND d.organization_id=? ORDER BY d.changed_at DESC, d.document_id DESC',
        [$actor['org']])->fetchAll(PDO::FETCH_ASSOC));
}

/**
 * Adds targets and the "For" label to rows. With $schoolGrades (a school's grades), district rows aimed at
 * other grades only are dropped: they do not concern this school.
 */
function document_with_targets(PDO $db, array $rows, ?array $schoolGrades = null): array
{
    $out = [];
    foreach ($rows as $r) {
        $r['targets'] = document_version_fields($db, $r)['targets'];
        if ($schoolGrades !== null && !(int) $r['all_grades'] && array_intersect($r['targets']['grade'] ?? [], $schoolGrades) === []) {
            continue;
        }
        $r['for_label'] = document_for_label($db, $r);
        $out[] = $r;
    }
    return $out;
}

/**
 * One document for a staff page: [doc (row), history, readonly, actions] or SchoolScopeDenied.
 * Principal: own school (see DOCUMENT_PRINCIPAL_SQL) or a released district document of the school (read only).
 * Teacher: own document while its class is assigned now. Administrator: district documents of the district.
 */
function document_staff_open(PDO $db, array $actor, int $id): array
{
    $row = school_query($db, DOCUMENT_ROW_SQL . ' WHERE d.document_id=?', [$id])->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new SchoolScopeDenied();
    }
    $readonly = false;
    if ($actor['role'] === ROLE_PRINCIPAL && $row['school_id'] === null) {
        $district = array_column(document_district_for_school($db, $actor), null, 'document_id');
        if (!isset($district[$id])) {
            throw new SchoolScopeDenied();
        }
        $row = $district[$id];
        $readonly = true;
    } elseif ($actor['role'] === ROLE_PRINCIPAL) {
        if ((int) $row['school_id'] !== $actor['school'] || ($row['state'] === 'draft' && (int) $row['prepared_role'] !== ROLE_PRINCIPAL)) {
            throw new SchoolScopeDenied();
        }
    } else {
        document_assert_owner($db, $actor, $row);
        $readonly = $actor['role'] === ROLE_TEACHER && in_array($row['state'], ['released', 'withdrawn'], true);
    }
    [$row] = $readonly && $actor['role'] === ROLE_PRINCIPAL ? [$row] : document_with_targets($db, [$row]);
    $history = school_query($db, 'SELECT e.action, e.reason, e.occurred_at, v.version_no, u.firstName, u.surName FROM document_event e
        JOIN usertable u ON u.userID=e.actor_id LEFT JOIN document_version v ON v.version_id=e.version_id
        WHERE e.document_id=? ORDER BY e.event_id DESC', [$id])->fetchAll(PDO::FETCH_ASSOC);
    $state = $row['state'];
    $actions = $readonly ? [] : match ($actor['role']) {
        ROLE_TEACHER => $state === 'draft' ? ['change', 'send'] : ($state === 'review' ? ['take_back'] : []),
        default => match ($state) {
            'review' => ['return', 'release', 'change'],
            'draft' => (int) $row['prepared_role'] === $actor['role'] ? ['release', 'change'] : [],
            'released' => ['withdraw', 'replace'],
            'withdrawn' => ['new_version'],
        },
    };
    return ['doc' => $row, 'history' => $history, 'readonly' => $readonly, 'actions' => $actions];
}

/** "Class 7B", "2 classes", "Grade 7", "Whole school", "1 student", "Families of 3 students", "All schools · Grade 7". */
function document_for_label(PDO $db, array $r): string
{
    $t = $r['targets'] ?? [];
    $n = static fn(int $c, string $one, string $many): string => $c . ' ' . ($c === 1 ? $one : $many);
    switch ($r['audience']) {
        case 'classes':
            $ids = $t['class'] ?? [];
            if (count($ids) === 1) {
                $name = school_query($db, 'SELECT class_name FROM academic_class WHERE class_id=?', [$ids[0]])->fetchColumn();
                return $name !== false ? 'Class ' . $name : '1 class';
            }
            return $n(count($ids), 'class', 'classes');
        case 'grades':
            $ids = $t['grade'] ?? [];
            if (count($ids) === 1) {
                $name = school_query($db, 'SELECT grade_name FROM academic_grade WHERE grade_id=?', [$ids[0]])->fetchColumn();
                return $name !== false ? (string) $name : '1 grade';
            }
            return $n(count($ids), 'grade', 'grades');
        case 'school':
            return 'Whole school';
        case 'students':
            return $n(count($t['student'] ?? []), 'student', 'students');
        case 'families':
            return 'Families of ' . $n(count($t['student'] ?? []), 'student', 'students');
        case 'district':
            $schools = (int) $r['all_schools'] ? 'All schools' : $n(count($t['school'] ?? []), 'school', 'schools');
            $grades = (int) $r['all_grades'] ? 'all grades' : $n(count($t['grade'] ?? []), 'grade', 'grades');
            return $schools . ' · ' . $grades;
        default:
            return isset($r['class_name']) && $r['class_name'] !== null ? 'Class ' . $r['class_name'] : 'Not chosen yet';
    }
}

/** Status chip: kind and label (Returned is a draft with a reason). */
function document_status(array $r): array
{
    return match ($r['state']) {
        'released' => ['kind' => 'success', 'label' => 'Released'],
        'review' => ['kind' => 'warning', 'label' => 'Waiting for review'],
        'withdrawn' => ['kind' => 'neutral', 'label' => 'Withdrawn'],
        default => $r['returned_at'] !== null ? ['kind' => 'error', 'label' => 'Returned'] : ['kind' => 'neutral', 'label' => 'Draft'],
    };
}

/** History line: "Released by Morgan Reed", "Draft made by Alex Rivera", "New file (version 2) by ...". */
function document_event_label(array $e): string
{
    $who = trim($e['firstName'] . ' ' . $e['surName']);
    return match ($e['action']) {
        'created' => 'Draft made by ' . $who,
        'changed' => 'Changed by ' . $who,
        'new_version' => 'Version ' . $e['version_no'] . ' made by ' . $who,
        'sent' => 'Sent for review by ' . $who,
        'taken_back' => 'Taken back by ' . $who,
        'returned' => 'Returned by ' . $who,
        'released' => 'Released by ' . $who . ($e['version_no'] > 1 ? ' (version ' . $e['version_no'] . ')' : ''),
        'withdrawn' => 'Withdrawn by ' . $who,
        'file_replaced' => 'File replaced by ' . $who . ' (version ' . $e['version_no'] . ')',
        default => $who,
    };
}

/**
 * Who can open a school document now: [students (or null when students cannot see it), parents (or null),
 * without_link (students whose parents cannot see it for lack of an approved link; null when parents cannot)].
 * Counted now; access is checked again whenever somebody opens it. District documents: null.
 */
function document_reach(PDO $db, array $r): ?array
{
    if ($r['school_id'] === null || $r['audience'] === null) {
        return null;
    }
    $school = (int) $r['school_id'];
    $t = $r['targets'] ?? [];
    $ids = match ($r['audience']) {
        'school' => document_school_student_ids($db, $school),
        'students', 'families' => array_values(array_intersect($t['student'] ?? [], document_school_student_ids($db, $school))),
        'classes' => array_merge([], ...array_map(static fn(int $c): array => array_keys(document_class_students($db, $school, $c)), $t['class'] ?? [])),
        'grades' => document_grade_student_ids($db, $school, $t['grade'] ?? []),
        default => [],
    };
    $ids = array_values(array_unique(array_filter($ids)));
    $students = in_array($r['visibility'], ['both', 'students'], true) ? count($ids) : null;
    $parents = $without = null;
    if (in_array($r['visibility'], ['both', 'parents'], true)) {
        $linked = $ids === [] ? [] : document_linked_parents($db, $ids);
        $parents = count(array_unique(array_merge([], ...array_values($linked))));
        $without = count($ids) - count($linked);
    }
    return ['students' => $students, 'parents' => $parents, 'without_link' => $without, 'audience_students' => count($ids)];
}

function document_grade_student_ids(PDO $db, int $school, array $grades): array
{
    if ($grades === []) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($grades), '?'));
    $classes = school_query($db, "SELECT c.class_id FROM academic_class c JOIN academic_year y ON y.year_id=c.year_id AND y.status='current'
        WHERE c.school_id=? AND c.archived_at IS NULL AND c.grade_id IN ($marks)", [$school, ...$grades])->fetchAll(PDO::FETCH_COLUMN);
    $ids = [];
    foreach ($classes as $c) {
        $ids = array_merge($ids, array_keys(document_class_students($db, $school, (int) $c)));
    }
    return $ids;
}

/** [student_id => [parent ids]] for confirmed, approved and verified family links (as school_parent_children()). */
function document_linked_parents(PDO $db, array $students): array
{
    $marks = implode(',', array_fill(0, count($students), '?'));
    $out = [];
    foreach (school_query($db, "SELECT r.studentID, r.parentID FROM parent_link_requests r
        JOIN parent_relationship_verification v ON v.request_id=r.requestID AND v.decision='approved' AND v.revoked_at IS NULL
        JOIN studentparenttable l ON l.parentid=r.parentID AND l.studentID=r.studentID
        JOIN usertable guardian ON guardian.userID=r.parentID AND guardian.categoryID=4 AND guardian.email_verified=1
        WHERE r.status='approved' AND r.studentID IN ($marks)", array_values($students))->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $out[(int) $p['studentID']][] = (int) $p['parentID'];
    }
    return $out;
}

/* ---------------------------------------------------------------- family and student reads (F-06, S-08: Codex) */

/**
 * Where a student stands now: [school, org, classes, grades] from the current verified placement and
 * verified class places of the current year; null without a current placement.
 */
function document_student_facts(PDO $db, int $student): ?array
{
    $school = school_query($db, "SELECT p.school_id FROM student_school_placement p JOIN usertable u ON u.userID=p.student_id AND u.categoryID=5
        WHERE p.current_subject_id=? AND p.effective_from<=UTC_TIMESTAMP(6) AND (p.expires_at IS NULL OR p.expires_at>UTC_TIMESTAMP(6))
          AND NOT EXISTS(SELECT 1 FROM school_authority_reconciliation r WHERE r.open_subject_id=p.student_id AND r.authority_kind='student_placement')", [$student])->fetchColumn();
    if ($school === false) {
        return null;
    }
    $school = (int) $school;
    $org = document_school_org($db, $school);
    if ($org === null) {
        return null;
    }
    $day = grade_today();
    $rows = school_query($db, "SELECT e.class_id, c.grade_id FROM student_school_placement p
        JOIN verified_class_enrollment e ON e.placement_period_id=p.period_id
        JOIN academic_class c ON c.class_id=e.class_id AND c.school_id=p.school_id AND c.archived_at IS NULL
        JOIN academic_year y ON y.year_id=c.year_id AND y.status='current' AND ? BETWEEN y.begins AND y.ends
        WHERE p.current_subject_id=? AND e.begins_on<=? AND (e.ends_before IS NULL OR e.ends_before>?) AND e.revoked_at IS NULL
          AND e.reviewed_at<=UTC_TIMESTAMP(6)", [$day, $student, $day, $day])->fetchAll(PDO::FETCH_ASSOC);
    return ['student' => $student, 'school' => $school, 'org' => $org,
        'classes' => array_values(array_unique(array_map('intval', array_column($rows, 'class_id')))),
        'grades' => array_values(array_unique(array_map('intval', array_column($rows, 'grade_id'))))];
}

/** WHERE fragment and parameters for released documents a reader with $facts may open, for $visibility values. */
function document_visible_sql(array $facts, array $visibility): array
{
    $in = static fn(array $ids): string => $ids === [] ? 'NULL' : implode(',', array_fill(0, count($ids), '?'));
    $sql = "d.state='released' AND v.visibility IN (" . $in($visibility) . ") AND (
        (d.school_id=? AND (v.audience='school'
            OR EXISTS(SELECT 1 FROM document_target t WHERE t.version_id=v.version_id AND t.kind='student' AND t.target_id=?)
            OR EXISTS(SELECT 1 FROM document_target t WHERE t.version_id=v.version_id AND t.kind='class' AND t.target_id IN (" . $in($facts['classes']) . "))
            OR EXISTS(SELECT 1 FROM document_target t WHERE t.version_id=v.version_id AND t.kind='grade' AND v.audience='grades' AND t.target_id IN (" . $in($facts['grades']) . "))))
        OR (d.school_id IS NULL AND d.organization_id=? AND v.audience='district'
            AND (v.all_schools=1 OR EXISTS(SELECT 1 FROM document_target t WHERE t.version_id=v.version_id AND t.kind='school' AND t.target_id=?))
            AND (v.all_grades=1 OR EXISTS(SELECT 1 FROM document_target t WHERE t.version_id=v.version_id AND t.kind='grade' AND t.target_id IN (" . $in($facts['grades']) . ")))))";
    return [$sql, [...$visibility, $facts['school'], $facts['student'], ...$facts['classes'], ...$facts['grades'], $facts['org'], $facts['school'], ...$facts['grades']]];
}

const DOCUMENT_FAMILY_SQL = 'SELECT d.document_id, d.school_id, d.released_at, v.version_id, v.version_no, v.title, v.doc_type, v.summary, v.visibility,
        v.file_name, v.file_bytes, v.file_mime, v.storage_key, s.schoolName AS school_name
    FROM document d JOIN document_version v ON v.version_id=d.released_version_id LEFT JOIN schooltable s ON s.schoolID=d.school_id';

/** S-08 (Codex): released documents for students that this student may open now, newest first. */
function document_list_for_student(PDO $db, int $student): array
{
    $facts = document_student_facts($db, $student);
    if ($facts === null) {
        return [];
    }
    [$where, $params] = document_visible_sql($facts, ['both', 'students']);
    return school_query($db, DOCUMENT_FAMILY_SQL . " WHERE $where ORDER BY d.released_at DESC, d.document_id DESC", $params)->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * F-06 (Codex): released documents for parents about each confirmed child (school_parent_children()), newest
 * first, with student_id, first_name of the child it concerns. $child narrows to one confirmed child.
 */
function document_list_for_parent(PDO $db, int $parent, ?int $child = null): array
{
    $out = [];
    foreach (school_parent_children($db, $parent, $child) as $c) {
        $facts = document_student_facts($db, (int) $c['studentID']);
        if ($facts === null) {
            continue;
        }
        [$where, $params] = document_visible_sql($facts, ['both', 'parents']);
        foreach (school_query($db, DOCUMENT_FAMILY_SQL . " WHERE $where ORDER BY d.released_at DESC, d.document_id DESC", $params)->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[] = $r + ['student_id' => (int) $c['studentID'], 'first_name' => $c['firstName']];
        }
    }
    usort($out, static fn(array $a, array $b): int => [$b['released_at'], $b['document_id']] <=> [$a['released_at'], $a['document_id']]);
    return $out;
}

/**
 * F-06 / S-08 detail and file (Codex): the released version of $id when this parent or student may open it
 * now; SchoolScopeDenied otherwise (the same answer as a missing document). Logs the access.
 */
function document_family_open(PDO $db, int $user, int $role, int $id, string $action = 'detail'): array
{
    $rows = match ($role) {
        ROLE_STUDENT => document_list_for_student($db, $user),
        ROLE_PARENT => document_list_for_parent($db, $user),
        default => throw new SchoolScopeDenied(),
    };
    foreach ($rows as $r) {
        if ((int) $r['document_id'] === $id) {
            document_log_access($db, $id, (int) $r['version_id'], $user, $role, $action);
            return $r;
        }
    }
    throw new SchoolScopeDenied();
}

function document_log_access(PDO $db, int $doc, int $version, int $user, int $role, string $action): void
{
    school_query($db, 'INSERT INTO document_access(document_id,version_id,user_id,role,action,accessed_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP(6))',
        [$doc, $version, $user, $role, $action === 'file' ? 'file' : 'detail']);
}

/**
 * Send the stored file of a version that the caller has already authorized: stored type, attachment with
 * the safe name, no sniffing, no shared caching. Never returns.
 * $inline (S-08 Open, in a new tab) shows a PDF in the browser's own viewer instead of saving it; any other
 * type is still sent as an attachment. The inline PDF loads nothing else and cannot be framed.
 */
function document_send_file(array $version, bool $inline = false): never
{
    $inline = $inline && $version['file_mime'] === 'application/pdf';
    $path = document_storage_path((string) $version['storage_key']);
    if (!is_file($path)) {
        http_response_code(404);
        exit;
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $name = document_clean_name((string) $version['file_name']);
    $ascii = preg_replace('/[^A-Za-z0-9._ -]+/', '_', $name) ?: 'document';
    header('Content-Type: ' . $version['file_mime']);
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('Cache-Control: private, no-store, max-age=0');
    header('Pragma: no-cache');
    // A sandboxed document keeps browsers from showing a PDF, so the inline PDF drops sandbox and keeps the rest.
    header('Content-Security-Policy: ' . ($inline ? 'default-src \'none\'; frame-ancestors \'none\'' : 'sandbox; default-src \'none\''));
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}
