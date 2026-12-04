<?php

$statusTrackingPath = __DIR__ . '/intake_status';

function getStatus(): array
{
    global $statusTrackingPath;
    if (!is_file($statusTrackingPath)) return [];
    $decoded = json_decode((string) file_get_contents($statusTrackingPath), true);
    return is_array($decoded) ? $decoded : [];
}
