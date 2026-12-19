<?php
declare(strict_types=1);

function admin_bell_view(PDO $db, int $school, string $url, bool $district, array $values): void
{
    if (!$district) {
        shell_state(['kind'=>'denied','title'=>'District grant required','text'=>'District bell periods require a verified district administration grant.']);
        return;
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
