<?php
$envFile = __DIR__ . '/env.php';
if (!file_exists($envFile)) {
    $envFile = '/domains/statrinth.minecraftr.us/private_html/env.branch.php';
}
require_once $envFile;

require_once __DIR__ . '/project.php';
require_once __DIR__ . '/version.php';
require_once __DIR__ . '/statistics.php';
require_once __DIR__ . '/status_tracking.php';

$failure_log_path = __DIR__ . '/validate_version_intake.log';

function logValidatorFailure(string $failure_log_path, string $failed, string $reason): void
{
    $timestamp = date(DATE_ATOM);
    $entry = "[$timestamp] FAILED: $failed | REASON: $reason" . PHP_EOL;
    @file_put_contents($failure_log_path, $entry, FILE_APPEND | LOCK_EX);
}

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    logValidatorFailure($failure_log_path, 'Database connection', $conn->connect_error);
    updateStatusTracking('FAILED', 'version_intake_validation', 0, 0, 'Database connection failed: ' . $conn->connect_error);
    die("Connection failed: " . $conn->connect_error . "\n");
}

$project_batch_size = 100;
$number_of_projects = numberOfProjects($conn);
if ($number_of_projects === null) {
    logValidatorFailure($failure_log_path, 'Project count', 'Could not retrieve the project count from the database');
    die("Unable to count projects.\n");
}

$number_of_batches = (int) ceil($number_of_projects / $project_batch_size);
updateStatusTracking('RUNNING', 'version_intake_validation', 0, $number_of_batches, 'Starting validation for ' . $number_of_projects . ' projects across ' . $number_of_batches . ' batches');
echo "Starting version intake validation for $number_of_projects projects in $number_of_batches batches.\n";

$latest_downloads = latestGameVersionDownloads($conn);
if ($latest_downloads === null) {
    logValidatorFailure($failure_log_path, 'Latest statistics fallback', 'Could not read prior game-version download counts; starting from zero for missing values');
}
$game_version_downloads = $latest_downloads ?? [];
$game_versions_observed = [];

$all_local_game_versions = allGameVersions($conn);
if ($all_local_game_versions === null) {
    logValidatorFailure($failure_log_path, 'Local game-version data', 'Could not read or decode game_versions from the versions table');
    die("Unable to read local game versions.\n");
}
foreach ($all_local_game_versions as $game_version) {
    if (!isset($game_version_downloads[$game_version])) $game_version_downloads[$game_version] = 0;
}

$all_version_ids = [];
$projects_to_sync = [];

for ($batch = 0; $batch < $number_of_batches; $batch++) {
    $projects = allProjects($conn, $batch * $project_batch_size, $project_batch_size);
    if ($projects === null) {
        $message = "Unable to read project batch " . $batch + 1 . ". Skipping.";
        echo $message . "\n";
        logValidatorFailure($failure_log_path, "Project batch " . $batch + 1, 'Database query failed while loading up to 100 projects');
        continue;
    }

    echo "Processing project batch " . $batch + 1 . " of $number_of_batches.\n";
    updateStatusTracking('RUNNING', 'version_intake_validation', $batch + 1, $number_of_batches, 'Discovering projects in batch ' . $batch + 1 . ' of ' . $number_of_batches);

    $project_ids = array_column($projects, 'project_id');
    $database_version_ids = projectVersionIdsByProjectIds($conn, $project_ids);
    if ($database_version_ids === null) {
        echo "Unable to read database version IDs for this batch. Skipping.\n";
        logValidatorFailure($failure_log_path, "Project batch " . $batch + 1 . ' local version IDs', 'Database query failed while reading local version IDs');
        continue;
    }

    $projects_response = openProjectsStream($project_ids);
    $projects_stream = $projects_response['stream'];
    $upstream_status = $projects_response['status'];
    if ($projects_stream === false || $upstream_status < 200 || $upstream_status >= 300) {
        if (is_resource($projects_stream)) fclose($projects_stream);
        echo "Unable to fetch remote projects for this batch. HTTP response code: $upstream_status. Skipping.\n";
        logValidatorFailure($failure_log_path, "Project batch " . $batch + 1, "Bulk project API request failed with HTTP response code $upstream_status");
        continue;
    }

    $projects_json = stream_get_contents($projects_stream);
    fclose($projects_stream);
    $remote_projects = json_decode($projects_json, true);
    if (!is_array($remote_projects) || !array_is_list($remote_projects)) {
        echo "Invalid remote project response for this batch. Skipping.\n";
        logValidatorFailure($failure_log_path, "Project batch " . $batch + 1, 'Bulk project API returned invalid JSON or an unexpected response shape');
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
            echo "No valid remote project data for {$project['project_name']} ($project_id). Removing project and versions.\n";
            if (!$conn->begin_transaction()) {
                echo "Could not start database transaction for $project_id. Skipping removal.\n";
                logValidatorFailure($failure_log_path, "Project $project_id removal", 'Could not start the database transaction');
                continue;
            }

            deleteProjectVersions($conn, $project_id);
            deleteProject($conn, $project_id);
            if ($conn->commit()) {
                echo "Removed project and versions for $project_id.\n";
            } else {
                $conn->rollback();
                echo "Could not remove project $project_id; changes rolled back.\n";
                logValidatorFailure($failure_log_path, "Project $project_id removal", 'Database commit failed; version and project deletion was rolled back');
            }
            continue;
        }

        $local_version_ids = $database_version_ids[$project_id] ?? [];
        $remote_version_ids = array_values(array_unique(array_filter($remote_projects_by_id[$project_id]['versions'], 'is_string')));
        sort($remote_version_ids, SORT_STRING);

        $new_version_ids = array_values(array_diff($remote_version_ids, $local_version_ids));
        $removed_version_ids = array_values(array_diff($local_version_ids, $remote_version_ids));

        echo "{$project['project_name']} ($project_id): remote " . count($remote_version_ids) . ", database " . count($local_version_ids) . ", new " . count($new_version_ids) . ", removed " . count($removed_version_ids) . ".\n";

        foreach ($remote_version_ids as $version_id) {
            $all_version_ids[$version_id] = true;
        }
        $projects_to_sync[$project_id] = [
            'project' => $project,
            'version_ids' => $remote_version_ids
        ];
    }
}

$all_version_ids = array_keys($all_version_ids);
if (!$all_version_ids) {
    echo "No remote version IDs found.\n";
    logValidatorFailure($failure_log_path, 'Global version IDs', 'No usable version IDs were discovered across remote projects');
} else {
    $versions_by_project = [];

    $syncProject = static function (string $project_id, array $project_data, array $project_versions) use (&$projects_to_sync, $conn, $failure_log_path): bool {
        $expected_count = count($project_data['version_ids']);

        foreach ($project_versions as $project_version) {
            if (!isset($project_version['game_versions']) || !is_array($project_version['game_versions'])) {
                echo "Version {$project_version['id']} for project $project_id is missing or has invalid game_versions. Skipping project sync.\n";
                logValidatorFailure($failure_log_path, "Version {$project_version['id']} for project $project_id", 'The fetched version is missing game_versions or it is not an array');
                unset($projects_to_sync[$project_id]);
                return false;
            }
            foreach ($project_version['game_versions'] as $game_version) {
                if (!is_string($game_version)) {
                    echo "Version {$project_version['id']} for project $project_id has invalid game_versions entry. Skipping project sync.\n";
                    logValidatorFailure($failure_log_path, "Version {$project_version['id']} for project $project_id", 'A game_versions entry is not a string');
                    unset($projects_to_sync[$project_id]);
                    return false;
                }
            }
        }

        if (!$conn->begin_transaction()) {
            echo "Could not start database transaction for $project_id. Skipping.\n";
            logValidatorFailure($failure_log_path, "Project $project_id version sync", 'Could not start the database transaction');
            unset($projects_to_sync[$project_id]);
            return false;
        }

        deleteProjectVersions($conn, $project_id);
        if (updateVersions($conn, array_values($project_versions)) && $conn->commit()) {
            echo "Synced $expected_count remote versions for {$project_data['project']['project_name']} ($project_id).\n";
            unset($projects_to_sync[$project_id]);
            return true;
        }

        $conn->rollback();
        echo "Database sync failed for $project_id; changes rolled back.\n";
        logValidatorFailure($failure_log_path, "Project $project_id version sync", 'Bulk version upsert or database commit failed; changes were rolled back');
        unset($projects_to_sync[$project_id]);
        return false;
    };

    $fetch_result = fetchVersionIntakeData(
        $all_version_ids,
        static function (array $batch_versions) use (&$projects_to_sync, &$versions_by_project, &$game_versions_observed, &$game_version_downloads, $syncProject): void {
            foreach ($batch_versions as $version) {
                if (isset($version['game_versions']) && is_array($version['game_versions'])) {
                    foreach ($version['game_versions'] as $game_version) {
                        if (!is_string($game_version)) continue;
                        $downloads = (int) ($version['downloads'] ?? 0);
                        if (!isset($game_versions_observed[$game_version])) {
                            $game_versions_observed[$game_version] = true;
                            $game_version_downloads[$game_version] = $downloads;
                        } else {
                            $game_version_downloads[$game_version] += $downloads;
                        }
                    }
                }

                $project_id = $version['project_id'] ?? '';
                if ($project_id === '' || !isset($projects_to_sync[$project_id])) continue;

                $versions_by_project[$project_id][$version['id']] = $version;
                $expected_count = count($projects_to_sync[$project_id]['version_ids']);

                if (count($versions_by_project[$project_id]) === $expected_count) {
                    $syncProject($project_id, $projects_to_sync[$project_id], $versions_by_project[$project_id]);
                    unset($versions_by_project[$project_id]);
                }
            }
        }
    );

    if ($fetch_result['error'] !== null) {
        echo "Could not fetch global bulk version details: {$fetch_result['error']}. Skipping remaining version sync.\n";
        logValidatorFailure($failure_log_path, 'Global bulk version details', $fetch_result['error']);
    }

    foreach ($projects_to_sync as $project_id => $project_data) {
        $project_versions = $versions_by_project[$project_id] ?? [];
        $expected_count = count($project_data['version_ids']);

        if ($expected_count === 0) {
            $syncProject($project_id, $project_data, []);
            continue;
        }

        $reason = 'Expected ' . $expected_count . ' version details but fetched ' . count($project_versions);
        echo "Fetched " . count($project_versions) . " of $expected_count versions for {$project_data['project']['project_name']} ($project_id). Skipping incomplete sync.\n";
        logValidatorFailure($failure_log_path, "Project $project_id version sync", $reason);
    }
}

$collection_time = date('Y-m-d H:i:s');
foreach ($game_version_downloads as $game_version => $downloads) {
    if (addStatistic($conn, $game_version, $downloads, $collection_time)) {
        echo "Added statistic for game version $game_version with downloads $downloads at $collection_time.\n";
    } else {
        echo "Failed to add statistic for game version $game_version with downloads $downloads at $collection_time.\n";
        logValidatorFailure($failure_log_path, "Statistics insert for game version $game_version", "Download count $downloads could not be inserted for collection time $collection_time");
    }
}

$conn->close();
updateStatusTracking('SUCCESS', 'version_intake_validation', $number_of_batches, $number_of_batches, 'Version intake validation completed; processed ' . $number_of_batches . ' batches');
echo "Version intake validation completed.\n";
