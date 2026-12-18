<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/fixtures/dev_database_lock.php';
require_once __DIR__ . '/../../portal/lib/db.php';

$pdo = db();
if (app_env() !== 'local' || $pdo->query('SELECT DATABASE()')->fetchColumn() !== DEV_DATABASE_NAME
    || config('notify.driver') !== 'log' || config('notify.live_enabled') !== false) {
    throw new RuntimeException('An isolated synthetic database and simulated delivery are required.');
}

$root = dirname(__DIR__,2);
$cgi = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . (PHP_OS_FAMILY === 'Windows' ? 'php-cgi.exe' : 'php-cgi');
$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bs2-registration-' . bin2hex(random_bytes(8));
if (!mkdir($dir,0700)) {
    throw new RuntimeException('Unable to create an isolated session fixture.');
}

/** Exercise the actual registration entry points with isolated synthetic session state. */
function registration_response_fixture(string $route, array $post, array $session): array
{
    global $root,$cgi,$dir;
    $file = $root . '/portal/' . $route;
    $id = bin2hex(random_bytes(16));
    $encoded = '';
    foreach ($session as $key=>$value) {
        $encoded .= $key . '|' . serialize($value);
    }
    file_put_contents($dir . '/sess_' . $id,$encoded);
    $input = http_build_query($post);
    $env = array_merge(getenv(),[
        'REDIRECT_STATUS'=>'200','SCRIPT_FILENAME'=>$file,'SCRIPT_NAME'=>'/pgcps/portal/'.$route,
        'REQUEST_METHOD'=>$post ? 'POST' : 'GET','QUERY_STRING'=>'','HTTP_COOKIE'=>'PHPSESSID='.$id,
        'CONTENT_TYPE'=>'application/x-www-form-urlencoded','CONTENT_LENGTH'=>(string)strlen($input),
    ]);
    $process = proc_open([$cgi,'-d','session.save_path='.$dir,'-d','session.serialize_handler=php',
        '-d','display_errors=0','-d','log_errors=0'],
        [['pipe','r'],['pipe','w'],['pipe','w']],$pipes,dirname($file),$env);
    if (!is_resource($process)) {
        throw new RuntimeException('The CGI fixture did not start.');
    }
    fwrite($pipes[0],$input);
    fclose($pipes[0]);
    $raw=stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process)!==0) {
        throw new RuntimeException('The CGI fixture failed.');
    }
    [$headers,$body]=array_pad(preg_split('/\r?\n\r?\n/',$raw,2),2,'');
    preg_match('/^Status:\s*(\d+)/mi',$headers,$match);
    return [(int)($match[1] ?? 200),json_decode($body,true)];
}
function registration_expect(bool $result, string $label): void
{
    if (!$result) {
        throw new RuntimeException('FAIL ' . $label);
    }
    echo 'PASS ' . $label . PHP_EOL;
}

try {
    $token = bin2hex(random_bytes(32));
    $session = ['account_csrf'=>['register'=>$token,'verify-email'=>$token,'resend-email'=>$token]];
    $email = 'registration-gate-' . bin2hex(random_bytes(8)) . '@example.test';
    $password = bin2hex(random_bytes(15));
    $payload = ['email'=>$email,'firstName'=>'Fictional','surName'=>'Fixture','password'=>$password,
        'confirm_password'=>$password,'phone'=>'410-555-0142','guardianPhone'=>'410-555-0142','guardianName'=>'Fictional Guardian',
        'studentID'=>'S-00042','relationship'=>'Parent','agreeTerms'=>'1','csrf'=>$token];
    [$status] = registration_response_fixture('register_handler.php',[],$session);
    registration_expect($status===405,'registration GET cannot create an account');
    [$status] = registration_response_fixture('register_handler.php',['role'=>'student','csrf'=>'forged']+$payload,$session);
    registration_expect($status===403,'registration requires a valid session CSRF token');
    foreach (['parent','student','admin','principal','teacher',['parent']] as $role) {
        [$status,$body] = registration_response_fixture('register_handler.php',['role'=>$role]+$payload,$session);
        registration_expect($status===404 && ($body['status'] ?? null)==='error','closed enrollment rejects ' . (is_string($role) ? $role : 'malformed role'));
    }
    $challengeCount = (int)$pdo->query('SELECT COUNT(*) FROM account_email_challenges')->fetchColumn();
    $unbound = ['csrf'=>$token,'otp'=>'000000','role'=>'student','email'=>$email];
    [$status,$body] = registration_response_fixture('verify_otp_handler.php',$unbound,$session);
    registration_expect($status===200 && ($body['status'] ?? null)==='error','verification requires the original browser proof');
    [$status,$body] = registration_response_fixture('resend_otp.php',$unbound,$session);
    registration_expect($status===200 && ($body['status'] ?? null)==='success'
        && !array_intersect(['otp','code','email'],array_keys($body ?? []))
        && (int)$pdo->query('SELECT COUNT(*) FROM account_email_challenges')->fetchColumn()===$challengeCount,
        'unbound resend gives a neutral response and creates no challenge');
    $account = $pdo->prepare('SELECT COUNT(*) FROM usertable WHERE email=?');
    $account->execute([$email]);
    registration_expect((int)$account->fetchColumn()===0,'closed and denied requests leave no account');
} finally {
    foreach (glob($dir . '/sess_*') as $file) {
        unlink($file);
    }
    rmdir($dir);
}
