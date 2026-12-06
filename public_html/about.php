<?php
$envFile = __DIR__ . '/../private_html/env.php';
if (!file_exists($envFile)) $envFile = '/home/statrinth/domains/statrinth.minecraftr.us/private_html/env.branch.php';
require_once $envFile;
require_once '../private_html/status.php';

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$status = getStatus();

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
    <link rel="stylesheet" href="./about-styling.css" >
</head>

<body id="background" class="">
    
    <div id="header-container">
        <div id="header-left">
            <a href="./index">
                <img alt="Logo with title" height="30vh" class="img-link">
            </a>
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
        <div id="banner-text-container">
            <span class="main-header">About Statrinth</span>
        </div>
    </div>

    <div class="about-container">
        <div class="pair">
            <div class="inner-pair">
                Why Statrinth?
                <p>
                    Many Minecraft mod developers have wondered which older Minecraft versions they should port their mods too. 
                    Obviously, the answer is the versions that people still play and download mods for, but there was no place that displays these statistics.
                    <br><br>
                    Statrinth solves this issue.
                    <br><br> 
                    By using real data, we are able to reliably and accurately find the most popular Minecraft versions, as well as several other interesting (and impressive) statistics.
                </p>
            </div>
            <img class="status" src="./android-chrome-192x192.png">
        </div>
        <div class="pair">
            <div class="status inner-pair">
                <?php if (!$status['status']) : ?>
                    <p>No status information available.</p>
                <?php else : ?>
                    <pre style="color: <?php echo $status['status'] === 'SUCCESS' ? 'green' : ($status['status'] === 'RUNNING' ? 'green' : ($status['status'] === 'IDLE' ? 'orange' : 'red')); ?>">Status: <?php echo $status['status']; ?></pre>
                    <pre>Phase: <?php echo $status['phase']; ?></pre>
                    <pre>Progress: <progress value="<?php echo $status['progress']; ?>" max="<?php echo $status['total']; ?>"></progress> <?php echo $status['progress']; ?>/<?php echo $status['total']; ?> (<?php echo round(($status['progress'] / $status['total']) * 100, 2); ?>%)</pre>
                    <pre>Detail: <?php echo $status['detail']; ?></pre>
                    <pre>Started at: <?php echo date('Y-m-d H:i:s A', strtotime($status['started_at']) - 5 * 3600); ?> (EST)</pre>
                    <pre>Updated at: <?php echo date('Y-m-d H:i:s A', strtotime($status['updated_at']) - 5 * 3600); ?> (EST)</pre>
                <?php endif; ?>
            </div>
            <div class="inner-pair">
                Our Data
                <p>
                    All of out data is credibly sourced to provide you with the most up to date statistics that we can.
                    <br><br>
                    Our data is sourced directly from Modrinth API, hence our name. 
                    We store the download statistics for every version in every mod in our own database.
                    This data is routinely collected and stored by the date of it's collection.
                    Finaly, we use the change in downloads in a time period for each minecraft version to calculate the most popular Minecraft version by it's mod downloads.
                    <br><br><br><br><br>
                    We have no affiliation with Modrinth or Mojang.
                </p>
            </div>
        </div>
    </div>
    <script src="./home-page.js"></script>
</body>

</html>
