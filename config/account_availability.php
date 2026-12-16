<?php
declare(strict_types=1);

/** Use the same route registry as the public navigation. Closed before shell integration. */
function account_route_enabled(string $key): bool
{
    if (!function_exists('bs2_route_enabled')) {
        $base = dirname(__DIR__) . '/templates/ui/base.php';
        if (!is_file($base)) {
            return false;
        }
        defined('BS2_TEMPLATE') || define('BS2_TEMPLATE', true);
        require_once $base;
    }
    return function_exists('bs2_route_enabled') && bs2_route_enabled($key);
}
