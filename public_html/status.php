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
    <link rel="stylesheet" href="style.css" />
</head>

<body>
    <h1>Status</h1>
    <?php if (!($status['status'] ?? false)) : ?>
        <p>No status information available.</p>
    <?php else : ?>
        <pre style="color: <?php echo $status['status'] === 'SUCCESS' ? 'green' : ($status['status'] === 'RUNNING' ? 'green' : ($status['status'] === 'IDLE' ? 'orange' : 'red')); ?>">Status: <?php echo $status['status']; ?></pre>
        <pre>Phase: <?php echo $status['phase']; ?></pre>
        <pre>Progress: <progress value="<?php echo $status['progress']; ?>" max="<?php echo $status['total']; ?>"></progress> <?php echo $status['progress']; ?>/<?php echo $status['total']; ?> (<?php echo round(($status['progress'] / $status['total']) * 100, 2); ?>%)</pre>
        <pre>Detail: <?php echo $status['detail']; ?></pre>
        <pre>Started at: <?php echo date('Y-m-d H:i:s A', strtotime($status['started_at']) - 5 * 3600); ?> (EST)</pre>
        <pre>Updated at: <?php echo date('Y-m-d H:i:s A', strtotime($status['updated_at']) - 5 * 3600); ?> (EST)</pre>
    <?php endif; ?>
</body>

</html>