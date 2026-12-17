<?php
/**
 * Configuration loader (Batch 01A, B1-02).
 *
 * Reads config/app.local.php (git-ignored) on top of safe defaults. Never echo
 * configuration values: they may contain credentials.
 */

if (!function_exists('app_config')) {

    /** Absolute path of the project root (the folder that contains /portal and /config). */
    function app_root(): string
    {
        return dirname(__DIR__, 2);
    }

    /** Safe defaults: local mode, simulated notifications, no credentials. */
    function app_config_defaults(): array
    {
        return [
            'app'    => ['env' => 'local', 'timezone' => 'America/New_York'],
            'db'     => ['host' => 'localhost', 'port' => 3306, 'name' => 'baltimoreschool_dev', 'user' => '', 'pass' => ''],
            'notify' => [
                'driver' => 'log',
                'live_enabled' => false,
                'log_message_bodies' => false,
                'twilio' => ['account_sid' => '', 'auth_token' => '', 'from_number' => ''],
                'mail'   => ['from_address' => '', 'from_name' => 'Baltimore Schools 2.0', 'reply_to' => ''],
            ],
            'portal' => ['principal_landing'=>false,'teacher_landing'=>false],
            'dev'    => ['seed_password' => ''],
        ];
    }

    /** True when config/app.local.php exists. */
    function app_config_present(): bool
    {
        return is_file(app_root() . '/config/app.local.php');
    }

    /** The merged configuration array (loaded once per request). */
    function app_config(): array
    {
        $config = app_config_store();
        if ($config === null) {
            $config = app_config_defaults();
            $file = app_root() . '/config/app.local.php';
            if (is_file($file)) {
                $local = require $file;
                if (is_array($local)) {
                    $config = array_replace_recursive($config, $local);
                } else {
                    error_log('[config] config/app.local.php did not return an array; using safe defaults');
                }
            }
            app_config_store($config);
        }
        return $config;
    }

    /** Internal holder for the loaded configuration. */
    function app_config_store(?array $set = null, bool $reset = false): ?array
    {
        static $config = null;
        if ($reset) {
            $config = null;
        } elseif ($set !== null) {
            $config = $set;
        }
        return $config;
    }

    /**
     * TEST USE ONLY (CLI): replace the configuration with defaults + $overrides.
     * Ignored outside the CLI so a web request can never alter configuration this way.
     */
    function app_config_override_for_tests(array $overrides): void
    {
        if (PHP_SAPI !== 'cli') {
            return;
        }
        app_config_store(array_replace_recursive(app_config_defaults(), $overrides));
    }

    /** Dot-path lookup, e.g. config('db.name'). */
    function config(string $key, $default = null)
    {
        $value = app_config();
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    /** 'local' or 'production'. Anything unrecognised is treated as 'local' (fail safe). */
    function app_env(): string
    {
        return config('app.env') === 'production' ? 'production' : 'local';
    }

    /**
     * Apply the school's timezone (D-019) to all date handling in PHP. XAMPP ships PHP with
     * Europe/Berlin; attendance dates, periods and "today" must follow the school's local time.
     */
    function app_apply_timezone(): void
    {
        $tz = (string) config('app.timezone', 'America/New_York');
        if (!in_array($tz, timezone_identifiers_list(), true)) {
            error_log('[config] app.timezone is not a valid timezone identifier; using America/New_York');
            $tz = 'America/New_York';
        }
        date_default_timezone_set($tz);
    }

    app_apply_timezone();
}
