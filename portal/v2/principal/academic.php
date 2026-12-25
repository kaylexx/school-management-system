<?php
declare(strict_types=1);

/*
 * P-06 Publish reports (frames 159:48769 at 1440, 159:49162 at 390; V2-14). The classes of the school for one
 * term, each a checkbox with its state (Ready, N missing, Grades changed, Published, Nothing sent yet).
 * Review chosen classes opens the first student of the first chosen class (report.php); Publish N classes
 * (?ask=publish) asks first with the number of reports and parents, names missing subjects (they must be
 * confirmed and appear as "No result") and publishes all chosen reports in one transaction or none.
 * Before you publish: chosen classes, reports and students without a result. Earlier publications: the
 * publications of the term, newest first.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/academic_reports.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$db = $context['db'];
$school = (int) $context['school'];
$error = null;
$conflict = null;

try {
    $terms = report_terms($db, $school);
    $term = report_pick_term($terms, $_GET['term'] ?? $_POST['term'] ?? null);
    $classes = $term !== null ? report_school_classes($db, $context, $term) : [];
} catch (SchoolScopeDenied) {
    http_response_code(403);
    principal_page_start($context, 'Academic reports', 'academic');
    shell_state(['kind' => 'denied', 'title' => 'You cannot open these reports', 'text' => 'You can only see the schools you are responsible for.',
        'action' => ['href' => principal_url('dashboard'), 'label' => 'Go to dashboard']]);
    principal_page_end();
    exit;
} catch (Throwable $e) {
    error_log('[principal] Academic reports unavailable (' . get_class($e) . ').');
    http_response_code(503);
    principal_page_start($context, 'Academic reports', 'academic');
    shell_state(['kind' => 'error', 'title' => 'Reports not available', 'text' => 'We could not count the parts that teachers have sent. Try again in a few minutes.',
        'action' => ['href' => principal_url('academic'), 'label' => 'Try again']]);
    principal_page_end();
    exit;
}
$byId = array_column($classes, null, 'class_id');
$here = static fn(array $q = []): string => principal_url('academic', ['term' => $term['term_id'] ?? null] + $q);
$chosenRaw = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['class'] ?? []) : ($_GET['class'] ?? null);
$chosen = $chosenRaw === null
    ? array_map(static fn(array $c): int => (int) $c['class_id'], array_values(array_filter($classes, static fn(array $c): bool => $c['state'] === 'ready')))
    : array_values(array_filter(array_map(static fn($v): ?int => auth_positive_id($v), (array) $chosenRaw), static fn(?int $v): bool => $v !== null && isset($byId[$v])));
$ask = ($_GET['ask'] ?? null) === 'publish' ? 'publish' : null;

if ($term !== null && ($_GET['ask'] ?? null) === 'review' && $chosen !== []) {
    foreach ($chosen as $cid) {
        if ($byId[$cid]['students'] > 0) {
            $first = array_key_first(report_roster($db, $school, $cid, $term));
            header('Location: ' . principal_url('report', ['term' => $term['term_id'], 'class' => $cid, 'student' => $first, 'classes' => implode(',', $chosen)]), true, 303);
            exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $term !== null) {
    if (($_POST['action'] ?? null) !== 'report-publish' || !principal_csrf_valid('report-publish', $_POST['csrf'] ?? null)) {
        http_response_code(400);
        $error = 'This form has expired. Choose the classes again.';
    } else {
        try {
            $r = report_publish($db, $context, $term, $chosen, (int) ($_POST['expected'] ?? -1), ($_POST['missing_ok'] ?? null) === '1');
            $names = $r['classes'];
            $list = count($names) === 1 ? 'Class ' . $names[0] : 'Class ' . implode(', Class ', array_slice($names, 0, -1)) . ' and Class ' . end($names);
            principal_redirect($here(['done' => 1]), $r['reports'] . ($r['reports'] === 1 ? ' report published' : ' reports published') . "\n" . $list . '. Students and approved parents can read them now.');
        } catch (ReportInputInvalid $e) {
            http_response_code(422);
            $error = $e->getMessage();
        } catch (SchoolStateConflict $e) {
            http_response_code(409);
            $conflict = $e->getMessage();
        } catch (SchoolScopeDenied) {
            http_response_code(403);
            $error = 'You can only publish reports of your own school.';
        } catch (Throwable $e) {
            error_log('[principal] Reports not published (' . get_class($e) . ').');
            http_response_code(503);
            $error = 'One report could not be checked. Nothing is visible to families. Try again.';
        }
        $classes = report_school_classes($db, $context, $term);
        $byId = array_column($classes, null, 'class_id');
        $ask = $conflict === 'missing' ? 'publish' : null;
    }
}

$notice = principal_flash();
$noticeParts = $notice !== null ? explode("\n", $notice, 2) : null;
$preview = null;
if ($term !== null && $chosen !== []) {
    try {
        $preview = report_publish_preview($db, $context, $term, $chosen);
    } catch (Throwable $e) {
        error_log('[principal] Publish preview unavailable (' . get_class($e) . ').');
    }
}
$publishable = $preview !== null ? count($preview['classes']) : 0;
$alerts = array_values(array_filter([
    $noticeParts !== null ? ['kind' => 'success', 'title' => $noticeParts[0], 'text' => $noticeParts[1] ?? ''] : null,
    $conflict !== null && $conflict !== 'missing' ? ['kind' => 'warning', 'title' => match ($conflict) {
        'changed' => 'A report changed while you were reading',
        'count', 'not_ready' => 'A report changed while you were reading',
        'published' => 'Already published',
        default => 'No report was published',
    }, 'text' => match ($conflict) {
        'changed' => 'A grade changed after a teacher sent the part. Return the subject so the teacher can send it again. Nothing was published.',
        'published' => 'These reports were published already. Nothing was published twice.',
        default => 'A teacher sent or changed a part. Review the classes again. Nothing was published.',
    }] : null,
    $error !== null ? ['kind' => 'error', 'title' => 'No report was published', 'text' => $error] : null,
]));

principal_page_start($context, 'Academic reports', 'academic', [
    'description' => $term !== null ? report_title($term) . ' · ' . $context['school_name'] : $context['school_name'],
    'css' => ['css/bs2-principal-academic.css'],
    'tools' => $term !== null && $classes !== [] ? static function () use ($publishable): void {
        echo '<button type="submit" class="ui-btn ui-btn--primary" form="classes-form" name="ask" value="publish" data-publish-button><span class="ui-btn__label">Publish '
            . $publishable . ($publishable === 1 ? ' class' : ' classes') . '</span></button>';
    } : null,
    'alerts' => $alerts,
]);

if ($term === null) {
    ui_state(['kind' => 'empty', 'title' => 'No report in progress', 'text' => 'Reports appear here when the term is set up.']);
    principal_page_end();
    exit;
}
echo '<div class="ui-grid ui-grid--main-aside-wide p06"><div class="ui-stack">';
ui_card_start(['title' => 'Classes', 'id' => 'classes', 'sub' => 'Choose one or more classes']);
if ($classes === []) {
    ui_state(['kind' => 'empty', 'title' => 'No report in progress', 'text' => 'Reports appear here when classes are set up for this school year.']);
} else {
    echo '<form method="get" action="' . bs2_e(principal_url('academic')) . '" id="classes-form" class="ui-stack" data-publish-form>';
    echo '<input type="hidden" name="term" value="' . (int) $term['term_id'] . '"><input type="hidden" name="class[]" value="">';
    echo '<fieldset class="ui-check-group ui-report-classes"><legend class="bs2-visually-hidden">Classes of ' . bs2_e(report_title($term)) . '</legend>';
    foreach ($classes as $c) {
        $status = report_class_status($c);
        $desc = $c['students'] . ($c['students'] === 1 ? ' student' : ' students') . ' · ' . match ($c['state']) {
            'ready' => ((int) $c['subjects'] === 1 ? 'the 1 subject is in' : 'all ' . $c['subjects'] . ' subjects are in') . ($c['up_to_date'] > 0 ? ', ' . $c['up_to_date'] . ' published' : ''),
            'missing' => implode(', ', $c['missing']) . (count($c['missing']) === 1 ? ' is' : ' are') . ' missing',
            'changed' => 'grades of ' . implode(', ', $c['changed']) . ' changed after sending',
            'published' => 'published ' . (new DateTimeImmutable((string) $c['published_at'], new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j F'),
            'not_started' => 'no subject sent yet',
            default => 'no students or subjects',
        };
        // The chip is read with the checkbox through aria-describedby, so the status is not repeated in the text.
        $cid = 'class-' . (int) $c['class_id'];
        echo '<div class="ui-report-class">';
        ob_start();
        ui_checkbox(['id' => $cid, 'name' => 'class[]', 'value' => (string) $c['class_id'], 'label' => 'Class ' . $c['class_name'],
            'description' => $desc, 'checked' => in_array((int) $c['class_id'], $chosen, true)]);
        echo str_replace('aria-describedby="' . $cid . '-description"', 'aria-describedby="' . $cid . '-description ' . $cid . '-status"', (string) ob_get_clean());
        echo '<span id="' . $cid . '-status">';
        ui_status($status);
        echo '</span>';
        echo '</div>';
    }
    echo '</fieldset><div>';
    echo '<button type="submit" class="ui-btn ui-btn--secondary" name="ask" value="review"><span class="ui-btn__label">Review chosen classes</span></button>';
    echo '</div></form>';
}
ui_card_end();
echo '</div><div class="ui-stack">';
ui_card_start(['title' => 'Before you publish', 'id' => 'before']);
ui_facts(['Classes chosen' => (string) count($chosen), 'Reports' => (string) ($preview['reports'] ?? 0), 'Students without a result' => (string) ($preview['no_result'] ?? 0)], 'p06-kv');
echo '<p class="p06-note">Students and their approved parents can read a report at once after it is published.</p>';
if ($preview !== null && $preview['refused'] !== []) {
    ui_alert(['kind' => 'info', 'title' => 'Not published with the others', 'text' => implode(', ', array_map(static fn(string $n, string $s): string => 'Class ' . $n . ' (' . report_class_status(['state' => $s, 'missing' => []])['label'] . ')',
        array_keys($preview['refused']), $preview['refused'])) . '.']);
}
ui_card_end();
ui_card_start(['title' => 'Earlier publications', 'id' => 'earlier']);
$pubs = report_publications($db, $school, (int) $term['term_id']);
if ($pubs === []) {
    echo '<p class="p06-note">Nothing is published for this term yet.</p>';
} else {
    echo '<ul class="ui-list p06-records">';
    foreach ($pubs as $p) {
        ui_list_row(['title' => $term['term_name'] . ' report, ' . ($p['classes'] === 1 ? 'Class ' . $p['class_names'] : $p['classes'] . ' classes'),
            'detail' => principal_person_name($p['first_name'], $p['last_name']) . ', ' . (new DateTimeImmutable((string) $p['published_at'], new DateTimeZone('UTC')))->setTimezone(timetable_zone())->format('j F Y')
                . ' · ' . $p['reports'] . ($p['reports'] === 1 ? ' report' : ' reports')]);
    }
    echo '</ul>';
}
ui_card_end();
echo '</div></div>';

if ($ask === 'publish' && $preview !== null) {
    $n = (int) $preview['reports'];
    $names = $preview !== null ? array_map(static fn(string $c): string => 'Class ' . $c, array_values($preview['classes'])) : [];
    $namesText = $names === [] ? '' : (count($names) === 1 ? $names[0] : implode(', ', array_slice($names, 0, -1)) . ' and ' . end($names));
    ui_dialog_start(['id' => 'publish-dialog', 'title' => $n > 0 ? 'Publish ' . $n . ($n === 1 ? ' report?' : ' reports?') : 'Nothing to publish', 'return' => $here(['class' => $chosen]),
        'text' => $n > 0 ? $namesText . ' · ' . $term['term_name'] . ' report' : '']);
    if ($n === 0) {
        echo '<p class="ui-dialog__text">None of the chosen classes can be published now. Choose classes that are Ready, or that miss a subject.</p>';
        echo '<div class="ui-dialog__actions">';
        ui_link_button(['href' => $here(['class' => $chosen]), 'label' => 'Back', 'variant' => 'secondary']);
        echo '</div>';
    } else {
        echo '<form method="post" action="' . bs2_e($here()) . '" class="p06-publish">';
        ui_facts(['Students' => (string) $n, 'Parents with an approved link' => (string) $preview['parents']], 'p06-kv');
        ui_alert(['kind' => 'info', 'title' => 'They can read them at once', 'text' => 'Print copies and downloads stay with them if you take a report back.']);
        ui_csrf_input('csrf', principal_csrf_token('report-publish'));
        echo '<input type="hidden" name="action" value="report-publish"><input type="hidden" name="term" value="' . (int) $term['term_id'] . '"><input type="hidden" name="expected" value="' . $n . '">';
        foreach (array_keys($preview['classes']) as $cid) {
            echo '<input type="hidden" name="class[]" value="' . (int) $cid . '">';
        }
        if ($preview['missing'] !== []) {
            ui_alert(['kind' => 'warning', 'title' => 'Some subjects are missing', 'text' => implode(' ', array_map(static fn(string $c, array $s): string => 'Class ' . $c . ': ' . implode(', ', $s) . '.',
                array_keys($preview['missing']), $preview['missing'])) . ' These reports will say “No result” for them.']);
            ui_checkbox(['id' => 'missing_ok', 'name' => 'missing_ok', 'label' => 'Publish with the missing subjects', 'required' => true,
                'error' => $conflict === 'missing' ? 'Confirm the missing subjects, or choose other classes.' : null]);
        }
        echo '<div class="ui-dialog__actions">';
        ui_link_button(['href' => $here(['class' => $chosen]), 'label' => 'Cancel', 'variant' => 'secondary']);
        ui_button(['label' => 'Publish ' . $n . ($n === 1 ? ' report' : ' reports')]);
        echo '</div></form>';
    }
    ui_dialog_end();
}
principal_page_end(['bs2-reports.js']);
