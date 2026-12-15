<?php
declare(strict_types=1);
// @public — W-01 Homepage (Batch V2-01). Static page: no session, no database, no outside request.

const BS2_PUBLIC_PAGE = true;
require __DIR__ . '/templates/public/site.php';

if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    exit;
}

$signIn = ps_url('sign_in');
$accountsOpen = ps_accounts_open();
$help = ps_url('help');

/** A photo in a fixed box. Width and height are the file's own size; the box decides the shape. */
function ps_photo(string $file, string $alt, int $w, int $h, string $class = '', bool $eager = false): void
{
    echo '<div class="ps-photo' . ($class !== '' ? ' ' . ps_e($class) : '') . '">'
        . '<img src="' . ps_e(ps_asset('img/' . $file)) . '" alt="' . ps_e($alt) . '" width="' . $w . '" height="' . $h . '"'
        . ($eager ? ' fetchpriority="high"' : ' loading="lazy"') . ' decoding="async"></div>';
}

function ps_label(string $icon, string $text): void
{
    echo '<p class="ps-label"><img src="' . ps_e(ps_asset('icons/' . $icon)) . '" alt="" width="16" height="16">' . ps_e($text) . '</p>';
}

/* Questions. Only questions with an approved answer are shown (see V2-01 handoff exceptions).
   The answer to "The code did not arrive" is the approved W-02 answer; it belongs to registration. */
$questions = [
    ['Who can have an account?', 'Parents and guardians, students, and school staff. Staff accounts start with an invitation from the school. Nobody can create a staff account on this website.', true],
    ['Who can see my child’s information?', null, true],
    ['I forgot my password. What now?', null, true],
    ['Does it work on a phone?', null, true],
    ['The code did not arrive. What can I do?', 'Look in your spam folder first. Then ask for a new code on the same page. The old code stops working. If nothing arrives, call the school office.', $accountsOpen],
];

ps_page_start(
    'Baltimore Schools: one clear place for the school day',
    'Baltimore Schools connects school offices, teachers, parents and students. Attendance, grades and assignments are in one account.'
);
?>
<?php ps_header(true, false); ?>
<main id="main" tabindex="-1">
<div class="ps-hero">
  <div class="ps-hero__media">
    <img src="<?= ps_e(ps_asset('img/hero.jpg')) ?>" alt="" width="1536" height="864" fetchpriority="high" decoding="async">
  </div>
  <div class="ps-wrap ps-hero__body">
    <div class="ps-hero__text">
      <h1 class="ps-hero-title ps-hero__title ps-display"><span class="ps-hero__line">One clear place</span> <span class="ps-hero__line">for the school day</span></h1>
      <p class="ps-hero__intro">Baltimore Schools connects school offices, teachers, parents and students. Attendance, grades and assignments are in one account.</p>
      <div class="ps-actions ps-actions--stack ps-on-dark">
<?php if ($signIn !== null): ?>
        <a class="ps-btn ps-btn--secondary" href="<?= ps_e($signIn) ?>">Sign in</a>
<?php endif; ?>
<?php if ($accountsOpen): ?>
        <a class="ps-btn ps-btn--on-dark" href="#accounts">Get an account</a>
<?php endif; ?>
      </div>
    </div>
  </div>
</div>

  <div class="ps-wrap ps-audience">
    <h2 class="ps-visually-hidden">Who uses Baltimore Schools</h2>
    <ul class="ps-cards ps-cards--three">
      <li class="ps-card">
        <img src="<?= ps_e(ps_asset('icons/building-36.svg')) ?>" alt="" width="36" height="36">
        <h3 class="ps-display">School offices</h3>
        <p>Manage accounts, classes and requests from families.</p>
      </li>
      <li class="ps-card">
        <img src="<?= ps_e(ps_asset('icons/book-36.svg')) ?>" alt="" width="36" height="36">
        <h3 class="ps-display">Teachers</h3>
        <p>Mark attendance, give assignments and enter grades.</p>
      </li>
      <li class="ps-card">
        <img src="<?= ps_e(ps_asset('icons/people-36.svg')) ?>" alt="" width="36" height="36">
        <h3 class="ps-display">Parents and students</h3>
        <p>Follow attendance, grades and assignments.</p>
      </li>
    </ul>
  </div>

  <section class="ps-section ps-about" id="about" aria-labelledby="about-title">
    <div class="ps-wrap ps-about__grid">
      <div class="ps-about__first">
        <div class="ps-heading">
          <?php ps_label('label-school.svg', 'About'); ?>
          <h2 class="ps-title ps-display" id="about-title">Everyone works from the same record</h2>
          <p class="ps-lead">Baltimore Schools is the school management system for school offices, teachers, parents and students. Everyone signs in to one website and sees only what belongs to them.</p>
        </div>
        <?php ps_photo('about-work.jpg', 'Students working together at a library table', 1280, 960, 'ps-about__photo-work'); ?>
      </div>
      <div class="ps-about__second">
        <?php ps_photo('about-tall.jpg', 'A teacher with two students at a science table', 960, 1280, 'ps-about__photo-tall'); ?>
        <div class="ps-facts">
          <div class="ps-fact">
            <h3 class="ps-display">For schools</h3>
            <p>One list of accounts, classes and subjects. Each school sees only its own.</p>
          </div>
          <div class="ps-fact">
            <h3 class="ps-display">For families</h3>
            <p>The same record that the teacher saved, in plain words.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="ps-section ps-section--feature ps-what ps-on-dark" id="what-you-can-do" aria-labelledby="what-title">
    <div class="ps-wrap">
      <div class="ps-heading ps-heading--center">
        <?php ps_label('label-check-on-dark.svg', 'What you can do'); ?>
        <h2 class="ps-title ps-display" id="what-title">The school day, step by step</h2>
        <p class="ps-lead">Three parts of the day that everyone asks about.</p>
      </div>
      <ul class="ps-cards ps-cards--three">
        <li class="ps-card ps-card--feature">
          <img src="<?= ps_e(ps_asset('icons/calendar-check-36.svg')) ?>" alt="" width="36" height="36">
          <h3 class="ps-display">Attendance</h3>
          <p>Teachers mark each lesson. A student is Present, Late or Absent, and families see the same word.</p>
        </li>
        <li class="ps-card ps-card--feature">
          <img src="<?= ps_e(ps_asset('icons/note-36.svg')) ?>" alt="" width="36" height="36">
          <h3 class="ps-display">Assignments and grades</h3>
          <p>Teachers give assignments and enter points. Students see what is due and what is graded.</p>
        </li>
        <li class="ps-card ps-card--feature">
          <img src="<?= ps_e(ps_asset('icons/lock-36.svg')) ?>" alt="" width="36" height="36">
          <h3 class="ps-display">Family access</h3>
          <p>A parent sees a child only after the school has approved the request.</p>
        </li>
      </ul>
    </div>
  </section>

<?php if ($accountsOpen): ?>
  <section class="ps-accounts" id="accounts" aria-labelledby="accounts-title">
    <?php ps_photo('family.jpg', 'A parent and a child looking at a laptop together', 1280, 1024, 'ps-accounts__photo'); ?>
    <div class="ps-accounts__body">
      <div class="ps-heading">
        <?php ps_label('label-key.svg', 'Accounts'); ?>
        <h2 class="ps-title ps-display" id="accounts-title">Get the right account</h2>
        <p class="ps-lead">Choose who you are. You need an email address that you can open now.</p>
      </div>
      <ul class="ps-routes">
<?php foreach ([
    ['parent_account', 'route-people.svg', 'Parent or guardian', 'Create an account with your child’s student ID.'],
    ['student_account', 'route-cap.svg', 'Student', 'Create an account. The school confirms your place.'],
    ['staff_activation', 'route-building.svg', 'School staff', 'Activate the account from your invitation.'],
] as [$key, $icon, $title, $text]):
    if (($url = ps_url($key)) === null) {
        continue;
    } ?>
        <li>
          <a class="ps-route" href="<?= ps_e($url) ?>">
            <span class="ps-route__tile"><img src="<?= ps_e(ps_asset('icons/' . $icon)) ?>" alt="" width="24" height="24"></span>
            <span class="ps-route__words">
              <span class="ps-route__title ps-display"><?= ps_e($title) ?></span>
              <span class="ps-route__text"><?= ps_e($text) ?></span>
            </span>
            <img class="ps-route__arrow" src="<?= ps_e(ps_asset('icons/arrow-right.svg')) ?>" alt="" width="20" height="20">
          </a>
        </li>
<?php endforeach; ?>
      </ul>
<?php if ($signIn !== null): ?>
      <div class="ps-existing">
        <p>Already have an account?</p>
        <a class="ps-btn ps-btn--primary" href="<?= ps_e($signIn) ?>">Sign in</a>
      </div>
<?php endif; ?>
    </div>
  </section>
<?php endif; ?>

  <section class="ps-section ps-who" aria-labelledby="who-title">
    <div class="ps-wrap">
      <div class="ps-heading ps-heading--center">
        <?php ps_label('label-people.svg', 'Who it is for'); ?>
        <h2 class="ps-title ps-display" id="who-title">Made for everyone in the school</h2>
        <p class="ps-lead">Each person has their own pages, with the information that they need.</p>
      </div>
      <ul class="ps-people">
<?php foreach ([
    ['role-principal.jpg', 'Portrait of a school leader', 'School leaders', 'Attendance, classes and requests'],
    ['role-teacher.jpg', 'Portrait of a teacher', 'Teachers', 'Lessons, assignments and grades'],
    ['role-parent.jpg', 'Portrait of a parent', 'Parents', 'Each child’s school day'],
    ['role-student.jpg', 'Portrait of a student', 'Students', 'My work, grades and lessons'],
] as [$file, $alt, $title, $text]): ?>
        <li>
          <figure class="ps-photo ps-person">
            <img src="<?= ps_e(ps_asset('img/' . $file)) ?>" alt="<?= ps_e($alt) ?>" width="960" height="1280" loading="lazy" decoding="async">
            <figcaption>
              <span class="ps-person__title ps-display"><?= ps_e($title) ?></span>
              <span class="ps-person__text"><?= ps_e($text) ?></span>
            </figcaption>
          </figure>
        </li>
<?php endforeach; ?>
      </ul>
    </div>
  </section>

  <section class="ps-community" aria-labelledby="community-title">
    <?php ps_photo('campus.jpg', 'A school building with trees in front', 1536, 864); ?>
    <div class="ps-wrap">
      <div class="ps-panel">
        <?php ps_label('label-school.svg', 'School community'); ?>
        <h2 class="ps-title--panel ps-display" id="community-title">Your school stays in charge</h2>
        <p class="ps-lead">Only your school can approve a family request, confirm a student’s place or correct a saved mark. If something looks wrong, ask the school office.</p>
      </div>
    </div>
  </section>

  <section class="ps-section ps-section--canvas" id="questions" aria-labelledby="questions-title">
    <div class="ps-wrap ps-questions__grid">
      <div class="ps-questions__intro">
        <div class="ps-heading">
          <?php ps_label('label-info.svg', 'Questions'); ?>
          <h2 class="ps-title ps-display" id="questions-title">Common questions</h2>
<?php if ($help !== null): ?>
          <p class="ps-lead">If your question is not here, the Help page tells you who to ask.</p>
<?php endif; ?>
        </div>
<?php if ($help !== null): ?>
        <a class="ps-btn ps-btn--secondary" href="<?= ps_e($help) ?>">Open Help</a>
<?php endif; ?>
      </div>
      <div class="ps-faq">
<?php $first = true;
foreach ($questions as [$question, $answer, $shown]):
    if ($answer === null || $shown !== true) {
        continue;
    } ?>
        <details<?= $first ? ' open' : '' ?>>
          <summary>
            <h3 class="ps-display"><?= ps_e($question) ?></h3>
            <img class="ps-faq__closed" src="<?= ps_e(ps_asset('icons/plus.svg')) ?>" alt="" width="20" height="20">
            <img class="ps-faq__open" src="<?= ps_e(ps_asset('icons/minus-on-dark.svg')) ?>" alt="" width="20" height="20">
          </summary>
          <p class="ps-faq__answer"><?= ps_e($answer) ?></p>
        </details>
<?php $first = false;
endforeach; ?>
      </div>
    </div>
  </section>

<?php if ($signIn !== null): ?>
  <section class="ps-section ps-signin" aria-labelledby="signin-title">
    <?php ps_photo('about-work.jpg', '', 1280, 960); ?>
    <div class="ps-wrap">
      <div class="ps-signin__card">
        <?php ps_photo('role-student.jpg', '', 960, 1280, 'ps-signin__photo'); ?>
        <div class="ps-signin__text">
          <h2 class="ps-title ps-display" id="signin-title">Ready for the school day?</h2>
          <p class="ps-lead"><?= $accountsOpen
              ? 'Sign in to open your pages. If you do not have an account, choose who you are and follow the steps.'
              : 'Sign in to open your pages.' ?></p>
          <div class="ps-actions ps-actions--stack">
            <a class="ps-btn ps-btn--primary" href="<?= ps_e($signIn) ?>">Sign in</a>
<?php if ($accountsOpen): ?>
            <a class="ps-btn ps-btn--secondary" href="#accounts">Get an account</a>
<?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </section>
<?php endif; ?>
</main>

<?php
ps_footer(true);
ps_page_end();
