<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__, 2);
if (!is_file($root . '/templates/shell/account.php')) {
    echo "SKIP account views: shared shell is outside this checkout.\n";
    exit;
}
foreach ([
    'login' => 'Sign in', 'parent' => 'For example S-20418', 'student' => 'Parent phone number',
    'confirmed' => 'You can sign in now.', 'confirmation-failed' => 'Email not confirmed yet',
    'verify' => 'The email is simulated. No email was sent.', 'activate' => 'Activate your account',
    'recover' => 'I already have a code', 'recover-code' => 'Choose a new password',
] as $screen => $expected) {
    $source = '<?php session_save_path(sys_get_temp_dir()); require "portal/lib/account_views.php"; '
        . 'session_bootstrap(); $_SESSION["account_email_label"] = "f•••@example.test"; '
        . 'register_shutdown_function(static fn() => session_destroy()); account_v2_page(' . var_export($screen, true) . ', "f•••@example.test");';
    $process = proc_open([PHP_BINARY, '-d', 'display_errors=stderr'], [['pipe','r'],['pipe','w'],['pipe','w']], $pipes, $root);
    fwrite($pipes[0], $source);
    fclose($pipes[0]);
    $body = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0 || $stderr !== '' || !str_contains($body, $expected)
        || substr_count($body, '<h1') !== 1) {
        fwrite(STDERR, "FAIL account view $screen\n" . $stderr);
        exit(1);
    }
    echo "PASS account view $screen\n";
}