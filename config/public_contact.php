<?php
declare(strict_types=1);

/*
 * Contact details of the school office on the public website (Batch V2-03, DR-14).
 *
 * These are fictional example values from the approved design. The school must give its real
 * details before the website is published. Put them in config/public_contact.local.php (git
 * ignores it) with the same keys and 'example' => false. An empty value hides its line.
 * Never put a personal phone number or address here: only the school office.
 */
return [
    'example' => true,
    'phone'   => '555-0100',
    'email'   => 'office@example.test',
    'address' => '14 Harbor Example Road',
    'hours'   => 'To be confirmed',
];
