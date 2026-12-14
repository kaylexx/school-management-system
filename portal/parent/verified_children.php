<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/school_authority.php';
require_once __DIR__.'/../lib/db.php';
$parent=require_role(ROLE_PARENT);
if (!isset($_SESSION['auth_epoch'])) {
    auth_deny('session_expired', 'html');
}
header('Cache-Control: no-store');
$e=static fn (string $text): string => htmlspecialchars($text,ENT_QUOTES,'UTF-8');
try {
    $records=school_parent_children(db(),$parent['userID'],null);
} catch (Throwable) {
    $records=null;
    http_response_code(503);
}
?>
<!doctype html>
<html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verified Student relationships</title><main>
<a href="profile.php">Back to profile</a>
<h1>Verified Student relationships</h1>
<?php if ($records === null): ?>
<p role="alert">Student summaries are temporarily unavailable. Please try again.</p>
<?php elseif (!$records): ?>
<p>No verified Student relationships are available. Contact your school for assistance.</p>
<?php else: ?>
<ul>
<?php foreach ($records as $record): ?>
<li><strong><?= $e($record['firstName'].' '.$record['surName']) ?></strong> · <?= $e($record['schoolName']) ?></li>
<?php endforeach; ?>
</ul>
<p>Historical academic records are unavailable here.</p>
<?php endif; ?>
</main></html>
