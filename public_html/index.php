<?php
$siteName  = "statrinth";
$title     = "The place for Minecraft";
$highlight = "mod stats";
$subtitle  = "Discover and find Minecraft stats through our open source platform built for the community";
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars(ucfirst($siteName)) ?></title>
  <link rel="icon" href="assets/logo.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="home-styling.css">
</head>
<body>
  <canvas id="maze-bg" aria-hidden="true"></canvas>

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

  <main class="hero">
    <img src="assets/logo.png" alt="Statrinth logo" class="hero-logo">

    <h1>
      <?= htmlspecialchars($title) ?><br>
      <span class="accent"><?= htmlspecialchars($highlight) ?></span>
    </h1>

    <p class="subtitle"><?= htmlspecialchars($subtitle) ?></p>

    <a href="stats.php" target="_blank" rel="noopener" class="btn btn-green btn-lg">
      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><path d="M15.5 8.5l-2 5-5 2 2-5z" stroke-linejoin="round"/></svg>
      Discover stats
    </a>

    <a href="#" class="btn btn-ghost btn-lg">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
      Sign Up
    </a>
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
</body>
</html>
