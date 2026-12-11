<?php
/**
 * Notification gateway (Batch 01A, B1-03): the ONLY place that may send SMS or email.
 *
 * Delivery modes
 *   - 'simulated' (default): nothing leaves the machine. One JSON line per notification is
 *     appended to storage/logs/notifications.log with delivery = "simulated". Recipients
 *     are masked, verification codes are redacted, and message bodies are omitted unless
 *     notify.log_message_bodies = true.
 *   - 'live': real delivery. Possible ONLY when app.env === 'production' AND
 *     notify.driver === 'live' AND notify.live_enabled === true AND the credentials are
 *     configured. In local mode live delivery is impossible, whatever the configuration says.
 *
 * Return shapes stay compatible with the legacy sendSMS() contract
 * (success / message_sid / status / error) and add 'simulated' => bool so that callers
 * and users can tell simulated delivery from real delivery.
 */

require_once __DIR__ . '/config.php';

if (!function_exists('notify_sms')) {

    /** 'live' or 'simulated'. Fails safe to 'simulated'. */
    function notify_mode(): string
    {
        $liveRequested = config('notify.driver') === 'live' && config('notify.live_enabled') === true;
        return ($liveRequested && app_env() === 'production') ? 'live' : 'simulated';
    }

    /** True when notifications are simulated (always true in local mode). */
    function notify_is_simulated(): bool
    {
        return notify_mode() !== 'live';
    }

    /** Short user-facing label for outcome messages, e.g. "SMS notifications sent". */
    function notify_outcome_label(): string
    {
        return notify_is_simulated() ? 'simulated (not sent, local mode)' : 'sent';
    }

    /** Number of real transport calls made in this request (for tests; must stay 0 locally). */
    function notify_transport_calls(int $increment = 0): int
    {
        static $calls = 0;
        $calls += $increment;
        return $calls;
    }

    /**
     * Send an SMS. Same result shape as the legacy sendSMS():
     *   success: ['success' => true, 'message_sid' => ..., 'status' => ..., 'simulated' => bool]
     *   failure: ['success' => false, 'error' => ..., 'code' => ..., 'simulated' => bool]
     */
    function notify_sms(string $to, string $body, array $context = []): array
    {
        if (notify_mode() === 'live') {
            return notify_twilio_send($to, $body);
        }

        $id = 'SIM-' . bin2hex(random_bytes(8));
        notify_log_simulated([
            'channel' => 'sms',
            'id'      => $id,
            'to'      => notify_mask_phone($to),
            'length'  => mb_strlen($body),
            'body'    => notify_body_for_log($body),
            'context' => notify_clean_context($context),
        ]);

        return ['success' => true, 'simulated' => true, 'message_sid' => $id, 'status' => 'simulated'];
    }

    /**
     * Send an HTML email.
     *   ['success' => bool, 'simulated' => bool, 'id' => string|null]
     */
    function notify_mail(string $to, string $subject, string $html, array $context = []): array
    {
        if (notify_mode() === 'live') {
            return notify_mail_send($to, $subject, $html);
        }

        $id = 'SIM-' . bin2hex(random_bytes(8));
        notify_log_simulated([
            'channel' => 'email',
            'id'      => $id,
            'to'      => notify_mask_email($to),
            'subject' => notify_redact_codes($subject),
            'body'    => null, // HTML bodies are never logged (they carry verification codes)
            'context' => notify_clean_context($context),
        ]);

        return ['success' => true, 'simulated' => true, 'id' => $id];
    }

    // ------------------------------------------------------------------ helpers

    function notify_log_path(): string
    {
        $custom = config('notify.log_path');
        return (is_string($custom) && $custom !== '') ? $custom : app_root() . '/storage/logs/notifications.log';
    }

    function notify_log_simulated(array $entry): void
    {
        $entry = ['time' => date('c'), 'delivery' => 'simulated', 'env' => app_env()] + $entry;
        $path = notify_log_path();
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            error_log('[notify] cannot create log directory; simulated notification not recorded');
            return;
        }
        if (@file_put_contents($path, json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            error_log('[notify] cannot write notification log; simulated notification not recorded');
        }
    }

    /** "+15550100123" -> "***********23" (keeps the last 2 digits only). */
    function notify_mask_phone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);
        return $digits === '' ? '(none)' : str_repeat('*', max(0, strlen($digits) - 2)) . substr($digits, -2);
    }

    /** "parent.one@example.test" -> "p***@example.test". */
    function notify_mask_email(string $email): string
    {
        $at = strrpos($email, '@');
        if ($at === false || $at === 0) {
            return '(invalid)';
        }
        return substr($email, 0, 1) . '***' . substr($email, $at);
    }

    /** Replace any run of 4-8 digits (OTPs, tokens, phone fragments) with a marker. */
    function notify_redact_codes(string $text): string
    {
        return preg_replace('/\b\d{4,8}\b/', '[redacted]', $text);
    }

    /** Message body for the log: omitted by default; opt-in only in local mode, always redacted. */
    function notify_body_for_log(string $body): ?string
    {
        if (app_env() !== 'local' || config('notify.log_message_bodies') !== true) {
            return null;
        }
        return notify_redact_codes($body);
    }

    /** Context may carry only short scalar identifiers (template names, numeric IDs). */
    function notify_clean_context(array $context): array
    {
        $clean = [];
        foreach ($context as $key => $value) {
            if (is_int($value) || (is_string($value) && preg_match('/^[A-Za-z0-9_.:-]{1,64}$/', $value))) {
                $clean[(string) $key] = $value;
            }
        }
        return $clean;
    }

    // ------------------------------------------------------------- live drivers
    // Reachable only in production with live delivery explicitly enabled (see notify_mode()).

    function notify_twilio_send(string $to, string $body): array
    {
        $sid   = (string) config('notify.twilio.account_sid', '');
        $token = (string) config('notify.twilio.auth_token', '');
        $from  = (string) config('notify.twilio.from_number', '');
        if ($sid === '' || $token === '' || $from === '') {
            error_log('[notify] live SMS requested but Twilio is not configured');
            return ['success' => false, 'simulated' => false, 'error' => 'SMS service is not configured', 'code' => 'not_configured'];
        }

        notify_transport_calls(1);
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json',
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['From' => $from, 'To' => $to, 'Body' => $body]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD        => $sid . ':' . $token,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_TIMEOUT        => 15,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = is_string($response) ? json_decode($response, true) : null;
        if ($httpCode == 201 && is_array($data)) {
            return ['success' => true, 'simulated' => false, 'message_sid' => $data['sid'] ?? null, 'status' => $data['status'] ?? 'queued'];
        }
        error_log('[notify] live SMS failed (HTTP ' . $httpCode . ')');
        return ['success' => false, 'simulated' => false, 'error' => $data['message'] ?? 'Unknown error', 'code' => $data['code'] ?? $httpCode];
    }

    function notify_mail_send(string $to, string $subject, string $html): array
    {
        $fromAddress = (string) config('notify.mail.from_address', '');
        if ($fromAddress === '') {
            error_log('[notify] live email requested but no sender address is configured');
            return ['success' => false, 'simulated' => false, 'id' => null];
        }
        $fromName = str_replace(["\r", "\n"], '', (string) config('notify.mail.from_name', ''));
        $replyTo  = str_replace(["\r", "\n"], '', (string) config('notify.mail.reply_to', ''));

        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= 'From: ' . ($fromName !== '' ? "{$fromName} <{$fromAddress}>" : $fromAddress) . "\r\n";
        if ($replyTo !== '') {
            $headers .= "Reply-To: {$replyTo}\r\n";
        }

        notify_transport_calls(1);
        $sent = @mail($to, $subject, $html, $headers);
        if (!$sent) {
            error_log('[notify] live email delivery failed');
        }
        return ['success' => (bool) $sent, 'simulated' => false, 'id' => null];
    }
}
