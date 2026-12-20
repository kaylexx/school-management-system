<?php

declare(strict_types=1);

/*
 * F-05 Parent Schedule (Figma 123:2700 and 123:3686). The class timetable the school has released,
 * with teacher and room: one real table with day and period headers; on phones the same lessons by day.
 */

require_once __DIR__ . '/../../lib/account_flow.php';
require_once __DIR__ . '/../../lib/db.php';
require_once __DIR__ . '/../../lib/family_overview.php';

$parent = require_role(ROLE_PARENT);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired','html');
}
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'],true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
header('Cache-Control: private, no-store');
$actor = (int)$parent['userID'];
$epoch = (int)$_SESSION['auth_epoch'];
$request = $_GET['child'] ?? null;
$today = grade_today();
[$thisMonday] = family_week($today);

// The week: the current one, or the one asked for (Overview links to a week). An unknown value falls back.
$asked = $_GET['week'] ?? null;
$monday = $thisMonday;
$weekNotice = false;
if (is_string($asked) && $asked !== '') {
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d',$asked);
    if ($parsed !== false && $parsed->format('Y-m-d') === $asked && $asked >= '2000-01-01' && $asked <= '2100-12-31') {
        [$monday] = family_week($asked);
    } else {
        $weekNotice = true;
    }
}
$sunday = (new DateTimeImmutable($monday))->modify('+6 days')->format('Y-m-d');
$friday = (new DateTimeImmutable($monday))->modify('+4 days')->format('Y-m-d');

$children = [];
$selected = null;
$state = null;
$lessons = [];
$classesOf = [];
$yearName = null;
try {
    $children = school_parent_children(db(),$actor,null);
    $byId = array_column($children,null,'studentID');
    $id = $request === null ? array_key_first($byId) : auth_positive_id($request);
    $selected = $id === null ? null : ($byId[$id] ?? null);
    if ($request !== null && $selected === null) {
        http_response_code(404);
        $state = 'not_found';
    }
    foreach ($children as $c) {
        $classesOf[(int)$c['studentID']] = family_class_names(db(),(int)$c['studentID'],$today);
    }
} catch (Throwable) {
    error_log('[parent schedule] Verified family scope is unavailable.');
    http_response_code(503);
    $state = 'error';
}
if ($selected !== null && $state === null) {
    try {
        $child = (int)$selected['studentID'];
        $lessons = family_lessons_between(db(),$actor,ROLE_PARENT,$child,$epoch,$monday,$sunday);
        $work = family_published_work(db(),$actor,ROLE_PARENT,$child,$epoch);
        $years = array_count_values(array_map('intval',array_column($work,'year_id')));
        arsort($years);
        [$yearName] = family_year_and_term(db(),$years === [] ? null : (int)array_key_first($years),$today);
    } catch (Throwable) {
        error_log('[parent schedule] Released timetable unavailable.');
        http_response_code(503);
        $state = 'unavailable';
    }
}

// Monday to Friday, and a weekend day only when the school released a lesson on it.
$days = [];
for ($i = 0; $i < 7; $i++) {
    $day = (new DateTimeImmutable($monday))->modify('+' . $i . ' days')->format('Y-m-d');
    if ($i < 5 || array_filter($lessons,static fn(array $l): bool => $l['date'] === $day) !== []) {
        $days[] = $day;
    }
}
$periods = [];
$grid = [];
foreach ($lessons as $l) {
    if (!isset($periods[$l['period']]) || $l['clock'] < $periods[$l['period']]['order']) {
        $periods[$l['period']] = ['order'=>$l['clock'],'time'=>$l['time']];
    }
    $grid[$l['period']][$l['date']][] = $l;
}
uasort($periods,static fn(array $a,array $b): int => $a['order'] <=> $b['order']);
$chosen = is_string($_GET['day'] ?? null) && in_array($_GET['day'],$days,true) ? $_GET['day']
    : (in_array($today,$days,true) ? $today : $monday);

define('BS2_TEMPLATE',true);
require dirname(__DIR__,3) . '/templates/shell/app.php';
require_once dirname(__DIR__,3) . '/templates/ui/portal.php';

$address = bs2_url('portal/v2/parent/schedule.php');
$child = $selected === null || in_array($state,['not_found','error'],true) ? null : (int)$selected['studentID'];
$classLabel = $child !== null && ($classesOf[$child] ?? []) !== [] ? implode(', ',$classesOf[$child]) : null;
$url = static function (array $extra = []) use ($address,$child,$monday,$thisMonday): string {
    $q = array_filter(['child'=>$child,'week'=>$monday === $thisMonday ? null : $monday] + $extra,static fn($v): bool => $v !== null);
    return $address . ($q === [] ? '' : '?' . http_build_query($q));
};
shell_start([
    'title'=>'Schedule',
    'portal'=>'parent',
    'css'=>['css/bs2-portal.css'],
    'home'=>bs2_url('portal/v2/parent/index.php') . ($child ? '?child=' . $child : ''),
    'person'=>['name'=>trim($parent['firstName'].' '.$parent['surName']),'role_label'=>'Parent','account_href'=>bs2_url('portal/v2/parent/profile.php'),'school_label'=>$selected['schoolName'] ?? null],
    'nav'=>family_portal_nav('parent',$child,'schedule'),
    'header'=>['description'=>$child === null ? '' : implode(' · ',array_filter([trim($selected['firstName'].' '.$selected['surName']),$classLabel,
        $yearName !== null ? 'School year ' . $yearName : null]))],
    'sign_out'=>['action'=>bs2_url('portal/v2/sign-out.php'),'csrf_field'=>'csrf','csrf_token'=>account_csrf_token('sign-out')],
]);

if ($state === 'not_found') {
    shell_state(['kind'=>'not_found','title'=>'You cannot see this child',
        'text'=>'The school has not approved this link, or it has ended.','action'=>['href'=>bs2_url('portal/v2/parent/index.php'),'label'=>'Go to overview']]);
} elseif ($state === 'error' || $state === 'unavailable') {
    shell_state(['kind'=>'error','title'=>'Timetable not available','text'=>'Try again in a few minutes.',
        'action'=>['href'=>$url(),'label'=>'Try again']]);
} elseif ($selected === null) {
    shell_state(['kind'=>'empty','title'=>'No child linked yet','text'=>'You can see information after the school approves your request.']);
} else {
    // With more than one child, a choice; with one, the name in the header is enough (C-04).
    if (count($children) > 1) {
        $childOptions = [];
        foreach ($children as $c) {
            $cid = (int)$c['studentID'];
            $childOptions[$cid] = trim($c['firstName'].' '.$c['surName']) . (($classesOf[$cid] ?? []) !== [] ? ' · ' . implode(', ',preg_replace('/^Class /','',$classesOf[$cid])) : '');
        }
        echo '<section class="ui-card ui-pickers" aria-label="Choose a child"><form class="ui-pickers__form" method="get" action="' . bs2_e($address) . '">';
        ui_select(['id'=>'child','label'=>'Child','options'=>$childOptions,'selected'=>(string)$child]);
        ui_button(['type'=>'submit','label'=>'Show','variant'=>'secondary']);
        echo '</form></section>';
    }
    if ($weekNotice) {
        ui_alert(['kind'=>'info','title'=>'Showing the current week','text'=>'The week in the link was not recognised.']);
    }
    $range = family_week_label($monday,$friday);
    $current = $monday === $thisMonday;
    ui_card_start(['title'=>$current ? 'This week' : 'Week of ' . $range,'id'=>'week',
        'sub'=>$range . ' · ' . count($lessons) . (count($lessons) === 1 ? ' lesson' : ' lessons')]);
    if (!$current) {
        echo '<p class="ui-family-week-back"><a href="' . bs2_e($address . ($child ? '?child=' . $child : '')) . '">Go to this week</a></p>';
    }
    if ($lessons === []) {
        ui_state(['kind'=>'empty','title'=>'No lessons in the timetable','heading_level'=>3,
            'text'=>'The school has not added lessons for ' . ($classLabel ?? 'this class') . ($current ? ' yet.' : ' in this week.')]);
    } else {
        $cell = static function (array $list): void {
            foreach ($list as $l) {
                echo '<div class="ui-slot' . ($l['now'] ? ' ui-slot--now' : '') . '">';
                if ($l['now']) {
                    echo '<span class="ui-lesson__now">' . bs2_icon_svg('clock',null,14) . 'Now</span>';
                }
                echo '<strong>' . bs2_e($l['lesson']) . '</strong>';
                $detail = family_lesson_detail($l);
                if ($detail !== '') {
                    echo '<small>' . bs2_e($detail) . '</small>';
                }
                echo '</div>';
            }
        };
        $who = trim((string)$selected['firstName']);
        echo '<div class="ui-timetable ui-wide-only"><table class="ui-table ui-timetable__table ui-family-timetable">';
        echo '<caption class="bs2-visually-hidden">' . bs2_e($who . '’s lessons, ' . $range . '.' . (in_array($today,$days,true) ? ' Today is ' . (new DateTimeImmutable($today))->format('l j F') . '.' : '')) . '</caption>';
        echo '<thead><tr><th scope="col">Period<small>Time</small></th>';
        foreach ($days as $day) {
            $isToday = $day === $today;
            $d = new DateTimeImmutable($day);
            echo '<th scope="col"' . ($isToday ? ' class="ui-timetable__today" aria-current="date"' : '') . '>' . bs2_e($d->format('l'))
                . '<small>' . ($isToday ? 'Today' : bs2_e($d->format('j M'))) . '</small></th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($periods as $label => $p) {
            $nowRow = array_filter($grid[$label][$today] ?? [],static fn(array $l): bool => $l['now']) !== [];
            echo '<tr><th scope="row"' . ($nowRow ? ' class="ui-timetable__today"' : '') . '>' . bs2_e($label) . '<small>' . bs2_e($p['time']) . '</small></th>';
            foreach ($days as $day) {
                echo '<td>';
                if (isset($grid[$label][$day])) {
                    $cell($grid[$label][$day]);
                } else {
                    echo '<span class="ui-slot ui-slot--free">No lesson</span>';
                }
                echo '</td>';
            }
            echo '</tr>';
        }
        echo '</tbody></table></div>';

        // Phones: the same lessons, one day at a time; opens on today.
        echo '<div class="ui-narrow-block ui-family-day">';
        ui_tabs(['label'=>'Days','items'=>array_map(static fn(string $day): array => [
            'label'=>(new DateTimeImmutable($day))->format('D'),'href'=>$url(['day'=>$day]) . '#week','current'=>$day === $chosen,
        ],$days)]);
        $count = count(array_filter($lessons,static fn(array $l): bool => $l['date'] === $chosen));
        echo '<h3 class="ui-day__title">' . bs2_e((new DateTimeImmutable($chosen))->format('l, j F')) . '</h3>';
        echo '<p class="ui-day__sub">' . ($chosen === $today ? 'Today · ' : '') . $count . ($count === 1 ? ' lesson' : ' lessons') . '</p>';
        echo '<ol class="ui-lessons">';
        foreach ($periods as $label => $p) {
            $list = $grid[$label][$chosen] ?? [];
            $now = array_filter($list,static fn(array $l): bool => $l['now']) !== [];
            echo '<li class="ui-lesson' . ($list === [] ? ' ui-lesson--free' : '') . ($now ? ' ui-lesson--now' : '') . '"' . ($now ? ' aria-current="time"' : '') . '>';
            echo '<div class="ui-lesson__link"><span class="ui-lesson__when"><strong>' . bs2_e($label) . '</strong><small>' . bs2_e($p['time']) . '</small></span>';
            echo '<span class="ui-lesson__what">';
            if ($list === []) {
                echo '<span class="ui-text-muted">No lesson</span>';
            } else {
                $cell($list);
            }
            echo '</span></div></li>';
        }
        echo '</ol></div>';
    }
    ui_card_end();
}
shell_end();
