<?php
declare(strict_types=1);

/*
 * F-08 Parent "Your account" and the child request shared with F-01 Overview.
 * The rules follow Codex's family_account_page.php (which the Student account still uses): the same name and phone
 * checks, the same private contact table (migration 051), the same password change. That file runs its page when
 * it is included, so its helpers are not reused here; these keep its limits and messages.
 * Migration 052 adds the optional second phone and the new-grade text choice (stored only; nothing sends it yet).
 */

require_once __DIR__ . '/account_flow.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/principal_account.php';
require_once __DIR__ . '/communications.php';

/** Private contact fields: key => [label, maximum length, autocomplete]. */
const PARENT_ACCOUNT_CONTACT = [
    'street' => ['Street', 120, 'street-address'],
    'city' => ['City', 80, 'address-level2'],
    'postal' => ['ZIP code', 16, 'postal-code'],
    'other_phone' => ['Other phone number (optional)', 25, 'tel'],
    'emergency_name' => ['Name', 100, 'off'],
    'emergency_phone' => ['Phone number', 25, 'off'],
    'emergency_relationship' => ['Relationship', 50, 'off'],
];

/** The parent's saved contact details, '' for each field not given yet. */
function parent_account_contact(PDO $db, int $parent): array
{
    $row = school_query($db, 'SELECT street, city, postal, other_phone, emergency_name, emergency_phone, emergency_relationship
        FROM parent_account_contact WHERE parent_id=?', [$parent])->fetch(PDO::FETCH_ASSOC);
    return array_map('strval', $row ?: array_fill_keys(array_keys(PARENT_ACCOUNT_CONTACT), ''));
}

/** The text choices: ['absence' => bool, 'grades' => bool, 'news' => bool]. */
function parent_account_choices(PDO $db, int $parent): array
{
    $choice = comm_family_choice($db, $parent);
    $grades = (bool) school_query($db, 'SELECT grade_texts FROM family_message_choice WHERE parent_id=?', [$parent])->fetchColumn();
    return ['absence' => $choice['absence_texts'], 'grades' => $grades, 'news' => $choice['texts']];
}

/** A phone is checked only when it changed, so a number the school entered in another format can be kept. */
function parent_account_phone_error(string $value, string $before): ?string
{
    if ($value === '' || $value === $before) {
        return null;
    }
    return preg_match('/\A\+?[0-9(). -]+\z/', $value) && preg_match('/\A[0-9]{10,15}\z/', preg_replace('/\D/', '', $value))
        ? null : 'Enter a phone number with 10 to 15 digits, for example 410-555-0142.';
}

/**
 * Save details, address, emergency contact and text choices in one transaction. $epoch must still be the
 * session's. Returns field errors (nothing is saved when there are any); SchoolScopeDenied for a stale session.
 */
function parent_account_save(PDO $db, int $parent, int $epoch, array $input): array
{
    return school_transaction($db, [$parent], static function () use ($db, $parent, $epoch, $input): array {
        $account = school_query($db, 'SELECT firstName, surName, phone FROM usertable
            WHERE userID=? AND categoryID=? AND account_disabled=0 AND email_verified=1 AND auth_epoch=? FOR UPDATE',
            [$parent, ROLE_PARENT, $epoch])->fetch(PDO::FETCH_ASSOC);
        if (!$account) {
            throw new SchoolScopeDenied();
        }
        $text = static fn(string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        $errors = principal_profile_errors($input['first'] ?? null, $input['last'] ?? null, null);
        $phone = $text('phone');
        if (($e = parent_account_phone_error($phone, (string) $account['phone'])) !== null) {
            $errors['phone'] = $e;
        }
        $before = parent_account_contact($db, $parent);
        $contact = [];
        foreach (PARENT_ACCOUNT_CONTACT as $key => [$label, $max]) {
            $raw = $input[$key] ?? '';
            if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8') || mb_strlen(trim($raw)) > $max || preg_match('/[\p{C}<>]/u', $raw)) {
                $errors[$key] = 'Use up to ' . $max . ' characters, without < or >.';
                continue;
            }
            $contact[$key] = trim($raw);
        }
        foreach (['other_phone', 'emergency_phone'] as $key) {
            if (isset($contact[$key]) && ($e = parent_account_phone_error($contact[$key], $before[$key])) !== null) {
                $errors[$key] = $e;
            }
        }
        if ($errors !== []) {
            return $errors;
        }
        school_query($db, 'UPDATE usertable SET firstName=?, surName=?, phone=? WHERE userID=?', [trim((string) $input['first']), trim((string) $input['last']), $phone, $parent]);
        if ($before !== $contact) {
            school_query($db, 'INSERT INTO parent_account_contact(parent_id,street,city,postal,other_phone,emergency_name,emergency_phone,emergency_relationship,changed_at)
                VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP(6)) ON DUPLICATE KEY UPDATE street=VALUES(street), city=VALUES(city), postal=VALUES(postal),
                other_phone=VALUES(other_phone), emergency_name=VALUES(emergency_name), emergency_phone=VALUES(emergency_phone),
                emergency_relationship=VALUES(emergency_relationship), changed_at=VALUES(changed_at)',
                [$parent, $contact['street'], $contact['city'], $contact['postal'], $contact['other_phone'], $contact['emergency_name'],
                    $contact['emergency_phone'], $contact['emergency_relationship']]);
            school_query($db, "INSERT INTO account_security_event(actor_id,account_id,event_kind,reason_code,occurred_at)
                VALUES (?,?,'profile_changed','parent_private_contact',UTC_TIMESTAMP(6))", [$parent, $parent]);
        }
        $choices = ['absence' => isset($input['absence_texts']), 'grades' => isset($input['grade_texts']), 'news' => isset($input['texts'])];
        $stored = comm_family_choice($db, $parent);
        if (!$stored['set'] || $choices !== parent_account_choices($db, $parent)) {
            comm_family_choice_set($db, $parent, $choices['news'], $choices['absence']);
            school_query($db, 'UPDATE family_message_choice SET grade_texts=? WHERE parent_id=?', [(int) $choices['grades'], $parent]);
        }
        return [];
    });
}

/**
 * Change the password (same rule as Codex's account page): the new password twice with 8 to 72 bytes and the
 * current one. Signs every session out (auth_epoch). Returns null, 'current' or 'replacement'.
 */
function parent_account_password(PDO $db, int $parent, int $epoch, mixed $current, mixed $replacement, mixed $confirmation): ?string
{
    return school_transaction($db, [$parent], static function () use ($db, $parent, $epoch, $current, $replacement, $confirmation): ?string {
        $account = school_query($db, 'SELECT userID, password FROM usertable
            WHERE userID=? AND categoryID=? AND account_disabled=0 AND email_verified=1 AND auth_epoch=? FOR UPDATE',
            [$parent, ROLE_PARENT, $epoch])->fetch(PDO::FETCH_ASSOC);
        if (!$account) {
            throw new SchoolScopeDenied();
        }
        if (!account_new_password_valid($replacement) || $replacement !== $confirmation) {
            return 'replacement';
        }
        if (!is_string($current) || !verify_password_and_upgrade($account, $current)['verified']) {
            return 'current';
        }
        school_query($db, 'UPDATE usertable SET password=?, auth_epoch=auth_epoch+1 WHERE userID=?', [hash_password($replacement), $parent]);
        return null;
    });
}

/**
 * Ask the school for another child (F-01 and F-08, D-013): one request waits at a time; the school decides and
 * nothing here gives access. Returns null when the request was recorded, or the message to show.
 */
function parent_child_request_ask(PDO $db, int $parent, mixed $reference, mixed $relationship): ?string
{
    $clean = account_student_reference($reference);
    if ($clean === null) {
        return 'Enter the Student ID as it is printed on letters from the school.';
    }
    if (!in_array($relationship, ACCOUNT_PARENT_RELATIONSHIPS, true)) {
        return 'Choose how you are related to the child.';
    }
    if (school_query($db, 'SELECT 1 FROM pending_student_references WHERE parent_id=?', [$parent])->fetchColumn()) {
        return 'Your current request is still with the school. Cancel it first to ask for a different child.';
    }
    school_query($db, 'INSERT INTO pending_student_references(parent_id,student_reference,relationship) VALUES (?,?,?)', [$parent, $clean, $relationship]);
    return null;
}

/** Cancel the request that waits, if any. */
function parent_child_request_cancel(PDO $db, int $parent): void
{
    school_query($db, 'DELETE FROM pending_student_references WHERE parent_id=?', [$parent]);
}
