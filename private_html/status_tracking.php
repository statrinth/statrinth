<?php

function statusTrackingPath(): string
{
    return __DIR__ . '/intake_status';
}

function updateStatusTracking(string $status, string $phase, int $progress = 0, int $total = 0, string $detail = '', bool $start = false): bool
{
    $path = statusTrackingPath();
    $existing = [];
    if (is_file($path)) {
        $decoded = json_decode((string) file_get_contents($path), true);
        if (is_array($decoded)) $existing = $decoded;
    }

    $startedAt = $start ? date(DATE_ATOM) : $existing['started_at'] ?? date(DATE_ATOM);
    $payload = [
        'status' => $status,
        'phase' => $phase,
        'progress' => $progress,
        'total' => $total,
        'detail' => $detail,
        'started_at' => $startedAt,
        'updated_at' => date(DATE_ATOM)
    ];

    $tempPath = $path . '.tmp';
    $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false) return false;
    if (file_put_contents($tempPath, $json . PHP_EOL, LOCK_EX) === false) return false;
    return rename($tempPath, $path);
}

function readStatusTracking(): array
{
    $path = statusTrackingPath();
    if (!is_file($path)) return [];

    $decoded = json_decode((string) file_get_contents($path), true);
    return is_array($decoded) ? $decoded : [];
}
