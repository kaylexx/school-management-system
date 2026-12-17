<?php
declare(strict_types=1);

/*
 * Synthetic academic calendar for tests and previews in baltimoreschool_dev only (Codex's V2-06
 * tables, migration 029). Uses the organization's current year when it already covers the day;
 * otherwise creates a clearly tagged current year with one current term and removes it afterwards.
 * It never edits a year it did not create. Callers hold the shared fixture lock.
 */

/** Organization of a school through its current confirmed scope, or 0. */
function bs2_fixture_school_org(PDO $db, int $school): int
{
    return (int) school_query($db, 'SELECT organization_id FROM organization_school_scope WHERE current_school_id=? LIMIT 1', [$school])->fetchColumn();
}

/**
 * ['year_id', 'term_id', 'org', 'created'] for a current year covering $day, or null when another
 * current year exists that does not cover it (then the caller must skip, not edit that year).
 */
function bs2_fixture_current_year(PDO $db, int $school, string $tag, string $day): ?array
{
    $org = bs2_fixture_school_org($db, $school);
    if ($org === 0) {
        return null;
    }
    $current = school_query($db, "SELECT year_id, begins, ends FROM academic_year WHERE organization_id=? AND status='current'", [$org])->fetch(PDO::FETCH_ASSOC);
    if ($current) {
        if ($day < $current['begins'] || $day > $current['ends']) {
            return null;
        }
        $term = (int) school_query($db, 'SELECT term_id FROM academic_term WHERE year_id=? AND ? BETWEEN begins AND ends ORDER BY begins LIMIT 1',
            [$current['year_id'], $day])->fetchColumn();
        return ['year_id' => (int) $current['year_id'], 'term_id' => $term ?: null, 'org' => $org, 'created' => false];
    }
    $d = new DateTimeImmutable($day);
    school_query($db, "INSERT INTO academic_year(organization_id,year_name,begins,ends,status) VALUES (?,?,?,?,'current')",
        [$org, substr('QA ' . $tag, 0, 60), $d->modify('-90 days')->format('Y-m-d'), $d->modify('+240 days')->format('Y-m-d')]);
    $year = (int) $db->lastInsertId();
    school_query($db, 'INSERT INTO academic_term(year_id,term_name,begins,ends) VALUES (?,?,?,?)',
        [$year, 'QA term', $d->modify('-30 days')->format('Y-m-d'), $d->modify('+60 days')->format('Y-m-d')]);
    return ['year_id' => $year, 'term_id' => (int) $db->lastInsertId(), 'org' => $org, 'created' => true];
}

/** A one-day entry: district closure (school null, 'closed') or a school exception with an approval. */
function bs2_fixture_calendar_day(PDO $db, array $year, ?int $school, string $day, string $kind, string $tag): int
{
    school_query($db, 'INSERT INTO academic_calendar_day(year_id,school_id,event_name,begins,ends,kind,approval_ref,reason) VALUES (?,?,?,?,?,?,?,?)',
        [$year['year_id'], $school, 'QA ' . $kind, $day, $day, $kind, $school === null ? null : 'qa-approval:' . $tag, $school === null ? null : 'Synthetic test entry']);
    return (int) $db->lastInsertId();
}

/** Removes what bs2_fixture_current_year() created (calendar days, terms, year); nothing otherwise. */
function bs2_fixture_drop_year(PDO $db, ?array $year, array $days = []): void
{
    foreach ($days as $id) {
        school_query($db, 'DELETE FROM academic_calendar_day WHERE day_id=?', [$id]);
    }
    if ($year === null || !$year['created']) {
        return;
    }
    school_query($db, 'DELETE FROM academic_calendar_day WHERE year_id=?', [$year['year_id']]);
    school_query($db, 'DELETE FROM academic_term WHERE year_id=?', [$year['year_id']]);
    school_query($db, 'DELETE FROM academic_year WHERE year_id=?', [$year['year_id']]);
}
