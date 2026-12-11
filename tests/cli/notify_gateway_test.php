<?php
/**
 * CLI checks for Batch 01A safeguards (no framework, no dependencies, no network, no DB).
 *
 * Run:  C:\xampp\php\php.exe tests\cli\notify_gateway_test.php
 * Exit: 0 = all passed, 1 = failures.
 *
 * Uses only fictional values (555-01xx phones, example.test emails). Writes to a temporary
 * log file, not to storage/logs.
 */

if (PHP_SAPI !== 'cli') {
    exit;
}

$root = dirname(__DIR__, 2);
require_once $root . '/portal/lib/notify.php';

$failures = 0;
$passes = 0;
function check(bool $condition, string $label): void
{
    global $failures, $passes;
    if ($condition) {
        $passes++;
        echo "  PASS  {$label}\n";
    } else {
        $failures++;
        echo "  FAIL  {$label}\n";
    }
}

$tmpLog = tempnam(sys_get_temp_dir(), 'bs2-notify-');
$base = ['notify' => ['log_path' => $tmpLog]];
$readLog = function () use ($tmpLog): array {
    $lines = array_filter(explode(PHP_EOL, (string) file_get_contents($tmpLog)));
    return array_map(fn($l) => json_decode($l, true), $lines);
};

echo "1. Default configuration is simulated\n";
app_config_override_for_tests($base);
check(notify_mode() === 'simulated', 'mode is simulated with defaults');
check(app_env() === 'local', 'environment defaults to local');

echo "2. SMS: simulated result keeps the legacy contract and is distinguishable\n";
$otpLike = '482913';
$sms = notify_sms('+1 555-0100-123', "Hello, code {$otpLike}. Student Test Pupil was absent.", ['source' => 'test', 'student_id' => 42]);
check($sms['success'] === true, 'success = true (business flow continues)');
check($sms['simulated'] === true, 'simulated = true');
check($sms['status'] === 'simulated', 'status = simulated');
check(str_starts_with((string) $sms['message_sid'], 'SIM-'), 'message_sid has SIM- prefix');
check(notify_transport_calls() === 0, 'no transport call was made');

$log = $readLog();
$entry = end($log);
check(($entry['delivery'] ?? null) === 'simulated', 'log entry marked delivery = simulated');
check(($entry['to'] ?? '') !== '' && !str_contains($entry['to'], '555'), 'recipient phone is masked');
check(str_ends_with($entry['to'] ?? '', '23'), 'masked phone keeps only the last 2 digits');
check(array_key_exists('body', $entry) && $entry['body'] === null, 'message body omitted by default');
check(!str_contains((string) file_get_contents($tmpLog), $otpLike), 'verification-like code not present in log');
check(!str_contains((string) file_get_contents($tmpLog), 'Test Pupil'), 'personal name not present in log');
check(($entry['context']['student_id'] ?? null) === 42, 'safe scalar context retained');

echo "3. Email: masked recipient, no body, redacted subject\n";
$mail = notify_mail('parent.one@example.test', "Your code {$otpLike}", "<p>Your code is {$otpLike}</p>", ['template' => 'otp_test', 'note' => 'free text with spaces']);
check($mail['success'] === true && $mail['simulated'] === true, 'simulated success');
$log = $readLog();
$entry = end($log);
check(($entry['to'] ?? '') === 'p***@example.test', 'email masked');
check(array_key_exists('body', $entry) && $entry['body'] === null, 'email body never logged');
check(!str_contains((string) file_get_contents($tmpLog), $otpLike), 'code not present in log (subject redacted)');
check(!isset($entry['context']['note']), 'unsafe free-text context dropped');

echo "4. Opt-in body logging is redacted and local-only\n";
app_config_override_for_tests(array_replace_recursive($base, ['notify' => ['log_message_bodies' => true]]));
notify_sms('5550100199', "Code {$otpLike} for test");
$log = $readLog();
$entry = end($log);
check(is_string($entry['body'] ?? null) && str_contains($entry['body'], '[redacted]'), 'body present but code redacted');
check(!str_contains((string) file_get_contents($tmpLog), $otpLike), 'code still absent from log');

echo "5. Live delivery cannot be enabled in local mode\n";
app_config_override_for_tests(array_replace_recursive($base, ['app' => ['env' => 'local'], 'notify' => [
    'driver' => 'live', 'live_enabled' => true,
    'twilio' => ['account_sid' => 'ACfake', 'auth_token' => 'fake', 'from_number' => '+15550100000'],
]]));
check(notify_mode() === 'simulated', 'local + live requested -> still simulated');
$sms = notify_sms('+15550100111', 'test');
check($sms['simulated'] === true && notify_transport_calls() === 0, 'no transport call in local mode');

app_config_override_for_tests(array_replace_recursive($base, ['app' => ['env' => 'staging'], 'notify' => ['driver' => 'live', 'live_enabled' => true]]));
check(notify_mode() === 'simulated', 'unknown env treated as local -> simulated');

app_config_override_for_tests(array_replace_recursive($base, ['app' => ['env' => 'production'], 'notify' => ['driver' => 'live', 'live_enabled' => false]]));
check(notify_mode() === 'simulated', 'production without live_enabled -> simulated');

app_config_override_for_tests(array_replace_recursive($base, ['app' => ['env' => 'production'], 'notify' => ['driver' => 'live', 'live_enabled' => true]]));
check(notify_mode() === 'live', 'production + driver live + live_enabled -> live (mode only; nothing is sent by this test)');

echo "6. Database guard refuses non-dev databases in local mode (no connection attempted)\n";
$child = __DIR__ . '/fixtures/db_guard_child.php';
$cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($child) . ' 2>&1';
$output = [];
exec($cmd, $output, $code);
check($code === 1, 'original DB name in local mode -> refused (exit 1)');
check(str_contains(implode("\n", $output), 'refusing to connect'), 'refusal reason reported');
$output = [];
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($child) . ' dev 2>&1', $output, $code);
check($code === 0, 'baltimoreschool_dev in local mode -> allowed by the guard');

echo "7. Source scan: no direct outbound calls outside the gateway\n";
$offenders = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/portal', FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
    if ($f->getExtension() !== 'php' || str_starts_with($rel, 'portal/twilio/') || $rel === 'portal/lib/notify.php') {
        continue;
    }
    $src = (string) file_get_contents($f->getPathname());
    if (preg_match('/(?<![\w>])@?mail\s*\(|curl_init\s*\(|api\.twilio\.com/', $src)) {
        $offenders[] = $rel;
    }
}
check($offenders === [], 'no mail()/curl/Twilio calls outside portal/lib/notify.php' . ($offenders ? ' -> ' . implode(', ', $offenders) : ''));

@unlink($tmpLog);
echo "\n{$passes} passed, {$failures} failed\n";
exit($failures > 0 ? 1 : 0);
