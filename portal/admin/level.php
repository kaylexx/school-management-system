<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';

require_role(ROLE_ADMIN);
header('Cache-Control: no-store');
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
header('Location: ../v2/admin/academic-setup.php?view=classes', true, 302);