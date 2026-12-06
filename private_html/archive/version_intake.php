<?php
$envFile = __DIR__ . '/../env.php';
if (!file_exists($envFile)) $envFile = '/home/statrinth/domains/statrinth.minecraftr.us/private_html/env.branch.php';
require_once $envFile;
require_once 'project.php';
require_once 'version.php';
require_once __DIR__ . '/../status_tracking.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    updateStatusTracking('FAILED', 'version_intake', 0, 0, 'Database connection failed: ' . $conn->connect_error);
    die("Connection failed: " . $conn->connect_error);
}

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

    $time = microtime(true);
    $projects = allProjects($conn, $i * $limit, $limit);
    if ($projects === null) {
        echo "Unable to read project batch. Skipping.\n";
        continue;
    }

    $project_ids = array_column($projects, 'project_id');
    $projects_response = openProjectsStream($project_ids);
    $projects_stream = $projects_response['stream'];
    $upstream_status = $projects_response['status'];
    if ($projects_stream === false || $upstream_status < 200 || $upstream_status >= 300) {
        if (is_resource($projects_stream)) fclose($projects_stream);
        echo "Error fetching project batch. HTTP response code: $upstream_status. Skipping.\n";
        continue;
    }

    $projects_json = stream_get_contents($projects_stream);
    fclose($projects_stream);
    sleep(1);
    $remote_projects = json_decode($projects_json, true);
    if (!is_array($remote_projects) || !array_is_list($remote_projects)) {
        echo "Invalid remote project response. Skipping batch.\n";
        continue;
    }

    $remote_projects_by_id = [];
    foreach ($remote_projects as $remote_project) {
        if (isset($remote_project['id'])) $remote_projects_by_id[$remote_project['id']] = $remote_project;
    }

    $missing_project_ids = [];
    $expected_version_ids_by_project = [];
    $version_ids = [];
    foreach ($projects as $project) {
        $project_id = $project['project_id'];
        if (!isset($remote_projects_by_id[$project_id])) {
            echo "Project not found: {$project['project_name']} ($project_id).\n";
            $missing_project_ids[] = $project_id;
            continue;
        }

        $remote_version_ids = $remote_projects_by_id[$project_id]['versions'] ?? null;
        if (!is_array($remote_version_ids)) {
            echo "Invalid version ID list for {$project['project_name']} ($project_id). Skipping project.\n";
            continue;
        }

        $expected_version_ids_by_project[$project_id] = array_values(array_unique(array_filter($remote_version_ids, 'is_string')));
        $version_ids = array_merge($version_ids, $expected_version_ids_by_project[$project_id]);
    }

    $fetch_result = fetchVersionIntakeData($version_ids);
    if ($fetch_result['error'] !== null) {
        echo "Error fetching bulk versions: {$fetch_result['error']}. Skipping batch.\n";
        continue;
    }

    $requested_version_ids = array_fill_keys($version_ids, true);
    $versions_by_project = [];
    foreach ($fetch_result['versions'] as $version) {
        if (!isset($requested_version_ids[$version['id']]) || !isset($expected_version_ids_by_project[$version['project_id']])) continue;
        $versions_by_project[$version['project_id']][$version['id']] = $version;
    }

    $versions_to_update = [];
    foreach ($expected_version_ids_by_project as $project_id => $expected_ids) {
        $project_versions = $versions_by_project[$project_id] ?? [];
        if (count($project_versions) !== count($expected_ids)) {
            echo "Fetched " . count($project_versions) . " of " . count($expected_ids) . " versions for {$project_id}; skipping incomplete project.\n";
            continue;
        }
        $versions_to_update = array_merge($versions_to_update, array_values($project_versions));
        echo "Fetched " . count($expected_ids) . " versions for {$project_id}.\n";
    }

    if (!$missing_project_ids && !$versions_to_update) {
        echo "No database changes needed.\n";
        continue;
    }

    if (!$conn->begin_transaction()) {
        echo "Could not start database transaction. Skipping batch.\n";
        continue;
    }

    foreach ($missing_project_ids as $project_id) {
        deleteProjectVersions($conn, $project_id);
        deleteProject($conn, $project_id);
    }

    if (updateVersions($conn, $versions_to_update) && $conn->commit()) {
        echo "Batch intake completed.\n";
    } else {
        $conn->rollback();
        echo "Database intake failed; changes rolled back.\n";
    }

    echo "Batch time taken: " . (microtime(true) - $time) . " seconds\n";
}

$conn->close();

echo "Data intake completed.\n";
