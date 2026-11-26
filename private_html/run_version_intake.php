<?php
header('Content-Type: text/html; charset=utf-8');
while (ob_get_level() > 0) ob_end_flush();
ob_implicit_flush(true);

require_once '../../private_html/env.php';
require_once '../../private_html/project.php';
require_once '../../private_html/version.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$skip_rows = 8;
$limit = 100;

// Get projects in the database
$projects = allProjects($conn);
$rows = count($projects);
$runs = ceil(($rows - $skip_rows) / $limit);
$estimated_time = ($rows - $skip_rows) * 10; // 10 seconds per batch
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Test Loop Stream</title>
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">
</head>

<body>
    <?php
    echo '<pre>';
    echo "Starting data intake process.\n";
    echo "Total runs: $runs\n";
    echo "Skipping first $skip_rows rows.\n";
    echo "Estimated time remaining: $estimated_time seconds\n";
    flush();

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

            flush();
            sleep(1);

            echo "Done.\n";
        }
    }

    echo "Data intake completed.\n";
    echo '</pre>';
    flush();
    ?>
</body>

</html>