<?php
declare(strict_types=1);

// S-08: reports are part of Documents (the report page is documents.php?report=N). Old links land there.
require_once __DIR__.'/../../lib/auth.php';
require_role(ROLE_STUDENT);
$id = auth_positive_id($_GET['id'] ?? null);
header('Cache-Control: private, no-store');
header('Location: documents.php'.($id !== null ? '?report='.$id : ''), true, 303);
exit;
