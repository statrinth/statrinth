<?php
require_once __DIR__ . '/modrinth_rate_limit.php';

function allVersions(mysqli $conn, int $skip = 0, int $limit = PHP_INT_MAX): ?array
{
    $stmt = $conn->prepare("SELECT * FROM versions LIMIT ?, ?");
    $stmt->bind_param("ii", $skip, $limit);
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $versions = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $versions;
}

function numberOfVersions(mysqli $conn): ?int
{
    $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM versions");
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();
    return (int) $count;
}

function averageNumberOfVersionsPerProject(mysqli $conn): ?int
{
    $stmt = $conn->prepare("SELECT COUNT(*) AS total_versions, COUNT(DISTINCT project_id) AS total_projects FROM versions");
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    $total_versions = (int) $row['total_versions'];
    $total_projects = (int) $row['total_projects'];
    if ($total_projects === 0) return 0;
    return (int) round($total_versions / $total_projects);
}

function numberOfProjectsThatHaveVersions(mysqli $conn): ?int
{
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT project_id) AS count FROM versions");
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();
    return (int) $count;
}

function findProjectVersions(mysqli $conn, string $project_id): ?array
{
    $stmt = $conn->prepare("SELECT * FROM versions WHERE project_id = ?");
    $stmt->bind_param("s", $project_id);
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $versions = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $versions;
}

function numberOfProjectVersions(mysqli $conn, string $project_id): ?int
{
    $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM versions WHERE project_id = ?");
    $stmt->bind_param("s", $project_id);
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();
    return (int) $count;
}

function numberOfProjectVersionsByProjectIds(mysqli $conn, array $project_ids): ?array
{
    $project_ids = array_values($project_ids);
    $counts = array_fill_keys($project_ids, 0);
    if (!$project_ids) return $counts;

    $placeholders = implode(', ', array_fill(0, count($project_ids), '?'));
    $stmt = $conn->prepare("SELECT project_id, COUNT(*) AS count FROM versions WHERE project_id IN ($placeholders) GROUP BY project_id");
    if ($stmt === false) return null;

    $bind_params = [str_repeat('s', count($project_ids))];
    foreach ($project_ids as $index => $project_id) {
        $bind_params[] = &$project_ids[$index];
    }

    if (!call_user_func_array([$stmt, 'bind_param'], $bind_params) || !$stmt->execute()) {
        $stmt->close();
        return null;
    }

    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $counts[$row['project_id']] = (int) $row['count'];
    }
    $stmt->close();
    return $counts;
}

function projectVersionIdsByProjectIds(mysqli $conn, array $project_ids): ?array
{
    $project_ids = array_values(array_unique($project_ids));
    $version_ids = array_fill_keys($project_ids, []);
    if (!$project_ids) return $version_ids;

    $placeholders = implode(', ', array_fill(0, count($project_ids), '?'));
    $stmt = $conn->prepare("SELECT project_id, version_id FROM versions WHERE project_id IN ($placeholders)");
    if ($stmt === false) return null;

    $bind_params = [str_repeat('s', count($project_ids))];
    foreach ($project_ids as $index => $project_id) {
        $bind_params[] = &$project_ids[$index];
    }

    if (!call_user_func_array([$stmt, 'bind_param'], $bind_params) || !$stmt->execute()) {
        $stmt->close();
        return null;
    }

    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $version_ids[$row['project_id']][] = $row['version_id'];
    }
    $stmt->close();

    foreach ($version_ids as &$project_version_ids) {
        $project_version_ids = array_values(array_unique($project_version_ids));
        sort($project_version_ids, SORT_STRING);
    }
    unset($project_version_ids);

    return $version_ids;
}

function findVersion(mysqli $conn, string $version_id): ?array
{
    $stmt = $conn->prepare("SELECT * FROM versions WHERE version_id = ? OR version_slug = ?");
    $stmt->bind_param("ss", $version_id, $version_id);
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $version = $result->fetch_assoc();
    $stmt->close();
    return $version;
}

function insertVersion(mysqli $conn, array $intake_data)
{
    $stmt = $conn->prepare("INSERT INTO versions (version_id, version_name, version_type, project_id, first_game_version, last_game_version, game_versions, discontinued) VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE version_name = VALUES(version_name), version_type = VALUES(version_type), project_id = VALUES(project_id), first_game_version = VALUES(first_game_version), last_game_version = VALUES(last_game_version), game_versions = VALUES(game_versions), discontinued = VALUES(discontinued)");
    $game_versions = json_encode($intake_data['game_versions'] ?? []);
    $stmt->bind_param("sssssssi", $intake_data['id'], $intake_data['name'], $intake_data['type'], $intake_data['project_id'], $intake_data['first_game_version'], $intake_data['last_game_version'], $game_versions, $intake_data['discontinued']);
    if ($stmt->execute()) $stmt->close();
}

function updateVersion(mysqli $conn, array $intake_data)
{
    $stmt = $conn->prepare("INSERT INTO versions (version_id, version_name, version_type, project_id, first_game_version, last_game_version, game_versions, discontinued) VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE version_name = VALUES(version_name), version_type = VALUES(version_type), project_id = VALUES(project_id), first_game_version = VALUES(first_game_version), last_game_version = VALUES(last_game_version), game_versions = VALUES(game_versions), discontinued = VALUES(discontinued)");
    $game_versions = json_encode($intake_data['game_versions'] ?? []);
    $stmt->bind_param("sssssssi", $intake_data['id'], $intake_data['name'], $intake_data['type'], $intake_data['project_id'], $intake_data['first_game_version'], $intake_data['last_game_version'], $game_versions, $intake_data['discontinued']);
    if ($stmt->execute()) $stmt->close();
}

function openModrinthStream(string $url): array
{
    for ($attempt = 0; $attempt < 3; $attempt++) {
        modrinthRateLimitBeforeRequest();

        $stream = @fopen($url, 'r', false, stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => "User-Agent: Statrinth/1.0\r\nContent-Type: application/json\r\n",
                'ignore_errors' => true
            ]
        ]));

        if ($stream === false) return ['stream' => false, 'status' => 0];

        $metadata = stream_get_meta_data($stream);
        $headers = $metadata['wrapper_data'] ?? [];
        modrinthRateLimitObserveHeaders($headers);

        $status = 0;
        foreach ($headers as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches)) $status = (int) $matches[1];
        }

        if ($status !== 429) return ['stream' => $stream, 'status' => $status];

        fclose($stream);
        $reset = (int) ($GLOBALS['modrinthRateLimitState']['reset'] ?? 1);
        usleep((int) (ceil($reset + 1) * 1000000));
    }

    return ['stream' => false, 'status' => 429];
}

function openProjectVersionStream(string $project_id, ?int $limit = null, int $offset = 0): array
{
    $url = 'https://api.modrinth.com/v2/project/' . $project_id . '/version';
    if ($limit !== null) $url .= '?limit=' . $limit . '&offset=' . $offset;
    return openModrinthStream($url);
}

function openProjectsStream(array $project_ids): array
{
    if (!$project_ids || count($project_ids) > 100) return ['stream' => false, 'status' => 0];

    $encoded_ids = json_encode(array_values($project_ids));
    if ($encoded_ids === false) return ['stream' => false, 'status' => 0];

    $url = 'https://api.modrinth.com/v2/projects?ids=' . rawurlencode($encoded_ids);
    return openModrinthStream($url);
}

function openVersionsStream(array $version_ids): array
{
    if (!$version_ids || count($version_ids) > 100) return ['stream' => false, 'status' => 0];

    $encoded_ids = json_encode(array_values($version_ids));
    if ($encoded_ids === false) return ['stream' => false, 'status' => 0];

    $url = 'https://api.modrinth.com/v2/versions?ids=' . rawurlencode($encoded_ids);
    return openModrinthStream($url);
}

function fetchVersionIntakeData(iterable $version_records, ?callable $on_batch = null): array
{
    $versions = [];
    $batch = [];
    $completed_project_ids = [];

    $processBatch = static function (array $records, array $completed_ids) use (&$versions, $on_batch): ?string {
        $batch_ids = [];
        foreach ($records as $record) {
            $batch_ids[] = is_array($record) ? $record['version_id'] : $record;
        }

        $response = openVersionsStream($batch_ids);
        $stream = $response['stream'];
        $status = $response['status'];
        if ($stream === false || $status < 200 || $status >= 300) {
            if (is_resource($stream)) fclose($stream);
            return "HTTP response code: $status";
        }

        $api_error = null;
        $batch_versions = [];
        foreach (streamProjectVersionObjects($stream) as $version) {
            if (!is_array($version) || isset($version['error']) || !isset($version['id'], $version['project_id'], $version['name'], $version['version_type'])) {
                $api_error = is_array($version) && isset($version['error']) ? $version['error'] : 'Invalid version data';
                break;
            }

            $game_versions = $version['game_versions'] ?? [];
            $batch_versions[] = [
                'id' => $version['id'],
                'name' => $version['name'],
                'type' => $version['version_type'],
                'project_id' => $version['project_id'],
                'game_versions' => is_array($game_versions) ? $game_versions : [],
                'first_game_version' => is_array($game_versions) && $game_versions ? reset($game_versions) : null,
                'last_game_version' => is_array($game_versions) && $game_versions ? end($game_versions) : null,
                'discontinued' => 0,
                'downloads' => $version['downloads'] ?? 0
            ];
        }
        fclose($stream);

        if ($api_error !== null) return $api_error;
        if ($on_batch === null) {
            foreach ($batch_versions as $version) $versions[] = $version;
        } else {
            $on_batch($batch_versions, $completed_ids);
        }

        return null;
    };

    foreach ($version_records as $record) {
        if (is_array($record)) {
            if (!isset($record['project_id'], $record['version_id'])) continue;
            $batch[] = $record;
            if (!empty($record['last'])) $completed_project_ids[] = $record['project_id'];
        } else {
            $batch[] = (string) $record;
        }

        if (count($batch) === 100) {
            $error = $processBatch($batch, $completed_project_ids);
            if ($error !== null) return ['versions' => null, 'error' => $error];
            $batch = [];
            $completed_project_ids = [];
        }
    }

    if ($batch) {
        $error = $processBatch($batch, $completed_project_ids);
        if ($error !== null) return ['versions' => null, 'error' => $error];
    }

    return ['versions' => $on_batch === null ? $versions : [], 'error' => null];
}

function streamProjectVersionObjects($stream)
{
    $inside_array = false;
    $top_level_object = false;
    $object_depth = 0;
    $inside_string = false;
    $escaped = false;
    $object_json = '';

    while (!feof($stream)) {
        $chunk = fread($stream, 8192);
        if ($chunk === false || $chunk === '') break;

        for ($i = 0, $length = strlen($chunk); $i < $length; $i++) {
            $character = $chunk[$i];

            if ($object_depth === 0) {
                if (!$inside_array && !$top_level_object) {
                    if (ctype_space($character)) continue;
                    if ($character === '[') {
                        $inside_array = true;
                        continue;
                    }
                    if ($character === '{') {
                        $top_level_object = true;
                        $object_depth = 1;
                        $object_json = '{';
                        continue;
                    }
                    return;
                }

                if ($inside_array) {
                    if (ctype_space($character) || $character === ',') continue;
                    if ($character === ']') return;
                    if ($character === '{') {
                        $object_depth = 1;
                        $object_json = '{';
                    }
                    continue;
                }
            }

            $object_json .= $character;

            if ($inside_string) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($character === '\\') {
                    $escaped = true;
                } elseif ($character === '"') {
                    $inside_string = false;
                }
                continue;
            }

            if ($character === '"') {
                $inside_string = true;
            } elseif ($character === '{') {
                $object_depth++;
            } elseif ($character === '}') {
                $object_depth--;
                if ($object_depth === 0) {
                    yield json_decode($object_json, true);
                    if ($top_level_object) return;
                    $object_json = '';
                }
            }
        }
    }
}

function updateVersions(mysqli $conn, array $intake_data): bool
{
    foreach (array_chunk($intake_data, 100) as $batch) {
        $placeholders = implode(', ', array_fill(0, count($batch), '(?, ?, ?, ?, ?, ?, ?, ?)'));
        $stmt = $conn->prepare("INSERT INTO versions (version_id, version_name, version_type, project_id, first_game_version, last_game_version, game_versions, discontinued) VALUES $placeholders ON DUPLICATE KEY UPDATE version_name = VALUES(version_name), version_type = VALUES(version_type), project_id = VALUES(project_id), first_game_version = VALUES(first_game_version), last_game_version = VALUES(last_game_version), game_versions = VALUES(game_versions), discontinued = VALUES(discontinued)");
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

function deleteVersion(mysqli $conn, string $version_id)
{
    $stmt = $conn->prepare("DELETE FROM versions WHERE version_id = ?");
    $stmt->bind_param("s", $version_id);
    if ($stmt->execute()) $stmt->close();
}

function deleteProjectVersions(mysqli $conn, string $project_id)
{
    $stmt = $conn->prepare("DELETE FROM versions WHERE project_id = ?");
    $stmt->bind_param("s", $project_id);
    if ($stmt->execute()) $stmt->close();
}

function numberOfGameVersions(mysqli $conn): ?int
{
    $game_versions = allGameVersions($conn);
    if ($game_versions === null) return null;
    return count($game_versions);
}

function allGameVersions(mysqli $conn): ?array
{
    $stmt = $conn->prepare("SELECT game_versions FROM versions WHERE game_versions IS NOT NULL");
    if (!$stmt->execute()) {
        $stmt->close();
        return null;
    }
    $result = $stmt->get_result();
    $game_versions = [];
    while ($row = $result->fetch_assoc()) {
        $decoded = json_decode($row['game_versions'], true);
        if (!is_array($decoded)) continue;
        foreach ($decoded as $game_version) {
            if (is_string($game_version) && $game_version !== '') {
                $game_versions[$game_version] = true;
            }
        }
    }
    $stmt->close();
    $game_versions = array_keys($game_versions);
    sort($game_versions, SORT_STRING);
    return $game_versions;
}
