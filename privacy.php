<?php
declare(strict_types=1);
// @public — W-03 Privacy notice (Batch V2-03). DRAFT text: answers only in the local environment, to this computer,
// and is not linked until the text is approved (see ps_document()). Static: no session, no database.

const BS2_PUBLIC_PAGE = true;
require __DIR__ . '/templates/public/site.php';

ps_document('Privacy notice', 'How Baltimore Schools uses personal information.', [
    'Draft text', 'A lawyer or the school district must check this text before it is published.',
], [
    ['covers', 'What this notice covers', ['This notice is about the Baltimore Schools website and the pages behind Sign in.']],
    ['information', 'Information we keep', [
        'Accounts: name, email address, phone number and role.',
        'School records: classes, attendance, assignments and grades.',
        'Family links: which parent may see which child, and who approved it.',
    ]],
    ['who-can-see', 'Who can see it', ['Students see their own records. Parents see a child after the school has approved the link. Teachers see the classes they teach. School leaders see their own school. Administrators manage accounts and schools.']],
    ['how-long', 'How long we keep it', ['[Decision needed: how long each kind of record is kept.]']],
    ['rights', 'Your choices and rights', ['[Legal text needed: rights of parents and students under the rules for school records.]']],
    ['contact', 'Contact', ['[Contact needed: the person or office for privacy questions.]']],
]);
