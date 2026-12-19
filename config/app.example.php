<?php
/**
 * Baltimore Schools 2.0: configuration TEMPLATE (tracked in git, contains no secrets).
 *
 * Setup:
 *   1. Copy this file to config/app.local.php (git-ignored, web-denied).
 *   2. Fill in the values for YOUR environment.
 *   3. Never commit app.local.php and never paste its contents into chat, docs or tickets.
 *
 * See docs/engineering/LOCAL_ENVIRONMENT_PLAN.md.
 */
return [
    'app' => [
        // 'local' or 'production'. In 'local':
        //   - the database name MUST be 'baltimoreschool_dev' (synthetic data only), and
        //   - outbound SMS/email can never be enabled.
        'env' => 'local',
        // The school's local timezone; all dates, periods and "today" use it (D-019).
        'timezone' => 'America/New_York',
    ],

    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'baltimoreschool_dev',
        'user' => 'bs_dev',
        'pass' => '',               // set in app.local.php only
    ],

    'notify' => [
        // 'log' = simulated delivery (nothing leaves the machine), 'live' = real delivery.
        // 'live' takes effect ONLY when app.env === 'production' AND live_enabled === true
        // AND the credentials below are present. Otherwise 'log' is used.
        'driver'       => 'log',
        'live_enabled' => false,

        // Simulated-delivery log. Recipients are always masked and verification codes are
        // always redacted. Message bodies are omitted unless this is true (local only).
        'log_message_bodies' => false,

        'twilio' => [
            'account_sid' => '',    // production only, set in app.local.php
            'auth_token'  => '',
            'from_number' => '',
        ],
        'mail' => [
            'from_address' => '',   // production only
            'from_name'    => 'Baltimore Schools 2.0',
            'reply_to'     => '',
        ],
    ],

    'bell' => [
        // School-specific bell periods (migration 045). 'registered': a Principal's school schedule must name an
        // open authorization issued for that school by a district Administrator (bell_grant_school_authorization()).
        // 'reference': a structured reference alone, for local development only; production always uses 'registered'.
        // Which institutional office issues authorizations is not confirmed yet.
        'authorization' => 'registered',
    ],

    'dev' => [
        // Password assigned to synthetic seed accounts (Batch 01B). Local only.
        'seed_password' => '',
    ],
];
