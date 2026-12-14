<?php
declare(strict_types=1);
// @public — loopback-only synthetic frontend preview, no application data.
require_once __DIR__.'/lib/config.php';
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)
    || app_env() !== 'local' || config('db.name') !== 'baltimoreschool_dev'
    || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(404);
    exit;
}
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; font-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'unsafe-inline'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
if (($_GET['asset'] ?? null) === 'tokens') {
    header('Content-Type: text/css; charset=utf-8');
    readfile(__DIR__.'/../docs/design-system/tokens/bs2-tokens.css');
    exit;
}
$base=__DIR__.'/../docs/engineering/evidence/frontend/';
$font = match ($_GET['asset'] ?? null) {
    'inter-4.1' => 'Inter-4.1.woff2',
    'bricolage-5.2.5' => 'Bricolage-5.2.5-full.woff2',
    default => null,
};
if ($font !== null) {
    header('Content-Type: font/woff2');
    header('X-Content-Type-Options: nosniff');
    readfile($base.'principal-fonts/'.$font);
    exit;
}
if (isset($_GET['principal-icon'])) {
    $icon = $_GET['principal-icon'];
    $allowed = ['Arrow','Calendar','Calendar1','Chart','Chart1','Check','Check1','Chevron',
        'Clock','Home','Info','Logout','Menu','Minus','Note','People','School','School1',
        'Close','AlertTriangle','LoadingClock'];
    if (!in_array($icon, $allowed, true) || !is_file($base.'principal-assets/'.$icon.'.svg')) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: image/svg+xml');
    header('X-Content-Type-Options: nosniff');
    readfile($base.'principal-assets/'.$icon.'.svg');
    exit;
}
if (($_GET['asset'] ?? null) === 'principal-css') {
    header('Content-Type: text/css; charset=utf-8');
    readfile($base.'principal-dashboard.css');
    exit;
}
if (($_GET['asset'] ?? null) === 'teacher-css') {
    header('Content-Type: text/css; charset=utf-8');
    readfile($base.'teacher-attendance.css');
    exit;
}
if (($_GET['view'] ?? null) === 'teacher-attendance') {
    require $base.'teacher-attendance.php';
    exit;
}
if (($_GET['view'] ?? null) === 'principal') {
    require $base.'principal-dashboard.php';
    exit;
}
if (($_GET['view'] ?? null) === 'controls') {
    echo str_replace('../../../design-system/tokens/bs2-tokens.css','?asset=tokens',file_get_contents($base.'phase-2-controls.html'));
    exit;
}
readfile($base.'foundation.html');
