<?php
$envFile = __DIR__ . '/../env.php';
if (!file_exists($envFile)) $envFile = '/home/statrinth/domains/statrinth.minecraftr.us/private_html/env.branch.php';
require_once $envFile;

$test = false;
if (isset($_GET['test'])) $test = $_GET['test'] === 'true';

$conn = null;

if (!$test) {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

$allowed_hosts = $test ? ['localhost', ''] : ['statrinth.minecraftr.us', 'team.1100.itws.rpi.faisaln.com', 'localhost'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (!in_array($origin, $allowed_hosts)) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

if (!$test && (!isset($_SERVER['HTTP_CONTENT_TYPE']) || $_SERVER['HTTP_CONTENT_TYPE'] !== 'application/json')) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Bad Request: Content-Type must be application/json', 'content_type' => $_SERVER['HTTP_CONTENT_TYPE'] ?? null]);
    exit;
}

$intake_data = json_decode(file_get_contents('php://input'), true);

$valid = true;

if (!isset($intake_data['id']) || !is_string($intake_data['id'])) $valid = false;
if (!isset($intake_data['name']) || !is_string($intake_data['name'])) $valid = false;
if (!isset($intake_data['slug']) || !is_string($intake_data['slug'])) $valid = false;
if (!isset($intake_data['summary']) || !is_string($intake_data['summary'])) $valid = false;
if (!isset($intake_data['downloads']) || !is_int($intake_data['downloads'])) $valid = false;

if (!$valid) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Bad Request: Invalid data']);
    exit;
}

if (!$test) {
    $stmt = $conn->prepare("INSERT IF NOT EXISTS INTO projects (project_id, project_name, project_slug, summary, downloads) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $intake_data['id'], $intake_data['name'], $intake_data['slug'], $intake_data['summary'], $intake_data['downloads']);
    if (!$stmt->execute()) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database Error: ' . $stmt->error]);
        exit;
    }
    $stmt->close();
    $conn->close();
}

echo json_encode(['status' => 'success', 'data' => $intake_data]);
