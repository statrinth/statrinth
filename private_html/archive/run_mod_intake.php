<?php
header('Content-Type: text/html; charset=utf-8');
while (ob_get_level() > 0) ob_end_flush();
ob_implicit_flush(true);

$envFile = __DIR__ . '/../env.php';
if (!file_exists($envFile)) $envFile = '/home/statrinth/domains/statrinth.minecraftr.us/private_html/env.branch.php';
require_once $envFile;

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Get total hits from Modrinth API
$response = file_get_contents('https://api.modrinth.com/v2/search?query=&facets=%5B%5B%22project_type%3Amod%22%5D%5D&index=downloads&offset=0&limit=1', false, stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => "Content-Type: application/json\r\n"
    ]
]));
$data = json_decode($response, true);

// Calculate runs based on total hits and batch size (100)
$total_hits = $data['total_hits'];
$runs = ceil($total_hits / 100);
$skip_pages = 420; // Finished 200 pages on 11/5/26 2:23PM
$estimated_time = ($runs - $skip_pages) * 10; // 10 seconds per batch
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Test Loop Stream</title>
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">
</head>

<body>
    <?php
    echo '<pre>';
    echo "Starting data intake process.\n";
    echo "Total hits: $total_hits\n";
    echo "Total runs: $runs\n";
    echo "Skipping first $skip_pages pages.\n";
    echo "Estimated time remaining: $estimated_time seconds\n";
    flush();

    for ($i = $skip_pages; $i < $runs; $i++) {
        echo "Processing batch " . $i + 1 . " of " . $runs . "\n";

        $response = file_get_contents('https://api.modrinth.com/v2/search?query=&facets=%5B%5B%22project_type%3Amod%22%5D%5D&index=downloads&offset=' . $i * 100 . '&limit=100', false, stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => "Content-Type: application/json\r\n"
            ]
        ]));
        $data = json_decode($response, true);

        foreach ($data['hits'] as $hit) {
            echo "Processing project: " . $hit['title'] . " (ID: " . $hit['project_id'] . ")... ";

            $intake_data = [
                'id' => $hit['project_id'],
                'name' => $hit['title'],
                'slug' => $hit['slug'],
                'downloads' => $hit['downloads']
            ];
            updateProject($conn, $intake_data);

            echo "Done.\n";
        }

        flush();
        sleep(1);
    }

    echo "Data intake completed.\n";
    echo '</pre>';
    flush();
    ?>
</body>

</html>