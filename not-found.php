<?php
declare(strict_types=1);
// @public — W-06 Page not found (Batch V2-01). Always answers with HTTP 404.
// .htaccess sends public addresses that do not exist here. Static: no session, no database.

const BS2_PUBLIC_PAGE = true;
require __DIR__ . '/templates/public/site.php';

ps_not_found();
