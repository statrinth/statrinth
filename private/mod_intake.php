<?php
require_once 'env.php';
require_once 'project.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$total_hits = 77988;
$runs = ceil($total_hits / 100);

echo "Starting data intake process.\n";

for ($i = 0; $i < $runs; $i++) {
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
            'summary' => $hit['description'],
            'downloads' => $hit['downloads']
        ];
        updateProject($conn, $intake_data);

        echo "Done.\n";
    }

    sleep(3);
}

$conn->close();

echo "Data intake completed.\n";
