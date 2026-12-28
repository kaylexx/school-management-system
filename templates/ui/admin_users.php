<?php
declare(strict_types=1);
if (!defined('BS2_TEMPLATE')) {
    http_response_code(404);
    exit;
}

$renderUserStatus = static function (array $row): void
{
    $chip = match (true) {
        (bool)$row['account_disabled'] => ['kind'=>'neutral','label'=>'Turned off','icon'=>'minus-circle'],
        isset($row['invitation_id']) => ['kind'=>'warning','label'=>'Invited'],
        !(bool)$row['email_verified'] => ['kind'=>'warning','label'=>'Verification pending'],
        default => ['kind'=>'success','label'=>'Active'],
    };
    ui_status($chip);
};

$renderUserAvatar = static function (array $row): void
{
    $initials = bs2_initials(trim($row['firstName'].' '.$row['surName']));
    echo '<span class="bs2-avatar" aria-hidden="true">'.bs2_e($initials).'</span>';
};
?>
<div class="users-screen">
<div hidden class="users-progress"><?php ui_state(['kind'=>'loading','title'=>'Loading users','text'=>'Fetching accounts.']); ?></div>
<?php if ($account === null): ?>
<form method="get" class="users-filter" action="<?= bs2_e($base) ?>" role="search">
    <input type="hidden" name="view" value="users">
    <?php if ($disabledOnly): ?><input type="hidden" name="status_filter" value="disabled"><?php endif; ?>
    <div class="users-search">
        <?php ui_field(['id'=>'admin-search','name'=>'q','label'=>'Search users','type'=>'search',
            'placeholder'=>'Name or email','value'=>$search,'maxlength'=>100]); ?>
        <button type="submit" aria-label="Search users"><?= bs2_icon_svg('search') ?></button>
    </div>
    <details class="users-filters" open>
        <summary>Filters <?= bs2_icon_svg('chevron-down') ?></summary>
        <div>
            <?php
            ui_select(['id'=>'admin-role','name'=>'role','label'=>'Role','options'=>[''=>'All roles']+$roleLabels,'selected'=>$filterRole]);
            ui_select(['id'=>'admin-school','name'=>'school','label'=>'School','options'=>[''=>'All schools']+$schools,
                'selected'=>$allSchools ? '' : (string)$school]);
            ?>
        </div>
    </details>
    <button class="users-apply" type="submit">Apply filters</button>
    <?php if ($search !== '' || $filterRole || !$allSchools || $disabledOnly): ?>
        <a href="<?= bs2_e($base.'?view=users') ?>">Clear filters</a>
    <?php endif; ?>
</form>
<?php endif; ?>
<?php if ($loadFailed): ?>
    <?php ui_state(['kind'=>'unavailable','title'=>'User list not available','text'=>'Try again in a few minutes.',
        'action'=>['href'=>$directoryUrl,'label'=>'Try again']]); ?>
<?php elseif (!$scope || ($account !== null && !$rows)): ?>
    <?php ui_state(['kind'=>'denied','title'=>'You cannot open this account','text'=>'It may not exist, or your account may not have access.',
        'action'=>['href'=>$base.'?view=users','label'=>'Back to users']]); ?>
<?php elseif (!$rows): ?>
    <?php ui_state(['kind'=>'empty','title'=>'No account matches','text'=>'Check the spelling or clear the filters.',
        'action'=>['href'=>$base.'?view=users','label'=>'Clear filters']]); ?>
<?php elseif ($account === null): ?>
    <?php $first = ($currentPage-1)*ADMIN_USERS_PAGE_SIZE+1; ?>
    <p class="users-range" role="status">Showing <?= $first ?>&ndash;<?= $first+count($rows)-1 ?> of <?= $total ?> <?= $total===1?'account':'accounts' ?></p>
    <div class="users-table">
        <table aria-label="Users">
            <thead><tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">School</th>
                <th scope="col"><span class="users-visually-hidden">Status</span></th><th scope="col">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row):
                $name = trim($row['firstName'].' '.$row['surName']) ?: $row['email'];
                $schoolId = (int)$row['school_id'];
                $schoolName = $schools[$schoolId];
                $roleName = $roleLabels[(int)$row['categoryID']];
                $open = $directoryUrl.($currentPage>1?'&page='.$currentPage:'').'&school='.$schoolId.'&account='.(int)$row['userID'];
            ?>
                <tr>
                    <th scope="row"><div class="users-identity">
                        <?php $renderUserAvatar($row); ?>
                        <span><strong><?= bs2_e($name) ?></strong><small><?= bs2_e($row['email']) ?></small>
                            <span class="users-mobile"><?= bs2_e($roleName.' · '.$schoolName) ?></span></span>
                    </div></th>
                    <td><?= bs2_e($roleName) ?></td><td><?= bs2_e($schoolName) ?></td>
                    <td><?php $renderUserStatus($row); ?></td>
                    <td><a href="<?= bs2_e($open) ?>" aria-label="<?= bs2_e('Open '.$name) ?>"><span>Open</span><span class="users-mobile"><?= bs2_icon_svg('chevron-right',null,16) ?></span></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <nav class="users-pager" aria-label="User directory pages">
        <span>Page <?= $currentPage ?> of <?= $lastPage ?></span>
        <?php foreach ([-1=>'Previous page',1=>'Next page'] as $step=>$label):
            $next = $currentPage+$step;
            $icon = bs2_icon_svg($step<0?'chevron-left':'chevron-right');
            if ($next < 1 || $next > $lastPage): ?>
                <button disabled aria-label="<?= $label ?>"><?= $icon ?></button>
            <?php else: ?>
                <a href="<?= bs2_e($pagerUrl.'&page='.$next) ?>" aria-label="<?= $label ?>"><?= $icon ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>
</div>