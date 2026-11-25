<?php
require_once 'env.php';
require_once 'project.php';
require_once 'version.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$skip_rows = 0;
$limit = 100;

// Get projects in the database
$projects = allProjects($conn);
$rows = count($projects);
$runs = ceil(($rows - $skip_rows) / $limit);
$estimated_time = ($rows - $skip_rows) * 10; // 10 seconds per batch

echo "Starting data intake process.\n";
echo "Skipping first $skip_rows rows with limit $limit.\n";
echo "Total runs: $runs\n";
echo "Estimated time remaining: $estimated_time seconds\n";

for ($i = $skip_rows; $i < $runs; $i++) {
    echo "Processing batch " . $i + 1 . " of " . $runs . "\n";

    $projects = allProjects($conn, $i * 100, $limit);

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

        for ($k = 0; $k < count($data); $k++) {
            $version = $data[$k];

            $intake_data = [
                'id' => $version['id'],
                'name' => $version['name'],
                'type' => $version['version_type'],
                'project_id' => $project['project_id'],
                'game_version' => end($version['game_versions']),
                'discontinued' => 0
            ];

            updateVersion($conn, $intake_data);
        }

        sleep(1);

        echo "Done.\n";
    }
}

$conn->close();

echo "Data intake completed.\n";
