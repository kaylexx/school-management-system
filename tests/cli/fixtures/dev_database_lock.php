<?php

declare(strict_types=1);

// Linked worktrees resolve to the same Git common directory. An exported fixture
// checkout must explicitly use the same absolute lock path as the live worktrees.
$devFixtureLockPath = getenv('BS2_DEV_FIXTURE_LOCK');
if (!is_string($devFixtureLockPath) || $devFixtureLockPath === '') {
    $project = dirname(__DIR__, 3);
    $commonGit = trim((string)shell_exec('git -C ' . escapeshellarg($project)
        . ' rev-parse --path-format=absolute --git-common-dir 2>&1'));
    if (!is_dir($commonGit)) {
        fwrite(STDERR, "Set BS2_DEV_FIXTURE_LOCK to the shared fixture lock path.\n");
        exit(1);
    }
    $devFixtureLockPath = dirname($commonGit) . '/storage/dev/database-fixtures.lock';
}
if (!preg_match('~^(?:[A-Za-z]:[/\\\\]|/)~', $devFixtureLockPath)) {
    fwrite(STDERR, "The shared fixture lock path must be absolute.\n");
    exit(1);
}
$devFixtureLockDirectory = dirname($devFixtureLockPath);
if (!is_dir($devFixtureLockDirectory) && !@mkdir($devFixtureLockDirectory, 0700, true) && !is_dir($devFixtureLockDirectory)) {
    fwrite(STDERR, "Unable to create the development fixture lock directory.\n");
    exit(1);
}
$devFixtureLock = @fopen($devFixtureLockPath, 'c');
if ($devFixtureLock === false || !flock($devFixtureLock, LOCK_EX)) {
    fwrite(STDERR, "Unable to lock the development fixture database.\n");
    exit(1);
}
