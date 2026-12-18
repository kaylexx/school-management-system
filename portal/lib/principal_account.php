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
    if ($phone !== null && !is_string($phone)) {
        $errors['phone'] = 'Enter a phone number with 10 to 15 digits, for example 410-555-0142.';
        return $errors;
    }
    $phone = trim((string) $phone);
    // Same rule as registration: digits with optional + ( ) . - and spaces, 10 to 15 digits.
    if ($phone !== '' && (!preg_match('/\A\+?[\d() .-]+\z/', $phone) || !preg_match('/\A\d{10,15}\z/', preg_replace('/\D/', '', $phone)))) {
        $errors['phone'] = 'Enter a phone number with 10 to 15 digits, for example 410-555-0142.';
    }
    return $errors;
}

/** A posted text field, or '' when it is missing or not a string (an array is never shown back as "Array"). */
function principal_form_text(mixed $value): string
{
    return is_string($value) ? $value : '';
}

/**
 * Saves the staff member's own name and phone; returns false when nothing changed.
 * The service applies the field rules itself, for any caller. Then, inside the transaction that
 * locks the account row, it requires the session epoch to be current and $assigned($db, $id) to
 * confirm the school assignment the page was opened under.
 * InvalidArgumentException for invalid values; SchoolScopeDenied for a stale session or assignment.
 */
function principal_update_profile(PDO $db, int $id, int $role, int $epoch, callable $assigned, mixed $first, mixed $last, mixed $phone): bool
{
    $errors = principal_profile_errors($first, $last, $phone);
    if ($errors !== []) {
        throw new InvalidArgumentException(reset($errors));
    }
    $first = trim($first);
    $last = trim($last);
    $phone = trim((string) $phone);
    return school_transaction($db, [$id], static function () use ($db, $id, $role, $epoch, $assigned, $first, $last, $phone): bool {
        $current = school_query($db, 'SELECT firstName, surName, phone FROM usertable
            WHERE userID=? AND categoryID=? AND email_verified=1 AND auth_epoch=?', [$id, $role, $epoch])->fetch(PDO::FETCH_ASSOC);
        if (!$current || !$assigned($db, $id)) {
            throw new SchoolScopeDenied();
        }
        if ($current['firstName'] === $first && $current['surName'] === $last && $current['phone'] === $phone) {
            return false;
        }
        school_query($db, 'UPDATE usertable SET firstName=?, surName=?, phone=? WHERE userID=? AND categoryID=? AND email_verified=1 AND auth_epoch=?',
            [$first, $last, $phone, $id, $role, $epoch]);
        return true;
    });
}

/** The P-11 assignment check: the principal still leads $school. */
function principal_assigned_to(int $school): callable
{
    return static fn(PDO $db, int $id): bool => (int) (school_current_period($db, 'principal', $id)['school_id'] ?? 0) === $school;
}
