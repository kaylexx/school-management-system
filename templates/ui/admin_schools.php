<?php
declare(strict_types=1);

if (!defined('BS2_TEMPLATE')) {
    http_response_code(404);
    exit;
}
?>
<div class="schools-page">
    <form class="school-search" action="<?= bs2_e($base) ?>" method="get" role="search">
        <input type="hidden" name="view" value="schools">
        <?php ui_field(['id'=>'school-search','name'=>'q','label'=>'Search schools','type'=>'search',
            'placeholder'=>'Name','value'=>$search,'maxlength'=>100]); ?>
        <button type="submit" aria-label="Search schools"><?= bs2_icon_svg('search') ?></button>
    </form>
    <div class="school-loading" hidden><?php ui_state(['kind'=>'loading','title'=>'Loading schools','text'=>'Fetching the list.']); ?></div>
    <?php if ($listFailed): ?>
        <?php ui_state(['kind'=>'unavailable','title'=>'School list not available','text'=>'Try again in a few minutes.',
            'action'=>['label'=>'Try again','href'=>$directory]]); ?>
    <?php elseif (!$records): ?>
        <?php if ($search !== '') {
            ui_state(['kind'=>'empty','title'=>'No schools match','text'=>'Check the spelling or clear the search.',
                'action'=>['label'=>'Clear search','href'=>$base.'?view=schools']]);
        } else {
            ui_state(['kind'=>'empty','title'=>'No schools yet','text'=>$mayRegister ? 'Add the first school.' : 'A verified school grant is needed to manage schools.']);
        } ?>
    <?php else: ?>
        <div class="school-count" role="status">
            <span><?= count($records) ?> <?= count($records)===1 ? 'school':'schools' ?></span>
            <?php if ($search !== ''): ?><a href="<?= bs2_e($base.'?view=schools') ?>">Clear search</a><?php endif; ?>
        </div>
        <div class="schools-table">
            <table aria-label="Schools">
                <thead><tr><?php foreach (['School','Principal','Phone','Accounts','Status','Actions'] as $column): ?>
                    <th scope="col"><?= $column ?></th>
                <?php endforeach; ?></tr></thead>
                <tbody>
                <?php foreach ($records as $item):
                    $principal = $item['principal'] ?: 'No principal';
                    $phone = $item['phone'] ?: 'Not provided';
                    $open = $directory.'&school='.$item['id'].'&panel=edit-school';
                    $status = match (true) {
                        $item['review'] => 'Review appointments',
                        !$item['principal'] => 'Needs a principal',
                        $item['draft'] => 'Unconfirmed details',
                        default => 'Complete',
                    };
                    ?>
                    <tr>
                        <th scope="row">
                            <strong><?= bs2_e($item['name']) ?></strong>
                            <small><?= bs2_e($item['address']) ?></small>
                            <span class="school-mobile"><?= bs2_e($principal.' · '.$phone) ?></span>
                        </th>
                        <td><?= bs2_e($principal) ?></td>
                        <td><?= bs2_e($phone) ?></td>
                        <td><?= (int)$item['count'] ?></td>
                        <td><?php ui_status(['kind'=>$status==='Complete'?'success':'warning','label'=>$status]); ?></td>
                        <td><a href="<?= bs2_e($open) ?>" aria-label="<?= bs2_e('Open '.$item['name']) ?>">
                            <span>Open</span><?= bs2_icon_svg('chevron-right',null,16) ?>
                        </a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if ($panelData && $scope):
        $create = $panel === 'add-school';
        $values = $panelData['values'];
        $identity = $panelData['identity'];
        $previous = $panelData['previous'];
        $options = $panelData['principals'];
        $label = $create ? 'Add school' : 'Save school';
        $formUrl = $url.'&panel='.$panel.$searchQuery;
        ui_dialog_start(['id'=>'school-editor','title'=>$create ? 'Add school' : 'Edit school','return'=>$directory,'panel'=>true]);
        admin_school_post($formUrl,$school,$create?'school-register':'school-save',['previous'=>$previous],'ui-sidepanel__form');
        echo '<div class="ui-sidepanel__body">';
        if ($error) {
            ui_alert(['kind'=>'error','title'=>'School not saved','text'=>$error]);
        }
        if (!$create) {
            ui_link_button(['label'=>'Grading scale','href'=>$url.'&scale=district','variant'=>'secondary']);
        }
        if ($panelData['conflict']) {
            ui_alert(['kind'=>'warning','title'=>'Review principal assignments','text'=>'Resolve the overlapping assignments before changing the principal.']);
        }
        if (!$identity) {
            ui_alert(['kind'=>'info','title'=>'School identity is read-only','text'=>'A verified district administrator handles name, address and principal changes.']);
        }
        $field = static function (string $key,string $label,array $extra=[]) use ($values): void {
            $posted = $_POST[$key] ?? null;
            if (!empty($extra['readonly'])) {
                echo '<input type="hidden" name="'.bs2_e($key).'" value="'.bs2_e($values[$key]).'">';
                ui_facts([$label=>$values[$key]]);
                return;
            }
            ui_field(['id'=>'office-'.$key,'name'=>$key,'label'=>$label,
                'value'=>is_string($posted) ? $posted : ($values[$key] ?? '')]+$extra);
        };
        ?>
        <div class="school-fields">
            <?php
            $field('name','School name',['required'=>true,'maxlength'=>255,'readonly'=>!$identity]);
            if ($identity && !$panelData['conflict']) {
                $choices = $previous ? $options : ['0'=>'Choose']+$options;
                ui_select(['id'=>'office-principal','name'=>'principal','label'=>'Principal (optional)',
                    'options'=>$choices,'selected'=>isset($_POST['principal']) && is_string($_POST['principal']) ? $_POST['principal'] : (string)$values['principal']]);
            } else {
                echo '<input type="hidden" name="principal" value="'.$previous.'">';
                ui_facts(['Principal'=>$options[$previous] ?? 'No principal']);
            }
            $field('address','Address',['maxlength'=>255,'required'=>true,'readonly'=>!$identity]);
            $field('phone','Phone number',['type'=>'tel','maxlength'=>30,'required'=>true]);
            $field('fax','Fax number (optional)',['type'=>'tel','maxlength'=>30]);
            $field('email','Email address',['type'=>'email','maxlength'=>254,'required'=>true]);
            $field('hours','Office hours',['maxlength'=>120,'required'=>true]);
            $field('website','Web address (optional)',['type'=>'url','maxlength'=>255,'placeholder'=>'https://']);
            $confirmed = is_string($_POST['confirmed_on'] ?? null) ? $_POST['confirmed_on'] : $values['confirmed_on'];
            ?>
            <label class="ui-field" for="office-confirmed_on">
                <span class="ui-field__label">Details confirmed on</span>
                <input class="ui-field__control" id="office-confirmed_on" type="date" name="confirmed_on"
                    value="<?= bs2_e($confirmed) ?>" max="<?= date('Y-m-d') ?>" aria-describedby="office-confirmation-hint">
                <small id="office-confirmation-hint">Leave empty until the school has confirmed them.</small>
            </label>
            <?php
            ?>
        </div>
        <?php if ($identity): ?>
            <fieldset class="school-verify">
                <legend>District verification</legend>
                <p>Required for new schools and changes to the name, address or principal.</p>
                <?php $field('approval','District evidence reference',['maxlength'=>96,'required'=>$create]);
                ui_checkbox(['id'=>'profile-confirm','name'=>'confirm','label'=>'I verified the district record and confirm this change.','required'=>$create]); ?>
            </fieldset>
        <?php endif; ?>
        <?php if ($create): ?>
            <p>The school needs a separate verified grant before an administrator can manage it or confirm its principal.</p>
        <?php elseif (!$values['confirmed_on']): ?>
            <p>Only previously confirmed contact details can appear on the public website.</p>
        <?php endif; ?>
        </div>
        <div class="ui-sidepanel__actions">
            <?php ui_link_button(['label'=>'Cancel','href'=>$directory,'variant'=>'secondary']);
            ui_button(['type'=>'submit','label'=>$label]); ?>
        </div>
        </form>
        <?php ui_dialog_end(); ?>
    <?php endif; ?>
</div>
