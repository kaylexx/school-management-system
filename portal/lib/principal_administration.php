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
 * Grading scale: Codex's academic_effective_scale() authorizes Administrators only, so the same
 * effective-scale rule (approved, in force today, the school's exception before the district scale)
 * is read here under the principal's verified scope. Read only. Codex is asked to provide the
 * principal entry; this read is then replaced by it.
 */

require_once __DIR__ . '/school_authority.php';
require_once __DIR__ . '/record_authority.php';
require_once __DIR__ . '/academic_setup.php';
require_once __DIR__ . '/principal_timetable.php';

/** The read-only facts of P-10: school, year and grading scale. Throws SchoolScopeDenied outside the school. */
function principal_administration_facts(PDO $db, array $context): array
{
    $viewer = (int) $context['viewer']['userID'];
    $school = (int) $context['school'];
    $today = timetable_today();
    return school_transaction($db, [$viewer], static function () use ($db, $viewer, $school, $today): array {
        verified_record_scope($db, $viewer, ROLE_PRINCIPAL, $school);
        $row = school_query($db, 'SELECT schoolName, phone FROM schooltable WHERE schoolID=?', [$school])->fetch(PDO::FETCH_ASSOC) ?: [];
        $year = timetable_year($db, $school, $today);
        $scale = null;
        if ($year !== null) {
            $scale = school_query($db, 'SELECT g.bands, g.school_id, g.effective_on FROM academic_grading_scale g
                WHERE g.year_id=? AND (g.school_id=? OR g.school_id IS NULL) AND g.approved_at IS NOT NULL AND g.effective_on<=?
                ORDER BY g.school_id IS NOT NULL DESC LIMIT 1', [(int) $year['year_id'], $school, $today])->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        $bands = $scale !== null ? json_decode((string) $scale['bands'], true, 4, JSON_THROW_ON_ERROR) : null;
        return [
            'school_name' => trim((string) ($row['schoolName'] ?? '')) ?: null,
            'phone' => trim((string) ($row['phone'] ?? '')) ?: null,
            'year' => $year['year_name'] ?? null,
            'scale' => is_array($bands) && $bands !== [] ? [
                'bands' => $bands,
                'set_by' => $scale['school_id'] === null ? 'District administration' : 'District administration, for this school',
            ] : null,
        ];
    });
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
