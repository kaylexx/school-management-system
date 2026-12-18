<?php
declare(strict_types=1);

/*
 * V2-07 P-10 Administration: what a principal may see and set for their own school.
 *
 * Sources, none duplicated here:
 * - rooms: Codex's academic_rooms() to read, principal_update_school_room() to change places and
 *   shared-use eligibility (migrations 035, 036); the service refuses a smaller room or removed
 *   eligibility while the timetable still uses the room;
 * - school year: timetable_year() (Codex's academic_year, current year containing today);
 * - school name and phone: schooltable, read only.
 * - grading scale: Codex's principal_effective_grading_scale() (7dab71b), read only;
 * - staff: Codex's principal_verified_staff() (migration 037), read in the page.
 */

require_once __DIR__ . '/school_authority.php';
require_once __DIR__ . '/record_authority.php';
require_once __DIR__ . '/academic_setup.php';
require_once __DIR__ . '/principal_timetable.php';
require_once __DIR__ . '/staff_school.php';

/** The read-only facts of P-10: school, year and grading scale. Throws SchoolScopeDenied outside the school. */
function principal_administration_facts(PDO $db, array $context, int $epoch): array
{
    $viewer = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    $today = timetable_today();
    $facts = school_transaction($db, [$viewer], static function () use ($db, $viewer, $school, $today): array {
        verified_record_scope($db, $viewer, ROLE_PRINCIPAL, $school);
        $row = school_query($db, 'SELECT schoolName, phone FROM schooltable WHERE schoolID=?', [$school])->fetch(PDO::FETCH_ASSOC) ?: [];
        $year = timetable_year($db, $school, $today);
        return [
            'school_name' => trim((string) ($row['schoolName'] ?? '')) ?: null,
            'phone' => trim((string) ($row['phone'] ?? '')) ?: null,
            'year' => $year['year_name'] ?? null,
        ];
    });
    $scale = principal_effective_grading_scale($db, $viewer, $epoch, $today);
    $bands = $scale !== null ? json_decode((string) $scale['bands'], true, 4, JSON_THROW_ON_ERROR) : null;
    // academic_scale_for_scope() returns scale_id, bands and effective_on; who set it is the district office.
    return $facts + ['scale' => is_array($bands) && $bands !== [] ? ['bands' => $bands, 'set_by' => 'District administration'] : null];
}

/** "A from 90%, B from 80%, …" for a scale's bands (label => lowest percentage), highest first. */
function principal_scale_text(array $bands): string
{
    arsort($bands, SORT_NUMERIC);
    $parts = [];
    foreach ($bands as $label => $from) {
        $parts[] = $label . ' from ' . (int) $from . '%';
    }
    return implode(', ', $parts);
}

/** Rooms of the school in use (archived rooms left out), from Codex's read. */
function principal_rooms(PDO $db, array $context): array
{
    return array_values(array_filter(academic_rooms($db, (int) $context['school'], (int) $context['viewer']['userID'], ROLE_PRINCIPAL),
        static fn(array $r): bool => $r['archived_at'] === null));
}

/**
 * P-10 Bell periods (043): the schedule in force today with its periods and breaks, and planned changes
 * of the school or the district. Read inside the principal's school scope.
 */
function principal_bell_view(PDO $db, array $context): array
{
    $actor = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    return school_transaction($db, [$actor], static function () use ($db, $actor, $school): array {
        verified_record_scope($db, $actor, ROLE_PRINCIPAL, $school);
        $today = timetable_today();
        $current = bell_schedule_on($db, $school, $today);
        return [
            'today' => $today,
            'year' => timetable_year($db, $school, $today),
            'current' => $current,
            'periods' => $current === null ? [] : bell_periods($db, (int) $current['schedule_id']),
            'authorizations' => bell_school_authorizations($db, $school),
            'mode' => bell_authorization_mode(),
            'planned' => array_map(static fn(array $b): array => $b + ['periods' => bell_periods($db, (int) $b['schedule_id'])], bell_planned($db, $school, $today)),
        ];
    });
}
