<?php
declare(strict_types=1);

/** A-01 Dashboard address named in the screen specifications. The Dashboard lives in accounts.php; this keeps the named address working. */
require_once __DIR__ . '/../../lib/account_flow.php';
require_role(ROLE_ADMIN);
$school = auth_positive_id($_GET['school'] ?? null);
header('Cache-Control: no-store');
header('Location: accounts.php?view=dashboard' . ($school !== null ? '&school=' . $school : ''), true, 302);
exit;
