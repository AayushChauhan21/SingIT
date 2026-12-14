<?php

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Admin sign-in is required.']);
    exit;
}

$config = require __DIR__ . '/../config/music_apis.php';
$debugErrors = [];

function providerJson($provider, $endpoint, $query, $headers = [])
{
    global $config, $debugErrors;
    $providerConfig = $config['providers'][$provider];
    $url = rtrim($providerConfig['base_url'], '/') . $providerConfig['endpoints'][$endpoint];
    $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    $requestHeaders = array_merge(
        $config['headers']['default'],
        $provider === 'lrclib' ? $config['headers']['lrclib'] : [],
        $headers
    );
    $headerLines = [];
    foreach ($requestHeaders as $name => $value) {
        $headerLines[] = $name . ': ' . $value;
    }

    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => $config['timeout_seconds'],
        CURLOPT_CONNECTTIMEOUT => $config['timeout_seconds'],
        CURLOPT_HTTPHEADER => $headerLines,
    ]);
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $host = preg_replace('/:\d+$/', '', $host);
    if ($host === 'localhost' || $host === '127.0.0.1') {
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
    }
    $body = curl_exec($curl);
    $curlError = curl_error($curl);
    $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($body === false || $curlError !== '' || $httpStatus < 200 || $httpStatus >= 300) {
        $debugErrors[] = [
            'url' => $url,
            'curl_error' => $curlError,
            'http_status' => $httpStatus,
        ];
        return null;
    }
    $data = json_decode($body, true);
    if (!is_array($data)) {
        $debugErrors[] = [
            'url' => $url,
            'curl_error' => '',
            'http_status' => $httpStatus,
            'response_error' => 'Invalid JSON response',
        ];
        return null;
    }
    return $data;
}

$artist = trim((string) ($_GET['artist'] ?? ''));
$track = trim((string) ($_GET['track'] ?? ''));
if ($artist === '' || $track === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Artist and track are required.']);
    exit;
}

try {
    $lrclib = providerJson('lrclib', 'search', [
        'q' => trim($track . ' ' . $artist),
    ]);
    $lyricsMatches = isset($lrclib[0])
        ? $lrclib
        : ($lrclib['results'] ?? []);
    $lyricsData = $lyricsMatches[0] ?? [];

    $itunes = providerJson('itunes', 'search', [
        'term' => trim($track . ' ' . $artist),
        'media' => 'music',
        'limit' => 1,
    ]);
    $itunesTrack = $itunes['results'][0] ?? [];
    $albumImage = $itunesTrack['artworkUrl100'] ?? '';
    if ($albumImage !== '') {
        $albumImage = preg_replace('/\d+x\d+bb/', '600x600bb', $albumImage);
    }

    if (!$lyricsData && !$itunesTrack) {
        echo json_encode([
            'status' => 'not_found',
            'message' => 'No data found. Please enter it manually.',
            'debug_errors' => $debugErrors,
        ]);
        exit;
    }

    echo json_encode([
        'status' => 'found',
        'albumName' => $lyricsData['albumName'] ?? $itunesTrack['collectionName'] ?? '',
        'duration' => $lyricsData['duration'] ?? (isset($itunesTrack['trackTimeMillis'])
            ? (int) round($itunesTrack['trackTimeMillis'] / 1000)
            : 0),
        'syncedLyrics' => $lyricsData['syncedLyrics'] ?? '',
        'plainLyrics' => $lyricsData['plainLyrics'] ?? '',
        'albumImage' => $albumImage,
        'debug_errors' => $debugErrors,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $exception) {
    error_log('Admin lyrics lookup failed: ' . $exception->getMessage());
    http_response_code(502);
    echo json_encode([
        'status' => 'error',
        'message' => $exception->getMessage(),
        'debug_errors' => $debugErrors,
    ]);
}
