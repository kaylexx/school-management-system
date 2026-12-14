<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/auth.php';
require_role(ROLE_PRINCIPAL);
auth_clear_session();
header('Location: ../index.php', true, 302);