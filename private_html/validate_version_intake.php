<?php
$envFile = __DIR__ . '/env.php';
if (!file_exists($envFile)) $envFile = '/home/statrinth/domains/statrinth.minecraftr.us/private_html/env.branch.php';
require_once $envFile;

require_once __DIR__ . '/project.php';
require_once __DIR__ . '/version.php';
require_once __DIR__ . '/statistics.php';
require_once __DIR__ . '/status_tracking.php';

$failure_log_path = __DIR__ . '/validate_version_intake.log';

$only_errors = $only_errors ?? false;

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

if (!createVersionValidationStaging($conn)) {
    logValidatorFailure($failure_log_path, 'Database staging', 'Could not create temporary version validation tables');
    updateStatusTracking('FAILED', 'version_intake_validation', 0, 0, 'Could not create temporary database staging tables');
    die("Could not create temporary database staging tables.\n");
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

$version_id_path = tempnam(sys_get_temp_dir(), 'statrinth-version-ids-');
if ($version_id_path === false) {
    logValidatorFailure($failure_log_path, 'Global version IDs', 'Could not create temporary version ID queue');
    die("Unable to create temporary version ID queue.\n");
}
$version_id_stream = fopen($version_id_path, 'w+b');
if ($version_id_stream === false) {
    @unlink($version_id_path);
    logValidatorFailure($failure_log_path, 'Global version IDs', 'Could not open temporary version ID queue');
    die("Unable to open temporary version ID queue.\n");
}
register_shutdown_function(static function () use (&$version_id_stream, $version_id_path): void {
    if (is_resource($version_id_stream)) fclose($version_id_stream);
    if (is_file($version_id_path)) @unlink($version_id_path);
});
$projects_to_sync = [];
$total_remote_version_ids = 0;
$statistics_collection_complete = true;

for ($batch = 0; $batch < $number_of_batches; $batch++) {
    $projects = allProjects($conn, $batch * $project_batch_size, $project_batch_size);
    if ($projects === null) {
        $statistics_collection_complete = false;
        $message = "Unable to read project batch " . $batch + 1 . ". Skipping.";
        echo $message . "\n";
        logValidatorFailure($failure_log_path, "Project batch " . $batch + 1, 'Database query failed while loading up to 100 projects');
        continue;
    }

    if (!$only_errors) echo "Processing project batch " . $batch + 1 . " of $number_of_batches.\n";
    updateStatusTracking('RUNNING', 'version_intake_validation', $batch + 1, $number_of_batches, 'Discovering projects in batch ' . $batch + 1 . ' of ' . $number_of_batches);

    $project_ids = array_column($projects, 'project_id');

    $projects_response = openProjectsStream($project_ids);
    $projects_stream = $projects_response['stream'];
    $upstream_status = $projects_response['status'];
    if ($projects_stream === false || $upstream_status < 200 || $upstream_status >= 300) {
        $statistics_collection_complete = false;
        if (is_resource($projects_stream)) fclose($projects_stream);
        echo "Unable to fetch remote projects for this batch. HTTP response code: $upstream_status. Skipping.\n";
        logValidatorFailure($failure_log_path, "Project batch " . $batch + 1, "Bulk project API request failed with HTTP response code $upstream_status");
        continue;
    }

    $projects_json = stream_get_contents($projects_stream);
    fclose($projects_stream);
    $remote_projects = json_decode($projects_json, true);
    if (!is_array($remote_projects) || !array_is_list($remote_projects)) {
        $statistics_collection_complete = false;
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

    $remote_project_ids = array_values(array_intersect(array_column($projects, 'project_id'), array_keys($remote_projects_by_id)));
    if (!stageValidationProjects($conn, $remote_project_ids)) {
        $statistics_collection_complete = false;
        logValidatorFailure($failure_log_path, "Project batch " . $batch + 1, 'Could not stage remote project IDs');
        echo "Could not stage remote project IDs for project batch " . $batch + 1 . ".\n";
        continue;
    }

    foreach ($projects as $project) {
        $project_id = $project['project_id'];
        if (!isset($remote_projects_by_id[$project_id])) {
            echo "No valid remote project data for {$project['project_name']} ($project_id). It will be removed during set-based finalization.\n";
            continue;
        }

        $remote_version_ids = array_values(array_unique(array_filter($remote_projects_by_id[$project_id]['versions'], 'is_string')));
        sort($remote_version_ids, SORT_STRING);

        if (!$only_errors) echo "{$project['project_name']} ($project_id): refreshing " . count($remote_version_ids) . " remote versions.\n";

        $projects_to_sync[$project_id] = count($remote_version_ids);
        $last_index = count($remote_version_ids) - 1;
        foreach ($remote_version_ids as $index => $version_id) {
            $record = $project_id . "\t" . $version_id . "\t" . ($index === $last_index ? '1' : '0') . PHP_EOL;
            if (fwrite($version_id_stream, $record) !== strlen($record)) {
                fclose($version_id_stream);
                @unlink($version_id_path);
                logValidatorFailure($failure_log_path, 'Global version IDs', 'Could not write temporary version ID queue');
                die("Unable to write temporary version ID queue.\n");
            }
            $total_remote_version_ids++;
        }
    }

    unset($projects_json, $remote_projects, $remote_projects_by_id, $remote_version_ids, $projects);
}

$queue_ready = fflush($version_id_stream) && rewind($version_id_stream);
if (!$queue_ready) {
    fclose($version_id_stream);
    @unlink($version_id_path);
    logValidatorFailure($failure_log_path, 'Global version IDs', 'Could not rewind temporary version ID queue');
    die("Unable to read temporary version ID queue.\n");
}

if ($total_remote_version_ids === 0) {
    echo "No remote version IDs found.\n";
    logValidatorFailure($failure_log_path, 'Global version IDs', 'No usable version IDs were discovered across remote projects');
}

$versions_by_project = [];
$total_version_detail_chunks = (int) ceil($total_remote_version_ids / 100);
$version_fetch_failed = false;

$received_version_counts = [];

if ($total_remote_version_ids > 0) {
    $version_records = static function () use ($version_id_stream): Generator {
        while (($line = fgets($version_id_stream)) !== false) {
            $record = explode("\t", trim($line));
            if (count($record) === 3) {
                yield ['project_id' => $record[0], 'version_id' => $record[1], 'last' => $record[2] === '1'];
            }
        }
    };

    $fetch_result = fetchVersionIntakeData(
        $version_records(),
        static function (array $batch_versions, array $completed_project_ids) use (&$projects_to_sync, &$received_version_counts, &$game_versions_observed, &$game_version_downloads, &$statistics_collection_complete, $total_version_detail_chunks, $failure_log_path, $conn, $only_errors): void {
            updateStatusTracking('RUNNING', 'version_intake_validation', $statistics_collection_complete, $total_version_detail_chunks, 'Processing global version detail batch ' . $statistics_collection_complete . ' of ' . $total_version_detail_chunks);

            if (!stageValidationVersions($conn, $batch_versions)) {
                $statistics_collection_complete = false;
                logValidatorFailure($failure_log_path, 'Staging version batch', 'Could not bulk-stage fetched version details');
                echo "Could not bulk-stage fetched version details.\n";
                return;
            }

            foreach ($batch_versions as $version) {
                if (!isset($version['game_versions']) || !is_array($version['game_versions'])) continue;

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

                $project_id = $version['project_id'] ?? '';
                if ($project_id !== '' && isset($projects_to_sync[$project_id])) {
                    $received_version_counts[$project_id] = ($received_version_counts[$project_id] ?? 0) + 1;
                }
            }

            foreach ($completed_project_ids as $project_id) {
                if (!isset($projects_to_sync[$project_id])) continue;
                $expected_count = $projects_to_sync[$project_id];
                $received_count = $received_version_counts[$project_id] ?? 0;

                if ($received_count < $expected_count) {
                    if (!$only_errors) {
                        echo "Modrinth no longer returned " . ($expected_count - $received_count) . " version details for project $project_id; treating them as deleted.\n";
                    }
                } elseif ($received_count > $expected_count) {
                    $statistics_collection_complete = false;
                    echo "Fetched more version details than requested for project $project_id. Skipping project synchronization.\n";
                    logValidatorFailure($failure_log_path, "Project $project_id version sync", 'Expected ' . $expected_count . ' version details but fetched ' . $received_count);
                    unset($projects_to_sync[$project_id]);
                }
            }
        }
    );

    if ($fetch_result['error'] !== null) {
        $version_fetch_failed = true;
        $statistics_collection_complete = false;
        echo "Could not fetch global bulk version details: {$fetch_result['error']}. Skipping remaining version sync.\n";
        logValidatorFailure($failure_log_path, 'Global bulk version details', $fetch_result['error']);
    }
}

fclose($version_id_stream);
@unlink($version_id_path);

foreach ($projects_to_sync as $project_id => $expected_count) {
    if ($version_fetch_failed && $expected_count > 0) continue;

    $received_count = $received_version_counts[$project_id] ?? 0;
    if ($received_count < $expected_count) {
        if (!$only_errors) {
            echo "Modrinth no longer returned " . ($expected_count - $received_count) . " version details for project $project_id; treating them as deleted.\n";
        }
    } elseif ($received_count > $expected_count) {
        $reason = 'Expected ' . $expected_count . ' version details but fetched ' . $received_count;
        $statistics_collection_complete = false;
        echo "Fetched more version details than requested for project $project_id. Skipping project synchronization.\n";
        logValidatorFailure($failure_log_path, "Project $project_id version sync", $reason);
    }
}

if ($statistics_collection_complete && !finalizeVersionValidation($conn)) {
    $statistics_collection_complete = false;
    logValidatorFailure($failure_log_path, 'Database staging finalization', 'Could not finalize staged project/version synchronization');
    echo "Could not finalize staged database synchronization.\n";
}

if (!$statistics_collection_complete) {
    $conn->close();
    updateStatusTracking('FAILED', 'version_intake_validation', 0, $number_of_batches, 'Statistics collection skipped because project or version data was incomplete');
    http_response_code(500);
    echo "Statistics collection skipped because project or version data was incomplete.\n";
    exit(1);
}

$collection_time = date('Y-m-d H:i:s');
foreach ($game_version_downloads as $game_version => $downloads) {
    if (addStatistic($conn, $game_version, $downloads, $collection_time)) {
        if (!$only_errors) "Added statistic for game version $game_version with downloads $downloads at $collection_time.\n";
    } else {
        echo "Failed to add statistic for game version $game_version with downloads $downloads at $collection_time.\n";
        logValidatorFailure($failure_log_path, "Statistics insert for game version $game_version", "Download count $downloads could not be inserted for collection time $collection_time");
    }
}

$conn->close();
updateStatusTracking('SUCCESS', 'version_intake_validation', $number_of_batches, $number_of_batches, 'Version intake validation completed; processed ' . $number_of_batches . ' batches');
echo "Version intake validation completed.\n";

function createVersionValidationStaging(mysqli $conn): bool
{
    $tables = [
        "CREATE TEMPORARY TABLE version_validation_projects (
            project_id CHAR(8) NOT NULL,
            PRIMARY KEY (project_id)
        ) ENGINE=InnoDB",
        "CREATE TEMPORARY TABLE version_validation_versions (
            version_id CHAR(8) NOT NULL,
            version_name VARCHAR(1024) NOT NULL,
            version_type VARCHAR(8) DEFAULT NULL,
            project_id CHAR(8) NOT NULL,
            first_game_version VARCHAR(32) DEFAULT NULL,
            last_game_version VARCHAR(32) DEFAULT NULL,
            game_versions JSON DEFAULT NULL,
            discontinued TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (version_id),
            INDEX (project_id)
        ) ENGINE=InnoDB"
    ];

    foreach ($tables as $sql) {
        if (!$conn->query($sql)) return false;
    }
    return true;
}

function stageValidationProjects(mysqli $conn, array $project_ids): bool
{
    $project_ids = array_values(array_unique(array_filter($project_ids, 'is_string')));
    if (!$project_ids) return true;

    foreach (array_chunk($project_ids, 500) as $batch) {
        $placeholders = implode(', ', array_fill(0, count($batch), '(?)'));
        $stmt = $conn->prepare("INSERT IGNORE INTO version_validation_projects (project_id) VALUES $placeholders");
        if ($stmt === false) return false;

        $bind_params = [str_repeat('s', count($batch))];
        foreach ($batch as $index => $project_id) $bind_params[] = &$batch[$index];
        $success = call_user_func_array([$stmt, 'bind_param'], $bind_params) && $stmt->execute();
        $stmt->close();
        if (!$success) return false;
    }
    return true;
}

function stageValidationVersions(mysqli $conn, array $versions): bool
{
    if (!$versions) return true;

    foreach (array_chunk($versions, 500) as $batch) {
        $placeholders = implode(', ', array_fill(0, count($batch), '(?, ?, ?, ?, ?, ?, ?, ?)'));
        $stmt = $conn->prepare("INSERT INTO version_validation_versions
            (version_id, version_name, version_type, project_id, first_game_version, last_game_version, game_versions, discontinued)
            VALUES $placeholders
            ON DUPLICATE KEY UPDATE
                version_name = VALUES(version_name),
                version_type = VALUES(version_type),
                project_id = VALUES(project_id),
                first_game_version = VALUES(first_game_version),
                last_game_version = VALUES(last_game_version),
                game_versions = VALUES(game_versions),
                discontinued = VALUES(discontinued)"
        );
        if ($stmt === false) return false;

        $params = [];
        foreach ($batch as $version) {
            $params[] = $version['id'];
            $params[] = $version['name'];
            $params[] = $version['type'];
            $params[] = $version['project_id'];
            $params[] = $version['first_game_version'];
            $params[] = $version['last_game_version'];
            $params[] = json_encode($version['game_versions'] ?? []);
            $params[] = $version['discontinued'];
        }

        $bind_params = [str_repeat('sssssssi', count($batch))];
        foreach ($params as $index => $value) $bind_params[] = &$params[$index];
        $success = call_user_func_array([$stmt, 'bind_param'], $bind_params) && $stmt->execute();
        $stmt->close();
        if (!$success) return false;
    }
    return true;
}

function finalizeVersionValidation(mysqli $conn): bool
{
    if (!$conn->begin_transaction()) return false;

    $queries = [
        "DELETE v FROM versions v
         LEFT JOIN version_validation_projects p ON p.project_id = v.project_id
         WHERE p.project_id IS NULL",
        "DELETE v FROM versions v
         LEFT JOIN version_validation_versions s
           ON s.version_id = v.version_id
          AND s.project_id = v.project_id
         WHERE s.version_id IS NULL",
        "DELETE p FROM projects p
         LEFT JOIN version_validation_projects r ON r.project_id = p.project_id
         WHERE r.project_id IS NULL",
        "INSERT INTO versions
            (version_id, version_name, version_type, project_id, first_game_version, last_game_version, game_versions, discontinued)
         SELECT version_id, version_name, version_type, project_id, first_game_version, last_game_version, game_versions, discontinued
           FROM version_validation_versions
         ON DUPLICATE KEY UPDATE
            version_name = VALUES(version_name),
            version_type = VALUES(version_type),
            project_id = VALUES(project_id),
            first_game_version = VALUES(first_game_version),
            last_game_version = VALUES(last_game_version),
            game_versions = VALUES(game_versions),
            discontinued = VALUES(discontinued)"
    ];

    foreach ($queries as $sql) {
        if (!$conn->query($sql)) {
            $conn->rollback();
            return false;
        }
    }

    return $conn->commit();
}
