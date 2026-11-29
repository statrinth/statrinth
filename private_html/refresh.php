<?php
set_time_limit(0);

require __DIR__ . '/mod_intake.php';
require __DIR__ . '/validate_version_intake.php';

$last_intake_success = date(DATE_ATOM);
if (file_put_contents(__DIR__ . '/last_intake_success', $last_intake_success . PHP_EOL, LOCK_EX) === false) {
    http_response_code(500);
    echo "Failed to write last_intake_success.\n";
    exit(1);
}

echo "last_intake_success=$last_intake_success\n";
