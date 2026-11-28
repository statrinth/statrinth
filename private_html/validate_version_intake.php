<?php
require_once __DIR__ . '/env.php';
require_once __DIR__ . '/project.php';
require_once __DIR__ . '/version.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error . "\n");

$project_batch_size = 100;
$version_page_size = 100;
$number_of_projects = numberOfProjects($conn);
if ($number_of_projects === null) die("Unable to count projects.\n");

$number_of_batches = (int) ceil($number_of_projects / $project_batch_size);
echo "Starting version intake validation for $number_of_projects projects in $number_of_batches batches.\n";

for ($batch = 0; $batch < $number_of_batches; $batch++) {
    $projects = allProjects($conn, $batch * $project_batch_size, $project_batch_size);
    if ($projects === null) {
        echo "Unable to read project batch " . $batch + 1 . ". Skipping.\n";
        continue;
    }

    echo "Processing batch " . $batch + 1 . " of $number_of_batches.\n";

    $project_ids = array_column($projects, 'project_id');
    $database_counts = numberOfProjectVersionsByProjectIds($conn, $project_ids);
    if ($database_counts === null) {
        echo "Unable to count database versions for this batch. Skipping.\n";
        continue;
    }

    $projects_response = openProjectsStream($project_ids);
    $projects_stream = $projects_response['stream'];
    $upstream_status = $projects_response['status'];
    if ($projects_stream === false || $upstream_status < 200 || $upstream_status >= 300) {
        if (is_resource($projects_stream)) fclose($projects_stream);
        echo "Unable to fetch remote projects for this batch. HTTP response code: $upstream_status. Skipping.\n";
        continue;
    }

    $projects_json = stream_get_contents($projects_stream);
    fclose($projects_stream);
    $remote_projects = json_decode($projects_json, true);
    if (!is_array($remote_projects) || !array_is_list($remote_projects)) {
        echo "Invalid remote project response for this batch. Skipping.\n";
        continue;
    }

    $remote_projects_by_id = [];
    foreach ($remote_projects as $remote_project) {
        if (isset($remote_project['id']) && is_array($remote_project['versions'] ?? null)) {
            $remote_projects_by_id[$remote_project['id']] = $remote_project;
        }
    }

    foreach ($projects as $project) {
        $project_id = $project['project_id'];
        if (!isset($remote_projects_by_id[$project_id])) {
            echo "No valid remote project data for {$project['project_name']} ($project_id). Skipping.\n";
            continue;
        }

        $database_count = $database_counts[$project_id] ?? 0;
        $remote_count = count($remote_projects_by_id[$project_id]['versions']);
        echo "{$project['project_name']} ($project_id): remote $remote_count, database $database_count. ";
        if ($remote_count <= $database_count) {
            echo "Already current.\n";
            continue;
        }

        $remote_versions = [];
        $versions_fetched = 0;
        $offset = 0;
        $api_error = null;

        do {
            $version_response = openProjectVersionStream($project_id, $version_page_size, $offset);
            $version_stream = $version_response['stream'];
            $upstream_status = $version_response['status'];

            if ($version_stream === false || $upstream_status < 200 || $upstream_status >= 300) {
                if (is_resource($version_stream)) fclose($version_stream);
                $api_error = "HTTP response code: $upstream_status";
                break;
            }

            $page_count = 0;
            foreach (streamProjectVersionObjects($version_stream) as $version) {
                if (!is_array($version) || isset($version['error']) || !isset($version['id'], $version['name'], $version['version_type'])) {
                    $api_error = is_array($version) && isset($version['error']) ? $version['error'] : 'Invalid version data';
                    break;
                }

                $game_versions = $version['game_versions'] ?? [];
                $remote_versions[] = [
                    'id' => $version['id'],
                    'name' => $version['name'],
                    'type' => $version['version_type'],
                    'project_id' => $project_id,
                    'game_version' => is_array($game_versions) && $game_versions ? end($game_versions) : null,
                    'discontinued' => 0
                ];
                $versions_fetched++;
                $page_count++;
            }
            fclose($version_stream);

            sleep(1);
            if ($api_error !== null || $page_count < $version_page_size) break;

            $offset += $page_count;
        } while (true);

        if ($api_error !== null) {
            echo "Could not fetch all remote versions for {$project['project_name']} ($project_id): $api_error. Skipping.\n";
            continue;
        }

        if ($versions_fetched !== $remote_count) {
            echo "Fetched $versions_fetched of $remote_count remote versions. Skipping incomplete sync.\n";
            continue;
        }

        if (!$conn->begin_transaction()) {
            echo "Could not start database transaction. Skipping.\n";
            continue;
        }

        if (updateVersions($conn, $remote_versions) && $conn->commit()) {
            echo "Synced $remote_count remote versions.\n";
        } else {
            $conn->rollback();
            echo "Database sync failed; changes rolled back.\n";
        }
    }
}

$conn->close();
echo "Version intake validation completed.\n";
