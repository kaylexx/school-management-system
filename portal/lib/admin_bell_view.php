<?php
declare(strict_types=1);

/*
 * A-10 Bell periods (Figma 281:5704 / 281:6181, panels 284:1772 and 284:1892, Notes 284:2751).
 * D-057 save rules: Plan a change starts from the current district periods and each period of a planned
 * change is edited on its own; a school exception is a district authorization asked for by its days only.
 */

/** The district default in force today, its planned changes, the district schools and the school exceptions. */
function admin_bell_data(PDO $db, int $org): array
{
    $today = timetable_today();
    $current = school_query($db, "SELECT b.* FROM bell_schedule b
        JOIN academic_year y ON y.year_id=b.year_id AND y.status IN ('current','closed') AND ? BETWEEN y.begins AND y.ends
        WHERE b.organization_id=? AND b.school_id IS NULL AND b.cancelled_at IS NULL AND b.effective_from<=?
        AND (b.ends_before IS NULL OR b.ends_before>?) ORDER BY b.effective_from DESC LIMIT 1", [$today, $org, $today, $today])->fetch(PDO::FETCH_ASSOC) ?: null;
    $planned = school_query($db, 'SELECT * FROM bell_schedule WHERE organization_id=? AND school_id IS NULL AND cancelled_at IS NULL
        AND effective_from>? ORDER BY effective_from', [$org, $today])->fetchAll(PDO::FETCH_ASSOC);
    $schools = school_query($db, 'SELECT s.schoolID,s.schoolName FROM organization_school_scope o JOIN schooltable s ON s.schoolID=o.current_school_id
        WHERE o.organization_id=? AND o.confirmed_at<=UTC_TIMESTAMP(6) ORDER BY s.schoolName', [$org])->fetchAll(PDO::FETCH_KEY_PAIR);
    $exceptions = school_query($db, 'SELECT a.authorization_id,a.school_id,a.reference,a.valid_from,a.valid_until,a.reason,a.used_schedule_id
        FROM bell_authorization a WHERE a.organization_id=? AND a.revoked_at IS NULL AND a.valid_until>=? ORDER BY a.valid_from, a.authorization_id',
        [$org, $today])->fetchAll(PDO::FETCH_ASSOC);
    $periods = [];
    foreach (array_merge($current ? [$current] : [], $planned) as $schedule) {
        $periods[(int)$schedule['schedule_id']] = bell_periods($db, (int)$schedule['schedule_id']);
    }
    return ['today'=>$today, 'current'=>$current, 'planned'=>$planned, 'schools'=>$schools, 'exceptions'=>$exceptions, 'periods'=>$periods];
}

function admin_bell_day(string $date): string
{
    return (new DateTimeImmutable($date))->format('j F Y');
}

function admin_bell_time(string $time): string
{
    return (new DateTimeImmutable('2000-01-01 '.$time))->format('g:i a');
}

/** The page header: what the default covers, and Plan a change while none is planned. */
function admin_bell_header(array $data, string $url, bool $district): array
{
    $count = count($data['schools']);
    $header = ['description'=>'District default · Used by '.($count === 1 ? '1 school' : 'all '.$count.' schools'), 'actions'=>[]];
    if ($district && !$data['planned']) {
        $header['actions'][] = ['label'=>'Plan a change', 'href'=>$url.'&panel=bell-plan'];
    }
    return $header;
}

function admin_bell_view(PDO $db, int $school, string $url, bool $district, array $values, array $data, ?string $panel, ?string $error = null): void
{
    if (!$district) {
        shell_state(['kind'=>'denied','title'=>'District grant required','text'=>'District bell periods require a verified district administration grant.']);
        return;
    }
    $token = account_csrf_token('academic-setup');
    $hidden = static function (string $action, array $extra = []) use ($school, $token): void {
        ui_csrf_input('csrf', $token);
        foreach (['school'=>$school, 'action'=>$action] + $extra as $key=>$value) {
            echo '<input type="hidden" name="'.bs2_e($key).'" value="'.bs2_e((string)$value).'">';
        }
    };
    $shown = $data['current'];
    $openPlanned = auth_positive_id($_GET['schedule'] ?? null);
    foreach ($data['planned'] as $schedule) {
        if ((int)$schedule['schedule_id'] === $openPlanned) {
            $shown = $schedule;
        }
    }
    $isPlanned = $shown !== null && $shown !== $data['current'];
    echo '<div class="admin-bell">';
    if ($shown === null) {
        ui_state(['kind'=>'empty','title'=>'No district bell periods yet','text'=>'Plan a change to set the lesson and break times for every school.']);
    } else {
        $periods = $data['periods'][(int)$shown['schedule_id']] ?? [];
        if ($isPlanned) {
            echo '<a class="admin-bell__back" href="'.bs2_e(bs2_href($url)).'">'.bs2_icon_svg('chevron-left', null, 18).'<span>Back</span></a>';
        }
        // Phones name the days once when every period has the same days (281:6181).
        $masks = array_unique(array_map(static fn(array $p): int => (int)$p['weekdays'], $periods));
        $sameDays = count($masks) === 1 ? bell_days_label((int)reset($masks)) : null;
        echo '<p class="admin-bell__summary">'.bs2_e(($isPlanned ? $shown['schedule_name'].' · ' : '').count($periods).(count($periods) === 1 ? ' period' : ' periods'))
            .'<span class="admin-bell__wide">'.bs2_e(' · '.($isPlanned ? 'Starts ' : 'In use since ').admin_bell_day((string)$shown['effective_from'])).'</span>'
            .($sameDays !== null ? '<span class="admin-bell__narrow">'.bs2_e(' · '.$sameDays).'</span>' : '').'</p>';
        echo '<div class="ui-table-wrap admin-bell__table"><table class="ui-table" aria-label="'.bs2_e($isPlanned ? $shown['schedule_name'] : 'District default bell periods').'">'
            .'<thead><tr><th scope="col">Period</th><th scope="col">Type</th><th scope="col">Time</th><th scope="col" class="admin-bell__num">Minutes</th></tr></thead><tbody>';
        foreach ($periods as $p) {
            $minutes = (int)round(((new DateTimeImmutable('2000-01-01 '.$p['ends_time']))->getTimestamp() - (new DateTimeImmutable('2000-01-01 '.$p['starts_time']))->getTimestamp()) / 60);
            // A planned change opens each period in Edit period (284:1892).
            $edit = $isPlanned ? bs2_href($url.'&schedule='.(int)$shown['schedule_id'].'&panel=bell-period&period='.(int)$p['period_id']) : null;
            $label = $edit !== null ? '<a href="'.bs2_e($edit).'">'.bs2_e($p['period_label']).'</a>' : bs2_e($p['period_label']);
            echo '<tr><th scope="row">'.$label.'</th><td>'.($p['period_kind'] === 'break' ? 'Break' : 'Lesson').'</td>'
                .'<td><span class="admin-bell__time">'.bs2_e(admin_bell_time($p['starts_time']).' to '.admin_bell_time($p['ends_time'])).'</span>'
                .'<small>'.bs2_e(bell_days_label((int)$p['weekdays'])).'</small></td><td class="admin-bell__num">'.$minutes.'</td></tr>';
        }
        echo '</tbody></table></div>';
        // Phones: Record items without chevrons (Notes 284:2759).
        echo '<ul class="admin-items admin-bell__items" aria-label="'.bs2_e($isPlanned ? $shown['schedule_name'] : 'District default bell periods').'">';
        foreach ($periods as $p) {
            $edit = $isPlanned ? bs2_href($url.'&schedule='.(int)$shown['schedule_id'].'&panel=bell-period&period='.(int)$p['period_id']) : null;
            echo '<li><strong>'.($edit !== null ? '<a href="'.bs2_e($edit).'">'.bs2_e($p['period_label']).'</a>' : bs2_e($p['period_label'])).'</strong><span>'.bs2_e(($p['period_kind'] === 'break' ? 'Break' : 'Lesson').' · '
                .admin_bell_time($p['starts_time']).' to '.admin_bell_time($p['ends_time'])).'</span>'
                .($sameDays === null ? '<span>'.bs2_e(bell_days_label((int)$p['weekdays'])).'</span>' : '').'</li>';
        }
        echo '</ul>';
        if ($isPlanned) {
            echo '<div class="admin-bell__actions">';
            ui_link_button(['href'=>$url.'&schedule='.(int)$shown['schedule_id'].'&panel=bell-cancel','label'=>'Cancel planned change','variant'=>'danger']);
            echo '</div>';
        }
    }
    if (!$isPlanned && $data['planned']) {
        ui_card_start(['title'=>'Planned change','sub'=>'The new bell periods start on their first day. Until then, the current ones stay in use.']);
        echo '<ul class="ui-list">';
        foreach ($data['planned'] as $schedule) {
            $n = count($data['periods'][(int)$schedule['schedule_id']] ?? []);
            ui_list_row(['title'=>$schedule['schedule_name'], 'detail'=>'Starts '.admin_bell_day((string)$schedule['effective_from']).' · '.$n.($n === 1 ? ' period' : ' periods'),
                'status'=>['kind'=>'info','label'=>'Planned'], 'href'=>$url.'&schedule='.(int)$schedule['schedule_id']]);
        }
        echo '</ul>';
        ui_card_end();
    }
    $registered = bell_authorization_mode() === 'registered';
    if (!$isPlanned && $registered) {
        ui_card_start(['title'=>'School exceptions','sub'=>'A school can keep its own bell periods for a set time. The district default applies again after the last day.']);
        if ($data['exceptions']) {
            echo '<ul class="ui-list">';
            foreach ($data['exceptions'] as $entry) {
                $started = $entry['valid_from'] <= $data['today'];
                ui_list_row(['title'=>$data['schools'][$entry['school_id']] ?? 'School',
                    'detail'=>'Own bell periods · '.academic_date_range((string)$entry['valid_from'], (string)$entry['valid_until']),
                    'status'=>$started ? ['kind'=>'success','label'=>'Current'] : ['kind'=>'info','label'=>'Planned'],
                    'href'=>$url.'&panel=bell-exception&authorization='.(int)$entry['authorization_id']]);
            }
            echo '</ul>';
        } else {
            echo '<p class="admin-bell__empty">No school has its own bell periods. Every school uses the district default.</p>';
        }
        echo '<div class="admin-bell__card-action">';
        ui_link_button(['href'=>$url.'&panel=bell-exception-add','label'=>'Add exception','variant'=>'secondary']);
        echo '</div>';
        ui_card_end();
    }
    echo '</div>';

    $text = static fn(mixed $value): string => is_string($value) ? $value : '';
    // A refused save reopens its panel; the reason is shown inside it, not behind it.
    $refused = static function () use ($error): void {
        if ($error !== null) {
            ui_alert(['kind'=>'error','title'=>'Not saved','text'=>$error]);
        }
    };
    $date = static function (string $id, string $name, string $label, string $value, string $hint = ''): void {
        echo '<div class="ui-field"><label class="ui-field__label" for="'.bs2_e($id).'">'.bs2_e($label).'</label>'
            .'<input class="ui-field__control" id="'.bs2_e($id).'" name="'.bs2_e($name).'" type="date" required value="'.bs2_e($value).'"'
            .($hint !== '' ? ' aria-describedby="'.bs2_e($id).'-hint"' : '').'>'
            .($hint !== '' ? '<p class="ui-field__hint" id="'.bs2_e($id).'-hint">'.bs2_e($hint).'</p>' : '').'</div>';
    };
    if ($panel === 'bell-plan' && !$data['planned']) {
        if ($data['current'] !== null) {
            // Plan a change (284:1772): Name, First day, Start from. Each period is then edited in Edit period.
            ui_dialog_start(['id'=>'bell-plan','title'=>'Plan a change','return'=>$url,'panel'=>true]);
            echo '<form method="post" action="'.bs2_e($url.'&panel=bell-plan').'" class="ui-sidepanel__form"><div class="ui-sidepanel__body admin-bell__form">';
            $hidden('district-bell-plan');
            $refused();
            ui_field(['id'=>'bell-plan-name','name'=>'schedule_name','label'=>'Name','required'=>true,'maxlength'=>60,'value'=>$text($values['schedule_name'] ?? null)]);
            $date('bell-plan-from', 'effective_from', 'First day', $text($values['effective_from'] ?? null), 'Schools without an exception use the new bell periods from this day.');
            ui_select(['id'=>'bell-plan-start','name'=>'start_from','label'=>'Start from','options'=>['current'=>'Current bell periods'],'selected'=>'current',
                'required'=>true,'hint'=>'You can change each period before the first day.']);
            echo '</div><div class="ui-sidepanel__actions">';
            ui_link_button(['href'=>$url,'label'=>'Cancel','variant'=>'secondary']);
            ui_button(['label'=>'Plan change','type'=>'submit']);
            echo '</div></form>';
            ui_dialog_end();
            echo '<script defer src="'.bs2_e(bs2_asset('js/bs2-portal.js')).'"></script>';
            return;
        }
        // No current district periods to start from: the first change is written with its periods here.
        $rows = is_array($values['periods'] ?? null) ? array_values($values['periods']) : [];
        $count = min(BELL_MAX_PERIODS, max(count($rows) + 2, 4));
        ui_dialog_start(['id'=>'bell-plan','title'=>'Plan a change','return'=>$url,'panel'=>true]);
        echo '<form method="post" action="'.bs2_e($url.'&panel=bell-plan').'" class="ui-sidepanel__form"><div class="ui-sidepanel__body admin-bell__form">';
        $hidden('district-bell-save');
        $refused();
        ui_field(['id'=>'bell-plan-name','name'=>'schedule_name','label'=>'Name','required'=>true,'maxlength'=>60,'value'=>$text($values['schedule_name'] ?? null)]);
        $date('bell-plan-from', 'effective_from', 'First day', $text($values['effective_from'] ?? null), 'Schools without an exception use the new bell periods from this day.');
        echo '<p class="admin-bell__note">There are no district bell periods yet, so fill in the first ones. Leave unused rows blank.</p>';
        for ($i = 0; $i < $count; ++$i) {
            $row = is_array($rows[$i] ?? null) ? $rows[$i] : [];
            $name = 'periods['.$i.']';
            $id = 'bell-period-'.$i;
            $days = is_array($row['days'] ?? null) ? array_map('strval', $row['days']) : [];
            echo '<fieldset class="admin-bell__period"><legend>Period '.($i + 1).'</legend>';
            echo '<div class="ui-sidepanel__pair">';
            ui_field(['id'=>$id.'-name','name'=>$name.'[name]','label'=>'Name','maxlength'=>32,'value'=>$text($row['name'] ?? null)]);
            ui_select(['id'=>$id.'-kind','name'=>$name.'[kind]','label'=>'Type','options'=>['lesson'=>'Lesson','break'=>'Break'],'selected'=>($row['kind'] ?? 'lesson') === 'break' ? 'break' : 'lesson']);
            echo '</div><div class="ui-sidepanel__pair">';
            foreach (['starts'=>'Starts','ends'=>'Ends'] as $key=>$label) {
                echo '<div class="ui-field"><label class="ui-field__label" for="'.$id.'-'.$key.'">'.$label.'</label>'
                    .'<input class="ui-field__control" id="'.$id.'-'.$key.'" name="'.$name.'['.$key.']" type="time" value="'.bs2_e($text($row[$key] ?? null)).'"></div>';
            }
            echo '</div><fieldset class="admin-bell__days"><legend>Days</legend>';
            foreach (BELL_DAY_NAMES as $weekday=>$label) {
                ui_checkbox(['id'=>$id.'-day-'.$weekday,'name'=>$name.'[days][]','value'=>(string)$weekday,'label'=>$label,
                    'checked'=>$row === [] || in_array((string)$weekday, $days, true)]);
            }
            echo '</fieldset></fieldset>';
        }
        echo '</div><div class="ui-sidepanel__actions">';
        ui_link_button(['href'=>$url,'label'=>'Cancel','variant'=>'secondary']);
        ui_button(['label'=>'Plan change','type'=>'submit']);
        echo '</div></form>';
        ui_dialog_end();
    } elseif ($panel === 'bell-period' && $isPlanned) {
        // Edit period (284:1892): Name, Type, Starts, Ends, Days.
        $periodId = auth_positive_id($_GET['period'] ?? null);
        $p = null;
        foreach ($data['periods'][(int)$shown['schedule_id']] ?? [] as $candidate) {
            if ((int)$candidate['period_id'] === $periodId) {
                $p = $candidate;
            }
        }
        if ($p !== null) {
            $back = $url.'&schedule='.(int)$shown['schedule_id'];
            $posted = $error !== null && ($values['action'] ?? null) === 'district-bell-period';
            $mask = $posted && is_string($values['days'] ?? null) && ctype_digit($values['days']) ? (int)$values['days'] : (int)$p['weekdays'];
            // Days: the common choices, plus the period's own days when they are another mix.
            $dayOptions = ['31'=>'Monday to Friday'];
            foreach (BELL_DAY_NAMES as $weekday=>$label) {
                $dayOptions[(string)(1 << ($weekday - 1))] = $label;
            }
            if (!isset($dayOptions[(string)$mask]) && $mask > 0) {
                $dayOptions[(string)$mask] = bell_days_label($mask);
            }
            ui_dialog_start(['id'=>'bell-period','title'=>'Edit period','return'=>$back,'panel'=>true]);
            echo '<form method="post" action="'.bs2_e($back.'&panel=bell-period&period='.(int)$p['period_id']).'" class="ui-sidepanel__form"><div class="ui-sidepanel__body admin-bell__form">';
            $hidden('district-bell-period', ['schedule'=>(int)$shown['schedule_id'], 'period'=>(int)$p['period_id']]);
            $refused();
            ui_field(['id'=>'bell-period-name','name'=>'name','label'=>'Name','required'=>true,'maxlength'=>32,
                'value'=>$posted ? $text($values['name'] ?? null) : (string)$p['period_label']]);
            $kind = $posted ? (($values['kind'] ?? '') === 'break' ? 'break' : 'lesson') : (string)$p['period_kind'];
            ui_select(['id'=>'bell-period-kind','name'=>'kind','label'=>'Type','options'=>['lesson'=>'Lesson','break'=>'Break'],'selected'=>$kind,'required'=>true]);
            echo '<div class="ui-sidepanel__pair">';
            foreach (['starts'=>['Starts','starts_time'],'ends'=>['Ends','ends_time']] as $key=>[$label,$column]) {
                $value = $posted ? $text($values[$key] ?? null) : substr((string)$p[$column], 0, 5);
                echo '<div class="ui-field"><label class="ui-field__label" for="bell-period-'.$key.'">'.$label.'</label>'
                    .'<input class="ui-field__control" id="bell-period-'.$key.'" name="'.$key.'" type="time" required value="'.bs2_e($value).'"></div>';
            }
            echo '</div>';
            ui_select(['id'=>'bell-period-days','name'=>'days','label'=>'Days','options'=>$dayOptions,'selected'=>(string)$mask,'required'=>true]);
            echo '</div><div class="ui-sidepanel__actions">';
            ui_link_button(['href'=>$back,'label'=>'Cancel','variant'=>'secondary']);
            ui_button(['label'=>'Save period','type'=>'submit']);
            echo '</div></form>';
            ui_dialog_end();
        }
    } elseif ($panel === 'bell-cancel' && $isPlanned) {
        $back = $url.'&schedule='.(int)$shown['schedule_id'];
        ui_dialog_start(['id'=>'bell-cancel','title'=>'Cancel '.$shown['schedule_name'].'?','return'=>$back,
            'text'=>'The current bell periods stay in use. Lessons that had moved to the new times move back.']);
        echo '<form method="post" action="'.bs2_e($back.'&panel=bell-cancel').'">';
        $hidden('district-bell-cancel', ['schedule'=>(int)$shown['schedule_id']]);
        echo '<div class="ui-dialog__actions">';
        ui_link_button(['href'=>$back,'label'=>'Keep planned change','variant'=>'secondary']);
        ui_button(['label'=>'Cancel planned change','type'=>'submit','variant'=>'danger']);
        echo '</div></form>';
        ui_dialog_end();
    } elseif ($panel === 'bell-exception-add' && $registered) {
        ui_dialog_start(['id'=>'bell-exception-add','title'=>'Add exception','return'=>$url,'panel'=>true]);
        echo '<form method="post" action="'.bs2_e($url.'&panel=bell-exception-add').'" class="ui-sidepanel__form"><div class="ui-sidepanel__body admin-bell__form">';
        ui_csrf_input('csrf', $token);
        echo '<input type="hidden" name="action" value="bell-authorization-issue">';
        $refused();
        ui_select(['id'=>'bell-exception-school','name'=>'school','label'=>'School','options'=>$data['schools'],
            'selected'=>auth_positive_id($values['school'] ?? null) ?? $school,'required'=>true]);
        echo '<div class="ui-sidepanel__pair">';
        $date('bell-exception-from', 'valid_from', 'First day', $text($values['valid_from'] ?? null));
        $date('bell-exception-until', 'valid_until', 'Last day', $text($values['valid_until'] ?? null));
        echo '</div>';
        // D-057: no reference or reason. The principal's save finds this exception by its days.
        echo '<p class="admin-bell__note">The principal can then plan the school’s own bell periods, starting on a day between these two.</p>';
        echo '</div><div class="ui-sidepanel__actions">';
        ui_link_button(['href'=>$url,'label'=>'Cancel','variant'=>'secondary']);
        ui_button(['label'=>'Add exception','type'=>'submit']);
        echo '</div></form>';
        ui_dialog_end();
    } elseif ($panel === 'bell-exception' && $registered) {
        $id = auth_positive_id($_GET['authorization'] ?? null);
        $entry = null;
        foreach ($data['exceptions'] as $candidate) {
            if ((int)$candidate['authorization_id'] === $id) {
                $entry = $candidate;
            }
        }
        if ($entry !== null) {
            $name = $data['schools'][$entry['school_id']] ?? 'School';
            $open = $entry['used_schedule_id'] === null;
            ui_dialog_start(['id'=>'bell-exception','title'=>$name,'return'=>$url,'panel'=>true]);
            echo '<div class="ui-sidepanel__form"><div class="ui-sidepanel__body admin-bell__form">';
            $refused();
            ui_facts(['Dates'=>academic_date_range((string)$entry['valid_from'], (string)$entry['valid_until']),
                'Own bell periods'=>$open ? 'Not set yet' : 'Set by the principal']);
            if ($open) {
                echo '<form method="post" action="'.bs2_e($url.'&panel=bell-exception&authorization='.(int)$entry['authorization_id']).'" id="bell-withdraw" class="admin-bell__form">';
                ui_csrf_input('csrf', $token);
                foreach (['school'=>(int)$entry['school_id'], 'action'=>'bell-authorization-revoke', 'authorization'=>(int)$entry['authorization_id']] as $key=>$value) {
                    echo '<input type="hidden" name="'.$key.'" value="'.bs2_e((string)$value).'">';
                }
                ui_textarea(['id'=>'bell-withdraw-reason','name'=>'reason','label'=>'Reason for ending it (optional)','maxlength'=>240]);
                echo '</form>';
            } else {
                echo '<p class="admin-bell__note">The principal has set the school’s own bell periods. They cancel them first, then you can end the exception.</p>';
            }
            echo '</div><div class="ui-sidepanel__actions">';
            ui_link_button(['href'=>$url,'label'=>'Close','variant'=>'secondary']);
            if ($open) {
                echo '<button class="ui-btn ui-btn--danger" type="submit" form="bell-withdraw"><span class="ui-btn__label">End exception</span></button>';
            }
            echo '</div></div>';
            ui_dialog_end();
        }
    }
    echo '<script defer src="'.bs2_e(bs2_asset('js/bs2-portal.js')).'"></script>';
}

/** Date fields send YYYY-MM-DD; the bell save rules read MM/DD/YYYY. Other values pass unchanged. */
function admin_bell_dates(array $input, array $keys): array
{
    foreach ($keys as $key) {
        $raw = is_string($input[$key] ?? null) ? trim($input[$key]) : null;
        $day = $raw !== null ? DateTimeImmutable::createFromFormat('!Y-m-d', $raw) : false;
        if ($day !== false && $day->format('Y-m-d') === $raw) {
            $input[$key] = $day->format('m/d/Y');
        }
    }
    return $input;
}
