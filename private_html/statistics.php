<?php

function allStatistics(mysqli $conn, int $offset = 0, int $limit = 1): ?array
{
    if ($limit < 1) $limit = 1;
    $stmt = $conn->prepare("SELECT * FROM statistics ORDER BY collection_time DESC LIMIT ? OFFSET ?");
    $stmt->bind_param("ii", $limit, $offset);
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $statistics = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $statistics;
}

function statisticsSince(mysqli $conn, string $after): ?array
{
    $stmt = $conn->prepare("SELECT * FROM statistics WHERE collection_time > ? ORDER BY collection_time DESC");
    $stmt->bind_param("s", $after);
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $statistics = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $statistics;
}

function addStatistic(mysqli $conn, string $game_version, int $downloads, string $collection_time): bool
{
    $stmt = $conn->prepare("INSERT INTO statistics (game_version, downloads, collection_time) VALUES (?, ?, ?)");
    $stmt->bind_param("sis", $game_version, $downloads, $collection_time);
    if (!$stmt->execute()) {
        $stmt->close();
        return false;
    }
    $stmt->close();
    return true;
}
