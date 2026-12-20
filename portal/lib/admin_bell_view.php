<?php
declare(strict_types=1);

function admin_bell_view(PDO $db, int $school, string $url, bool $district, array $values): void
{
    if (!$district) {
        shell_state(['kind'=>'denied','title'=>'District grant required','text'=>'District bell periods require a verified district administration grant.']);
        return;
    }
    $planned = array_filter(bell_planned($db,$school,timetable_today()),static fn(array $schedule): bool =>
        $schedule['school_id'] === null);
    if ($planned) {
        ?>
        <section class="academic-panel" aria-labelledby="district-planned">
            <h2 id="district-planned">Planned district changes</h2>
            <?php foreach ($planned as $schedule): ?>
                <details>
                    <summary><?= bs2_e($schedule['schedule_name'].' ? '.$schedule['effective_from']) ?></summary>
                    <form method="post" action="<?= bs2_e($url) ?>">
                        <input type="hidden" name="school" value="<?= $school ?>">
                        <input type="hidden" name="action" value="district-bell-cancel">
                        <input type="hidden" name="schedule" value="<?= (int)$schedule['schedule_id'] ?>">
                        <?php ui_csrf_input('csrf',account_csrf_token('academic-setup')); ?>
                        <?php ui_button(['label'=>'Cancel planned district change','type'=>'submit','variant'=>'secondary']); ?>
                    </form>
                </details>
            <?php endforeach; ?>
        </section>
        <?php
    }
    $text = static fn(mixed $value): string => is_string($value) ? bs2_e($value) : '';
    $periods = is_array($values['periods'] ?? null) ? array_values($values['periods']) : [];
    ?>
    <section class="academic-panel" aria-labelledby="bell-title">
        <h2 id="bell-title">District default bell periods</h2>
        <p>Set the default lesson and break times. Approved school-specific schedules retain precedence.</p>
        <form method="post" action="<?= bs2_e($url) ?>">
            <input type="hidden" name="school" value="<?= $school ?>">
            <input type="hidden" name="action" value="district-bell-save">
            <input type="hidden" name="csrf" value="<?= bs2_e(account_csrf_token('academic-setup')) ?>">
            <p><label>Schedule name <input name="schedule_name" maxlength="60" required value="<?= $text($values['schedule_name'] ?? null) ?>"></label></p>
            <p><label>First day (MM/DD/YYYY) <input name="effective_from" required value="<?= $text($values['effective_from'] ?? null) ?>"></label></p>
            <p>Fill in the periods you need. Leave unused period rows blank.</p>
            <?php for ($i = 0; $i < BELL_MAX_PERIODS; ++$i):
                $row = is_array($periods[$i] ?? null) ? $periods[$i] : [];
                $name = 'periods['.$i.']';
                $days = is_array($row['days'] ?? null) ? $row['days'] : []; ?>
                <details<?= $i === 0 || $row !== [] ? ' open' : '' ?>>
                    <summary>Period <?= $i + 1 ?></summary>
                    <p><label>Name <input name="<?= $name ?>[name]" maxlength="32" value="<?= $text($row['name'] ?? null) ?>"></label></p>
                    <p><label>Type <select name="<?= $name ?>[kind]">
                        <option value="lesson">Lesson</option><option value="break"<?= ($row['kind'] ?? null) === 'break' ? ' selected' : '' ?>>Break</option>
                    </select></label></p>
                    <p><label>Starts <input type="time" name="<?= $name ?>[starts]" value="<?= $text($row['starts'] ?? null) ?>"></label>
                    <label>Ends <input type="time" name="<?= $name ?>[ends]" value="<?= $text($row['ends'] ?? null) ?>"></label></p>
                    <fieldset><legend>Days</legend>
                        <?php foreach (BELL_DAY_NAMES as $weekday=>$label): ?>
                        <label><input type="checkbox" name="<?= $name ?>[days][]" value="<?= $weekday ?>"<?= in_array((string)$weekday,$days,true) ? ' checked' : '' ?>> <?= bs2_e($label) ?></label>
                        <?php endforeach; ?>
                    </fieldset>
                </details>
            <?php endfor; ?>
            <?php ui_button(['label'=>'Save district schedule','type'=>'submit']); ?>
        </form>
    </section>
    <?php
}


function admin_bell_authorizations(PDO $db, int $school, string $url): void
{
    $token = bs2_e(account_csrf_token('academic-setup'));
    $authorizations = bell_school_authorizations($db,$school);
    ?>
    <section class="academic-panel" aria-labelledby="bell-authorization-title">
        <h2 id="bell-authorization-title">School bell-period authorizations</h2>
        <form method="post" action="<?= bs2_e($url) ?>">
            <input type="hidden" name="school" value="<?= $school ?>">
            <input type="hidden" name="action" value="bell-authorization-issue">
            <input type="hidden" name="csrf" value="<?= $token ?>">
            <p><label>District reference <input name="reference" maxlength="96" required></label></p>
            <p><label>First day (MM/DD/YYYY) <input name="valid_from" required></label></p>
            <p><label>Last day (MM/DD/YYYY) <input name="valid_until" required></label></p>
            <p><label>Reason <textarea name="reason" maxlength="240" required></textarea></label></p>
            <?php ui_button(['label'=>'Issue authorization','type'=>'submit']); ?>
        </form>
        <?php if (!$authorizations): ?><p>No open authorizations for this school.</p><?php endif; ?>
        <?php foreach ($authorizations as $entry): ?>
            <details>
                <summary><?= bs2_e($entry['reference'].' ? '.$entry['valid_from'].' to '.$entry['valid_until']) ?></summary>
                <p><?= bs2_e($entry['reason']) ?></p>
                <form method="post" action="<?= bs2_e($url) ?>">
                    <input type="hidden" name="school" value="<?= $school ?>">
                    <input type="hidden" name="action" value="bell-authorization-revoke">
                    <input type="hidden" name="csrf" value="<?= $token ?>">
                    <input type="hidden" name="authorization" value="<?= (int)$entry['authorization_id'] ?>">
                    <p><label>Withdrawal reason <textarea name="reason" maxlength="240" required></textarea></label></p>
                    <?php ui_button(['label'=>'Revoke authorization','type'=>'submit','variant'=>'secondary']); ?>
                </form>
            </details>
        <?php endforeach; ?>
    </section>
    <?php
}
