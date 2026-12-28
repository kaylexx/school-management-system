<?php
declare(strict_types=1);

defined('BS2_TEMPLATE') || exit;
?>
<?php if ($success || $error !== null): ?>
  <div class="password-result" tabindex="-1" autofocus>
    <?php if ($success) {
        ui_alert(['kind'=>'success','title'=>'Password changed','text'=>'Use the new password the next time you sign in.']);
    } elseif ($failed) { ?>
      <div role="alert">
        <?php ui_state(['kind'=>'error','title'=>'Password not changed','text'=>'We could not save it. Your old password still works.']); ?>
        <?php ui_link_button(['href'=>$url,'label'=>'Try again','variant'=>'secondary']); ?>
      </div>
    <?php } else {
        ui_alert(['kind'=>'error','title'=>$resultTitle,'text'=>$error]);
    } ?>
  </div>
<?php endif; ?>
<div class="password-layout">
  <section class="password-card">
    <h2>Choose a new password</h2>
    <form class="password-form" method="post" action="<?= bs2_e($url) ?>" novalidate>
      <?php
      ui_csrf_input('csrf', account_csrf_token('admin-own-password'));
      ui_field(['id'=>'current_password','label'=>'Current password','type'=>'password','required'=>true,
          'autocomplete'=>'current-password','placeholder'=>'Enter your current password','error'=>$errors['current_password'] ?? null]);
      ?>
      <div class="password-pair">
        <?php
        ui_field(['id'=>'password','label'=>'New password','type'=>'password','required'=>true,
            'autocomplete'=>'new-password','placeholder'=>'Enter a new password','hint'=>'8 to 72 characters','error'=>$errors['password'] ?? null]);
        ui_field(['id'=>'confirm_password','label'=>'New password again','type'=>'password','required'=>true,
            'autocomplete'=>'new-password','placeholder'=>'Enter it once more','error'=>$errors['confirm_password'] ?? null]);
        ?>
      </div>
      <?php ui_button(['label'=>'Change password','type'=>'submit']); ?>
    </form>
  </section>
  <aside class="password-side">
    <section class="password-card">
      <h2>After the change</h2>
      <p>Other devices are signed out. You stay signed in here.</p>
    </section>
    <section class="password-card">
      <h2>Sign out</h2>
      <p>Sign out when you use a shared computer.</p>
      <form method="post" action="<?= bs2_e($signOut['action']) ?>">
        <?php ui_csrf_input('csrf', $signOut['csrf_token']); ?>
        <?php ui_button(['label'=>'Sign out','variant'=>'secondary','type'=>'submit']); ?>
      </form>
    </section>
  </aside>
</div>
