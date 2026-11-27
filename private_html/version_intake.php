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

$batches = ceil(($numberOfProjects - $numberOfProjectsThatHaveVersions) / $limit);
$estimated_time = $batches * 200; // 200 seconds per batch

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

        $version_response = openProjectVersionStream($project['project_id']);
        $version_stream = $version_response['stream'];
        $upstream_status = $version_response['status'];

        if ($version_stream === false || $upstream_status < 200 || $upstream_status >= 300) {
            if (is_resource($version_stream)) fclose($version_stream);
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

        $versions_to_update = [];
        $api_error = false;
        foreach (streamProjectVersionObjects($version_stream) as $version) {
            if (isset($version['error'])) {
                echo "Error fetching data: " . $version['error'] . "\n";
                $api_error = true;
                break;
            }
            $versions_to_update[] = [
                'id' => $version['id'],
                'name' => $version['name'],
                'type' => $version['version_type'],
                'project_id' => $project['project_id'],
                'game_version' => end($version['game_versions']),
                'discontinued' => 0
            ];

            if (count($versions_to_update) === 100) {
                updateVersions($conn, $versions_to_update);
                $versions_to_update = [];
            }
        }
        if (!$api_error && $versions_to_update) updateVersions($conn, $versions_to_update);
        fclose($version_stream);
        sleep(1);

        echo "Done.\n";
    }

    $time = microtime(true) - $time;
    echo "Batch time taken: $time seconds\n";
}

$conn->close();

echo "Data intake completed.\n";
