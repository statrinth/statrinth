<?php

function insertProject(mysqli $conn, array $intake_data)
{
    $stmt = $conn->prepare("INSERT IF NOT EXISTS INTO projects (project_id, project_name, project_slug, summary, downloads) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $intake_data['id'], $intake_data['name'], $intake_data['slug'], $intake_data['summary'], $intake_data['downloads']);
    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
    }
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
