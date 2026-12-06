<?php
$envFile = __DIR__ . '/../env.php';
if (!file_exists($envFile)) $envFile = '/home/statrinth/domains/statrinth.minecraftr.us/private_html/env.branch.php';
require_once $envFile;

require_once '../private_html/project.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$slug = $_GET['slug'] ?? '';

if (!preg_match('/\A[A-Za-z0-9_-]+\z/', $slug)) {
    http_response_code(404);
    include '404.html';
    exit();
}

$project = findProject($conn, $slug);

if (!$project) {
    http_response_code(404);
    include '404.html';
    exit();
}

exit(json_encode($project));
