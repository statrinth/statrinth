  <header class="navbar">
    <a href="index.php" class="brand">
      <img src="assets/img/logo.svg" alt="" class="brand-logo">
      <span><?= htmlspecialchars($siteName) ?></span>
    </a>
    <div class="nav-actions">
      <button class="theme-toggle" id="theme-toggle" aria-label="Toggle dark mode">
        <i data-lucide="moon" class="icon-moon" aria-hidden="true">?</i>
        <i data-lucide="sun" class="icon-sun" aria-hidden="true">?</i>
      </button>
      <button class="theme-toggle info-btn" id="status-btn" aria-label="Modrinth sync status" aria-haspopup="dialog">
        <i data-lucide="clock" class="" aria-hidden="true">?</i>
      </button>
      <button class="theme-toggle info-btn" id="info-btn" aria-label="About Statrinth">
        <i data-lucide="info" class="" aria-hidden="true">?</i>
      </button>
    </div>
  </header>
  <?php require __DIR__ . '/status-dialog.php'; ?>