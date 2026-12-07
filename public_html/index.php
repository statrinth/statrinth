<?php
$envFile = __DIR__ . '/../private_html/env.php';
if (!file_exists($envFile)) $envFile = '/home/statrinth/domains/statrinth.minecraftr.us/private_html/env.branch.php';
require_once $envFile;
require_once '../private_html/statistics.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$topDownloads = topNGameVersionDownloadsDelta($conn, 10);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Statrinth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">
    <link rel="stylesheet" href="./main-styling.css" >
</head>

<body id="background" class="">
    
    <div id="header-container">
        <div id="header-left">
            <img alt="Logo with title" height="30vh" class="img-link">
        </div>
        <div id="header-center">
            <a href="./about" class="link-without-underline">
                <span class="top-button-green" id="about-page">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" class="svg-shrink" viewBox="0 0 24 24" aria-hidden="true"><path d="m16.24 7.76-1.804 5.411a2 2 0 0 1-1.265 1.265L7.76 16.24l1.804-5.411a2 2 0 0 1 1.265-1.265z"></path><circle cx="12" cy="12" r="10"></circle></svg>
                    About
                </span>
            </a>
            <a href="./statistics" class="link-without-underline">
                <span class="top-button-green" id="about-page">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" class="svg-shrink" viewBox="0 0 24 24" aria-hidden="true"><path d="m16.24 7.76-1.804 5.411a2 2 0 0 1-1.265 1.265L7.76 16.24l1.804-5.411a2 2 0 0 1 1.265-1.265z"></path><circle cx="12" cy="12" r="10"></circle></svg>
                    Statistics
                </span>
            </a>
        </div>
        <div id="header-right">
            <span id="toggle-color-theme" onclick="toggleMode()">
                <svg id="dark-icon" xmlns="http://www.w3.org/2000/svg" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79"></path></svg>
                <svg id="light-icon" xmlns="http://www.w3.org/2000/svg" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="5"></circle><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"></path></svg>
            </span>
        </div>
        
    </div>

    <div id="banner">
        <img src="./assets/img/logo.svg" alt="Logo" width="20%">
        <div id="banner-text-container">
            <span class="main-header">The place for Minecraft</span>
            <span class="main-header-strong">mod stats</span>
        </div>
    </div>

    <div class="stats-container">
    <span class="main-header">Version Popularity</span>
    <div class="columns-container">
        <!-- <span id="two" class="button">Last 2 Days</span>
        <span id="seven" class="button-deselected">Last 7 Days</span>
        <span id="thirty" class="button-deselected">Last 30 Days</span> -->
    </div>
        <div class="columns-container">
            <span id="two" class="list-container">
                Rank
                <div class="list-divider"></div>
                <?php for ($rank = 1; $rank <= 10; $rank++) : ?>
                    <?php echo $rank; ?><?php if ($rank < 10) : ?><br><?php endif; ?>
                <?php endfor; ?>
            </span>
            <span id="two" class="list-container">
                Versions
                <div class="list-divider"></div>
                <?php if ($topDownloads !== null) : ?>
                    <?php $rank = 0; foreach ($topDownloads as $gameVersion => $deltaDownloads) : $rank++; ?>
                        <?php echo htmlspecialchars($gameVersion, ENT_QUOTES, 'UTF-8'); ?><?php if ($rank < 10) : ?><br><?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </span>
            <span id="two" class="list-container">
                Downloads
                <div class="list-divider"></div>
                <?php if ($topDownloads !== null) : ?>
                    <?php $rank = 0; foreach ($topDownloads as $deltaDownloads) : $rank++; ?>
                        <?php echo htmlspecialchars((string) $deltaDownloads, ENT_QUOTES, 'UTF-8'); ?><?php if ($rank < 10) : ?><br><?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </span>
        </div>
    </div>
    <script src="./home-page.js"></script>
</body>

</html>
