<?php
declare(strict_types=1);

/*
 * P-09 Parents (frames 119:13936 Requests and 119:14836 Families at 1440, 119:14563 and 119:15467 at 390,
 * notes 119:15631) and the family record (update 159:19700 at 1440, 159:20037 at 390).
 *
 * Requests: "Waiting for your decision" (Review → "Review request" → Approve link, or Decline →
 * "Decline request?" with a reason) and "Decided this month". Families: search and the Link filter.
 * Family record (?family=id): the guardian, the children (Remove link asks for a reason), the decisions
 * and the account. Decisions and removals go through Codex's school_review() (B1-12); the reason key is
 * kept as the decision reference. The parent is never told the reason.
 *
 * Deferred, recorded in the handoff: "Help with sign-in" for families and its dialogs (V2-11, no family
 * code service yet) and "Message a family" (not drawn in the frames). Last sign-in has no source.
 */

require_once dirname(__DIR__, 3) . '/portal/lib/principal_portal.php';
require_once dirname(__DIR__, 3) . '/portal/lib/principal_families.php';

principal_precheck();
$context = principal_context(require_role(ROLE_PRINCIPAL));
$db = $context['db'];
$actor = (int) $context['viewer']['userID'];
$familyId = auth_positive_id($_GET['family'] ?? null);
$tab = ($_GET['tab'] ?? null) === 'families' ? 'families' : 'requests';
$page = max(1, min(10000, (int) ($_GET['page'] ?? 1)));
$search = principal_search_term($_GET['q'] ?? null);
$link = in_array($_GET['link'] ?? null, ['approved', 'waiting'], true) ? $_GET['link'] : null;
$reviewId = auth_positive_id($_GET['review'] ?? null);
$declineId = auth_positive_id($_GET['decline'] ?? null);
$removeId = auth_positive_id($_GET['remove'] ?? null);
$dialogError = null;
$alerts = [];
$chosenReason = null;

$name = static fn(?string $first, ?string $last): string => principal_person_name($first, $last);
$childLabel = static fn(array $r, bool $word = false): string => $name($r['student_first'], $r['student_last'])
    . ($r['class_ref'] !== null ? ' · ' . ($word ? 'Class ' : '') . bs2_class_name($r['class_ref']) : '');
$day = static fn(string $at, bool $utc = false): string => ($utc ? principal_local_time($at) : new DateTimeImmutable($at))->format('j F Y');
$short = static fn(string $at): string => principal_local_time($at)->format('j M');
/** "Request already decided": who decided it and when, in the words of the frame. */
$decidedAlert = static function (int $request) use ($db, $actor): array {
    try {
        $d = principal_family_decision($db, $request);
    } catch (Throwable) {
        $d = null;
    }
    if ($d === null) {
        return ['kind' => 'error', 'title' => 'Request already decided', 'text' => 'It is no longer waiting. The list is up to date now.'];
    }
    $removed = $d['revoked_at'] !== null;
    $who = (int) ($removed ? $d['revoked_by'] : $d['reviewer_id']) === $actor ? 'You' : 'Another person';
    $what = $removed ? 'removed the link' : ($d['decision'] === 'approved' ? 'approved it' : 'declined it');
    $when = principal_local_time((string) ($removed ? $d['revoked_at'] : $d['decided_at']));
    $time = $when->format('Y-m-d') === (new DateTimeImmutable('today'))->format('Y-m-d') ? $when->format('g:i A') : $when->format('j F') . ' at ' . $when->format('g:i A');
    return ['kind' => 'error', 'title' => $removed ? 'Link already removed' : 'Request already decided', 'text' => $who . ' ' . $what . ' at ' . $time . '. The list is up to date now.'];
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    if (!in_array($action, ['parent-review', 'parent-unlink'], true) || !principal_csrf_valid((string) $action, $_POST['csrf'] ?? null)) {
        http_response_code(400);
        principal_page_start($context, 'Parents', 'parents');
        shell_state(['kind' => 'error', 'title' => 'This form has expired', 'text' => 'Open Parents again and repeat the decision. Nothing has changed.',
            'action' => ['href' => principal_url('parents'), 'label' => 'Open Parents']]);
        principal_page_end();
        exit;
    }
    $request = auth_positive_id($_POST['request'] ?? null) ?? 0;
    $decision = $action === 'parent-unlink' ? 'revoked' : (($_POST['decision'] ?? null) === 'approve' ? 'approved' : 'rejected');
    $reasons = $decision === 'revoked' ? PRINCIPAL_UNLINK_REASONS : PRINCIPAL_DECLINE_REASONS;
    $chosenReason = is_string($_POST['reason'] ?? null) ? $_POST['reason'] : null;
    if ($decision === 'revoked') {
        $familyId = auth_positive_id($_POST['family'] ?? null);
        $removeId = $request;
    } elseif ($decision === 'rejected') {
        $declineId = $request;
    } else {
        $reviewId = $request;
    }
    try {
        // Names for the notice, and the check that the request belongs to this school in the state asked for.
        $subject = null;
        if ($decision === 'revoked') {
            $family = $familyId !== null ? principal_family($db, $context, $familyId) : null;
            foreach ($family['children'] ?? [] as $c) {
                if ((int) $c['request_id'] === $request && $c['state'] === 'approved') {
                    $subject = [$name($family['guardian']['first_name'], $family['guardian']['last_name']), $name($c['student_first'], $c['student_last'])];
                }
            }
        } else {
            $review = principal_family_review($db, $context, $request);
            if ($review !== null) {
                $subject = [$name($review['parent_first'], $review['parent_last']), $name($review['student_first'], $review['student_last'])];
            }
        }
        if ($subject === null) {
            throw new SchoolStateConflict();
        }
        if ($decision !== 'approved' && !isset($reasons[$chosenReason])) {
            http_response_code(422);
            $dialogError = 'Choose a reason. It is kept for the school record only.';
        } else {
            school_review($db, $actor, $request, $decision, $decision === 'revoked' ? '' : 'enrollment_record',
                ['approved' => 'p09-approve', 'rejected' => 'p09-decline:', 'revoked' => 'p09-remove:'][$decision] . ($decision === 'approved' ? '' : $chosenReason));
            [$parentName, $childName] = $subject;
            match ($decision) {
                'approved' => principal_redirect(principal_url('parents') . '#decided-title', 'Link approved. ' . $parentName . ' now sees ' . $childName . ' only.'),
                'rejected' => principal_redirect(principal_url('parents') . '#decided-title', 'Request declined. ' . $parentName . ' sees no information about ' . $childName . ' and is asked to call the school.'),
                default => principal_redirect(principal_url('parents', ['family' => $familyId]) . '#children-title', 'Link removed. ' . $parentName . ' no longer sees ' . $childName . '. The record of who and when stays.'),
            };
        }
    } catch (SchoolStateConflict) {
        http_response_code(409);
        $alerts[] = $decidedAlert($request);
        $reviewId = $declineId = $removeId = null;
    } catch (SchoolScopeDenied) {
        http_response_code(403);
        $dialogError = 'You cannot decide this now. Sign in again, or ask the district office.';
    } catch (Throwable $error) {
        error_log('[principal] Family link decision failed (' . get_class($error) . ').');
        http_response_code(503);
        $dialogError = 'Nothing has changed. Try again in a few minutes.';
    }
}
if (($n = principal_flash()) !== null) {
    array_unshift($alerts, ['kind' => 'success', 'title' => $n]);
}
$css = ['css/bs2-principal-directory.css', 'css/bs2-principal-parents.css'];
$unavailable = static function () use ($context): never {
    principal_page_start($context, 'Parents', 'parents', ['description' => 'Family accounts and links to students', 'css' => ['css/bs2-principal-parents.css']]);
    ui_state(['kind' => 'unavailable', 'title' => 'Family links not available', 'text' => 'Nothing has changed. Try again in a few minutes.',
        'action' => ['href' => $_SERVER['REQUEST_URI'] ?? principal_url('parents'), 'label' => 'Try again']]);
    principal_page_end();
    exit;
};
$chip = [
    'approved' => ['kind' => 'success', 'label' => 'Approved'],
    'waiting' => ['kind' => 'warning', 'label' => 'Waiting'],
    'asked' => ['kind' => 'info', 'label' => 'Waiting for approval'],
    'rejected' => ['kind' => 'error', 'label' => 'Not approved'],
    'removed' => ['kind' => 'neutral', 'label' => 'Link ended', 'icon' => 'info'],
];

/* ---------- Family record ---------- */
if ($familyId !== null) {
    try {
        $family = principal_family($db, $context, $familyId);
    } catch (SchoolScopeDenied) {
        $family = null;
    } catch (Throwable $error) {
        error_log('[principal] Family record unavailable (' . get_class($error) . ').');
        http_response_code(503);
        $unavailable();
    }
    if ($family === null) {
        http_response_code(404);
        principal_page_start($context, 'Family not found', 'parents');
        shell_state(['kind' => 'not_found', 'title' => 'You cannot open this family', 'text' => 'It may not exist, or no child of this family is at your school.',
            'action' => ['href' => principal_url('dashboard'), 'label' => 'Go to dashboard']]);
        principal_page_end();
        exit;
    }
    $g = $family['guardian'];
    $guardianName = $name($g['first_name'], $g['last_name']);
    $off = (int) $g['account_disabled'] === 1;
    principal_page_start($context, $guardianName, 'parents', [
        'hidden' => true, 'css' => $css, 'alerts' => $alerts,
        'breadcrumbs' => [['label' => 'Dashboard', 'href' => principal_url('dashboard')], ['label' => 'Parents', 'href' => principal_url('parents', ['tab' => 'families'])], ['label' => $guardianName, 'href' => null]],
    ]);
    // Phone frame 159:20037: "Back to parents" in place of the breadcrumbs.
    echo '<a class="bs2-back p09-back" href="' . bs2_e(principal_back_href('parents', principal_url('parents', ['tab' => 'families']), 'family')) . '">' . bs2_icon_svg('chevron-left') . '<span>Back</span></a>';
    ui_card_start(['class' => 'ui-record p09-record']);
    ?>
<div class="ui-record__top">
  <div class="ui-identity">
    <span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($guardianName)) ?></span>
    <span class="ui-identity__text">
      <h1 class="ui-record__title"><?= bs2_e($guardianName) ?></h1>
      <span class="ui-record__sub"><?= bs2_e(principal_relationship_label($g['relationship'])) ?></span>
    </span>
  </div>
  <?php ui_status($off ? ['kind' => 'neutral', 'label' => 'Turned off', 'icon' => 'info'] : ['kind' => 'success', 'label' => 'Active']); ?>
</div>
<?php
    ui_facts(['Email' => trim((string) $g['email']) !== '' ? $g['email'] : null, 'Phone' => trim((string) $g['phone']) !== '' ? $g['phone'] : null,
        'Account made' => $g['created_at'] !== null ? $day((string) $g['created_at']) : null], 'ui-facts--row p09-record__facts');
    ui_card_end();
    echo '<div class="ui-grid ui-grid--main-aside p09-family"><div class="ui-stack">';
    ui_card_start(['title' => 'Children', 'id' => 'children', 'sub' => $guardianName . ' can see only the children in this list']);
    $linked = array_values(array_filter($family['children'], static fn(array $c): bool => $c['state'] === 'approved'));
    if ($family['children'] === []) {
        echo '<p class="ui-text-muted">No child of your school is linked now.</p>';
    } else {
        echo '<ul class="p09-links">';
        foreach ($family['children'] as $c) {
            $approved = $c['state'] === 'approved';
            echo '<li class="p09-link">';
            ui_identity(['name' => $name($c['student_first'], $c['student_last']), 'sub' => $c['class_ref'] !== null ? bs2_class_label($c['class_ref']) : 'No class',
                'href' => principal_url('student', ['id' => $c['student_id']])]);
            echo '<span class="p09-link__date">' . bs2_e($approved && $c['decided_at'] !== null ? 'Approved ' . $day((string) $c['decided_at'], true) : 'Asked ' . $day((string) $c['requested_at'])) . '</span>';
            echo '<span class="p09-link__status">';
            ui_status($approved ? $chip['approved'] : $chip['asked']);
            echo '</span><span class="p09-link__action">';
            ui_link_button($approved
                ? ['href' => principal_url('parents', ['family' => $familyId, 'remove' => $c['request_id']]) . '#remove-dialog', 'label' => 'Remove link', 'variant' => 'secondary']
                : ['href' => principal_url('parents', ['review' => $c['request_id']]) . '#review-dialog', 'label' => 'Review']);
            echo '</span></li>';
        }
        echo '</ul>';
    }
    ui_card_end();
    ui_card_start(['title' => 'Decisions about this family', 'id' => 'decisions']);
    if ($family['decisions'] === []) {
        echo '<p class="ui-text-muted">No decision yet.</p>';
    } else {
        echo '<ul class="ui-list p09-decisions">';
        foreach ($family['decisions'] as $d) {
            $child = $name($d['student_first'], $d['student_last']);
            ui_list_row(['title' => match ($d['kind']) { 'approved' => 'Link to ' . $child . ' approved', 'rejected' => 'Request for ' . $child . ' not approved', default => 'Link to ' . $child . ' removed' },
                'detail' => $name($d['by_first'], $d['by_last']) . ', ' . $day((string) $d['happened_at'], true)]);
        }
        echo '</ul>';
    }
    ui_card_end();
    echo '</div><div class="ui-stack">';
    ui_card_start(['title' => 'Account', 'id' => 'account', 'class' => 'p09-account']);
    ui_facts(['Email address' => (int) $g['email_verified'] === 1 ? 'Confirmed' : 'Not confirmed', 'Last signed in' => $family['last_signed_in']]);
    ui_card_end();
    echo '</div></div>';

    if ($removeId !== null) {
        $target = null;
        foreach ($linked as $c) {
            if ((int) $c['request_id'] === $removeId) {
                $target = $c;
            }
        }
        $back = principal_url('parents', ['family' => $familyId]);
        if ($target !== null) {
            $childName = $name($target['student_first'], $target['student_last']);
            ui_dialog_start(['id' => 'remove-dialog', 'title' => 'Remove link?', 'return' => $back,
                'text' => $guardianName . ' will no longer see ' . $childName . '. The record of who and when stays.']);
            if ($dialogError !== null) {
                ui_alert(['kind' => 'error', 'title' => 'Link not removed', 'text' => $dialogError]);
            }
            echo '<form method="post" action="' . bs2_e($back) . '" class="ui-stack">';
            ui_csrf_input('csrf', principal_csrf_token('parent-unlink'));
            echo '<input type="hidden" name="action" value="parent-unlink"><input type="hidden" name="family" value="' . (int) $familyId . '">'
                . '<input type="hidden" name="request" value="' . (int) $removeId . '">';
            ui_select(['id' => 'reason', 'label' => 'Reason, for the school record only', 'required' => true, 'placeholder' => 'Choose a reason',
                'options' => PRINCIPAL_UNLINK_REASONS, 'selected' => $chosenReason]);
            echo '<div class="ui-dialog__actions">';
            ui_link_button(['href' => $back, 'label' => 'Keep link', 'variant' => 'secondary']);
            ui_button(['label' => 'Remove link', 'variant' => 'danger']);
            echo '</div></form>';
            ui_dialog_end();
        }
    }
    principal_page_end();
    exit;
}

/* ---------- Requests and Families ---------- */
try {
    $requests = principal_family_requests($db, $context, $tab === 'requests' ? $page : 1);
    $families = $tab === 'families' ? principal_families($db, $context, $search, $link, $page) : null;
} catch (SchoolScopeDenied) {
    http_response_code(403);
    principal_page_start($context, 'Parents', 'parents');
    shell_state(['kind' => 'denied', 'title' => 'School records are closed', 'text' => 'Your school assignment changed. Sign in again or contact the district office.']);
    principal_page_end();
    exit;
} catch (Throwable $error) {
    error_log('[principal] Family links unavailable (' . get_class($error) . ').');
    http_response_code(503);
    $unavailable();
}

// The request of an open dialog; a request that is no longer waiting answers "Request already decided".
$open = null;
if ($reviewId !== null || $declineId !== null) {
    try {
        $open = principal_family_review($db, $context, (int) ($reviewId ?? $declineId));
    } catch (Throwable $error) {
        error_log('[principal] Family request unavailable (' . get_class($error) . ').');
        $open = null;
    }
    if ($open === null && $alerts === []) {
        $alerts[] = $decidedAlert((int) ($reviewId ?? $declineId));
    }
}

principal_page_start($context, 'Parents', 'parents', ['description' => 'Family accounts and links to students', 'css' => $css, 'alerts' => $alerts]);
ui_tabs(['label' => 'Parents', 'items' => [
    ['label' => 'Requests (' . number_format($requests['total']) . ')', 'href' => principal_url('parents'), 'current' => $tab === 'requests'],
    ['label' => 'Families', 'href' => principal_url('parents', ['tab' => 'families']), 'current' => $tab === 'families'],
]]);

if ($tab === 'requests') {
    echo '<div class="ui-stack p09">';
    ui_card_start(['title' => 'Waiting for your decision', 'id' => 'waiting', 'sub' => 'Compare with the enrolment record before you decide']);
    if ($requests['waiting'] === []) {
        ui_state(['kind' => 'empty', 'heading_level' => 3, 'title' => 'No requests waiting', 'text' => 'New requests appear here when a parent registers.']);
    } else {
        echo '<ul class="p09-links">';
        foreach ($requests['waiting'] as $r) {
            echo '<li class="p09-link">';
            ui_identity(['name' => $name($r['parent_first'], $r['parent_last']),
                'sub' => principal_relationship_label($r['relationship']) . ' of ' . $childLabel($r, true), 'href' => principal_url('parents', ['family' => $r['parent_id']])]);
            echo '<span class="p09-link__date">Asked ' . bs2_e($day((string) $r['requested_at'])) . '</span><span class="p09-link__status">';
            ui_status($chip['asked']);
            echo '</span><span class="p09-link__action">';
            echo '<a class="ui-btn ui-btn--primary" href="' . bs2_e(principal_url('parents', ['review' => $r['request_id'], 'page' => $requests['page'] > 1 ? $requests['page'] : null]) . '#review-dialog')
                . '">Review<span class="bs2-visually-hidden"> the request of ' . bs2_e($name($r['parent_first'], $r['parent_last'])) . '</span></a>';
            echo '</span></li>';
        }
        echo '</ul>';
        if ($requests['pages'] > 1) {
            ui_pager(['page' => $requests['page'], 'pages' => $requests['pages'],
                'prev' => principal_url('parents', ['page' => $requests['page'] - 1 > 1 ? $requests['page'] - 1 : null]) . '#waiting-title',
                'next' => principal_url('parents', ['page' => $requests['page'] + 1]) . '#waiting-title']);
        }
    }
    ui_card_end();
    ui_card_start(['title' => 'Decided this month', 'id' => 'decided']);
    if ($requests['decided'] === []) {
        echo '<p class="ui-text-muted">No decision this month yet.</p>';
    } else {
        ?>
<div class="ui-worktable ui-dirtable p09-decided" role="table" aria-label="Decided this month">
  <div role="rowgroup"><div class="ui-worktable__row ui-worktable__head" role="row"><span role="columnheader">Parent</span><span role="columnheader">Child</span><span role="columnheader">Decision</span><span role="columnheader">By</span></div></div>
  <div role="rowgroup">
<?php foreach ($requests['decided'] as $d): $parentName = $name($d['parent_first'], $d['parent_last']); ?>
    <div class="ui-worktable__row" role="row">
      <span role="rowheader" class="ui-dirtable__person"><span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($parentName)) ?></span><span class="ui-worktable__name"><a href="<?= bs2_e(principal_url('parents', ['family' => $d['parent_id']])) ?>"><?= bs2_e($parentName) ?></a><small><?= bs2_e(principal_relationship_label($d['relationship'])) ?></small></span></span>
      <span role="cell"><?= bs2_e($childLabel($d)) ?></span>
      <span role="cell"><?php ui_status($chip[$d['kind']]); ?></span>
      <span role="cell"><?= bs2_e($name($d['by_first'], $d['by_last']) . ', ' . $short((string) $d['happened_at'])) ?></span>
    </div>
<?php endforeach; ?>
  </div>
</div>
<ul class="ui-list p09-decided-list" aria-label="Decided this month">
<?php
        foreach ($requests['decided'] as $d) {
            ui_list_row(['title' => $name($d['parent_first'], $d['parent_last']), 'detail' => $childLabel($d) . ' · ' . $name($d['by_first'], $d['by_last']) . ', ' . $short((string) $d['happened_at']),
                'status' => $chip[$d['kind']]]);
        }
        echo '</ul>';
    }
    ui_card_end();
    echo '</div>';
} else {
    $query = static fn(int $p): string => principal_url('parents', ['tab' => 'families', 'q' => $search, 'link' => $link, 'page' => $p > 1 ? $p : null]);
    $filtered = $link !== null;
    ?>
<form class="ui-worktools p09-tools" id="work-tools" data-bs2-autosubmit method="get" action="<?= bs2_e(principal_url('parents')) ?>" role="search">
  <input type="hidden" name="tab" value="families">
  <div class="ui-field ui-worktools__search">
    <label class="ui-field__label" for="q">Search families</label>
    <div class="ui-search"><?= bs2_icon_svg('search', null, 18) ?><input class="ui-field__control" id="q" name="q" type="search" placeholder="Parent or child name" maxlength="80" autocomplete="off" value="<?= bs2_e($search) ?>"></div>
  </div>
  <button type="button" class="ui-btn ui-btn--secondary ui-worktools__open" data-work-filters-open data-bs2-js hidden aria-haspopup="dialog" aria-controls="work-filters"><?= bs2_icon_svg('filter', null, 18) ?>Filters<?php if ($filtered): ?><span class="bs2-visually-hidden"> (on)</span><?php endif; ?></button>
  <dialog class="ui-worktools__filters" id="work-filters" aria-labelledby="work-filters-title">
    <div class="ui-sidepanel__head"><h2 class="ui-sidepanel__title" id="work-filters-title">Filters</h2><button type="button" class="bs2-icon-btn bs2-icon-btn--plain" data-work-close aria-label="Close"><?= bs2_icon_svg('close') ?></button></div>
    <div class="ui-worktools__fields">
      <div class="ui-worktools__select"><?php ui_select(['id' => 'link', 'label' => 'Link', 'placeholder' => 'All', 'selected' => $link, 'options' => ['approved' => 'Approved', 'waiting' => 'Waiting']]); ?></div>
    </div>
    <div class="ui-sidepanel__actions"><a class="ui-btn ui-btn--secondary" href="<?= bs2_e(principal_url('parents', ['tab' => 'families', 'q' => $search])) ?>">Clear filters</a><button type="submit" class="ui-btn ui-btn--primary">Show families</button></div>
  </dialog>
  <button type="submit" class="ui-btn ui-btn--secondary ui-worktools__submit"><?= bs2_icon_svg('search', null, 18) ?>Search</button>
  <p class="ui-worktools__count" role="status" data-work-count data-total="<?= (int) $families['total'] ?>"><?= $families['total'] === 0 ? 'No families found'
      : bs2_e(number_format($families['total']) . ' ' . ($families['total'] === 1 ? 'family' : 'families')) ?></p>
</form>
<div class="ui-worklist__loading" data-work-loading hidden>
<?php ui_state(['kind' => 'loading', 'title' => 'Loading families', 'text' => 'Fetching family links for your school.']); ?>
</div>
<div class="ui-worklist">
<?php if ($families['total'] === 0): ?>
<?php ui_state($search !== '' || $filtered
    ? ['kind' => 'no_results', 'title' => 'No family matches', 'text' => 'Check the spelling or clear the filters.', 'action' => ['href' => principal_url('parents', ['tab' => 'families']), 'label' => 'Clear filters']]
    : ['kind' => 'empty', 'title' => 'No families yet', 'text' => 'Families appear here when a parent asks to be linked to a child.']); ?>
<?php else:
    $children = static fn(array $f): string => implode(', ', array_map(static fn(array $c): string => $c['name'] . ($c['class_ref'] !== null ? ' · ' . bs2_class_name($c['class_ref']) : ''), $f['children']));
?>
  <div class="ui-worktable ui-dirtable p09-families" role="table" aria-label="Families of <?= bs2_e($context['school_name']) ?>">
    <div role="rowgroup"><div class="ui-worktable__row ui-worktable__head" role="row"><span role="columnheader">Parent</span><span role="columnheader">Child</span><span role="columnheader">Link</span><span role="columnheader" class="ui-end">Actions</span></div></div>
    <div role="rowgroup">
<?php foreach ($families['rows'] as $f): $href = principal_url('parents', ['family' => $f['parent_id']]); ?>
      <div class="ui-worktable__row" role="row">
        <span role="rowheader" class="ui-dirtable__person"><span class="bs2-avatar" aria-hidden="true"><?= bs2_e(bs2_initials_text($f['name'])) ?></span><span class="ui-worktable__name"><a href="<?= bs2_e($href) ?>"><?= bs2_e($f['name']) ?></a><small><?= bs2_e($f['email']) ?></small></span></span>
        <span role="cell"><?= bs2_e($children($f)) ?></span>
        <span role="cell"><?php ui_status($chip[$f['state']]); ?></span>
        <span role="cell" class="ui-end"><a class="ui-btn ui-btn--quiet ui-worktable__action" href="<?= bs2_e($href) ?>">View<span class="bs2-visually-hidden"> <?= bs2_e($f['name']) ?></span></a></span>
      </div>
<?php endforeach; ?>
    </div>
  </div>
  <ul class="ui-workcards" aria-label="Families of <?= bs2_e($context['school_name']) ?>">
<?php foreach ($families['rows'] as $f): ?>
    <li><a class="ui-workcards__link" href="<?= bs2_e(principal_url('parents', ['family' => $f['parent_id']])) ?>">
      <span class="ui-workcards__text"><strong><?= bs2_e($f['name']) ?></strong><span><?= bs2_e($children($f)) ?></span></span>
      <?php ui_status($chip[$f['state']]); ?>
      <?= bs2_icon_svg('chevron-right', null, 18) ?>
    </a></li>
<?php endforeach; ?>
  </ul>
<?php if ($families['pages'] > 1) { ui_pager(['page' => $families['page'], 'pages' => $families['pages'], 'prev' => $query($families['page'] - 1), 'next' => $query($families['page'] + 1)]); } ?>
<?php endif; ?>
</div>
<?php
}

/* ---------- Review request and Decline request? ---------- */
if ($open !== null) {
    $parentName = $name($open['parent_first'], $open['parent_last']);
    $childName = $name($open['student_first'], $open['student_last']);
    $back = principal_url('parents', ['page' => $requests['page'] > 1 && $tab === 'requests' ? $requests['page'] : null]);
    if ($declineId !== null) {
        ui_dialog_start(['id' => 'decline-dialog', 'title' => 'Decline request?', 'return' => $back, 'text' => $parentName . ' will not see any information']);
        if ($dialogError !== null) {
            ui_alert(['kind' => 'error', 'title' => 'Request not declined', 'text' => $dialogError]);
        }
        echo '<form method="post" action="' . bs2_e($back) . '" class="ui-stack">';
        ui_csrf_input('csrf', principal_csrf_token('parent-review'));
        echo '<input type="hidden" name="action" value="parent-review"><input type="hidden" name="decision" value="decline">'
            . '<input type="hidden" name="request" value="' . (int) $open['request_id'] . '">';
        ui_select(['id' => 'reason', 'label' => 'Reason, for the school record only', 'required' => true, 'options' => PRINCIPAL_DECLINE_REASONS,
            'selected' => $chosenReason ?? array_key_first(PRINCIPAL_DECLINE_REASONS)]);
        echo '<div class="ui-dialog__actions">';
        ui_link_button(['href' => principal_url('parents', ['review' => $open['request_id']]) . '#review-dialog', 'label' => 'Keep request', 'variant' => 'secondary']);
        ui_button(['label' => 'Decline request']);
        echo '</div></form>';
        ui_dialog_end();
    } else {
        // Matches and differences are written as words; a missing value says so in words too.
        $check = static fn(?string $value, ?string $result, string $none): string => $value === null || trim($value) === '' ? $none : trim($value) . ($result !== null ? ' · ' . $result : '');
        $facts = [
            'They say they are' => principal_relationship_label($open['relationship']),
            'Student ID given' => $check($open['given_reference'], $open['reference_check'], 'Not given'),
            'Name on enrolment record' => $check($open['record_guardian'], $open['name_check'], 'Not on record'),
            'Phone on record' => $check($open['record_phone'], $open['phone_check'], 'Not on record'),
        ];
        $different = count(array_filter([$open['reference_check'], $open['name_check'], $open['phone_check']], static fn($c): bool => $c === 'different'));
        ui_dialog_start(['id' => 'review-dialog', 'title' => 'Review request', 'return' => $back, 'text' => $parentName . ' asks for access to ' . $childName]);
        if ($dialogError !== null) {
            ui_alert(['kind' => 'error', 'title' => 'Nothing was decided', 'text' => $dialogError]);
        }
        ui_facts($facts, 'p09-review__facts');
        if ($different > 0) {
            ui_alert(['kind' => 'warning', 'title' => $different === 1 ? 'One detail is different' : ucfirst(principal_number_words($different)) . ' details are different',
                'text' => 'Call the number on the enrolment record before you approve.']);
        }
        echo '<form method="post" action="' . bs2_e($back) . '" class="ui-dialog__actions p09-review__actions">';
        ui_csrf_input('csrf', principal_csrf_token('parent-review'));
        echo '<input type="hidden" name="action" value="parent-review"><input type="hidden" name="decision" value="approve">'
            . '<input type="hidden" name="request" value="' . (int) $open['request_id'] . '">';
        ui_link_button(['href' => principal_url('parents', ['decline' => $open['request_id']]) . '#decline-dialog', 'label' => 'Decline', 'variant' => 'secondary']);
        ui_button(['label' => 'Approve link']);
        echo '</form>';
        ui_dialog_end();
    }
}
principal_page_end(['bs2-assignments.js']);
