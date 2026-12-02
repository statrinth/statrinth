<?php
$envFile = __DIR__ . '/env.php';
if (!file_exists($envFile)) {
    $envFile = '/domains/statrinth.minecraftr.us/private_html/env.branch.php';
}
require_once $envFile;

require_once __DIR__ . '/project.php';
require_once __DIR__ . '/status_tracking.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    updateStatusTracking('FAILED', 'mod_intake', 0, 0, 'Database connection failed: ' . $conn->connect_error);
    die("Connection failed: " . $conn->connect_error);
}

updateStatusTracking('RUNNING', 'mod_intake', 0, 0, 'Starting project mod intake');

$modrinth_request_times = [];
$wait_for_modrinth_slot = static function () use (&$modrinth_request_times): void {
    while (true) {
        $now = microtime(true);
        while ($modrinth_request_times && $modrinth_request_times[0] <= $now - 60) {
            array_shift($modrinth_request_times);
        }

        if (count($modrinth_request_times) < 275) break;

        $wait_microseconds = (int) ceil(($modrinth_request_times[0] + 60 - $now) * 1000000);
        if ($wait_microseconds > 0) usleep($wait_microseconds);
    }

    $modrinth_request_times[] = microtime(true);
};

// Get total hits from Modrinth API
$wait_for_modrinth_slot();
$response = file_get_contents('https://api.modrinth.com/v2/search?query=&facets=%5B%5B%22project_type%3Amod%22%5D%5D&index=downloads&offset=0&limit=1', false, stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => "Content-Type: application/json\r\n"
    ]
]));
$data = json_decode($response, true);

if (!is_array($data) || !isset($data['total_hits'])) {
    updateStatusTracking('FAILED', 'mod_intake', 0, 0, 'Modrinth total-hits request returned invalid JSON or no total_hits');
    die("Unable to read the Modrinth project total.\n");
}

$total_hits = $data['total_hits'];
$runs = ceil($total_hits / 100);
$skip_pages = 0;
$estimated_time = (int) (($runs - $skip_pages) * 0.75);
updateStatusTracking('RUNNING', 'mod_intake', 0, (int) $runs, 'Found ' . $total_hits . ' mods across ' . $runs . ' batches');

echo "Starting data intake process.\n";
echo "Total hits: $total_hits\n";
echo "Total runs: $runs\n";
echo "Skipping first $skip_pages pages.\n";
echo "Estimated time remaining: $estimated_time seconds\n";

for ($i = $skip_pages; $i < $runs; $i++) {
    echo "Processing batch " . $i + 1 . " of " . $runs . "\n";
    updateStatusTracking('RUNNING', 'mod_intake', $i + 1, (int) $runs, 'Processing batch ' . ($i + 1) . ' of ' . $runs);

    $wait_for_modrinth_slot();
    $response = file_get_contents('https://api.modrinth.com/v2/search?query=&facets=%5B%5B%22project_type%3Amod%22%5D%5D&index=downloads&offset=' . $i * 100 . '&limit=100', false, stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "Content-Type: application/json\r\n"
        ]
    ]));
    $data = json_decode($response, true);

    $projects_to_update = [];
    foreach ($data['hits'] as $hit) {
        $projects_to_update[] = [
            'id' => $hit['project_id'],
            'name' => $hit['title'],
            'slug' => $hit['slug'],
            'downloads' => $hit['downloads']
        ];
    }

    if (updateProjects($conn, $projects_to_update)) {
        echo "Updated " . count($projects_to_update) . " projects in batch " . $i + 1 . ".\n";
        updateStatusTracking('RUNNING', 'mod_intake', $i + 1, (int) $runs, 'Updated batch ' . ($i + 1) . ' of ' . $runs);
    } else {
        echo "Failed to update projects in batch " . $i + 1 . ".\n";
        updateStatusTracking('FAILED', 'mod_intake', $i + 1, (int) $runs, 'Bulk project upsert failed for batch ' . ($i + 1));
    }
}

$conn->close();
updateStatusTracking('RUNNING', 'mod_intake', (int) $runs, (int) $runs, 'Project mod intake completed');
echo "Data intake completed.\n";
