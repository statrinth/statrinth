<?php
if (PHP_SAPI !== 'cli') {
	http_response_code(404);
	exit;
}

set_time_limit(0);

$envFile = __DIR__ . '/env.php';
if (!file_exists($envFile)) $envFile = '/home/statrinth/domains/statrinth.minecraftr.us/private_html/env.branch.php';
require_once $envFile;
require_once __DIR__ . '/status_tracking.php';

if (!isset($discord_webhook_url) || !is_string($discord_webhook_url) || $discord_webhook_url === '') {
	fwrite(STDERR, "Discord webhook URL is not configured.\n");
	exit(1);
}

$output = stream_get_contents(STDIN);
if ($output === false) {
	fwrite(STDERR, "Could not read refresh output from stdin.\n");
	exit(1);
}

$statusData = readStatusTracking();
$runStatus = strtoupper((string) ($statusData['status'] ?? 'UNKNOWN'));
$isSuccess = $runStatus === 'SUCCESS';
$color = $isSuccess ? 3066993 : 15158332;
$statusDetail = trim((string) ($statusData['detail'] ?? ''));
if (!$isSuccess && $statusDetail !== '' && !str_contains($output, $statusDetail)) {
	$output = "Failure detail: " . $statusDetail . "\n\n" . $output;
}

$outputChunks = [];
$remainingOutput = $output !== '' ? $output : '(No command output.)';
$chunkLimit = 3500;

while ($remainingOutput !== '') {
	if (function_exists('mb_strcut')) {
		$chunk = mb_strcut($remainingOutput, 0, $chunkLimit, 'UTF-8');
	} else {
		$chunk = substr($remainingOutput, 0, $chunkLimit);
		while ($chunk !== '' && preg_match('//u', $chunk) !== 1) $chunk = substr($chunk, 0, -1);
		if ($chunk === '') $chunk = substr($remainingOutput, 0, 1);
	}

	$outputChunks[] = $chunk;
	$remainingOutput = substr($remainingOutput, strlen($chunk));
}

foreach ($outputChunks as $index => $chunk) {
	$part = $index + 1;
	$partCount = count($outputChunks);
	$title = $isSuccess ? 'Refresh succeeded' : 'Refresh failed';
	if ($partCount > 1) $title .= " (output $part/$partCount)";

	$payload = json_encode([
		'embeds' => [[
			'title' => $title,
			'description' => $chunk,
			'color' => $color,
			'fields' => [[
				'name' => 'Status',
				'value' => $runStatus,
				'inline' => true
			]],
			'timestamp' => date(DATE_ATOM)
		]]
	], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

	if ($payload === false) {
		fwrite(STDERR, "Could not encode Discord webhook payload.\n");
		exit(1);
	}

	$context = stream_context_create([
		'http' => [
			'method' => 'POST',
			'header' => "Content-Type: application/json\r\nUser-Agent: Statrinth-Refresh-Reporter/1.0\r\n",
			'content' => $payload,
			'timeout' => 30,
			'ignore_errors' => true
		]
	]);

	$response = @file_get_contents($discord_webhook_url, false, $context);
	$httpStatus = 0;
	foreach ($http_response_header ?? [] as $header) {
		if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches)) $httpStatus = (int) $matches[1];
	}

	if ($response === false || $httpStatus < 200 || $httpStatus >= 300) {
		fwrite(STDERR, "Discord webhook delivery failed with HTTP status $httpStatus.\n");
		exit(1);
	}

	if ($part < $partCount) usleep(500000);
}

echo "Refresh output sent to Discord with status $runStatus.\n";
exit($isSuccess ? 0 : 1);
