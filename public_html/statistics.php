<?php
$envFile = __DIR__ . '/../private_html/env.php';
if (!file_exists($envFile)) $envFile = '/home/statrinth/domains/statrinth.minecraftr.us/private_html/env.branch.php';
require_once $envFile;
require_once '../private_html/statistics.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$gameVersion = isset($_GET['game_version']) ? $_GET['game_version'] : '';
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;
$statistics = $gameVersion ? allStatisticsForGameVersion($conn, $gameVersion, $offset, $limit) : allStatistics($conn, $offset, $limit);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Statistics</title>
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">
</head>

<body>
    <h1>Statistics</h1>
    <table>
        <thead>
            <tr>
                <th>Game Version</th>
                <th>Downloads</th>
                <th>Collection Time</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($statistics && !empty($statistics)) : ?>
                <?php foreach ($statistics as $statistic) : ?>
                    <tr>
                        <td><?php echo htmlspecialchars($statistic['game_version']); ?></td>
                        <td><?php echo htmlspecialchars($statistic['downloads']); ?></td>
                        <td><?php echo htmlspecialchars($statistic['collection_time']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="3">No statistics found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>

</html>