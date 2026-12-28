<?php
declare(strict_types=1);

/*
 * S-08 Documents (Figma section 159:5990, Notes 159:8723; SCREEN_SPECIFICATIONS "S-08 Documents (new)").
 * Frames: list 159:5991 / 159:6936, document details 159:7094 / 159:7426, academic report 159:7570 / 159:8351.
 * Documents released to this student (document_list_for_student) and the student's published reports
 * (report_list_for_student), newest first, in one list. Read and download only.
 *   documents.php                  the list: search by title (q), Type (type); Filters on phones
 *   documents.php?id=N             one document: Open (new tab) and Download
 *   documents.php?id=N&file=1      the file as a download; &open=1 shows a PDF in the browser
 *   documents.php?report=N         the report page (Print uses the browser)
 * Each request checks access again. Not yours and does not exist give the same answer.
 */

require_once __DIR__.'/../../lib/account_flow.php';
require_once __DIR__.'/../../lib/db.php';
require_once __DIR__.'/../../lib/principal_portal.php';
require_once __DIR__.'/../../lib/family_attendance.php';
require_once __DIR__.'/../../lib/family_overview.php';
require_once __DIR__.'/../../lib/documents.php';
require_once __DIR__.'/../../lib/document_views.php';
require_once __DIR__.'/../../lib/academic_reports.php';

$viewer = require_role(ROLE_STUDENT);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired', 'html');
}
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
header('Cache-Control: private, no-store');

// Student pages that Back may return to (D-049, D-051: Back goes to the previous screen of the same portal).
const S08_PAGES = [
    'index' => 'portal/v2/student/index.php', 'grades' => 'portal/v2/student/grades.php',
    'attendance' => 'portal/v2/student/attendance.php', 'assignments' => 'portal/v2/student/assignments.php',
    'schedule' => 'portal/v2/student/schedule.php', 'courses' => 'portal/v2/student/courses.php',
    'documents' => 'portal/v2/student/documents.php', 'profile' => 'portal/v2/student/profile.php',
];

$student = (int) $viewer['userID'];
$epoch = (int) $_SESSION['auth_epoch'];
$docId = isset($_GET['id']) ? auth_positive_id($_GET['id']) : null;
$reportId = isset($_GET['report']) ? auth_positive_id($_GET['report']) : null;
$wantFile = isset($_GET['file']);
$inline = isset($_GET['open']);
$search = is_string($_GET['q'] ?? null) && mb_check_encoding($_GET['q'], 'UTF-8') ? mb_substr(trim((string) preg_replace('/\s+/u', ' ', $_GET['q'])), 0, 80, 'UTF-8') : '';
$typeFilter = is_string($_GET['type'] ?? null) && preg_match('/^[a-z0-9_]{1,40}$/D', $_GET['type']) === 1 ? $_GET['type'] : null;
$failure = null;
$schoolName = $phone = $doc = $report = null;
$documents = $reports = $from = [];
$fileMissing = false;
$rules = document_rule_defaults();

try {
    if ((isset($_GET['id']) && $docId === null) || (isset($_GET['report']) && $reportId === null) || ($wantFile && $docId === null)) {
        throw new SchoolScopeDenied();
    }
    $db = db();
    [$schoolName, $phone, $rules, $documents, $reports, $from, $doc, $report] = school_transaction($db, [$student],
        static function () use ($db, $student, $epoch, $docId, $reportId, $wantFile): array {
            $scope = family_record_scope($db, $student, ROLE_STUDENT, $student, $epoch);
            $school = (int) $scope['school'];
            $name = school_query($db, 'SELECT schoolName FROM schooltable WHERE schoolID=?', [$school])->fetchColumn();
            $facts = document_student_facts($db, $student);
            $rules = $facts === null ? document_rule_defaults() : document_rules($db, (int) $facts['org']);
            $documents = document_list_for_student($db, $student);
            $reports = report_list_for_student($db, $student);
            // The sender the student sees: the teacher by name, the District office, otherwise the School office (as F-06).
            // For a report, the person who published it.
            $from = [];
            $ids = array_map(static fn(array $d): int => (int) $d['document_id'], $documents);
            if ($ids !== []) {
                $marks = implode(',', array_fill(0, count($ids), '?'));
                foreach (school_query($db, "SELECT d.document_id, d.prepared_role, u.firstName, u.surName FROM document d
                    JOIN usertable u ON u.userID=d.prepared_by WHERE d.document_id IN ($marks)", $ids)->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $from['d' . $r['document_id']] = match ((int) $r['prepared_role']) {
                        ROLE_TEACHER => report_person_name($r['firstName'], $r['surName']),
                        ROLE_ADMIN => 'District office',
                        default => 'School office',
                    };
                }
            }
            $ids = array_map(static fn(array $r): int => (int) $r['report_id'], $reports);
            if ($ids !== []) {
                $marks = implode(',', array_fill(0, count($ids), '?'));
                foreach (school_query($db, "SELECT r.report_id, u.firstName, u.surName FROM student_report r
                    JOIN usertable u ON u.userID=r.published_by WHERE r.report_id IN ($marks)", $ids)->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $from['r' . $r['report_id']] = report_person_name($r['firstName'], $r['surName']);
                }
            }
            $doc = $docId === null ? null : document_family_open($db, $student, ROLE_STUDENT, $docId, $wantFile ? 'file' : 'detail');
            $report = null;
            if ($reportId !== null) {
                $report = report_family_open($db, $student, ROLE_STUDENT, $reportId);
                $teacher = school_query($db, 'SELECT u.firstName, u.surName FROM class_teacher_designation d JOIN usertable u ON u.userID=d.teacher_id
                    WHERE d.class_id=? AND d.ended_at IS NULL LIMIT 1', [$report['class_id']])->fetch(PDO::FETCH_ASSOC);
                $report['class_teacher'] = $teacher ? report_person_name($teacher['firstName'], $teacher['surName']) : null;
            }
            return [$name ?: null, family_school_phone($db, $school), $rules, $documents, $reports, $from, $doc, $report];
        });
    if ($doc !== null && $wantFile) {
        if (is_file(document_storage_path((string) $doc['storage_key']))) {
            document_send_file($doc, $inline);
        }
        // The stored file is missing: the details page says so (S-08 state "The file did not open").
        http_response_code(503);
        $fileMissing = true;
        error_log('[student documents] Stored file missing for a released document.');
    }
} catch (SchoolScopeDenied) {
    http_response_code(404);
    $failure = 'not_found';
} catch (Throwable $e) {
    error_log('[student documents] Documents unavailable (' . get_class($e) . ').');
    http_response_code(503);
    $failure = 'error';
}

define('BS2_TEMPLATE', true);
require dirname(__DIR__, 3).'/templates/shell/app.php';
require_once dirname(__DIR__, 3).'/templates/ui/portal.php';
$base = bs2_url('portal/v2/student/');
$self = $base.'documents.php';
$zone = timetable_zone();
$day = static fn(string $utc, string $format = 'j M Y'): string => (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone($zone)->format($format);
$types = array_map(static fn(array $t): string => (string) $t['label'], (array) ($rules['types'] ?? []));
$extension = static fn(array $d): string => strtoupper((string) pathinfo((string) $d['file_name'], PATHINFO_EXTENSION));
$fileLabel = static fn(array $d): string => ($extension($d) !== '' ? $extension($d) : 'File') . ' · ' . document_size_label((int) $d['file_bytes']);
$name = trim($viewer['firstName'].' '.$viewer['surName']);
$shell = static function (string $title, array $header) use ($name, $schoolName, $base, $student): void {
    shell_start([
        'title' => $title, 'portal' => 'student', 'home' => $base.'index.php',
        'css' => ['css/bs2-portal.css', 'css/bs2-student-documents.css'],
        'header' => $header,
        'person' => ['name' => $name, 'role_label' => 'Student', 'school_label' => $schoolName, 'account_href' => $base.'profile.php'],
        'nav' => family_portal_nav('student', $student, 'documents'),
        'sign_out' => ['action' => bs2_url('portal/v2/sign-out.php'), 'csrf_field' => 'csrf', 'csrf_token' => account_csrf_token('sign-out')],
    ]);
};
$crumbs = static fn(string $current): array => [['label' => 'Overview', 'href' => $base.'index.php'], ['label' => 'Documents', 'href' => $self], ['label' => $current]];
// On a phone the breadcrumbs give way to Back, to the previous Student screen (D-049, D-051).
$back = static fn(string $key): string => '<a class="ui-studentrec__back s08-back" href="' . bs2_e(bs2_back_href(S08_PAGES, 'bs2_student_back', 'documents', $self, $key))
    . '">' . bs2_icon_svg('chevron-left', null, 16) . 'Back</a>';
$script = '<script src="' . bs2_e(bs2_asset('js/bs2-portal.js')) . '" defer></script><script src="' . bs2_e(bs2_asset('js/bs2-student-documents.js')) . '" defer></script>';

/* ---------------------------------------------------------------- failures */
if ($failure !== null) {
    if ($failure === 'not_found' && ($docId !== null || $reportId !== null || isset($_GET['id']) || isset($_GET['report']))) {
        $shell('Document not available', ['hidden' => true]);
        shell_state(['kind' => 'not_found', 'title' => 'This document is no longer available',
            'text' => 'The school may have taken it back. Ask the school office if you need it.', 'action' => ['href' => $base.'index.php', 'label' => 'Go to overview']]);
    } else {
        $shell('Documents', ['description' => 'Released to you by the school']);
        shell_state(['kind' => 'error', 'title' => 'Documents not available', 'text' => 'Try again in a few minutes.', 'action' => ['href' => $self, 'label' => 'Try again']]);
    }
    shell_end();
    exit;
}

/* ---------------------------------------------------------------- one document (159:7094, 159:7426) */
if ($doc !== null) {
    $here = $self.'?id='.(int) $doc['document_id'];
    $ext = $extension($doc);
    $shell((string) $doc['title'], ['hidden' => true, 'breadcrumbs' => $crumbs((string) $doc['title'])]);
    echo $back('id');
    if ($fileMissing) {
        echo '<div class="s08-alert">';
        ui_alert(['kind' => 'error', 'title' => 'The file did not open', 'text' => 'Nothing is wrong with your account. Try again, or ask the school office.']);
        echo '</div>';
    }
    ui_card_start(['class' => 'ui-record s08-summary']);
?>
<div class="ui-record__top">
  <span class="ui-identity__text">
    <h1 class="ui-record__title"><?= bs2_e($doc['title']) ?></h1>
    <span class="ui-record__sub"><?= bs2_e($types[$doc['doc_type']] ?? 'Document') ?></span>
  </span>
  <span class="ui-record__actions">
    <a class="ui-btn ui-btn--secondary" href="<?= bs2_e($here.'&file=1') ?>">Download<span class="bs2-visually-hidden"> <?= bs2_e($doc['title']) ?></span></a>
<?php if ($doc['file_mime'] === 'application/pdf'): ?>
    <a class="ui-btn ui-btn--primary" href="<?= bs2_e($here.'&file=1&open=1') ?>" target="_blank" rel="noopener">Open<span class="bs2-visually-hidden"> <?= bs2_e($doc['title']) ?>, in a new tab</span></a>
<?php endif; ?>
  </span>
</div>
<?php
    ui_facts(['From' => $from['d'.$doc['document_id']] ?? 'School office', 'Added' => $day((string) $doc['released_at'], 'j F Y'), 'File' => $fileLabel($doc)], 'ui-facts--row');
    ui_card_end();
    $summary = trim((string) ($doc['summary'] ?? ''));
    echo '<div class="ui-grid s08-cols">';
    ui_card_start(['title' => 'About this document', 'id' => 'about']);
    // A missing value reads "Not recorded" (Key value rule).
    echo '<p class="s08-text">' . bs2_e($summary !== '' ? $summary : 'Not recorded') . '</p>';
    ui_card_end();
    ui_card_start(['title' => 'Cannot open it?', 'id' => 'help']);
    echo '<p class="s08-text">' . bs2_e('You need a program that opens ' . ($ext !== '' ? $ext : 'these') . ' files. The school office can give you a printed copy.') . '</p>';
    ui_facts(['School office' => $phone]);
    ui_card_end();
    echo '</div>';
    shell_end();
    exit;
}

/* ---------------------------------------------------------------- academic report (159:7570, 159:8351) */
if ($report !== null) {
    $lines = array_values($report['lines']);
    $year = str_replace('-', '–', (string) $report['year_name']);
    $result = static fn(array $l): string => report_result_label($l['result'] === null ? null : (float) $l['result']);
    $teacher = static fn(array $l): string => trim((string) ($l['teacher_name'] ?? ''));
    // Without an approved scale there are no letters, and only percentages are shown (the note under the table).
    $hasLetters = array_filter($lines, static fn(array $l): bool => trim((string) ($l['letter'] ?? '')) !== '') !== [];
    $comments = array_values(array_filter($lines, static fn(array $l): bool => trim((string) ($l['comment'] ?? '')) !== ''));
    $shell((string) $report['title'], ['hidden' => true, 'breadcrumbs' => $crumbs((string) $report['title'])]);
    echo $back('report');
    ui_card_start(['class' => 'ui-record s08-summary']);
?>
<div class="ui-record__top">
  <span class="ui-identity__text">
    <h1 class="ui-record__title"><?= bs2_e($report['title']) ?></h1>
    <span class="ui-record__sub"><?= bs2_e($name . ' · Class ' . $report['class_name']) ?></span>
  </span>
  <span class="ui-record__actions">
    <button type="button" class="ui-btn ui-btn--secondary" data-s08-print data-bs2-js hidden>Print</button>
  </span>
</div>
<?php
    // The frame shows a Student ID; the institution has not supplied student numbers, so it reads Not available (as P-06, P-07).
    ui_facts(['Student ID' => null, 'Class teacher' => $report['class_teacher'], 'School year' => $year], 'ui-facts--row');
    ui_card_end();
    echo '<div class="ui-grid s08-cols"><div class="s08-stack">';
    ui_card_start(['title' => 'Results by subject', 'id' => 'results', 'sub' => $report['term_name'] . ', school year ' . $year]);
    if ($lines === []) {
        echo '<p class="s08-text">Not recorded</p>';
    } else {
?>
<div class="ui-worktable s08-results<?= $hasLetters ? '' : ' s08-results--plain' ?>" role="table" aria-label="Results by subject">
  <div role="rowgroup"><div class="ui-worktable__row ui-worktable__head" role="row"><span role="columnheader">Subject</span><span role="columnheader" class="ui-end">Result</span><?php if ($hasLetters): ?><span role="columnheader" class="s08-results__letter">Letter</span><?php endif; ?></div></div>
  <div role="rowgroup">
<?php foreach ($lines as $l): ?>
    <div class="ui-worktable__row" role="row">
      <span role="rowheader" class="ui-worktable__name"><strong><?= bs2_e($l['subject_name']) ?></strong><small><?= bs2_e($teacher($l) !== '' ? $teacher($l) : 'Not recorded') ?></small></span>
      <span role="cell" class="ui-end s08-results__result"><?= bs2_e($result($l)) ?></span>
<?php if ($hasLetters): ?>
      <span role="cell" class="s08-results__letter"><?= bs2_e((string) ($l['letter'] ?? '')) ?></span>
<?php endif; ?>
    </div>
<?php endforeach; ?>
  </div>
</div>
<ul class="s08-lines">
<?php foreach ($lines as $l): ?>
  <li><strong><?= bs2_e($l['subject_name']) ?></strong><span><?= bs2_e(implode(' · ', array_filter([$teacher($l), $result($l), trim((string) ($l['letter'] ?? ''))], static fn(string $p): bool => $p !== ''))) ?></span></li>
<?php endforeach; ?>
</ul>
<p class="s08-note">Letters come from the approved scale of the school year. Without an approved scale, only percentages are shown.</p>
<?php
    }
    ui_card_end();
    if ($comments !== []) {
        ui_card_start(['title' => 'Comments from teachers', 'id' => 'comments']);
        echo '<ul class="s08-lines s08-lines--comments">';
        foreach ($comments as $l) {
            echo '<li><strong>' . bs2_e($l['subject_name'] . ($teacher($l) !== '' ? ' · ' . $teacher($l) : '')) . '</strong><span>' . bs2_e(trim((string) $l['comment'])) . '</span></li>';
        }
        echo '</ul>';
        ui_card_end();
    }
    echo '</div><div class="s08-stack">';
    $a = $report['attendance'];
    ui_card_start(['title' => 'Attendance this term', 'id' => 'attendance']);
    ui_facts($a === null ? ['Lessons' => null]
        : ['Lessons' => (string) $a['lessons'], 'Present' => (string) $a['present'], 'Late' => (string) $a['late'], 'Absent' => (string) $a['absent']]);
    ui_card_end();
    ui_card_start(['title' => 'About this report', 'id' => 'about-report']);
    ui_facts(['Published by' => $from['r'.$report['report_id']] ?? 'School office', 'Published on' => $day((string) $report['published_at'], 'j F Y'),
        'Version' => (string) $report['version_no']]);
    ui_card_end();
    echo '</div></div>', $script;
    shell_end();
    exit;
}

/* ---------------------------------------------------------------- the list (159:5991, 159:6936) */
$rows = [];
foreach ($documents as $d) {
    $rows[] = ['key' => 'd'.$d['document_id'], 'title' => (string) $d['title'], 'meta' => $fileLabel($d), 'type' => (string) $d['doc_type'],
        'type_label' => $types[$d['doc_type']] ?? 'Document', 'from' => $from['d'.$d['document_id']] ?? 'School office',
        'at' => (string) $d['released_at'], 'href' => $self.'?id='.(int) $d['document_id']];
}
foreach ($reports as $r) {
    $rows[] = ['key' => 'r'.$r['report_id'], 'title' => (string) $r['title'], 'meta' => 'Report page', 'type' => 'report',
        'type_label' => 'Academic report', 'from' => $from['r'.$r['report_id']] ?? 'School office',
        'at' => (string) $r['published_at'], 'href' => $self.'?report='.(int) $r['report_id']];
}
usort($rows, static fn(array $a, array $b): int => [$b['at'], $b['key']] <=> [$a['at'], $a['key']]);
$typeOptions = ['report' => 'Academic report'] + $types;
if ($typeFilter !== null && !isset($typeOptions[$typeFilter])) {
    $typeFilter = null;
}
$needle = mb_strtolower($search, 'UTF-8');
$shown = array_values(array_filter($rows, static fn(array $r): bool =>
    ($needle === '' || str_contains(mb_strtolower($r['title'], 'UTF-8'), $needle)) && ($typeFilter === null || $r['type'] === $typeFilter)));
$total = count($rows);
$label = static fn(int $n): string => $n . ($n === 1 ? ' document' : ' documents');

$shell('Documents', ['description' => 'Released to you by the school']);
if ($rows === []) {
    ui_state(['kind' => 'empty', 'title' => 'No documents yet', 'text' => 'Documents appear here when the school releases them to you.']);
    shell_end();
    exit;
}
?>
<form class="ui-worktools" id="work-tools" data-bs2-autosubmit method="get" action="<?= bs2_e($self) ?>" role="search">
  <div class="ui-field ui-worktools__search">
    <label class="ui-field__label" for="q">Search documents</label>
    <div class="ui-search"><?= bs2_icon_svg('search', null, 18) ?><input class="ui-field__control" id="q" name="q" type="search" placeholder="Title" maxlength="80" autocomplete="off" value="<?= bs2_e($search) ?>"></div>
  </div>
  <button type="button" class="ui-btn ui-btn--secondary ui-worktools__open" data-work-filters-open data-bs2-js hidden aria-haspopup="dialog" aria-controls="work-filters"><?= bs2_icon_svg('filter', null, 18) ?>Filters<?php if ($typeFilter !== null): ?><span class="bs2-visually-hidden"> (on)</span><?php endif; ?></button>
  <dialog class="ui-worktools__filters" id="work-filters" aria-labelledby="work-filters-title">
    <div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="work-filters-title">Filters</h2><button type="button" class="bs2-icon-btn bs2-icon-btn--plain" data-work-close aria-label="Close"><?= bs2_icon_svg('close') ?></button></div>
    <div class="ui-worktools__fields">
      <div class="ui-worktools__select"><?php ui_select(['id' => 'type', 'label' => 'Type', 'placeholder' => 'All types', 'options' => $typeOptions, 'selected' => $typeFilter]); ?></div>
    </div>
    <div class="ui-sidepanel__actions"><a class="ui-btn ui-btn--secondary" href="<?= bs2_e($self . ($search !== '' ? '?q=' . rawurlencode($search) : '')) ?>">Clear filters</a><button type="submit" class="ui-btn ui-btn--primary">Show documents</button></div>
  </dialog>
  <button type="submit" class="ui-btn ui-btn--secondary ui-worktools__submit"><?= bs2_icon_svg('search', null, 18) ?>Search</button>
  <p class="ui-worktools__count" role="status" data-work-count data-total="<?= count($shown) ?>" data-all="<?= $total ?>"><?= bs2_e(($shown === $rows ? $label($total) : count($shown) . ' of ' . $label($total)) . ', newest first') ?></p>
</form>
<div class="ui-worklist__loading" data-work-loading hidden>
<?php ui_state(['kind' => 'loading', 'title' => 'Loading documents', 'text' => 'Fetching the documents released to you.']); ?>
</div>
<div data-work-nomatch<?= $shown === [] ? '' : ' hidden' ?>>
<?php ui_state(['kind' => 'no_results', 'title' => 'No document matches', 'text' => 'Check the spelling or clear the filter.', 'action' => ['href' => $self, 'label' => 'Clear filters']]); ?>
</div>
<div class="ui-worklist s08-docs" data-work-list<?= $shown === [] ? ' hidden' : '' ?>>
  <div class="ui-worktable" role="table" aria-label="Documents released to you, newest first">
    <div role="rowgroup">
      <div class="ui-worktable__row ui-worktable__head" role="row"><span role="columnheader">Document</span><span role="columnheader">Type</span><span role="columnheader">From</span><span role="columnheader">Added</span><span role="columnheader" class="ui-end">Actions</span></div>
    </div>
    <div role="rowgroup">
<?php foreach ($shown as $r): ?>
      <div class="ui-worktable__row" role="row" data-work-row data-title="<?= bs2_e(mb_strtolower($r['title'], 'UTF-8')) ?>">
        <span role="rowheader" class="ui-worktable__name"><a href="<?= bs2_e($r['href']) ?>"><?= bs2_e($r['title']) ?></a><small><?= bs2_e($r['meta']) ?></small></span>
        <span role="cell"><?= bs2_e($r['type_label']) ?></span>
        <span role="cell"><?= bs2_e($r['from']) ?></span>
        <span role="cell"><?= bs2_e($day($r['at'])) ?></span>
        <span role="cell" class="ui-end"><a class="ui-btn ui-btn--quiet ui-worktable__action" href="<?= bs2_e($r['href']) ?>">Open<span class="bs2-visually-hidden"> <?= bs2_e($r['title']) ?></span></a></span>
      </div>
<?php endforeach; ?>
    </div>
  </div>
  <ul class="ui-workcards" aria-label="Documents released to you, newest first">
<?php foreach ($shown as $r): ?>
    <li data-work-row data-title="<?= bs2_e(mb_strtolower($r['title'], 'UTF-8')) ?>"><a class="ui-workcards__link" href="<?= bs2_e($r['href']) ?>">
      <span class="ui-workcards__text"><strong><?= bs2_e($r['title']) ?></strong><span><?= bs2_e($r['type_label'] . ' · ' . $day($r['at'])) ?></span></span>
      <?= bs2_icon_svg('chevron-right', null, 18) ?>
    </a></li>
<?php endforeach; ?>
  </ul>
</div>
<?= $script ?>
<?php
shell_end();
