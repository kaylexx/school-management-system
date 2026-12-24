<?php
declare(strict_types=1);

/*
 * P-09 Parents (frames 119:13936, 119:14563, 119:14836, 119:15467; family record update 159:19700,
 * 159:20037): requests to be linked to a child, the families of the school and one family.
 *
 * Only students with a current verified placement at the principal's school count
 * (principal_placement_sql()); every view is written to student_directory_access, as the student
 * directory does. Decisions are made by Codex's school_review() (B1-12), which checks the principal's
 * assignment, the placement and the guardian again inside its own transaction.
 *
 * Waiting: a request without a recorded decision, status pending or a legacy "approved" that was never
 * checked (school_review() accepts both), from a guardian with a confirmed email.
 * Linked: a verified, unrevoked approval with its pair in studentparenttable (as school_parent_children()).
 * Review compares what the parent gave at registration (relationship, the student reference typed,
 * their own name and phone) with the enrolment record of the student (student.parentName and
 * student.guardian_phone). No printed student ID exists: the reference is compared with the internal id.
 * Last sign-in time has no source and is returned as null.
 */

require_once __DIR__ . '/school_authority.php';
require_once __DIR__ . '/record_authority.php';
require_once __DIR__ . '/principal_directory.php';
require_once __DIR__ . '/account_flow.php';

/** Requests on one page of "Waiting for your decision". */
const PRINCIPAL_REQUEST_PAGE = 10;
/** Families on one page of the Families tab. */
const PRINCIPAL_FAMILY_PAGE = 10;
/** Reasons of "Decline request?"; the key is kept with the decision. */
const PRINCIPAL_DECLINE_REASONS = [
    'not-confirmed' => 'Could not confirm the relationship',
    'details-differ' => 'Details differ from the enrolment record',
    'family-withdrew' => 'The family withdrew the request',
];
/** Reasons of "Remove link?"; the key is kept with the removal. */
const PRINCIPAL_UNLINK_REASONS = [
    'no-longer-guardian' => 'No longer a parent or guardian',
    'school-record' => 'Court order or school record',
    'family-asked' => 'The family asked',
    'linked-by-mistake' => 'Linked by mistake',
];

/** SQL condition: request r has no recorded decision and can still be decided. */
function principal_waiting_sql(): string
{
    return "r.status IN ('pending','approved') AND NOT EXISTS (SELECT 1 FROM parent_relationship_verification w WHERE w.request_id=r.requestID)";
}

/** SQL condition: request r is a verified, unrevoked link. */
function principal_linked_sql(): string
{
    return "r.status='approved' AND EXISTS (SELECT 1 FROM parent_relationship_verification w
        WHERE w.request_id=r.requestID AND w.decision='approved' AND w.revoked_at IS NULL)
        AND EXISTS (SELECT 1 FROM studentparenttable l WHERE l.parentid=r.parentID AND l.studentID=r.studentID)";
}

/** FROM clause: requests r of confirmed guardians g for students s placed at school ? (placement p). */
function principal_request_from_sql(): string
{
    return "FROM parent_link_requests r
        JOIN usertable g ON g.userID=r.parentID AND g.categoryID=4 AND g.email_verified=1
        JOIN usertable s ON s.userID=r.studentID AND s.categoryID=5
        JOIN student_school_placement p ON p.current_subject_id=s.userID AND " . principal_placement_sql();
}

/** The relationship the parent gave, as a word of the frame (Parent, Guardian, Other relative). */
function principal_relationship_label(?string $relationship): string
{
    return match ($relationship) {
        'Guardian' => 'Guardian',
        'Other' => 'Other relative',
        default => 'Parent',
    };
}

/** A UTC DATETIME of the decisions as a time of the school (the app time zone). */
function principal_local_time(string $utc): DateTimeImmutable
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(date_default_timezone_get()));
}

/** Runs $read inside a scoped transaction of the principal and logs the directory access. */
function principal_family_read(PDO $db, array $context, callable $read): mixed
{
    $viewer = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$viewer], static function () use ($db, $viewer, $school, $read): mixed {
        $scope = verified_record_scope($db, $viewer, ROLE_PRINCIPAL, $school);
        $result = $read($school);
        principal_log_directory_access($db, $viewer, $school, $scope);
        return $result;
    });
}

/**
 * Requests tab: ['waiting' => one page of waiting requests, 'total', 'page', 'pages',
 * 'decided' => decisions and removals of this month, newest first].
 */
function principal_family_requests(PDO $db, array $context, int $page): array
{
    return principal_family_read($db, $context, static function (int $school) use ($db, $page): array {
        $from = principal_request_from_sql();
        $total = (int) school_query($db, "SELECT COUNT(*) $from WHERE " . principal_waiting_sql(), [$school])->fetchColumn();
        $pages = max(1, (int) ceil($total / PRINCIPAL_REQUEST_PAGE));
        $page = max(1, min($pages, $page));
        $waiting = school_query($db, "SELECT r.requestID AS request_id, r.parentID AS parent_id, r.studentID AS student_id, r.relationship,
                r.requested_at, g.firstName AS parent_first, g.surName AS parent_last, s.firstName AS student_first, s.surName AS student_last,
                " . principal_class_sql() . " AS class_ref
            $from WHERE " . principal_waiting_sql() . " ORDER BY r.requested_at, r.requestID LIMIT " . PRINCIPAL_REQUEST_PAGE . ' OFFSET ' . (($page - 1) * PRINCIPAL_REQUEST_PAGE),
            [$school, $school])->fetchAll(PDO::FETCH_ASSOC);
        // This month in the school's time zone, compared in UTC.
        $start = (new DateTimeImmutable('first day of this month 00:00'))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $decided = school_query($db, "SELECT * FROM (
                SELECT r.requestID AS request_id, r.parentID AS parent_id, r.relationship, g.firstName AS parent_first, g.surName AS parent_last,
                    s.firstName AS student_first, s.surName AS student_last, " . principal_class_sql() . " AS class_ref,
                    v.decision AS kind, v.decided_at AS happened_at, d.firstName AS by_first, d.surName AS by_last
                $from JOIN parent_relationship_verification v ON v.request_id=r.requestID JOIN usertable d ON d.userID=v.reviewer_id
                WHERE v.decided_at>=?
                UNION ALL
                SELECT r.requestID, r.parentID, r.relationship, g.firstName, g.surName, s.firstName, s.surName, " . principal_class_sql() . ",
                    'removed', v.revoked_at, d.firstName, d.surName
                $from JOIN parent_relationship_verification v ON v.request_id=r.requestID JOIN usertable d ON d.userID=v.revoked_by
                WHERE v.revoked_at>=?
            ) x ORDER BY happened_at DESC, request_id DESC LIMIT 20", [$school, $school, $start, $school, $school, $start])->fetchAll(PDO::FETCH_ASSOC);
        return ['waiting' => $waiting, 'total' => $total, 'page' => $page, 'pages' => $pages, 'decided' => $decided];
    });
}

/**
 * Review request dialog: the waiting request beside the enrolment record, or null when the request is
 * not waiting at this school. Each comparison is 'matches', 'different' or null (nothing to compare).
 */
function principal_family_review(PDO $db, array $context, int $request): ?array
{
    return principal_family_read($db, $context, static function (int $school) use ($db, $request): ?array {
        $row = school_query($db, "SELECT r.requestID AS request_id, r.parentID AS parent_id, r.studentID AS student_id, r.relationship,
                g.firstName AS parent_first, g.surName AS parent_last, g.phone AS parent_phone,
                s.firstName AS student_first, s.surName AS student_last, e.parentName AS record_guardian, e.guardian_phone AS record_phone
            " . principal_request_from_sql() . " LEFT JOIN student e ON e.studentID=s.userID
            WHERE r.requestID=? AND " . principal_waiting_sql(), [$school, $request])->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        $references = school_query($db, 'SELECT student_reference FROM pending_student_references WHERE parent_id=?', [$row['parent_id']])->fetchAll(PDO::FETCH_COLUMN);
        $given = null;
        foreach ($references as $reference) {
            if (trim((string) $reference) === (string) $row['student_id']) {
                $given = trim((string) $reference);
            }
        }
        $given ??= isset($references[0]) ? trim((string) $references[0]) : null;
        $norm = static fn(?string $v): string => mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $v)), 'UTF-8');
        $digits = static fn(?string $v): string => substr(preg_replace('/\D/', '', (string) $v), -10);
        $parentName = trim($row['parent_first'] . ' ' . $row['parent_last']);
        $row['given_reference'] = $given;
        $row['reference_check'] = $given === null ? null : ($given === (string) $row['student_id'] ? 'matches' : 'different');
        $row['name_check'] = trim((string) $row['record_guardian']) === '' ? null : ($norm($row['record_guardian']) === $norm($parentName) ? 'matches' : 'different');
        $row['phone_check'] = $digits($row['record_phone']) === '' || $digits($row['parent_phone']) === '' ? null
            : ($digits($row['record_phone']) === $digits($row['parent_phone']) ? 'matches' : 'different');
        return $row;
    });
}

/** Families tab: one page of families (guardians with a link or a waiting request at the school). */
function principal_families(PDO $db, array $context, string $search, ?string $link, int $page): array
{
    return principal_family_read($db, $context, static function (int $school) use ($db, $search, $link, $page): array {
        $rows = school_query($db, "SELECT r.requestID AS request_id, r.parentID AS parent_id, g.firstName AS parent_first, g.surName AS parent_last, g.email,
                s.firstName AS student_first, s.surName AS student_last, " . principal_class_sql() . " AS class_ref,
                CASE WHEN " . principal_linked_sql() . " THEN 'approved' ELSE 'waiting' END AS state
            " . principal_request_from_sql() . " WHERE (" . principal_linked_sql() . ") OR (" . principal_waiting_sql() . ")
            ORDER BY g.surName, g.firstName, r.parentID, s.surName, s.firstName", [$school, $school])->fetchAll(PDO::FETCH_ASSOC);
        $families = [];
        foreach ($rows as $r) {
            $id = (int) $r['parent_id'];
            $families[$id] ??= ['parent_id' => $id, 'name' => principal_person_name($r['parent_first'], $r['parent_last']), 'email' => (string) $r['email'], 'children' => []];
            $families[$id]['children'][] = ['name' => principal_person_name($r['student_first'], $r['student_last']), 'class_ref' => $r['class_ref'], 'state' => $r['state']];
        }
        $needle = mb_strtolower($search, 'UTF-8');
        $families = array_values(array_filter(array_map(static function (array $f): array {
            $f['state'] = in_array('waiting', array_column($f['children'], 'state'), true) ? 'waiting' : 'approved';
            return $f;
        }, $families), static function (array $f) use ($needle, $link): bool {
            $names = mb_strtolower($f['name'] . ' ' . implode(' ', array_column($f['children'], 'name')), 'UTF-8');
            return ($needle === '' || str_contains($names, $needle)) && ($link === null || $f['state'] === $link);
        }));
        $total = count($families);
        $pages = max(1, (int) ceil($total / PRINCIPAL_FAMILY_PAGE));
        $page = max(1, min($pages, $page));
        return ['rows' => array_slice($families, ($page - 1) * PRINCIPAL_FAMILY_PAGE, PRINCIPAL_FAMILY_PAGE), 'total' => $total, 'page' => $page, 'pages' => $pages];
    });
}

/**
 * Family record: the guardian, their children at the school (linked or waiting) and the decisions
 * about them, or null when no child of this guardian is at the principal's school.
 */
function principal_family(PDO $db, array $context, int $parent): ?array
{
    return principal_family_read($db, $context, static function (int $school) use ($db, $parent): ?array {
        $children = school_query($db, "SELECT r.requestID AS request_id, r.relationship, r.requested_at, s.userID AS student_id,
                s.firstName AS student_first, s.surName AS student_last, " . principal_class_sql() . " AS class_ref,
                CASE WHEN " . principal_linked_sql() . " THEN 'approved' ELSE 'waiting' END AS state,
                (SELECT w.decided_at FROM parent_relationship_verification w WHERE w.request_id=r.requestID) AS decided_at
            " . principal_request_from_sql() . " WHERE r.parentID=? AND ((" . principal_linked_sql() . ") OR (" . principal_waiting_sql() . "))
            ORDER BY s.surName, s.firstName, s.userID", [$school, $school, $parent])->fetchAll(PDO::FETCH_ASSOC);
        $decisions = school_query($db, "SELECT * FROM (
                SELECT r.requestID AS request_id, s.firstName AS student_first, s.surName AS student_last, v.decision AS kind, v.decided_at AS happened_at,
                    d.firstName AS by_first, d.surName AS by_last
                " . principal_request_from_sql() . " JOIN parent_relationship_verification v ON v.request_id=r.requestID JOIN usertable d ON d.userID=v.reviewer_id
                WHERE r.parentID=?
                UNION ALL
                SELECT r.requestID, s.firstName, s.surName, 'removed', v.revoked_at, d.firstName, d.surName
                " . principal_request_from_sql() . " JOIN parent_relationship_verification v ON v.request_id=r.requestID JOIN usertable d ON d.userID=v.revoked_by
                WHERE r.parentID=?
            ) x ORDER BY happened_at DESC, request_id DESC", [$school, $parent, $school, $parent])->fetchAll(PDO::FETCH_ASSOC);
        if ($children === [] && $decisions === []) {
            return null;
        }
        $guardian = school_query($db, 'SELECT userID AS parent_id, firstName AS first_name, surName AS last_name, email, phone, email_verified,
                account_disabled, created_at FROM usertable WHERE userID=? AND categoryID=4', [$parent])->fetch(PDO::FETCH_ASSOC);
        if (!$guardian) {
            return null;
        }
        $guardian['relationship'] = $children[0]['relationship'] ?? null;
        return ['guardian' => $guardian, 'children' => $children, 'decisions' => $decisions, 'last_signed_in' => null];
    });
}

/** Who decided request $request and when, for "Request already decided"; null when nothing is recorded. */
function principal_family_decision(PDO $db, int $request): ?array
{
    $row = school_query($db, 'SELECT v.decision, v.decided_at, v.revoked_at, v.reviewer_id, v.revoked_by
        FROM parent_relationship_verification v WHERE v.request_id=?', [$request])->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * P-07 record, Family card: guardians linked to the student or waiting for a decision, for a student
 * already opened by principal_student() (placement checked there). Same rules as the Families tab.
 */
function principal_student_family(PDO $db, array $context, int $student): array
{
    return school_query($db, "SELECT r.requestID AS request_id, r.parentID AS parent_id, r.relationship, r.requested_at,
            g.firstName AS parent_first, g.surName AS parent_last,
            CASE WHEN " . principal_linked_sql() . " THEN 'approved' ELSE 'waiting' END AS state,
            (SELECT w.decided_at FROM parent_relationship_verification w WHERE w.request_id=r.requestID) AS decided_at
        " . principal_request_from_sql() . " WHERE r.studentID=? AND ((" . principal_linked_sql() . ") OR (" . principal_waiting_sql() . "))
        ORDER BY state, g.surName, g.firstName", [(int) $context['school'], $student])->fetchAll(PDO::FETCH_ASSOC);
}
