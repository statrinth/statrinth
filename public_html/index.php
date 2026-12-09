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
      $changeNote = 'Downloads gained since ' . (new DateTime($baseTime, new DateTimeZone('UTC')))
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
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars(ucfirst($siteName)) ?></title>
  <link rel="icon" href="assets/img/logo.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="home-styling.css">
</head>
<body class="page-scroll">
  <canvas id="maze-bg" aria-hidden="true"></canvas>

  <header class="navbar">
    <a href="index.php" class="brand">
      <img src="assets/img/logo.svg" alt="" class="brand-logo">
      <span><?= htmlspecialchars($siteName) ?></span>
    </a>

    <div class="nav-actions">
      <button class="theme-toggle" id="theme-toggle" aria-label="Toggle dark mode">
        <svg class="icon-moon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
        <svg class="icon-sun" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
      </button>

      <button class="theme-toggle info-btn" id="info-btn" aria-label="About Statrinth">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
      </button>
    </div>
  </header>

  <main class="hero">
    <img src="assets/img/logo.svg" alt="Statrinth logo" class="hero-logo">

    <h1>
      <?= htmlspecialchars($title) ?><br>
      <span class="accent"><?= htmlspecialchars($highlight) ?></span>
    </h1>

    <p class="subtitle"><?= htmlspecialchars($subtitle) ?></p>

    <a href="statistics.php" class="btn btn-green btn-lg">
      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><path d="M15.5 8.5l-2 5-5 2 2-5z" stroke-linejoin="round"/></svg>
      Discover stats
    </a>

    <section class="chart-card" id="data-table">
      <div class="chart-head">
        <div>
          <h2>Most Popular Minecraft Versions</h2>
          <p class="chart-note" id="table-note"></p>
        </div>
      </div>
      <div class="table-scroll">
        <table class="data-table">
          <thead><tr><th class="table-text">Rank</th><th class="table-text">Game versions</th><th class="table-text">Downloads</th></tr></thead>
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

  <dialog id="about-dialog" class="about-dialog">
    <div class="about-content">
      <button class="about-close" id="about-close" aria-label="Close">&times;</button>
      <h2>About <span class="accent">statrinth</span></h2>

      <h3>Why Statrinth?</h3>
      <p>Many Minecraft mod developers have wondered which older Minecraft versions they should port their mods to. The answer is the versions people still play and download mods for, but there was no place that showed these statistics.</p>
      <p>Statrinth solves this. Using real data, we find the most popular Minecraft versions, along with several other interesting statistics.</p>

      <h3>Our Data</h3>
      <p>Our data comes directly from the Modrinth API, hence our name. We store the download counts for every version of every mod in our own database, collected routinely and saved by date. We then use the change in downloads over a time period to rank Minecraft versions by mod downloads.</p>

      <p class="about-disclaimer">We have no affiliation with Modrinth or Mojang.</p>
    </div>
  </dialog>

  <script type="application/json" id="version-data"><?= json_encode(['versions' => $versionChanges, 'note' => $changeNote], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script src="home-script.js"></script>
  <script src="index.js"></script>
</body>
</html>
