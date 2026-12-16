<?php
declare(strict_types=1);
// @public — W-05 Accessibility (Batch V2-03). DRAFT text: answers only in the local environment, to this computer,
// and is not linked until the text is approved (see ps_document()). Static: no session, no database.

const BS2_PUBLIC_PAGE = true;
require __DIR__ . '/templates/public/site.php';

ps_document('Accessibility', 'Everyone in the school community should be able to use this website.', [
    'Draft text', 'Complete it with real test results before it is published.',
], [
    ['goal', 'Our goal', [
        'We want this website to meet the Web Content Accessibility Guidelines (WCAG) 2.2, level AA.',
        '[Test results needed. Do not say that the website meets the guidelines before an independent test.]',
    ]],
    ['expect', 'What you can expect', ['You can use the website with a keyboard. Text can be made larger. Colors are never the only way to show information. Forms tell you what is wrong, in words.']],
    ['known-problems', 'Known problems', ['[List needed after testing.]']],
    ['tell-us', 'Tell us about a problem', [
        'Call or write to the school office. Say which page you were on and what did not work.',
        '[Contact needed: the person or office for accessibility.]',
    ]],
]);
