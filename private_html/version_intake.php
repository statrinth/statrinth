<?php
require_once 'env.php';
require_once 'project.php';
require_once 'version.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$numberOfProjects = numberOfProjects($conn);
$numberOfProjectsThatHaveVersions = numberOfProjectsThatHaveVersions($conn);
$limit = 100;
$skip_batches = floor($numberOfProjectsThatHaveVersions / $limit);

// Get projects in the database
$projects = allProjects($conn);
$batches = ceil(($numberOfProjects - $numberOfProjectsThatHaveVersions) / $limit);
$estimated_time = $batches * 900; // 900 seconds per batch

$days = intdiv($estimated_time, 86400);
$hours = intdiv($estimated_time % 86400, 3600);
$minutes = intdiv($estimated_time % 3600, 60);
$seconds = $estimated_time % 60;

echo "Starting data intake process.\n";
echo "Skipping first $skip_batches batches with limit $limit projects per batch.\n";
echo "Total batches: $batches\n";
echo "Estimated time remaining: $estimated_time seconds ({$days} days, {$hours} hours, {$minutes} minutes, {$seconds} seconds)\n";

for ($i = $skip_batches; $i < $batches; $i++) {
    echo "Processing batch " . $i + 1 . " of " . $batches . "\n";

    $projects = allProjects($conn, $i * 100, $limit);
    $time = microtime(true);

    for ($j = 0; $j < count($projects); $j++) {
        $project = $projects[$j];

        echo "Processing project: " . $project['project_name'] . " (ID: " . $project['project_id'] . ")... ";

        $response = @file_get_contents('https://api.modrinth.com/v2/project/' . $project['project_id'] . '/version', false, stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => "Content-Type: application/json\r\n"
            ]
        ]));

        if ($response === false) {
            $upstream_status = 0;
            foreach ($http_response_header ?? [] as $header) {
                if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches)) $upstream_status = (int) $matches[1];
            }

            if ($upstream_status === 404) {
                echo "Project not found (404). Deleting from database.\n";
                deleteProjectVersions($conn, $project['project_id']);
                deleteProject($conn, $project['project_id']);
                continue;
            } else {
                echo "Error fetching data. HTTP response code: $upstream_status. Skipping.\n";
                continue;
            }
        }

        $data = json_decode($response, true);

        if (isset($data['error'])) {
            echo "Error fetching data: " . $data['error'] . "\n";
            continue;
        }

        $versions_to_update = [];
        for ($k = 0; $k < count($data); $k++) {
            $version = $data[$k];

            $versions_to_update[] = [
                'id' => $version['id'],
                'name' => $version['name'],
                'type' => $version['version_type'],
                'project_id' => $project['project_id'],
                'game_version' => end($version['game_versions']),
                'discontinued' => 0
            ];
        }
        updateVersions($conn, $versions_to_update);
        sleep(1);

        echo "Done.\n";
    }

    $time = microtime(true) - $time;
    echo "Batch time taken: $time seconds\n";
}

$conn->close();

echo "Data intake completed.\n";
