<?php
set_time_limit(0);
require_once __DIR__ . '/status_tracking.php';

register_shutdown_function(static function (): void {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'] ?? 0, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        updateStatusTracking('FAILED', 'refresh', 0, 2, ($error['message'] ?? 'Fatal PHP error') . ' in ' . ($error['file'] ?? 'unknown') . ':' . ($error['line'] ?? 0));
    }
});

updateStatusTracking('RUNNING', 'mod_intake', 0, 2, 'Starting project mod intake');
require __DIR__ . '/mod_intake.php';

updateStatusTracking('RUNNING', 'version_intake_validation', 0, 2, 'Mod intake completed; starting version intake validation');
require __DIR__ . '/validate_version_intake.php';

$last_intake_success = date(DATE_ATOM);
if (file_put_contents(__DIR__ . '/last_intake_success', $last_intake_success . PHP_EOL, LOCK_EX) === false) {
    updateStatusTracking('FAILED', 'last_intake_success', 2, 2, 'Both intake scripts completed, but last_intake_success could not be written');
    http_response_code(500);
    echo "Failed to write last_intake_success.\n";
    exit(1);
}

updateStatusTracking('SUCCESS', 'complete', 2, 2, 'Mod intake and version intake validation completed successfully');
echo "last_intake_success=$last_intake_success\n";
