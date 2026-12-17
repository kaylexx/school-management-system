<?php
declare(strict_types=1);

/*
 * V2-05 P-11 Principal Account: the principal's own name and phone number. The password change uses
 * Codex's staff_change_password() unchanged; email, role and school are kept by the district office.
 * Handoff: Codex reviews this profile write, because usertable belongs to the account services.
 */

require_once __DIR__ . '/school_authority.php';
require_once __DIR__ . '/staff_activation.php';

const PRINCIPAL_NAME_MAX = 50;

/** The own profile of a staff member; $role is ROLE_PRINCIPAL (P-11) or ROLE_TEACHER (T-10). */
function principal_profile(PDO $db, int $principal, int $role = ROLE_PRINCIPAL): array
{
    $row = school_query($db, 'SELECT firstName, surName, phone, email FROM usertable WHERE userID=? AND categoryID=? AND email_verified=1',
        [$principal, $role])->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new SchoolScopeDenied();
    }
    return $row;
}

/** Field errors of a profile form, keyed by field; an empty array means the values can be saved. */
function principal_profile_errors(mixed $first, mixed $last, mixed $phone): array
{
    $errors = [];
    foreach (['first' => [$first, 'first name'], 'last' => [$last, 'last name']] as $key => [$value, $label]) {
        $text = is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
        if ($text === '') {
            $errors[$key] = "Enter your $label.";
        } elseif (mb_strlen($text, 'UTF-8') > PRINCIPAL_NAME_MAX || preg_match('/[\p{C}<>]/u', $text)) {
            $errors[$key] = 'Use up to ' . PRINCIPAL_NAME_MAX . ' letters, spaces, hyphens or apostrophes.';
        }
    }
    $phone = is_string($phone) ? trim($phone) : '';
    // Same rule as registration: digits with optional + ( ) . - and spaces, 10 to 15 digits.
    if ($phone !== '' && (!preg_match('/\A\+?[\d() .-]+\z/', $phone) || !preg_match('/\A\d{10,15}\z/', preg_replace('/\D/', '', $phone)))) {
        $errors['phone'] = 'Enter a phone number with 10 to 15 digits, for example 410-555-0142.';
    }
    return $errors;
}

/** Saves the principal's own name and phone; returns false when nothing changed. */
function principal_update_profile(PDO $db, int $principal, string $first, string $last, string $phone, int $role = ROLE_PRINCIPAL): bool
{
    $first = trim($first);
    $last = trim($last);
    $phone = trim($phone);
    return school_transaction($db, [$principal], static function () use ($db, $principal, $first, $last, $phone, $role): bool {
        $current = principal_profile($db, $principal, $role);
        if ($current['firstName'] === $first && $current['surName'] === $last && $current['phone'] === $phone) {
            return false;
        }
        school_query($db, 'UPDATE usertable SET firstName=?, surName=?, phone=? WHERE userID=? AND categoryID=? AND email_verified=1',
            [$first, $last, $phone, $principal, $role]);
        return true;
    });
}
