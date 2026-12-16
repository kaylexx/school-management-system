<?php

declare(strict_types=1);

require_once __DIR__ . '/account_flow.php';
require_once __DIR__ . '/school_authority.php';

const ACCOUNT_EMAIL_ATTEMPTS = 5;

function account_email_code(): string
{
    return sprintf('%06d', random_int(0, 999999));
}

function account_email_digest(string $proof, string $code): string
{
    return hash_hmac('sha256', 'email-confirmation:' . $code, $proof);
}

/** Called inside the registration transaction before dispatch via the notification gateway. */
function account_email_challenge_create(PDO $db, int $id, int $role, string $email): array
{
    if (!$db->inTransaction() || !in_array($role, [ROLE_PARENT, ROLE_STUDENT], true)) {
        throw new LogicException('Expected a Parent or Student registration transaction.');
    }
    $proof = bin2hex(random_bytes(32));
    $code = account_email_code();
    school_query($db, 'INSERT INTO account_email_challenges
        (user_id,email,category_id,flow_digest,code_digest,attempts_remaining,expires_at,resend_after)
        VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(6)+INTERVAL 15 MINUTE,UTC_TIMESTAMP(6)+INTERVAL 60 SECOND)',
        [$id, $email, $role, hash('sha256', $proof), account_email_digest($proof, $code), ACCOUNT_EMAIL_ATTEMPTS]);
    return ['proof' => $proof, 'code' => $code];
}

/** Resolve only the current browser challenge. The email and role are never caller-controlled. */
function account_email_challenge_change(PDO $db, string $proof, ?string $code): ?array
{
    if (!preg_match('/\A[a-f0-9]{64}\z/', $proof)) {
        return null;
    }
    $digest = hash('sha256', $proof);
    $id = auth_positive_id(school_query($db, 'SELECT user_id FROM account_email_challenges WHERE flow_digest=?', [$digest])->fetchColumn());
    if ($id === null) {
        return null;
    }
    return school_transaction($db, [$id], static function () use ($db, $id, $digest, $proof, $code): ?array {
        $row = school_query($db, 'SELECT c.*, c.expires_at>UTC_TIMESTAMP(6) AS fresh,
            c.resend_after<=UTC_TIMESTAMP(6) AS can_resend
            FROM account_email_challenges c
            JOIN usertable u ON u.userID=c.user_id AND u.categoryID=c.category_id AND BINARY u.email=BINARY c.email
            WHERE c.user_id=? AND c.flow_digest=? AND u.email_verified=0 FOR UPDATE', [$id, $digest])->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        if ($code === null) {
            if (!(int)$row['can_resend'] || (int)$row['resends_remaining'] < 1 || (int)$row['total_attempts_remaining'] < 1) {
                return null;
            }
            do {
                $newCode = account_email_code();
                $newDigest = account_email_digest($proof, $newCode);
            } while (hash_equals($row['code_digest'], $newDigest));
            school_query($db, 'UPDATE account_email_challenges SET code_digest=?, attempts_remaining=?,
                expires_at=UTC_TIMESTAMP(6)+INTERVAL 15 MINUTE,resend_after=UTC_TIMESTAMP(6)+INTERVAL 60 SECOND,
                resends_remaining=resends_remaining-1 WHERE user_id=?',
                [$newDigest, ACCOUNT_EMAIL_ATTEMPTS, $id]);
            return ['email' => $row['email'], 'code' => $newCode, 'user_id' => $id];
        }
        if (!(int)$row['fresh'] || (int)$row['attempts_remaining'] < 1 || (int)$row['total_attempts_remaining'] < 1) {
            return null;
        }
        if (!preg_match('/\A[0-9]{6}\z/', $code) || !hash_equals($row['code_digest'], account_email_digest($proof, $code))) {
            school_query($db, 'UPDATE account_email_challenges SET attempts_remaining=attempts_remaining-1, total_attempts_remaining=total_attempts_remaining-1 WHERE user_id=?', [$id]);
            return null;
        }
        school_query($db, 'UPDATE usertable SET email_verified=1, verification_token=NULL, verification_expiry=NULL WHERE userID=?', [$id]);
        school_query($db, 'DELETE FROM account_email_challenges WHERE user_id=?', [$id]);
        return ['verified' => true];
    });
}

/** Neutral pending result for both a new registration and a duplicate attempt. */
function account_registration_pending_response(): array
{
    return ['status' => 'success', 'message' => 'Check your email for the next step.', 'redirectUrl' => 'verify_otp.php?flow=v2'];
}

function account_challenge_json(string $action, callable $operation): never
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
        exit;
    }
    try {
        if (!account_csrf_valid($action, $_POST['csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Refresh the form and try again.']);
            exit;
        }
        echo json_encode($operation($_SESSION['account_email_proof'] ?? null));
    } catch (Throwable $error) {
        error_log('[account verification] Request failed (' . get_class($error) . ').');
        http_response_code(503);
        echo json_encode(['status' => 'error', 'message' => 'Email verification is temporarily unavailable.']);
    }
    exit;
}
