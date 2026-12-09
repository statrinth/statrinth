<?php
$envFile = __DIR__ . '/../private_html/env.php';
if (!file_exists($envFile)) $envFile = '/home/statrinth/domains/statrinth.minecraftr.us/private_html/env.branch.php';
require_once $envFile;
require_once '../private_html/status.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$status = getStatus();

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Status</title>
    <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body class="has-maze">
    <?php require __DIR__ . '/includes/maze.php'; ?>
    <h1>Status</h1>
    <?php if (!($status['status'] ?? false)) : ?>
        <p>No status information available.</p>
    <?php else : ?>
        <?php require __DIR__ . '/includes/status-details.php'; ?>
    <?php endif; ?>
    <script src="assets/js/maze.js"></script>
  <?php require __DIR__ . '/includes/footer.php'; ?>
</body>

</html>