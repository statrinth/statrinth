<?php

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
    $stmt = $conn->prepare("INSERT IF NOT EXISTS INTO versions (version_id, version_name, version_type, project_id, game_version) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $intake_data['id'], $intake_data['name'], $intake_data['type'], $intake_data['project_id'], $intake_data['game_version']);
    if ($stmt->execute()) $stmt->close();
}

function updateVersion(mysqli $conn, array $intake_data)
{
    $stmt = $conn->prepare("INSERT INTO versions (version_id, version_name, version_type, project_id, game_version, discontinued) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE version_name = VALUES(version_name), version_type = VALUES(version_type), project_id = VALUES(project_id), game_version = VALUES(game_version), discontinued = VALUES(discontinued)");
    $stmt->bind_param("sssssi", $intake_data['id'], $intake_data['name'], $intake_data['type'], $intake_data['project_id'], $intake_data['game_version'], $intake_data['discontinued']);
    if ($stmt->execute()) $stmt->close();
}

function updateVersions(mysqli $conn, array $intake_data): bool
{
    foreach (array_chunk($intake_data, 100) as $batch) {
        $placeholders = implode(', ', array_fill(0, count($batch), '(?, ?, ?, ?, ?, ?)'));
        $stmt = $conn->prepare("INSERT INTO versions (version_id, version_name, version_type, project_id, game_version, discontinued) VALUES $placeholders ON DUPLICATE KEY UPDATE version_name = VALUES(version_name), version_type = VALUES(version_type), project_id = VALUES(project_id), game_version = VALUES(game_version), discontinued = VALUES(discontinued)");
        if ($stmt === false) return false;

        $params = [];
        foreach ($batch as $version) {
            $params[] = $version['id'];
            $params[] = $version['name'];
            $params[] = $version['type'];
            $params[] = $version['project_id'];
            $params[] = $version['game_version'];
            $params[] = $version['discontinued'];
        }

        $bind_params = [str_repeat('sssssi', count($batch))];
        foreach ($params as $index => $value) {
            $bind_params[] = &$params[$index];
        }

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
