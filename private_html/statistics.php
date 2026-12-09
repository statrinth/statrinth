<?php

function allStatistics(mysqli $conn, int $offset = 0, int $limit = 1): ?array
{
    if ($limit < 1) $limit = 1;
    $stmt = $conn->prepare("SELECT * FROM statistics ORDER BY downloads DESC LIMIT ? OFFSET ?");
    $stmt->bind_param("ii", $limit, $offset);
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $statistics = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $statistics;
}

function allStatisticsForGameVersion(mysqli $conn, string $gameVersion, int $offset = 0, int $limit = 1): ?array
{
    if ($limit < 1) $limit = 1;
    $stmt = $conn->prepare("SELECT * FROM statistics WHERE game_version = ? ORDER BY downloads DESC LIMIT ? OFFSET ?");
    $stmt->bind_param("sii", $gameVersion, $limit, $offset);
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

function statisticsSinceForGameVersion(mysqli $conn, string $gameVersion, string $after): ?array
{
    $stmt = $conn->prepare("SELECT * FROM statistics WHERE game_version = ? AND collection_time > ? ORDER BY collection_time DESC");
    $stmt->bind_param("ss", $gameVersion, $after);
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $statistics = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $statistics;
}

function addStatistic(mysqli $conn, string $game_version, int $downloads, string $collection_time): bool
{
    $stmt = $conn->prepare("INSERT INTO statistics (game_version, downloads, collection_time) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $game_version, $downloads, $collection_time);
    if (!$stmt->execute()) {
        $stmt->close();
        return false;
    }
    $stmt->close();
    return true;
}

function gameVersionDownloadsPerDay(mysqli $conn): array
{
    $stmt = $conn->prepare("SELECT game_version, downloads, collection_time FROM statistics ORDER BY collection_time ASC");
    if (!$stmt->execute()) return [];
    $result = $stmt->get_result();
    $statistics = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $gameVersionDownloads = [];
    foreach ($statistics as $stat) {
        $gameVersion = $stat['game_version'];
        $downloads = $stat['downloads'];
        $collectionTime = $stat['collection_time'];
        if (!isset($gameVersionDownloads[$gameVersion])) $gameVersionDownloads[$gameVersion] = [];
        $gameVersionDownloads[$gameVersion][] = [
            'downloads' => $downloads,
            'collection_time' => $collectionTime
        ];
    }
    return $gameVersionDownloads;
}

function numberOfStatisticCollections(mysqli $conn): ?int
{
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT collection_time) AS count FROM statistics");
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();
    return (int) $count;
}

function latestGameVersionDownloads(mysqli $conn): ?array
{
    $stmt = $conn->prepare("SELECT s.game_version, s.downloads
        FROM statistics s
        INNER JOIN (
            SELECT game_version, MAX(collection_time) AS collection_time
            FROM statistics
            GROUP BY game_version
        ) latest
          ON latest.game_version = s.game_version
         AND latest.collection_time = s.collection_time");
    if (!$stmt->execute()) {
        $stmt->close();
        return null;
    }

    $result = $stmt->get_result();
    $downloads = [];
    while ($row = $result->fetch_assoc()) {
        $downloads[$row['game_version']] = (int) $row['downloads'];
    }
    $stmt->close();
    return $downloads;
}

function statisticCollections(mysqli $conn, int $limit): ?int
{
    $stmt = $conn->prepare("SELECT * FROM statistics WHERE collection_time IN (SELECT collection_time FROM (SELECT DISTINCT collection_time FROM statistics ORDER BY collection_time DESC LIMIT ?) AS latest_times) ORDER BY collection_time DESC;");
    $stmt->bind_param("i", $limit);
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();
    return (int) $count;
}

function topNGameVersionDownloadsDelta(mysqli $conn, int $n): ?array
{
    $stmt = $conn->prepare("SELECT s1.game_version, CAST(s1.downloads AS DECIMAL(20, 0)) - CAST(s2.downloads AS DECIMAL(20, 0)) AS delta_downloads
        FROM statistics AS s1
        JOIN (
            SELECT game_version, MAX(collection_time) AS collection_time
            FROM statistics
            GROUP BY game_version
        ) AS latest
            ON latest.game_version = s1.game_version
           AND latest.collection_time = s1.collection_time
        JOIN (
            SELECT game_version, MAX(collection_time) AS collection_time
            FROM statistics
            WHERE collection_time < (
                SELECT MAX(collection_time)
                FROM statistics
            )
            GROUP BY game_version
        ) AS previous
            ON previous.game_version = s1.game_version
        JOIN statistics AS s2
            ON s2.game_version = previous.game_version
           AND s2.collection_time = previous.collection_time
        ORDER BY delta_downloads DESC
        LIMIT ?;");
    $stmt->bind_param("i", $n);
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    $downloadsDelta = [];
    while ($row = $result->fetch_assoc()) $downloadsDelta[$row['game_version']] = (int) $row['delta_downloads'];
    $stmt->close();
    return $downloadsDelta;
}
