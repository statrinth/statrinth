<?php
$envFile = __DIR__ . '/../env.php';
if (!file_exists($envFile)) $envFile = '/home/statrinth/domains/statrinth.minecraftr.us/private_html/env.branch.php';
require_once $envFile;
require_once '../private_html/project.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$projects = allProjects($conn);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Test Search</title>
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">
</head>

<body>
    <?php
    if ($projects && !empty($projects)) {
        foreach ($projects as $project) {
            echo "<a href='projects/" . $project['project_slug'] . "' class='project'>";
            echo "<h2>" . htmlspecialchars($project['project_name']) . "</h2>";
            echo "</a>";
        }
    } else {
        echo "No projects found.";
    }
    ?>
</body>

</html>