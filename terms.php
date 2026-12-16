<?php
declare(strict_types=1);
// @public — W-04 Terms of use (Batch V2-03). DRAFT text: answers only in the local environment, to this computer,
// and is not linked until the text is approved (see ps_document()). Static: no session, no database.

const BS2_PUBLIC_PAGE = true;
require __DIR__ . '/templates/public/site.php';

ps_document('Terms of use', 'The rules for using Baltimore Schools.', [
    'Draft text', 'A lawyer or the school district must check this text before it is published.',
], [
    ['who', 'Who can use it', ['Parents and guardians, students, and staff of the schools that use Baltimore Schools.']],
    ['account', 'Your account', ['Use your own account. Keep your password and codes private. Tell the school office if you think that someone else used your account.']],
    ['fair-use', 'Using information fairly', ['Use the information only for school matters. Do not share information about other people’s children.']],
    ['records', 'School records', ['The school owns the records and can correct them. If something looks wrong, ask the school office.']],
    ['closing', 'Closing an account', [
        'The school can turn off an account. School records stay with the school.',
        '[Decision needed: when accounts of former students and parents are closed.]',
    ]],
    ['legal', 'Legal terms', ['[Legal text needed: responsibility, applicable law and changes to these terms.]']],
]);
