<?php
$envFile = __DIR__ . '/env.php';
if (!file_exists($envFile)) $envFile = '/home/statrinth/domains/statrinth.minecraftr.us/private_html/env.branch.php';
require_once $envFile;

require_once __DIR__ . '/project.php';
require_once __DIR__ . '/status_tracking.php';
require_once __DIR__ . '/modrinth_rate_limit.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    updateStatusTracking('FAILED', 'mod_intake', 0, 0, 'Database connection failed: ' . $conn->connect_error);
    die("Connection failed: " . $conn->connect_error);
}

updateStatusTracking('RUNNING', 'mod_intake', 0, 0, 'Starting project mod intake');

$only_errors = $only_errors ?? false;

// Get total hits from Modrinth API
$request_result = modrinthRateLimitGetContents(
    'https://api.modrinth.com/v2/search?query=&facets=%5B%5B%22project_type%3Amod%22%5D%5D&index=downloads&offset=0&limit=1',
    ['http' => [
        'method' => 'GET',
        'header' => "User-Agent: Statrinth/1.0\r\nContent-Type: application/json\r\n",
        'ignore_errors' => true
    ]]
);
$response = $request_result['body'];
$upstream_status = $request_result['status'];
if ($response === false || $upstream_status < 200 || $upstream_status >= 300) {
    $detail = 'Modrinth total-hits request failed with HTTP status ' . $upstream_status;
    updateStatusTracking('FAILED', 'mod_intake', 0, 0, $detail);
    die($detail . "\n");
}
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
    if (!$only_errors) echo "Processing batch " . $i + 1 . " of " . $runs . "\n";
    updateStatusTracking('RUNNING', 'mod_intake', $i + 1, (int) $runs, 'Processing batch ' . ($i + 1) . ' of ' . $runs);

    $request_result = modrinthRateLimitGetContents(
        'https://api.modrinth.com/v2/search?query=&facets=%5B%5B%22project_type%3Amod%22%5D%5D&index=downloads&offset=' . $i * 100 . '&limit=100',
        ['http' => [
            'method' => 'GET',
            'header' => "User-Agent: Statrinth/1.0\r\nContent-Type: application/json\r\n",
            'ignore_errors' => true
        ]]
    );
    $response = $request_result['body'];
    $upstream_status = $request_result['status'];
    if ($response === false || $upstream_status < 200 || $upstream_status >= 300) {
        $detail = 'Modrinth project search batch ' . ($i + 1) . ' failed with HTTP status ' . $upstream_status;
        updateStatusTracking('FAILED', 'mod_intake', $i + 1, (int) $runs, $detail);
        die($detail . "\n");
    }
    $data = json_decode($response, true);
    if (!is_array($data) || !is_array($data['hits'] ?? null)) {
        $detail = 'Modrinth project search batch ' . ($i + 1) . ' returned invalid JSON or no hits list';
        updateStatusTracking('FAILED', 'mod_intake', $i + 1, (int) $runs, $detail);
        die($detail . "\n");
    }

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
        if (!$only_errors) echo "Updated " . count($projects_to_update) . " projects in batch " . $i + 1 . ".\n";
        updateStatusTracking('RUNNING', 'mod_intake', $i + 1, (int) $runs, 'Updated batch ' . ($i + 1) . ' of ' . $runs);
    } else {
        echo "Failed to update projects in batch " . $i + 1 . ".\n";
        updateStatusTracking('FAILED', 'mod_intake', $i + 1, (int) $runs, 'Bulk project upsert failed for batch ' . ($i + 1));
    }
}

$conn->close();
updateStatusTracking('RUNNING', 'mod_intake', (int) $runs, (int) $runs, 'Project mod intake completed');
echo "Data intake completed.\n";
