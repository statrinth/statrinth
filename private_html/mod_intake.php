<?php
require_once 'env.php';
require_once 'project.php';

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
$skip_pages = 200; // Finished 200 pages on 11/5/26 2:23PM
$estimated_time = ($runs - $skip_pages) * 10; // 10 seconds per batch

echo "Starting data intake process.\n";
echo "Total hits: $total_hits\n";
echo "Total runs: $runs\n";
echo "Skipping first $skip_pages pages.\n";
echo "Estimated time remaining: $estimated_time seconds\n";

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

    sleep(1);
}

$conn->close();

echo "Data intake completed.\n";
