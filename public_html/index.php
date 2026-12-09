<?php
$siteName  = "statrinth";
$title     = "The place for Minecraft";
$highlight = "mod stats";
$subtitle  = "Discover and find Minecraft stats through our open source platform built for the community";
$snapshots = [];
$versionChanges = [];
$changeNote = 'Waiting for enough data to calculate download changes.';

$envFile = __DIR__ . '/../private_html/env.php';
if (!file_exists($envFile)) $envFile = '/home/statrinth/domains/statrinth.minecraftr.us/private_html/env.branch.php';
if (is_file($envFile)) {
  require $envFile;
  $conn = @new mysqli($servername, $username, $password, $dbname);
  if ($conn->connect_error) {
    $dbError = "Can't connect to the database.";
  } else {
    $res = $conn->query("SELECT game_version, downloads, collection_time FROM statistics ORDER BY collection_time");
    if ($res) {
      while ($row = $res->fetch_assoc()) {
        $snapshots[$row['collection_time']][$row['game_version']] = (int) $row['downloads'];
      }
    }
    $times = array_keys($snapshots);
    sort($times, SORT_STRING);
    if (count($times) > 1) {
      $latestTime = end($times);
      $cutoff = strtotime($latestTime . ' UTC') - 2 * 86400;
      $baseTime = null;
      foreach ($times as $time) {
        if ($time !== $latestTime && strtotime($time . ' UTC') <= $cutoff) $baseTime = $time;
      }
      if ($baseTime === null) $baseTime = $times[0];

      foreach ($snapshots[$latestTime] as $version => $downloads) {
        if (!preg_match('/^\d+(\.\d+){1,2}$/', (string) $version)) continue;
        $change = $downloads - ($snapshots[$baseTime][$version] ?? 0);
        if ($change > 0) $versionChanges[(string) $version] = $change;
      }
      arsort($versionChanges);
      $changeNote = 'Mod downloads since ' . (new DateTime($baseTime, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('America/New_York'))->format('M j, g:i A');
    }
    $res = $conn->query("SELECT COUNT(*) AS c, COALESCE(SUM(downloads), 0) AS s FROM projects");
    if ($res) {
      $row = $res->fetch_assoc();
      $totalMods = (int) $row['c'];
      $totalModDownloads = (int) $row['s'];
    }
    $conn->close();
  }
} else {
  $dbError = "No database settings file found.";
}

$versionChanges = array_map(fn($version, $downloads) => [
  'version' => (string) $version,
  'downloads' => (int) $downloads,
], array_keys($versionChanges), array_values($versionChanges));

?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">

<head>
  <?php require __DIR__ . '/includes/head.php'; ?>
</head>

<body class="has-navbar has-maze">
  <?php require __DIR__ . '/includes/maze.php'; ?>

  <?php require __DIR__ . '/includes/header.php'; ?>

  <main class="hero">
    <img src="assets/img/logo.svg" alt="Statrinth logo" class="hero-logo">

    <h1>
      <?= htmlspecialchars($title) ?><br>
      <span class="accent"><?= htmlspecialchars($highlight) ?></span>
    </h1>

    <p class="subtitle"><?= htmlspecialchars($subtitle) ?></p>

    <a href="statistics.php" class="btn btn-green btn-lg">
      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2">
        <circle cx="12" cy="12" r="10" />
        <path d="M15.5 8.5l-2 5-5 2 2-5z" stroke-linejoin="round" />
      </svg>
      Discover stats
    </a>

    <section class="chart-card" id="data-table">
      <div class="chart-head">
        <div>
          <h2>Most Popular Minecraft Versions - Past 2 Days</h2>
          <p class="chart-note" id="table-note"></p>
          <p class="chart-note"></p>
        </div>
      </div>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th class="center">Rank</th>
              <th class="center">Game versions</th>
              <th class="num">Downloads</th>
              <th class="num">Share</th>
            </tr>
          </thead>
          <tbody id="table-body"></tbody>
        </table>
      </div>
      <div class="pager">
        <button type="button" class="legend-control" id="prev-page">&larr; Previous</button>
        <span class="muted" id="page-info"></span>
        <button type="button" class="legend-control" id="next-page">Next &rarr;</button>
      </div>
    </section>

  </main>

  <?php require __DIR__ . '/includes/about-dialog.php'; ?>

  <script type="application/json" id="version-data">
    <?= json_encode(['versions' => $versionChanges, 'note' => $changeNote], JSON_HEX_TAG | JSON_HEX_AMP) ?>
  </script>
  <?php require __DIR__ . '/includes/scripts.php'; ?>
  <script src="assets/js/tables.js"></script>
  <?php require __DIR__ . '/includes/footer.php'; ?>
</body>

</html>