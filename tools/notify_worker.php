<?php
declare(strict_types=1);

/*
 * V2-15 notification worker: one run over the due texts of notify_outbox (portal/lib/communications.php).
 *   C:\xampp\php\php.exe tools\notify_worker.php [limit]
 * Claims due rows atomically (two workers never take the same row), checks each again just before sending
 * (mark, family link, phone, family choice; an absence waits 30 minutes after the last save or correction)
 * and sends through lib/notify.php. Outside production notify.php only simulates: nothing leaves the machine.
 * Prints counts only, never recipients or text. Production runs it from a timer (T-O-01); not scheduled here.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../portal/lib/db.php';
require_once __DIR__ . '/../portal/lib/communications.php';

if (app_env() !== 'production' && (!notify_is_simulated() || config('notify.live_enabled') !== false)) {
    fwrite(STDERR, "Outside production the notification gateway must be simulated.\n");
    exit(1);
}
$limit = max(1, min(500, (int) ($argv[1] ?? 50)));
$result = comm_worker_run(db(), $limit);
echo 'Notification worker (' . notify_mode() . "): claimed {$result['claimed']}, simulated {$result['simulated']}, accepted {$result['accepted']}, "
    . "failed {$result['failed']}, not sent {$result['cancelled']}, waiting again {$result['later']}.\n";
