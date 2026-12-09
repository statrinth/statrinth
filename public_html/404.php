<?php
http_response_code(404);
$siteName = "statrinth";
$pageTitle = "Page not found | Statrinth";
$basePath = rtrim(str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"])), "/") . "/";
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">

<head>
  <base href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>">
  <?php require __DIR__ . '/includes/head.php'; ?>
</head>

<body class="has-navbar has-maze">
  <?php require __DIR__ . '/includes/maze.php'; ?>
  <?php require __DIR__ . '/includes/header.php'; ?>

  <main class="hero">
    <h1><span class="accent">404</span><br>Page not found</h1>
    <p class="subtitle">We couldn't find the page you're looking for.</p>
    <a href="./" class="btn btn-green btn-lg"><i data-lucide="house" aria-hidden="true">?</i> Back to home</a>
  </main>

  <?php require __DIR__ . '/includes/about-dialog.php'; ?>
  <?php require __DIR__ . '/includes/scripts.php'; ?>
  <?php require __DIR__ . '/includes/footer.php'; ?>
</body>

</html>