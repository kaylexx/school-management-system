<?php

declare(strict_types=1);

// Keep the file and its handle in place for the lifetime of the fixture process.
// Never unlink the file while another process could be waiting on it.
$devFixtureLockPath = dirname(__DIR__, 3) . '/storage/dev/database-fixtures.lock';
$devFixtureLockDirectory = dirname($devFixtureLockPath);
if (!is_dir($devFixtureLockDirectory)
    && !@mkdir($devFixtureLockDirectory, 0700, true)
    && !is_dir($devFixtureLockDirectory)) {
    fwrite(STDERR, "Unable to create the development fixture lock directory.\n");
    exit(1);
}
$devFixtureLock = @fopen($devFixtureLockPath, 'c');
if ($devFixtureLock === false || !flock($devFixtureLock, LOCK_EX)) {
    fwrite(STDERR, "Unable to lock the development fixture database.\n");
    exit(1);
}
