<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/notify.php';
require_once __DIR__ . '/lib/account_email_challenge.php';
require_once __DIR__ . '/../config/account_availability.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function registration_response(array $response, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($response);
    exit;
}

function registration_value(string $key, int $limit, array &$errors, bool $required = true): string
{
    $raw = $_POST[$key] ?? '';
    $value = is_string($raw) && mb_check_encoding($raw, 'UTF-8') ? trim($raw) : '';
    if (mb_strlen($value, 'UTF-8') > $limit || ($required && $value === '')) {
        $errors[$key] = 'Check this field.';
    }
    return $value;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    registration_response(['status' => 'error', 'message' => 'Invalid request method.'], 405);
}
if (!account_csrf_valid('register', $_POST['csrf'] ?? null)) {
    registration_response(['status' => 'error', 'message' => 'Refresh the form and try again.'], 403);
}

$role = $_POST['role'] ?? null;
$category = match ($role) {
    'parent' => ROLE_PARENT,
    'student' => ROLE_STUDENT,
    default => null,
};
if ($category === null || !account_route_enabled($role . '_account')) {
    registration_response(['status' => 'error', 'message' => 'Registration is unavailable.'], 404);
}

$errors = [];
$first = registration_value('firstName', 50, $errors);
$last = registration_value('surName', 50, $errors);
$email = strtolower(registration_value('email', 254, $errors));
$password = $_POST['password'] ?? null;
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Enter a valid email address.';
}
if (!account_new_password_valid($password)) {
    $errors['password'] = 'Use at least 8 characters and at most 72 bytes.';
}
if (!is_string($password) || $password !== ($_POST['confirm_password'] ?? null)) {
    $errors['confirm_password'] = 'The passwords must match.';
}
$phoneKey = $role === 'parent' ? 'phone' : 'guardianPhone';
$providedPhone = registration_value($phoneKey, 30, $errors);
if (!preg_match('/\A\+?[\d() .-]+\z/', $providedPhone) || !preg_match('/\A\d{10,15}\z/', preg_replace('/\D/', '', $providedPhone))) {
    $errors[$phoneKey] = 'Enter a valid phone number.';
}
$middle = '';
$guardian = null;
$studentId = null;
$relationship = null;
if ($role === 'student') {
    $middle = registration_value('middleName', 50, $errors, false);
    $guardian = registration_value('guardianName', 100, $errors);
} else {
    $studentId = account_student_reference($_POST['studentID'] ?? null);
    if ($studentId === null) {
        $errors['studentID'] = 'Enter a valid Student ID.';
    }
    $relationship = registration_value('relationship', 30, $errors);
    if (!isset(ACCOUNT_PARENT_RELATIONSHIPS[$relationship])) {
        $errors['relationship'] = 'Choose your relationship to the child.';
    }
    if (($_POST['agreeTerms'] ?? null) !== '1') {
        $errors['agreeTerms'] = 'Agree to the terms of use to continue.';
    }
}
if ($errors !== []) {
    registration_response(['status' => 'error', 'message' => 'Check the highlighted fields.', 'errors' => $errors], 422);
}

try {
    $db = db();
    $hash = hash_password($password);
    $db->beginTransaction();
    try {
        // Empty legacy profile fields confer no school, roster or relationship authority.
        school_query($db, "INSERT INTO usertable
            (email,firstName,surName,middleName,phone,gender,title,categoryID,password,parentName,email_verified)
            VALUES (?,?,?,?,?,'0','',?,?,?,0)",
            [$email, $first, $last, $middle, $role === 'parent' ? $providedPhone : '', $category, $hash, $guardian]);
        $userId = (int)$db->lastInsertId();
        if ($role === 'student') {
            school_query($db, "INSERT INTO student
                (studentID,email,address,phone,parentName,guardian_phone,classID,gradeID,schoolyear)
                VALUES (?,?,'','',?,?,0,0,2025)", [$userId, $email, $guardian, $providedPhone]);
        } else {
            school_query($db, 'INSERT INTO pending_student_references (parent_id,student_reference,relationship)
                VALUES (?,?,?)', [$userId, $studentId, $relationship]);
            // Preserve the existing exact internal-ID intake. Printed references await school review.
            $internalId = auth_positive_id($studentId);
            if ($internalId !== null && $internalId <= 2147483647 && (string)$internalId === $studentId) {
                school_query($db, 'INSERT INTO parent_link_requests (parentID,studentID,relationship)
                    SELECT ?,userID,? FROM usertable WHERE categoryID=? AND userID=?',
                    [$userId, $relationship, ROLE_STUDENT, $internalId]);
            }
        }
        $challenge = account_email_challenge_create($db, $userId, $category, $email);
        $db->commit();
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
    }
} catch (Throwable $error) {
    if ($error instanceof PDOException && ($error->errorInfo[1] ?? null) === 1062
        && str_contains($error->errorInfo[2] ?? '', 'uq_usertable_email')) {
        unset($_SESSION['account_confirmation'], $_SESSION['account_email_proof'], $_SESSION['account_email_label']);
        $_SESSION['account_email_pending'] = true;
        registration_response(account_registration_pending_response());
    }
    error_log('[registration] Account creation failed (' . get_class($error) . ').');
    registration_response(['status' => 'error', 'message' => 'Registration is temporarily unavailable.'], 503);
}

unset($_SESSION['account_confirmation']);
$_SESSION['account_email_pending'] = true;
$_SESSION['account_email_proof'] = $challenge['proof'];
$_SESSION['account_email_label'] = account_mask_email($email);
try {
    notify_mail($email, 'Your verification code', '<p>Your code is <strong>' . $challenge['code']
        . '</strong>. It expires in 15 minutes.</p>', ['template' => 'otp_registration', 'user_id' => $userId]);
} catch (Throwable) {
    error_log('[registration] Verification delivery failed.');
}
registration_response(account_registration_pending_response());
