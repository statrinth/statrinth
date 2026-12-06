<?php
set_time_limit(0);
require_once __DIR__ . '/status_tracking.php';

$refreshLockPath = __DIR__ . '/refresh.lock';
$refreshLock = fopen($refreshLockPath, 'c');
if ($refreshLock === false) {
    echo "Unable to acquire the refresh run lock.\n";
    exit(1);
}

if (!flock($refreshLock, LOCK_EX | LOCK_NB)) {
    fclose($refreshLock);
    echo "Refresh skipped: another refresh run is already occurring.\n";
    exit(0);
}

$currentStatus = readStatusTracking();
if (($currentStatus['status'] ?? '') === 'RUNNING') {
    $updatedAt = isset($currentStatus['updated_at']) ? strtotime($currentStatus['updated_at']) : false;
    if ($updatedAt !== false && $updatedAt > time() - 1800) {
        fclose($refreshLock);
        echo "Refresh skipped: intake_status was updated within the last 30 minutes.\n";
        exit(0);
    }

    echo "Stale RUNNING status detected; starting a new refresh run.\n";
}

$only_errors = false;
if (in_array('only-errors', $argv, true)) {
    $only_errors = true;
    echo "Running refresh in only-errors mode.\n";
}

$skip_mod_intake = false;
if (in_array('skip-mod-intake', $argv, true)) {
    $skip_mod_intake = true;
    echo "Running refresh with mod intake skipped.\n";
}

$skip_version_intake = false;
if (in_array('skip-version-intake', $argv, true)) {
    $skip_version_intake = true;
    echo "Running refresh with version intake skipped.\n";
}

register_shutdown_function(static function (): void {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'] ?? 0, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR], true)) {
        updateStatusTracking('FAILED', 'refresh', 0, 2, ($error['message'] ?? 'Fatal PHP error') . ' in ' . ($error['file'] ?? 'unknown') . ':' . ($error['line'] ?? 0));
        return;
    }

    $currentStatus = readStatusTracking();
    if (($currentStatus['status'] ?? '') === 'RUNNING') {
        $phase = $currentStatus['phase'] ?? 'unknown phase';
        $detail = $currentStatus['detail'] ?? '';
        $failureDetail = 'Refresh process terminated before completion during ' . $phase;
        if ($detail !== '') $failureDetail .= ': ' . $detail;
        if ($error !== null) {
            $failureDetail .= '; last PHP error: ' . ($error['message'] ?? 'unknown error') . ' in ' . ($error['file'] ?? 'unknown file') . ':' . ($error['line'] ?? 0);
        }
        updateStatusTracking('FAILED', 'refresh', 0, 2, $failureDetail);
    }
});

updateStatusTracking('RUNNING', 'refresh', 0, 2, 'Starting refresh run', true);

if (!$skip_mod_intake) {
    updateStatusTracking('RUNNING', 'mod_intake', 0, 2, 'Starting project mod intake');
    require __DIR__ . '/mod_intake.php';
} else {
    echo "Skipping mod intake.\n";
}

if (!$skip_version_intake) {
    updateStatusTracking('RUNNING', 'version_intake', 1, 2, 'Starting version intake');
    require __DIR__ . '/validate_version_intake.php';
} else {
    echo "Skipping version intake.\n";
}

$last_intake_success = date(DATE_ATOM);
if (file_put_contents(__DIR__ . '/last_intake_success', $last_intake_success . PHP_EOL, LOCK_EX) === false) {
    updateStatusTracking('FAILED', 'last_intake_success', 2, 2, 'Intake scripts completed, but last_intake_success could not be written');
    http_response_code(500);
    echo "Failed to write last_intake_success.\n";
    exit(1);
}

updateStatusTracking('SUCCESS', 'complete', 2, 2, 'Mod intake and/or/nor version intake validation completed successfully');
flock($refreshLock, LOCK_UN);
fclose($refreshLock);
echo "last_intake_success=$last_intake_success\n";
