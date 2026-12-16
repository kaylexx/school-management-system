<?php

declare(strict_types=1);

ini_set('display_errors', '0');

require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/notify.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function registration_response(array $response, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($response);
    exit;
}

function registration_field(string $key, int $limit, bool $required = false): string
{
    $raw = $_POST[$key] ?? '';
    if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) {
        throw new InvalidArgumentException('Please check your registration details.');
    }
    $value = trim($raw);
    if (($required && $value === '') || mb_strlen($value, 'UTF-8') > $limit) {
        throw new InvalidArgumentException('Please check your registration details.');
    }
    return $value;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    registration_response(['status' => 'error', 'message' => 'Invalid request method.'], 405);
}

require_once __DIR__ . '/lib/account_email_challenge.php';
$v2 = ($_POST['account_flow'] ?? null) === 'v2';
if ($v2 && !account_csrf_valid('register', $_POST['csrf'] ?? null)) {
    registration_response(['status' => 'error', 'message' => 'Refresh the form and try again.'], 403);
}
$challenge = null;
try {
    $role = registration_field('role', 20);
    $category = match ($role) {
        'parent' => ROLE_PARENT,
        'student' => ROLE_STUDENT,
        default => throw new InvalidArgumentException('Invalid registration role.'),
    };
    $firstName = registration_field('firstName', 50, true);
    $surName = registration_field('surName', 50, true);
    $phone = registration_field('phone', 30, true);
    $email = strtolower(registration_field('email', 254, true));
    $gender = registration_field('gender', 1, true);
    $title = registration_field('title', 10, true);
    $password = $_POST['password'] ?? null;
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Invalid email format.');
    }
    if (!preg_match('/\A\+?[\d() .-]+\z/', $phone) || !preg_match('/\A\d{10,15}\z/', preg_replace('/\D/', '', $phone))
        || !in_array($gender, ['1', '2'], true)) {
        throw new InvalidArgumentException('Please check the phone number and gender.');
    }
    if ($v2 ? !account_new_password_valid($password)
        : (!is_string($password) || strlen($password) < 6 || strlen($password) > 72 || str_contains($password, "\0"))) {
        throw new InvalidArgumentException($v2
            ? 'Use at least 8 characters and at most 72 bytes for your password.'
            : 'Please enter a password between 6 and 72 bytes.');
    }
    if (($_POST['agreeTerms'] ?? null) !== '1') {
        throw new InvalidArgumentException('Please agree to the Terms and Conditions.');
    }

    $studentIDs = [];
    $middleName = '';
    $dob = $address = $parentName = $relationship = null;
    if ($role === 'student') {
        $middleName = registration_field('middleName', 50);
        $dob = registration_field('dateOfBirth', 10, true);
        $address = $v2 ? '' : registration_field('address', 255, true);
        $parentName = registration_field('parentName', 100) ?: null;
        $relationship = registration_field('relationship', 30) ?: null;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dob);
        $today = new DateTimeImmutable('today');
        if (!$date || $date->format('Y-m-d') !== $dob || $date < $today->modify('-25 years') || $date > $today->modify('-5 years')) {
            throw new InvalidArgumentException('Student must be between 5 and 25 years old.');
        }
        if (($parentName === null) !== ($relationship === null)) {
            throw new InvalidArgumentException('If you provide parent information, both name and relationship are required.');
        }
    } else {
        $claimed = $_POST['studentIDs'] ?? [];
        if (!is_array($claimed) || $claimed === []) {
            throw new InvalidArgumentException('Please provide at least one Student ID.');
        }
        foreach ($claimed as $value) {
            $id = auth_positive_id($value);
            if ($id === null || $id > 2147483647) {
                throw new InvalidArgumentException('Please check the format of the Student IDs.');
            }
            $studentIDs[$id] = $id;
        }
        $relationship = 'Parent'; // The current Parent form has no relationship selector.
    }

    $pdo = db();
    $otp = sprintf('%06d', random_int(0, 999999));
    $expires = (new DateTimeImmutable('+15 minutes'))->format('Y-m-d H:i:s');
    $hash = hash_password($password);
    $pdo->beginTransaction();
    try {
        $insert = $pdo->prepare('INSERT INTO usertable
            (email, firstName, surName, middleName, phone, gender, title, categoryID, password,
             dateOfBirth, address, parentName, relationship, email_verified, verification_token, verification_expiry)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)');
        $insert->execute([
            $email, $firstName, $surName, $middleName, $phone, $gender, $title, $category, $hash,
            $dob, $address, $parentName, $role === 'student' ? $relationship : null, $v2 ? null : $otp, $v2 ? null : $expires,
        ]);
        $userID = (int) $pdo->lastInsertId();

        if ($role === 'student') {
            // Class and grade are unassigned. The reconciled legacy columns are NOT NULL.
            $profile = $pdo->prepare('INSERT INTO student
                (studentID, dateOfBirth, email, address, phone, parentName, relationship, classID, gradeID, schoolyear)
                VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, 2025)');
            $profile->execute([$userID, $dob, $email, $address, $phone, $parentName, $relationship]);
        } else {
            // The request table requires an existing target. The public result never reports matches.
            $slots = implode(',', array_fill(0, count($studentIDs), '?'));
            $requests = $pdo->prepare("INSERT INTO parent_link_requests (parentID, studentID, relationship)
                SELECT ?, userID, ? FROM usertable WHERE categoryID = ? AND userID IN ($slots)");
            $requests->execute([$userID, $relationship, ROLE_STUDENT, ...array_values($studentIDs)]);
        }
        if ($v2) {
            $challenge = account_email_challenge_create($pdo, $userID, $category, $email);
            $otp = $challenge['code'];
        }
        $pdo->commit();
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
} catch (InvalidArgumentException $error) {
    registration_response(['status' => 'error', 'message' => $error->getMessage()]);
} catch (PDOException $error) {
    if (($error->errorInfo[1] ?? null) === 1062 && str_contains($error->errorInfo[2] ?? '', 'uq_usertable_email')) {
        if ($v2) {
            unset($_SESSION['account_confirmation'], $_SESSION['account_email_proof']);
            registration_response(account_registration_pending_response());
        }
        registration_response(['status' => 'error', 'message' => 'Registration could not be completed. If you already have an account, sign in or use email verification.']);
    }
    error_log('[registration] Database write failed.');
    registration_response(['status' => 'error', 'message' => 'Registration is temporarily unavailable. Please try again later.'], 503);
} catch (Throwable $error) {
    error_log('[registration] Service failure.');
    registration_response(['status' => 'error', 'message' => 'Registration is temporarily unavailable. Please try again later.'], 503);
}

$simulated = notify_is_simulated();
try {
    $mail = notify_mail(
        $email,
        'Your Verification Code - Maryland Public School',
        '<p>Enter this code to verify your email address: <strong>' . $otp . '</strong>.</p><p>The code expires in 15 minutes.</p>',
        ['template' => 'otp_registration', 'user_id' => $userID]
    );
    $sent = !empty($mail['success']);
} catch (Throwable $error) {
    $sent = false;
    error_log('[registration] Verification delivery failed after account creation.');
}

if ($v2) {
    unset($_SESSION['account_confirmation']);
    $_SESSION['account_email_proof'] = $challenge['proof'];
    registration_response(account_registration_pending_response());
}

$message = match (true) {
    $simulated => 'Registration successful! Email delivery is simulated in local mode, so no verification email was sent.',
    $sent => 'Registration successful! Please enter the verification code sent to your email.',
    default => 'Registration successful! If the verification code does not arrive, request a new code.',
};
if ($role === 'parent') {
    $message .= ' School staff must confirm a student link before you can access student records.';
    $message .= ' If you need help establishing a link, contact your school.';
}

$response = [
    'status' => 'success',
    'userID' => $userID,
    'email' => $email,
    'role' => $role,
    'delivery' => $simulated ? 'simulated' : 'live',
    'message' => $message,
    'redirectUrl' => 'verify_otp.php?email=' . urlencode($email) . '&role=' . $role,
];
if ($role === 'student') {
    $response['studentID'] = $userID;
    $response['isReusedID'] = false;
}
registration_response($response);
