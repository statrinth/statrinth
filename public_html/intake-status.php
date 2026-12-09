<?php
require_once __DIR__ . '/../private_html/status.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$status = getStatus();
$fields = ['status', 'phase', 'progress', 'total', 'detail', 'started_at', 'updated_at'];
echo json_encode(array_intersect_key($status, array_flip($fields)), JSON_INVALID_UTF8_SUBSTITUTE);
