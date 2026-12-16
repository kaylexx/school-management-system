<?php
declare(strict_types=1);
// @public — W-02 Help (Batch V2-03). Static page: no session, no database, no outside request.

const BS2_PUBLIC_PAGE = true;
require __DIR__ . '/templates/public/site.php';

ps_methods();
ps_components();

$contact = ps_contact();
$accountsOpen = ps_accounts_open();
$recovery = ps_url('staff_recovery');

/* "I cannot sign in": one card per kind of account (W-02). The parent card names the office phone
   only when it is known; the staff card offers the reset only when recovery is enabled (PR-04, PR-07).
   Until then staff are sent to the school office, which is true today (deviation D3 in the review note). */
$phone = $contact['phone'] !== '' ? $contact['phone'] . ($contact['example'] ? ' (example)' : '') : '';
$people = [
    ['route-people.svg', 'Parents and guardians', $phone !== ''
        ? "Call the school office on $phone. They can help with a forgotten password."
        : 'Call the school office. They can help with a forgotten password.'],
    ['route-cap.svg', 'Students', 'Ask your teacher or the school office. They can help with your account.'],
    ['route-building.svg', 'School staff', $recovery !== null
        ? 'Reset your password with a code. We send it to your confirmed email address.'
        : 'Ask the school office. They can help you sign in again.'],
];

/* "What do you want to do?": only destinations that can be opened. "Get an account" leads to the
   Accounts section of the homepage, which exists only while an account route is enabled. */
$tasks = [];
if ($accountsOpen) {
    $tasks[] = ['user', 'Get an account', 'Parents, students and invited staff.', ps_base() . '/#accounts'];
}
if (($url = ps_url('email_code')) !== null) {
    $tasks[] = ['message', 'Enter a code from an email', 'To confirm your email address.', $url];
}
if (($url = ps_url('staff_activation')) !== null) {
    $tasks[] = ['lock', 'Activate a staff account', 'You need the invitation from your school.', $url];
}

$details = array_filter([
    'Phone' => $contact['phone'],
    'Email' => $contact['email'],
    'Address' => $contact['address'],
    'Office hours' => $contact['hours'],
], static fn (string $v): bool => $v !== '');

/* Common questions: only those with an approved answer. "The code did not arrive" belongs to
   registration and is shown only while an account route is enabled. */
$questions = [];
if ($accountsOpen) {
    $questions[] = ['The code did not arrive. What can I do?',
        'Look in your spam folder first. Then ask for a new code on the same page. The old code stops working. If nothing arrives, call the school office.'];
}

ps_page_start('Help: Baltimore Schools', 'Find out who can help you, and what to do first.', '', true);
ps_header(false, true);
?>
<main id="main" tabindex="-1">
<?php ps_title_band('Help', 'Find out who can help you, and what to do first.'); ?>

  <section class="ps-section ps-section--canvas" aria-labelledby="cannot-sign-in">
    <div class="ps-wrap ps-stack">
      <div class="ps-heading">
        <?php ps_label('label-key.svg', 'Sign in'); ?>
        <h2 id="cannot-sign-in" class="ps-title ps-display">I cannot sign in</h2>
        <p class="ps-lead">Start with the help for your kind of account.</p>
      </div>
      <ul class="ps-helpcards">
<?php foreach ($people as $i => [$icon, $title, $text]): ?>
        <li class="ps-helpcard">
          <img src="<?= ps_e(ps_asset('icons/' . $icon)) ?>" alt="" width="24" height="24">
          <h3 class="ps-display"><?= ps_e($title) ?></h3>
          <p><?= ps_e($text) ?></p>
<?php if ($i === 2 && $recovery !== null): ?>
          <a class="ps-btn ps-btn--primary ps-btn--medium" href="<?= ps_e($recovery) ?>">Reset staff password</a>
<?php endif; ?>
        </li>
<?php endforeach; ?>
      </ul>
    </div>
  </section>

  <section class="ps-section" aria-label="Other help">
    <div class="ps-wrap ps-split<?= $tasks === [] ? ' ps-split--single' : '' ?>">
<?php if ($tasks !== []): ?>
      <div class="ps-split__col">
        <h2 class="ps-title ps-title--sub ps-display">What do you want to do?</h2>
        <ul class="ps-routes">
<?php foreach ($tasks as [$icon, $title, $text, $href]): ?>
          <li>
            <a class="ps-route" href="<?= ps_e($href) ?>">
              <span class="ps-route__tile ps-route__tile--icon"><?= bs2_icon_svg($icon, null, 24) ?></span>
              <span class="ps-route__words">
                <span class="ps-route__title ps-display"><?= ps_e($title) ?></span>
                <span class="ps-route__text"><?= ps_e($text) ?></span>
              </span>
              <img class="ps-route__arrow" src="<?= ps_e(ps_asset('icons/arrow-right.svg')) ?>" alt="" width="20" height="20">
            </a>
          </li>
<?php endforeach; ?>
        </ul>
      </div>
<?php endif; ?>
      <div class="ps-split__col">
        <h2 id="contact" class="ps-title ps-title--sub ps-display">Contact the school office</h2>
<?php if ($contact['example']): ?>
        <?php ui_alert(['kind' => 'warning', 'title' => 'Example contact details', 'text' => 'The school must give the real details before the website is published.']); ?>
<?php endif; ?>
<?php if ($details !== []): ?>
        <dl class="ps-keyvalue">
<?php foreach ($details as $label => $value): ?>
          <div><dt><?= ps_e($label) ?></dt><dd><?= ps_e($value) ?></dd></div>
<?php endforeach; ?>
        </dl>
<?php endif; ?>
        <p class="ps-muted">Have these ready: your name, the email address of your account and, for parents, the student ID. Never tell anyone your password or a code.</p>
      </div>
    </div>
  </section>

<?php if ($questions !== []): ?>
  <section class="ps-section ps-section--canvas" aria-labelledby="common-questions">
    <div class="ps-wrap ps-stack">
      <h2 id="common-questions" class="ps-title ps-title--sub ps-display">Common questions</h2>
      <div class="ps-faq">
<?php foreach ($questions as $n => [$q, $answer]): ?>
        <details<?= $n === 0 ? ' open' : '' ?>>
          <summary>
            <h3 class="ps-display"><?= ps_e($q) ?></h3>
            <img class="ps-faq__closed" src="<?= ps_e(ps_asset('icons/plus.svg')) ?>" alt="" width="20" height="20">
            <img class="ps-faq__open" src="<?= ps_e(ps_asset('icons/minus-on-dark.svg')) ?>" alt="" width="20" height="20">
          </summary>
          <p class="ps-faq__answer"><?= ps_e($answer) ?></p>
        </details>
<?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>
</main>
<?php
ps_footer(false);
ps_page_end();
