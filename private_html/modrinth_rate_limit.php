<?php

function modrinthRateLimitBeforeRequest(): void
{
    if (!isset($GLOBALS['modrinthRateLimitState']) || !is_array($GLOBALS['modrinthRateLimitState'])) {
        $GLOBALS['modrinthRateLimitState'] = [
            'limit' => null,
            'remaining' => null,
            'reset' => null,
            'requests_in_window' => 0
        ];
    }

    $state =& $GLOBALS['modrinthRateLimitState'];

    $limit = $state['limit'];
    $remaining = $state['remaining'];
    $reset = $state['reset'];

    if ($remaining !== null && $remaining <= 10 && $reset !== null) {
        usleep((int) (ceil($reset + 1) * 1000000));
        $state['remaining'] = null;
        $state['reset'] = null;
        $state['requests_in_window'] = 0;
    } elseif ($limit !== null && $remaining !== null && $remaining >= 0) {
        $safeLimit = max(1, $limit - 10);
        if ($state['requests_in_window'] >= $safeLimit && $reset !== null) {
            usleep((int) (ceil($reset + 1) * 1000000));
            $state['remaining'] = null;
            $state['reset'] = null;
            $state['requests_in_window'] = 0;
        }
    }
}

function modrinthRateLimitObserveHeaders(array $headers): void
{
    if (!isset($GLOBALS['modrinthRateLimitState']) || !is_array($GLOBALS['modrinthRateLimitState'])) {
        $GLOBALS['modrinthRateLimitState'] = [
            'limit' => null,
            'remaining' => null,
            'reset' => null,
            'requests_in_window' => 0
        ];
    }

    $state =& $GLOBALS['modrinthRateLimitState'];

    foreach ($headers as $header) {
        if (!is_string($header) || !str_contains($header, ':')) continue;

        [$name, $value] = explode(':', $header, 2);
        $name = strtolower(trim($name));
        $value = trim($value);

        if ($name === 'x-ratelimit-limit' && ctype_digit($value)) {
            $state['limit'] = (int) $value;
        } elseif ($name === 'x-ratelimit-remaining' && ctype_digit($value)) {
            $state['remaining'] = (int) $value;
        } elseif ($name === 'x-ratelimit-reset' && ctype_digit($value)) {
            $state['reset'] = (int) $value;
        }
    }

    if ($state['limit'] !== null && $state['remaining'] !== null) {
        $state['requests_in_window'] = max(0, $state['limit'] - $state['remaining']);
    }
}

function modrinthRateLimitGetContents(string $url, array $contextOptions): array
{
    for ($attempt = 0; $attempt < 3; $attempt++) {
        modrinthRateLimitBeforeRequest();
        $http_response_header = [];
        $body = @file_get_contents($url, false, stream_context_create($contextOptions));
        modrinthRateLimitObserveHeaders($http_response_header);

        $status = 0;
        foreach ($http_response_header as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches)) {
                $status = (int) $matches[1];
            }
        }

        if ($status !== 429) {
            return ['body' => $body, 'status' => $status, 'headers' => $http_response_header];
        }

        $reset = (int) ($GLOBALS['modrinthRateLimitState']['reset'] ?? 1);
        usleep((int) (ceil($reset + 1) * 1000000));
    }

    return ['body' => $body ?? false, 'status' => 429, 'headers' => $http_response_header ?? []];
}
