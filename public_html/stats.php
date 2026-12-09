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
  $dbError = "No private_html/env.php found.";
}

function isRelease(string $v): bool { return (bool) preg_match('/^\d+(\.\d+){1,2}$/', $v); }

function shortNum(int $n): string {
  if ($n >= 1e9) return round($n / 1e9, 1) . 'B';
  if ($n >= 1e6) return round($n / 1e6, 1) . 'M';
  if ($n >= 1e3) return round($n / 1e3, 1) . 'K';
  return (string) $n;
}

function sparkline(array $values): string {
  if (count($values) < 2) return '';
  $w = 120; $h = 36;
  $min = min($values); $max = max($values);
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
  $rows = array_slice($rows, 0, 12, true);
  $barData[$key] = [
    'labels' => array_map('strval', array_keys($rows)),
    'values' => array_values($rows),
    'note'   => $baseTime ? 'Mod downloads gained since ' . $nyTime($baseTime)->format('M j, g:i A') : 'All-time mod downloads',
  ];
}
$defaultRange = !empty($barData['7']) ? '7' : 'all';

$releaseVersions = $latestTime ? array_map('strval', array_keys(array_filter(
  $snapshots[$latestTime], fn($v) => isRelease((string) $v), ARRAY_FILTER_USE_KEY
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
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title> <?= htmlspecialchars(ucfirst($siteName)) ?></title>
  <link rel="icon" href="assets/logo.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="home-styling.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body class="page-scroll">
  <header class="navbar">
    <a href="index.php" class="brand">
      <img src="assets/logo.png" alt="" class="brand-logo">
      <span><?= htmlspecialchars($siteName) ?></span>
    </a>

    <div class="nav-actions">
      <button class="theme-toggle" id="theme-toggle" aria-label="Toggle dark mode">
        <svg class="icon-moon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
        <svg class="icon-sun" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
      </button>

      <a href="#" class="btn btn-green btn-sm">
        Sign in
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </a>

      <button class="theme-toggle info-btn" id="info-btn" aria-label="About Statrinth">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
      </button>
    </div>
  </header>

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
        </div>
      </div>
      <div class="toolbar-group">
        <span class="focus-hint" id="focus-hint">Click a bar or table row to focus a version</span>
        <button type="button" class="focus-chip hidden" id="focus-chip" aria-label="Clear focused version">
          Focused: <strong id="focus-name"></strong> <span aria-hidden="true">&times;</span>
        </button>
      </div>
    </div>

    <section class="chart-card">
      <div class="chart-head">
        <div>
          <h2>Downloads by version</h2>
          <p class="chart-note" id="bar-note"></p>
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
        <div class="table-filter">
          <label for="version-filter">Version</label>
          <select id="version-filter">
            <option value="">All versions</option>
            <?php foreach ($allVersions as $v): ?>
              <option value="<?= htmlspecialchars($v) ?>"><?= htmlspecialchars($v) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="table-scroll">
        <table class="data-table">
          <thead><tr><th>Game version</th><th class="num">Downloads</th><th>Collection time</th></tr></thead>
          <tbody id="table-body"></tbody>
        </table>
      </div>
      <div class="pager">
        <button type="button" class="legend-control" id="prev-page">&larr; Previous</button>
        <span class="muted" id="page-info"></span>
        <button type="button" class="legend-control" id="next-page">Next &rarr;</button>
      </div>
    </section>

    <?php if ($lastUpdated): ?>
      <p class="updated">Last updated <?= $lastUpdated ?></p>
    <?php endif; ?>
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

  <script src="home-script.js"></script>
  <script>
    const barData = <?= json_encode($barData) ?>;
    const releaseVersions = <?= json_encode($releaseVersions) ?>;
    const collectionTimes = <?= json_encode($collectionTimes) ?>;
    const tableRows = <?= json_encode($tableRows) ?>; // [version, downloads, timestamp, label]

    const state = {
      range: <?= json_encode($defaultRange) ?>, // '2' | '7' | '30' | 'all'
      focus: null,                              
      page: 1,
    };
    const palette = ['#5fd068', '#4c8dff', '#f5a524', '#e5534b', '#a371f7', '#2fc6c6', '#ff7ab6', '#c9a227', '#7f8ea3', '#56d364'];
    const colorOf = v => palette[Math.max(0, releaseVersions.indexOf(v)) % palette.length];
    const PER_PAGE = 25;

    const cssVar = name => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    function shortNum(n) {
      const sign = n < 0 ? '-' : '', a = Math.abs(n);
      if (a >= 1e9) return sign + +(a / 1e9).toFixed(1) + 'B';
      if (a >= 1e6) return sign + +(a / 1e6).toFixed(1) + 'M';
      if (a >= 1e3) return sign + +(a / 1e3).toFixed(1) + 'K';
      return String(n);
    }
    const fade = (color, pct) => `color-mix(in srgb, ${color} ${pct}%, transparent)`;
    function rangeStart() {
      if (state.range === 'all' || !collectionTimes.length) return -Infinity;
      return collectionTimes[collectionTimes.length - 1] - Number(state.range) * 86400;
    }
    const escapeHtml = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    let barChart = null;
    function renderBar() {
      const data = barData[state.range];
      document.getElementById('bar-note').textContent = data ? data.note : 'No data yet';
      if (barChart) { barChart.destroy(); barChart = null; }
      if (!data || typeof Chart === 'undefined') return;

      const green = cssVar('--green');
      const colors = data.labels.map(v => !state.focus ? green : v === state.focus ? colorOf(v) : fade(green, 30));
      barChart = new Chart(document.getElementById('bar-chart'), {
        type: 'bar',
        data: { labels: data.labels, datasets: [{ data: data.values, backgroundColor: colors, hoverBackgroundColor: cssVar('--green-dark'), borderRadius: 8, maxBarThickness: 46 }] },
        options: {
          responsive: true, maintainAspectRatio: false,
          onClick: (e, els) => { if (els.length) setFocus(data.labels[els[0].index]); },
          onHover: (e, els) => { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
          plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => ' ' + shortNum(ctx.parsed.y) + ' mod downloads' } } },
          scales: {
            x: { grid: { display: false }, ticks: { color: cssVar('--text'), font: { family: 'Inter', weight: '600' } } },
            y: { beginAtZero: true, grid: { color: cssVar('--input') }, border: { display: false }, ticks: { color: cssVar('--muted'), callback: v => shortNum(v), font: { family: 'Inter' } } },
          },
        },
      });
    }

    function filteredRows() {
      const start = rangeStart();
      return tableRows.filter(r => (!state.focus || r[0] === state.focus) && r[2] >= start);
    }
    function renderTable() {
      const rows = filteredRows();
      const pages = Math.max(1, Math.ceil(rows.length / PER_PAGE));
      state.page = Math.min(state.page, pages);
      const pageRows = rows.slice((state.page - 1) * PER_PAGE, state.page * PER_PAGE);

      document.getElementById('table-body').innerHTML = pageRows.length
        ? pageRows.map(r => `<tr class="${r[0] === state.focus ? 'focused' : ''}">
            <td><button type="button" class="version-link" data-version="${escapeHtml(r[0])}"${r[0] === state.focus && releaseVersions.includes(r[0]) ? ` style="color:${colorOf(r[0])}"` : ''}>${escapeHtml(r[0])}</button></td>
            <td class="num">${Number(r[1]).toLocaleString()}</td>
            <td class="muted">${escapeHtml(r[3])}</td></tr>`).join('')
        : '<tr><td colspan="3" class="empty">No statistics found.</td></tr>';

      const rangeText = state.range === 'all' ? 'all collections' : `the last ${state.range} days`;
      document.getElementById('table-note').textContent =
        `${rows.length.toLocaleString()} rows${state.focus ? ' for ' + state.focus : ''} · ${rangeText}`;
      document.getElementById('page-info').textContent = `Page ${state.page} of ${pages}`;
      document.getElementById('prev-page').disabled = state.page <= 1;
      document.getElementById('next-page').disabled = state.page >= pages;
      document.getElementById('version-filter').value = state.focus || '';
    }
    document.getElementById('table-body').addEventListener('click', e => {
      const btn = e.target.closest('.version-link');
      if (btn) setFocus(btn.dataset.version);
    });
    document.getElementById('version-filter').addEventListener('change', e => setFocus(e.target.value || null, true));
    document.getElementById('prev-page').addEventListener('click', () => { state.page--; renderTable(); });
    document.getElementById('next-page').addEventListener('click', () => { state.page++; renderTable(); });

    function renderToolbar() {
      document.querySelectorAll('.range-tab').forEach(t => t.classList.toggle('active', t.dataset.range === state.range));
      document.getElementById('focus-chip').classList.toggle('hidden', !state.focus);
      document.getElementById('focus-hint').classList.toggle('hidden', !!state.focus);
      const name = document.getElementById('focus-name');
      name.textContent = state.focus || '';
      name.style.color = state.focus && releaseVersions.includes(state.focus) ? colorOf(state.focus) : '';
    }
    document.querySelectorAll('.range-tab').forEach(tab => {
      tab.addEventListener('click', () => { state.range = tab.dataset.range; state.page = 1; renderAll(); });
    });
    document.getElementById('focus-chip').addEventListener('click', () => setFocus(null, true));

    function setFocus(version, exact = false) {
      state.focus = exact ? version : (state.focus === version ? null : version);
      state.page = 1;
      renderAll();
    }
    function renderAll() {
      renderToolbar();
      renderBar();
      renderTable();
    }

    new MutationObserver(() => { renderBar(); })
      .observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
    renderAll();
  </script>
</body>
</html>