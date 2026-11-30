<?php

function allProjects(mysqli $conn, int $skip = 0, int $limit = PHP_INT_MAX): ?array
{
    $stmt = $conn->prepare("SELECT * FROM projects LIMIT ?, ?");
    $stmt->bind_param("ii", $skip, $limit);
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $projects = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $projects;
}

function numberOfProjects(mysqli $conn): ?int
{
    $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM projects");
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();
    return (int) $count;
}

function findProject(mysqli $conn, string $project_id): ?array
{
    $stmt = $conn->prepare("SELECT * FROM projects WHERE project_id = ? OR project_slug = ?");
    $stmt->bind_param("ss", $project_id, $project_id);
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $project = $result->fetch_assoc();
    $stmt->close();
    return $project;
}

function insertProject(mysqli $conn, array $intake_data)
{
    $stmt = $conn->prepare("INSERT IF NOT EXISTS INTO projects (project_id, project_name, project_slug, downloads) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $intake_data['id'], $intake_data['name'], $intake_data['slug'], $intake_data['downloads']);
    if ($stmt->execute()) $stmt->close();
}

function updateProject(mysqli $conn, array $intake_data)
{
    $stmt = $conn->prepare("INSERT INTO projects (project_id, project_name, project_slug, downloads) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE project_name = VALUES(project_name), project_slug = VALUES(project_slug), downloads = VALUES(downloads)");
    $stmt->bind_param("sssi", $intake_data['id'], $intake_data['name'], $intake_data['slug'], $intake_data['downloads']);
    if ($stmt->execute()) $stmt->close();
}

function updateProjects(mysqli $conn, array $intake_data): bool
{
    foreach (array_chunk($intake_data, 100) as $batch) {
        $placeholders = implode(', ', array_fill(0, count($batch), '(?, ?, ?, ?)'));
        $stmt = $conn->prepare("INSERT INTO projects (project_id, project_name, project_slug, downloads) VALUES $placeholders ON DUPLICATE KEY UPDATE project_name = VALUES(project_name), project_slug = VALUES(project_slug), downloads = VALUES(downloads)");
        if ($stmt === false) return false;

        $params = [];
        foreach ($batch as $project) {
            $params[] = $project['id'];
            $params[] = $project['name'];
            $params[] = $project['slug'];
            $params[] = $project['downloads'];
        }

        $bind_params = [str_repeat('sssi', count($batch))];
        foreach ($params as $index => $value) {
            $bind_params[] = &$params[$index];
        }

        $success = call_user_func_array([$stmt, 'bind_param'], $bind_params) && $stmt->execute();
        $stmt->close();
        if (!$success) return false;
    }

    return true;
}

function deleteProject(mysqli $conn, string $project_id)
{
    $stmt = $conn->prepare("DELETE FROM projects WHERE project_id = ?");
    $stmt->bind_param("s", $project_id);
    if ($stmt->execute()) $stmt->close();
}

function totalDownloads(mysqli $conn): ?int
{
    $stmt = $conn->prepare("SELECT SUM(downloads) AS total FROM projects");
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $total = $result->fetch_assoc()['total'];
    $stmt->close();
    return (int) $total;
}
