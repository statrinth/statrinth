<?php
$siteName = "statrinth";

mysqli_report(MYSQLI_REPORT_OFF);
$snapshots = [];
$totalMods = 0;
$totalModDownloads = 0;
$dbError = null;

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

function isRelease(string $v): bool
{
  return (bool) preg_match('/^\d+(\.\d+){1,2}$/', $v);
}

function shortNum(int $n): string
{
  if ($n >= 1e9) return round($n / 1e9, 1) . 'B';
  if ($n >= 1e6) return round($n / 1e6, 1) . 'M';
  if ($n >= 1e3) return round($n / 1e3, 1) . 'K';
  return (string) $n;
}

function sparkline(array $values): string
{
  if (count($values) < 2) return '';
  $w = 120;
  $h = 36;
  $min = min($values);
  $max = max($values);
  $range = ($max - $min) ?: 1;
  $step = $w / (count($values) - 1);
  $points = [];
  foreach (array_values($values) as $i => $v) {
    $points[] = round($i * $step, 1) . ',' . round($h - 4 - (($v - $min) / $range) * ($h - 8), 1);
  }
  $line = implode(' ', $points);
  return '<svg class="kpi-spark" viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="none" aria-hidden="true">'
    . '<polygon points="0,' . $h . ' ' . $line . ' ' . $w . ',' . $h . '" class="kpi-spark-fill"/>'
    . '<polyline points="' . $line . '" class="kpi-spark-line"/></svg>';
}

$times = array_keys($snapshots);
sort($times, SORT_STRING);
$latest = $times ? $snapshots[end($times)] : [];
$previous = count($times) > 1 ? $snapshots[$times[count($times) - 2]] : null;

$releases = array_filter($latest, fn($v) => isRelease((string) $v), ARRAY_FILTER_USE_KEY);
arsort($releases);
$topVersion = $releases ? (string) array_key_first($releases) : '—';
$topDownloads = $releases ? reset($releases) : 0;
$versionsTracked = count($releases);
$releaseTotal = array_sum($releases);

$topChange = $previous && isset($previous[$topVersion]) ? $topDownloads - $previous[$topVersion] : null;

$topHistory = [];
$totalHistory = [];
foreach ($times as $t) {
  $topHistory[] = $snapshots[$t][$topVersion] ?? 0;
  $totalHistory[] = array_sum(array_filter($snapshots[$t], fn($v) => isRelease((string) $v), ARRAY_FILTER_USE_KEY));
}
$lastUpdated = $times
  ? (new DateTime(end($times), new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/New_York'))->format('M j, g:i A')
  : null;

$nyTime = fn($t) => (new DateTime($t, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/New_York'));
$latestTime = $times ? end($times) : null;
$ranges = ['2' => '2D', '7' => '7D', '30' => '30D', 'all' => 'All'];

$barData = [];
foreach ($ranges as $key => $label) {
  $key = (string) $key;
  $barData[$key] = null;
  if (!$latestTime) continue;

  $baseTime = null;
  if ($key !== 'all') {
    $cutoff = strtotime($latestTime) - ((int) $key) * 86400;
    foreach ($times as $t) {
      if ($t !== $latestTime && strtotime($t) <= $cutoff) $baseTime = $t;
    }
    if ($baseTime === null && count($times) > 1) $baseTime = $times[0];
    if ($baseTime === null) continue;
  }

  $rows = [];
  foreach ($snapshots[$latestTime] as $version => $downloads) {
    if (!isRelease((string) $version)) continue;
    $value = $baseTime ? $downloads - ($snapshots[$baseTime][$version] ?? 0) : $downloads;
    if ($value > 0) $rows[(string) $version] = $value;
  }
  arsort($rows);
  $rangeTotal = array_sum($rows);
  $rows = array_slice($rows, 0, 12, true);
  $barData[$key] = [
    'labels' => array_map('strval', array_keys($rows)),
    'values' => array_values($rows),
    'total'  => $rangeTotal,
    'note'   => $baseTime ? 'Mod downloads since ' . $nyTime($baseTime)->format('M j, g:i A') : 'All-time mod downloads',
  ];
}
$defaultRange = !empty($barData['7']) ? '7' : 'all';

$releaseVersions = $latestTime ? array_map('strval', array_keys(array_filter(
  $snapshots[$latestTime],
  fn($v) => isRelease((string) $v),
  ARRAY_FILTER_USE_KEY
))) : [];
usort($releaseVersions, fn($a, $b) => $snapshots[$latestTime][$b] <=> $snapshots[$latestTime][$a]);

$collectionTimes = array_map(fn($t) => strtotime($t . ' UTC'), $times);
$tableRows = [];
$allVersions = [];
foreach (array_reverse($times) as $t) {
  $rowsForTime = $snapshots[$t];
  arsort($rowsForTime);
  $ts = strtotime($t . ' UTC');
  $label = $nyTime($t)->format('M j, Y g:i A');
  foreach ($rowsForTime as $v => $d) {
    $tableRows[] = [(string) $v, $d, $ts, $label];
    $allVersions[(string) $v] = true;
  }
}
$allVersions = array_map('strval', array_keys($allVersions));
usort($allVersions, fn($a, $b) => (isRelease($b) <=> isRelease($a)) ?: version_compare($b, $a));

// Collection times for the "Collection time" dropdown, newest first
$collections = [];
foreach (array_reverse($times) as $t) {
  $collections[] = [strtotime($t . ' UTC'), $nyTime($t)->format('M j, Y g:i A')];
}

// Everything statistics.js needs, passed as JSON data (no JavaScript in this file)
$pageData = [
  'barData'         => $barData,
  'releaseVersions' => $releaseVersions,
  'collectionTimes' => $collectionTimes,
  'collections'     => $collections,
  'allVersions'     => $allVersions,
  'tableRows'       => $tableRows,   // [version, downloads, timestamp, label]
  'defaultRange'    => $defaultRange,
];
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">

<head>
  <?php require __DIR__ . '/includes/head.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>

<body class="has-navbar has-maze">
  <?php require __DIR__ . '/includes/maze.php'; ?>
  <?php require __DIR__ . '/includes/header.php'; ?>

  <main class="stats-page">

    <?php if ($dbError || !$snapshots): ?>
      <div class="notice"><?= htmlspecialchars($dbError ?? 'No statistics yet. Run php private_html/refresh.php') ?></div>
    <?php endif; ?>

    <section class="kpi-row">

      <div class="kpi-card">
        <div class="kpi-top">
          <span class="kpi-label">Top version</span>
        </div>
        <span class="kpi-value accent"><?= htmlspecialchars($topVersion) ?></span>
        <span class="kpi-sub">
          <?php if ($topChange !== null): ?>
            <span class="kpi-badge <?= $topChange >= 0 ? 'up' : 'down' ?>"><?= $topChange >= 0 ? '+' : '' ?><?= shortNum(abs($topChange)) ?></span> since last update
          <?php else: ?>
            <?= shortNum($topDownloads) ?> mod downloads
          <?php endif; ?>
        </span>
        <?= sparkline($topHistory) ?>
      </div>

      <div class="kpi-card">
        <div class="kpi-top">
          <span class="kpi-label">Mods tracked</span>
        </div>
        <span class="kpi-value"><?= number_format($totalMods) ?></span>
        <span class="kpi-sub">from Modrinth</span>
      </div>

      <div class="kpi-card">
        <div class="kpi-top">
          <span class="kpi-label">Total mod downloads</span>
        </div>
        <span class="kpi-value"><?= shortNum($totalModDownloads) ?></span>
        <span class="kpi-sub">across tracked mods</span>
        <?= sparkline($totalHistory) ?>
      </div>

      <div class="kpi-card">
        <div class="kpi-top">
          <span class="kpi-label">Versions tracked</span>
        </div>
        <span class="kpi-value"><?= $versionsTracked ?></span>
        <span class="kpi-sub">Minecraft releases</span>
      </div>

    </section>

    <div class="toolbar">
      <div class="toolbar-group">
        <span class="toolbar-label">Range</span>
        <div class="tabs" role="tablist">
          <?php foreach ($ranges as $key => $label): ?>
            <button class="tab range-tab<?= (string) $key === $defaultRange ? ' active' : '' ?>"
              data-range="<?= $key ?>"
              <?= $barData[(string) $key] ? '' : 'disabled title="Needs more data. Run the collector again later."' ?>><?= $label ?></button>
          <?php endforeach; ?>
          <button type="button" class="tab range-tab" data-range="custom">Custom</button>
        </div>
      </div>
      <div class="custom-range hidden" id="custom-range">
        <label>From <input type="date" id="range-from"></label>
        <label>To <input type="date" id="range-to"></label>
      </div>
      <div class="toolbar-group">
        <span class="focus-hint" id="focus-hint">Click a bar or table row to focus a version</span>
        <button type="button" class="focus-chip hidden" id="focus-chip" aria-label="Clear focused version">
          Focused: <strong id="focus-name"></strong> <i data-lucide="x" aria-hidden="true">?</i>
        </button>
      </div>
    </div>

    <section class="chart-card">
      <div class="chart-head">
        <div>
          <h2 id="range-total" aria-live="polite">Downloads by version</h2>
          <p class="chart-note" id="bar-note"></p>
          <p class="chart-note"></p>
        </div>
      </div>
      <div class="chart-wrap"><canvas id="bar-chart" aria-label="Bar chart of mod downloads per Minecraft version"></canvas></div>
    </section>

    <section class="chart-card" id="data-table">
      <div class="chart-head">
        <div>
          <h2>All downloads</h2>
          <p class="chart-note" id="table-note"></p>
        </div>
        <div class="table-filters">
          <div class="table-filter">
            <span class="filter-label" id="version-filter-label">Version</span>
            <div class="multi-select" id="version-filter" data-placeholder="All versions" data-search="true" aria-labelledby="version-filter-label"></div>
          </div>
          <div class="table-filter">
            <span class="filter-label" id="time-filter-label">Collection time</span>
            <div class="multi-select" id="time-filter" data-placeholder="All times" aria-labelledby="time-filter-label"></div>
          </div>
        </div>
      </div>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th>Game version</th>
              <th class="num">Downloads</th>
              <th>Collection time</th>
            </tr>
          </thead>
          <tbody id="table-body"></tbody>
        </table>
      </div>
      <div class="pager">
        <button type="button" class="legend-control" id="prev-page"><i data-lucide="arrow-left" aria-hidden="true">?</i> Previous</button>
        <span class="muted" id="page-info"></span>
        <button type="button" class="legend-control" id="next-page">Next <i data-lucide="arrow-right" aria-hidden="true">?</i></button>
      </div>
    </section>

    <?php if ($lastUpdated): ?>
      <p class="updated">Last updated <?= $lastUpdated ?></p>
    <?php endif; ?>
  </main>

  <?php require __DIR__ . '/includes/about-dialog.php'; ?>

  <script type="application/json" id="statistics-data">
    <?= json_encode($pageData, JSON_HEX_TAG | JSON_HEX_AMP) ?>
  </script>
  <?php require __DIR__ . '/includes/scripts.php'; ?>
  <script src="assets/js/statistics.js"></script>
  <?php require __DIR__ . '/includes/footer.php'; ?>
</body>

</html>