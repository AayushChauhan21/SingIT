<?php

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function respond($status, $payload)
{
    global $debugErrors;
    http_response_code($status);
    $payload['debug_errors'] = $debugErrors ?? [];
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (empty($_SESSION['id'])) {
    respond(401, ['success' => false, 'error' => 'Admin sign-in is required.']);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
    respond(403, ['success' => false, 'error' => 'The request token is invalid. Refresh the page and try again.']);
}

$config = require __DIR__ . '/../config/music_apis.php';
$warnings = [];
$debugErrors = [];

function decodeText($value)
{
    return trim(html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

function providerBaseUrls($provider)
{
    global $config;
    $providerConfig = $config['providers'][$provider] ?? [];
    $urls = [];
    if (!empty($providerConfig['base_urls']) && is_array($providerConfig['base_urls'])) {
        foreach ($providerConfig['base_urls'] as $baseUrl) {
            if (is_string($baseUrl) && trim($baseUrl) !== '') {
                $urls[] = rtrim(trim($baseUrl), '/');
            }
        }
    }
    if (!$urls && isset($providerConfig['base_url']) && trim((string) $providerConfig['base_url']) !== '') {
        $urls[] = rtrim(trim((string) $providerConfig['base_url']), '/');
    }
    return array_values(array_unique($urls));
}

function buildEndpointUrl($baseUrl, $pathTemplate, $query = [])
{
    $path = $pathTemplate;
    foreach ($query as $key => $value) {
        $placeholder = '{' . $key . '}';
        if (strpos($path, $placeholder) !== false) {
            $path = str_replace($placeholder, rawurlencode((string) $value), $path);
            unset($query[$key]);
        }
    }
    $url = rtrim($baseUrl, '/') . $path;
    return $query ? $url . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : $url;
}

function apiUrl($provider, $endpoint, $query = [])
{
    global $config;
    $baseUrls = providerBaseUrls($provider);
    if (!$baseUrls) {
        return '';
    }
    $path = $config['providers'][$provider]['endpoints'][$endpoint] ?? '';
    return $path === '' ? '' : buildEndpointUrl($baseUrls[0], $path, $query);
}

function isLocalRequest()
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $host = preg_replace('/:\d+$/', '', $host);
    return $host === 'localhost' || $host === '127.0.0.1';
}

function curlRequest($url, $method = 'GET', $headers = [], $requestBody = null)
{
    global $config, $debugErrors;
    $requestHeaders = [];
    foreach (array_merge($config['headers']['default'], $headers) as $name => $value) {
        $requestHeaders[] = $name . ': ' . $value;
    }

    $timeout = (int) ($config['timeout_seconds'] ?? 6);
    $connectTimeout = (int) ($config['connect_timeout_seconds'] ?? min(3, $timeout));

    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => $connectTimeout,
        CURLOPT_HTTPHEADER => $requestHeaders,
    ]);
    if ($method !== 'GET') {
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $method);
    }
    if ($requestBody !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, $requestBody);
    }
    if (isLocalRequest()) {
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
    }

    $responseBody = curl_exec($curl);
    $curlError = curl_error($curl);
    $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $contentType = (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
    curl_close($curl);

    if ($responseBody === false || $curlError !== '' || $httpStatus < 200 || $httpStatus >= 300) {
        $debugErrors[] = [
            'url' => preg_replace('/([?&](?:api_key|token)=)[^&]+/i', '$1[redacted]', $url),
            'curl_error' => $curlError,
            'http_status' => $httpStatus,
        ];
    }
    return [
        'body' => $responseBody,
        'curl_error' => $curlError,
        'http_status' => $httpStatus,
        'content_type' => $contentType,
    ];
}

function curlGet($url, $headers = [])
{
    return curlRequest($url, 'GET', $headers);
}

function requestJson($provider, $endpoint, $query = [], $headers = [], $suppressWarnings = false)
{
    global $config, $warnings, $debugErrors;
    $baseUrls = providerBaseUrls($provider);
    $path = $config['providers'][$provider]['endpoints'][$endpoint] ?? '';
    if (!$baseUrls || $path === '') {
        return null;
    }
    if (isset($config['headers'][$provider])) {
        $headers = array_merge($config['headers'][$provider], $headers);
    }

    $lastFailure = '';
    foreach ($baseUrls as $baseUrl) {
        $url = buildEndpointUrl($baseUrl, $path, $query);
        $response = curlGet($url, $headers);
        if ($response['body'] === false || $response['curl_error'] !== ''
            || $response['http_status'] < 200 || $response['http_status'] >= 300) {
            $lastFailure = 'HTTP ' . $response['http_status']
                . ($response['curl_error'] !== '' ? ': ' . $response['curl_error'] : '');
            continue;
        }
        $data = json_decode($response['body'], true);
        if (!is_array($data)) {
            $debugErrors[] = [
                'url' => preg_replace('/([?&](?:api_key|token)=)[^&]+/i', '$1[redacted]', $url),
                'curl_error' => '',
                'http_status' => $response['http_status'],
                'response_error' => 'Invalid JSON response',
            ];
            $lastFailure = 'invalid JSON';
            continue;
        }
        if ($provider === 'jiosaavn' && array_key_exists('success', $data) && $data['success'] === false) {
            $lastFailure = 'provider returned success=false';
            continue;
        }
        return $data;
    }

    if (!$suppressWarnings && $lastFailure !== '') {
        $warnings[] = $provider . ' request failed (' . $lastFailure . ').';
    }
    return null;
}

function unwrapData($payload)
{
    if (!is_array($payload)) {
        return [];
    }
    return isset($payload['data']) && is_array($payload['data']) ? $payload['data'] : $payload;
}

function resultItems($payload)
{
    $data = unwrapData($payload);
    if (is_array($data) && array_is_list($data)) {
        return $data;
    }
    foreach ([
        $data['results'] ?? null,
        $data['songs']['results'] ?? null,
        $data['songs'] ?? null,
        $data['items'] ?? null,
        $payload['results'] ?? null,
        $payload['items'] ?? null,
    ] as $items) {
        if (is_array($items) && array_is_list($items)) {
            return $items;
        }
    }
    return [];
}

function artistNames($item)
{
    $artistCollection = $item['artists'] ?? null;
    $artists = (is_array($artistCollection) && isset($artistCollection['primary']))
        ? $artistCollection['primary']
        : ($artistCollection ?? $item['primaryArtists'] ?? $item['artistName']
            ?? $item['artist'] ?? $item['singers'] ?? $item['uploaderName'] ?? []);
    if (!$artists && isset($item['user']['name'])) {
        $artists = [$item['user']['name']];
    }
    if (!$artists && isset($item['artist_name'])) {
        $artists = [$item['artist_name']];
    }
    if (is_array($artists) && isset($artists['name'])) {
        return [decodeText($artists['name'])];
    }
    if (is_string($artists)) {
        return array_values(array_filter(array_map('decodeText', preg_split('/[,;&]/', $artists))));
    }
    if (!is_array($artists)) {
        return [];
    }
    $names = [];
    foreach ($artists as $artist) {
        $name = is_array($artist) ? ($artist['name'] ?? '') : $artist;
        if (is_string($name) && trim($name) !== '') {
            $names[] = decodeText($name);
        }
    }
    return array_values(array_unique(array_filter($names)));
}

function imageUrl($item)
{
    $album = is_array($item['album'] ?? null) ? $item['album'] : [];
    $images = $item['image'] ?? $item['images'] ?? $item['artworkUrl100']
        ?? $item['cover_xl'] ?? $item['cover_big'] ?? $item['cover_medium']
        ?? $album['images'] ?? $album['cover_xl'] ?? $album['cover_big']
        ?? $album['cover_medium'] ?? $album['cover'] ?? $item['thumbnail']
        ?? $item['thumbnailUrl'] ?? $item['artwork'] ?? [];
    if (is_string($images)) {
        return $images;
    }
    if (!is_array($images)) {
        return '';
    }
    $bestImage = '';
    $bestScore = -1;
    foreach ($images as $image) {
        if (is_array($image)) {
            $url = $image['url'] ?? $image['link'] ?? $image['#text'] ?? '';
            $score = 0;
            if (isset($image['width']) && is_numeric($image['width'])) {
                $score = (int) $image['width'];
            } elseif (isset($image['quality']) && preg_match('/(\d+)/', (string) $image['quality'], $m)) {
                $score = (int) $m[1];
            }
            if (is_string($url) && $url !== '' && $score >= $bestScore) {
                $bestImage = $url;
                $bestScore = $score;
            }
        } elseif (is_string($image) && $image !== '') {
            $bestImage = $image;
        }
    }
    if ($bestImage !== '') {
        return $bestImage;
    }
    $first = end($images);
    if (is_array($first)) {
        return $first['url'] ?? $first['link'] ?? '';
    }
    return is_string($first) ? $first : '';
}

function yearFromDate($value)
{
    if (!is_string($value) && !is_numeric($value)) {
        return null;
    }
    return preg_match('/\b(19|20)\d{2}\b/', (string) $value, $match)
        ? (int) $match[0]
        : null;
}

function validHttpUrl($value)
{
    if (!is_string($value) || !filter_var($value, FILTER_VALIDATE_URL)) {
        return false;
    }
    return in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true);
}

function hostMatchesAny($host, $hosts)
{
    $host = strtolower((string) $host);
    foreach ($hosts as $allowedHost) {
        $allowedHost = strtolower($allowedHost);
        if ($host === $allowedHost
            || substr($host, -strlen('.' . $allowedHost)) === '.' . $allowedHost) {
            return true;
        }
    }
    return false;
}

function supportedCreativeCommonsLicense($value)
{
    if (!is_string($value) || trim($value) === '') {
        return '';
    }
    $value = trim($value);
    if (preg_match(
        '#^https?://creativecommons\.org/licenses/by(?:-sa|-nd)?/(2\.0|2\.5|3\.0|4\.0)/?$#i',
        $value
    ) || preg_match(
        '#^https?://creativecommons\.org/licenses/publicdomain/zero/1\.0/?$#i',
        $value
    )) {
        return $value;
    }
    $normalized = strtolower(str_replace(['_', ' '], '-', $value));
    $licenseTypes = [
        'cc-by-2.0' => 'by',
        'cc-by-2.5' => 'by',
        'cc-by-3.0' => 'by',
        'cc-by-4.0' => 'by',
        'cc-by-sa-2.0' => 'by-sa',
        'cc-by-sa-2.5' => 'by-sa',
        'cc-by-sa-3.0' => 'by-sa',
        'cc-by-sa-4.0' => 'by-sa',
        'cc-by-nd-2.0' => 'by-nd',
        'cc-by-nd-2.5' => 'by-nd',
        'cc-by-nd-3.0' => 'by-nd',
        'cc-by-nd-4.0' => 'by-nd',
        'cc0' => 'publicdomain/zero',
        'public-domain' => 'publicdomain/zero',
    ];
    if (!isset($licenseTypes[$normalized])) {
        return '';
    }
    if ($licenseTypes[$normalized] === 'publicdomain/zero') {
        return 'https://creativecommons.org/licenses/publicdomain/zero/1.0/';
    }
    $version = strpos($normalized, '-2.0') !== false ? '2.0'
        : (strpos($normalized, '-2.5') !== false ? '2.5'
            : (strpos($normalized, '-3.0') !== false ? '3.0' : '4.0'));
    return 'https://creativecommons.org/licenses/' . $licenseTypes[$normalized] . '/' . $version . '/';
}

function licensedAudioInfo($item, $source)
{
    global $config;
    if (!is_array($item)) {
        return [];
    }
    $downloadAllowed = $item['audiodownload_allowed'] ?? $item['is_downloadable']
        ?? $item['downloadable'] ?? false;
    if (!in_array($downloadAllowed, [true, 1, '1', 'true', 'yes'], true)) {
        return [];
    }
    $licenseValue = $item['license_ccurl'] ?? $item['license'] ?? '';
    if (is_array($licenseValue)) {
        $licenseValue = $licenseValue['url'] ?? $licenseValue['type'] ?? $licenseValue['name'] ?? '';
    }
    $licenseUrl = supportedCreativeCommonsLicense($licenseValue);
    if ($licenseUrl === '') {
        return [];
    }

    $trackId = (string) ($item['id'] ?? $item['track_id'] ?? '');
    if ($source === 'jamendo') {
        $audioUrl = $item['audiodownload'] ?? '';
        $trackUrl = $item['shareurl'] ?? '';
    } elseif ($source === 'audius' && $trackId !== '') {
        $audioUrl = apiUrl('audius', 'stream', [
            'id' => $trackId,
            'app_name' => 'SingIT',
        ]);
        $trackUrl = $item['permalink'] ?? '';
    } else {
        return [];
    }
    $audioHost = parse_url($audioUrl, PHP_URL_HOST);
    $audioScheme = strtolower((string) parse_url($audioUrl, PHP_URL_SCHEME));
    $trackScheme = strtolower((string) parse_url($trackUrl, PHP_URL_SCHEME));
    $licensedHosts = $config['licensed_audio_hosts'][$source] ?? [];
    if (!validHttpUrl($audioUrl) || $audioScheme !== 'https'
        || !hostMatchesAny($audioHost, $licensedHosts)
        || !validHttpUrl($trackUrl) || $trackScheme !== 'https') {
        return [];
    }

    $artists = artistNames($item);
    $title = decodeText($item['name'] ?? $item['title'] ?? '');
    $attribution = trim(implode(', ', $artists) . ($title !== '' ? ' — ' . $title : ''));
    if ($attribution === '') {
        return [];
    }
    return [
        'url' => $audioUrl,
        'license' => [
            'provider' => $source,
            'download_allowed' => true,
            'track_url' => $trackUrl,
            'license_url' => $licenseUrl,
            'attribution' => $attribution,
        ],
    ];
}

function normalizedSong($item, $source)
{
    $duration = $item['duration'] ?? null;
    if ($source === 'itunes') {
        $duration = isset($item['trackTimeMillis']) ? (int) round($item['trackTimeMillis'] / 1000) : null;
    } elseif (($source === 'audius' || $source === 'piped') && is_numeric($duration)) {
        $duration = (int) round($duration);
    } elseif (is_numeric($duration)) {
        $duration = (int) $duration;
    } else {
        $duration = null;
    }

    $title = decodeText($item['name'] ?? $item['title'] ?? $item['trackName'] ?? '');
    $albumValue = $item['album'] ?? '';
    $album = is_array($albumValue) ? ($albumValue['name'] ?? $albumValue['title'] ?? '') : $albumValue;
    $album = decodeText($album ?: ($item['collectionName'] ?? ''));
    if ($source === 'deezer' && is_array($item['album'] ?? null)
        && isset($item['album']['title'])) {
        $album = decodeText($item['album']['title']);
    }
    $cover = imageUrl($item);
    if ($source === 'itunes' && $cover !== '') {
        $cover = preg_replace('/\d+x\d+bb/', '1000x1000bb', $cover);
    }
    $releaseDate = $item['releaseDate'] ?? $item['release_date'] ?? $item['releasedate']
        ?? $item['first-release-date'] ?? $item['year'] ?? '';
    $moreInfo = is_array($item['more_info'] ?? null) ? $item['more_info'] : [];
    $language = $item['language'] ?? $moreInfo['language'] ?? null;
    $genreValue = $item['genre'] ?? '';
    $genre = $item['primaryGenreName'] ?? (is_string($genreValue) ? $genreValue : '');
    if ($source === 'deezer') {
        $genreData = is_array($genreValue) && is_array($genreValue['data'] ?? null)
            ? $genreValue['data']
            : [];
        $genre = $genreData[0]['name'] ?? $genre;
    } elseif ($source === 'jamendo') {
        $genres = $item['musicinfo']['tags']['genres'] ?? [];
        $genre = is_array($genres) ? ($genres[0] ?? $genre) : $genre;
    }

    $licensedAudio = licensedAudioInfo($item, $source);
    $audioUrl = $licensedAudio['url'] ?? '';
    if ($source === 'jiosaavn' && $audioUrl === '') {
        $audioUrl = bestAudioUrl($item);
    }

    $previewUrl = $item['previewUrl'] ?? $item['preview_url'] ?? $item['preview']
        ?? ($source === 'jamendo' ? ($item['audio'] ?? '') : '');
    if (!validHttpUrl($previewUrl)) {
        $previewUrl = '';
    }

    $sourceId = (string) ($item['id'] ?? $item['songid'] ?? $item['trackId'] ?? $item['source_id'] ?? '');
    if ($source === 'piped' && $sourceId === '' && !empty($item['url'])) {
        if (preg_match('/[?&]v=([A-Za-z0-9_-]{6,})/', (string) $item['url'], $m)) {
            $sourceId = $m[1];
        }
    }

    return [
        'title' => $title,
        'singers' => artistNames($item),
        'album' => $album,
        'duration' => $duration,
        'thumbnail' => $cover,
        'language' => is_string($language) ? ucfirst(strtolower(decodeText($language))) : '',
        'genre' => is_string($genre) ? decodeText($genre) : '',
        'release_year' => yearFromDate($releaseDate ?? ''),
        'preview_url' => $previewUrl,
        'preview_source' => $previewUrl === '' ? '' : $source,
        'audio_url' => $audioUrl,
        'audio_license' => $licensedAudio['license'] ?? [],
        'source' => $source,
        'source_id' => $sourceId,
    ];
}

function cleanTitle($title)
{
    $title = decodeText($title);
    $title = preg_replace('/\s*[\(\[]\s*from\b[^\)\]]*[\)\]]/iu', '', $title);
    $title = preg_replace('/\s*[\(\[]\s*(?:official|lyric|lyrics|music video|audio|full song|video)[^\)\]]*[\)\]]/iu', '', $title);
    $title = preg_replace('/\s*[\[(]?\s*(?:feat\.?|ft\.?)\s+.+?[\])]?$/iu', '', $title);
    $title = preg_replace('/\s*-\s*single$/iu', '', $title);
    return trim(preg_replace('/\s+/', ' ', (string) $title), " \t\n\r\0\x0B-");
}

function stripAllBrackets($title)
{
    $cleaned = cleanTitle($title);
    while (is_string($cleaned)) {
        $next = preg_replace('/\([^()]*\)|\[[^\[\]]*\]/u', ' ', $cleaned);
        if (!is_string($next) || $next === $cleaned) {
            break;
        }
        $cleaned = $next;
    }
    return trim(preg_replace('/\s+/', ' ', (string) $cleaned), " \t\n\r\0\x0B-");
}

function audioUrlFromValue($value, $depth = 0)
{
    if ($depth > 5) {
        return '';
    }
    if (is_string($value) && validHttpUrl($value)) {
        return $value;
    }
    if (!is_array($value)) {
        return '';
    }

    if (array_is_list($value)) {
        $bestUrl = '';
        $bestBitrate = -1;
        foreach ($value as $entry) {
            if (is_array($entry)) {
                $candidateUrl = $entry['url'] ?? $entry['link'] ?? '';
                if (is_string($candidateUrl) && validHttpUrl($candidateUrl)) {
                    $bitrate = 0;
                    if (isset($entry['quality']) && preg_match('/(\d+)/', (string) $entry['quality'], $m)) {
                        $bitrate = (int) $m[1];
                    }
                    if ($bitrate >= $bestBitrate) {
                        $bestBitrate = $bitrate;
                        $bestUrl = $candidateUrl;
                    }
                }
            }
        }
        if ($bestUrl !== '') {
            return $bestUrl;
        }
    }

    foreach (['url', 'link', 'downloadUrl', 'download_url', 'audio_url', 'audioUrl', 'streamUrl', 'stream_url'] as $key) {
        if (isset($value[$key])) {
            $url = audioUrlFromValue($value[$key], $depth + 1);
            if ($url !== '') {
                return $url;
            }
        }
    }
    foreach (array_reverse($value) as $entry) {
        $url = audioUrlFromValue($entry, $depth + 1);
        if ($url !== '') {
            return $url;
        }
    }
    return '';
}

function bestAudioUrl($item)
{
    if (!is_array($item)) {
        return '';
    }
    $containers = [
        $item,
        is_array($item['more_info'] ?? null) ? $item['more_info'] : [],
        is_array($item['data'] ?? null) ? $item['data'] : [],
        is_array($item['song'] ?? null) ? $item['song'] : [],
    ];
    foreach ($containers as $container) {
        foreach (['downloadUrl', 'download_url', 'audio_url', 'audioUrl', 'streamUrl', 'stream_url', 'media_url'] as $key) {
            if (!isset($container[$key])) {
                continue;
            }
            $url = audioUrlFromValue($container[$key]);
            if ($url !== '') {
                return $url;
            }
        }
    }
    return '';
}

function pipedFullAudio($title, $artist = '', $videoId = '')
{
    $id = trim((string) $videoId);
    $thumbnail = '';
    if ($id === '' && trim($title) !== '') {
        $search = requestJson('piped', 'search', [
            'q' => trim($title . ' ' . $artist),
            'filter' => 'music_songs',
        ], [], true);
        $items = resultItems($search);
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            if (!empty($item['url']) && preg_match('/[?&]v=([A-Za-z0-9_-]{6,})/', (string) $item['url'], $m)) {
                $id = $m[1];
                $thumbnail = is_string($item['thumbnail'] ?? null) ? $item['thumbnail'] : '';
                break;
            }
        }
    }
    if ($id === '') {
        return null;
    }

    $streamsPayload = requestJson('piped', 'streams', ['id' => $id], [], true);
    if (!is_array($streamsPayload)) {
        return null;
    }
    $audioStreams = is_array($streamsPayload['audioStreams'] ?? null) ? $streamsPayload['audioStreams'] : [];
    $bestM4a = '';
    $bestM4aBitrate = -1;
    $bestAny = '';
    $bestAnyBitrate = -1;

    foreach ($audioStreams as $stream) {
        if (!is_array($stream) || !validHttpUrl($stream['url'] ?? '')) {
            continue;
        }
        $bitrate = is_numeric($stream['bitrate'] ?? null) ? (int) $stream['bitrate'] : 0;
        $mime = strtolower((string) ($stream['mimeType'] ?? ''));
        $isM4a = strpos($mime, 'mp4') !== false || strpos($mime, 'm4a') !== false || strpos($mime, 'aac') !== false;
        if ($isM4a && $bitrate >= $bestM4aBitrate) {
            $bestM4aBitrate = $bitrate;
            $bestM4a = $stream['url'];
        }
        if ($bitrate >= $bestAnyBitrate) {
            $bestAnyBitrate = $bitrate;
            $bestAny = $stream['url'];
        }
    }

    $selectedUrl = $bestM4a !== '' ? $bestM4a : $bestAny;
    if ($selectedUrl === '') {
        return null;
    }

    return [
        'audio_url' => $selectedUrl,
        'thumbnail' => $thumbnail ?: (is_string($streamsPayload['thumbnailUrl'] ?? null) ? $streamsPayload['thumbnailUrl'] : ''),
        'duration' => is_numeric($streamsPayload['duration'] ?? null) ? (int) $streamsPayload['duration'] : null,
    ];
}

function veromeStreamUrl($songId)
{
    global $warnings;
    if ($songId === '') {
        return '';
    }
    $url = apiUrl('verome', 'stream', ['id' => $songId]);
    if ($url === '') {
        return '';
    }
    $response = curlGet($url);
    if ($response['body'] === false || $response['curl_error'] !== ''
        || $response['http_status'] < 200 || $response['http_status'] >= 300) {
        $warnings[] = 'Verome audio request failed (HTTP ' . $response['http_status'] . ').';
        return '';
    }
    if (strpos(strtolower($response['content_type']), 'audio/') === 0
        || strpos(strtolower($response['content_type']), 'application/octet-stream') === 0) {
        return $url;
    }
    $data = json_decode($response['body'], true);
    if (is_array($data)) {
        $data = unwrapData($data);
        $streamUrl = $data['url'] ?? $data['streamUrl'] ?? $data['audioUrl']
            ?? $data['audio_url'] ?? $data['stream'] ?? '';
        return is_string($streamUrl) ? $streamUrl : '';
    }
    return '';
}

function veromeLyrics($title, $artist)
{
    $payload = requestJson('verome', 'lyrics', ['title' => $title, 'artist' => $artist], [], true);
    $data = unwrapData($payload);
    return $data['syncedLyrics'] ?? $data['synced_lyrics'] ?? $data['lyrics'] ?? $data['lrc'] ?? '';
}

function formatLrclibCandidate($match, $trackDuration)
{
    $candDuration = isset($match['duration']) && is_numeric($match['duration'])
        ? (int) round((float) $match['duration'])
        : null;
    $diff = ($candDuration !== null && $trackDuration > 0)
        ? (int) round($candDuration - $trackDuration)
        : null;

    return [
        'id' => (string) ($match['id'] ?? ''),
        'track_name' => decodeText($match['trackName'] ?? $match['name'] ?? ''),
        'artist_name' => decodeText($match['artistName'] ?? ''),
        'album_name' => decodeText($match['albumName'] ?? ''),
        'duration' => $candDuration,
        'diff' => $diff,
        'synced_lyrics' => trim((string) ($match['syncedLyrics'] ?? '')),
        'plain_lyrics' => trim((string) ($match['plainLyrics'] ?? '')),
    ];
}

function lrclibLyrics($title, $singers, $duration)
{
    $cleanedTitle = stripAllBrackets($title);
    if ($cleanedTitle === '') {
        return ['synced' => '', 'plain' => '', 'duration' => null, 'candidates' => []];
    }

    $artistList = is_array($singers)
        ? array_values(array_filter(array_map('trim', $singers)))
        : array_values(array_filter([trim((string) $singers)]));
    $primaryArtist = $artistList[0] ?? '';
    $trackDuration = is_numeric($duration) ? (float) $duration : 0.0;

    $rawMatches = [];

    // Step 1: Exact match attempt
    if ($primaryArtist !== '') {
        $params = [
            'track_name' => $cleanedTitle,
            'artist_name' => $primaryArtist,
        ];
        if ($trackDuration > 0) {
            $params['duration'] = (int) round($trackDuration);
        }
        $exact = unwrapData(requestJson('lrclib', 'get', $params, [], true));
        if (is_array($exact) && (!empty($exact['syncedLyrics']) || !empty($exact['plainLyrics']))) {
            $rawMatches[] = $exact;
        }
    }

    // Step 2: Search so the admin also gets alternative synced versions to pick from
    $queries = [];
    foreach (array_slice($artistList, 0, 2) as $artistName) {
        $queries[] = trim($cleanedTitle . ' ' . $artistName);
    }
    $queries[] = $cleanedTitle;
    $queries = array_values(array_unique(array_filter($queries)));

    $foundSyncedCount = count(array_filter($rawMatches, function ($m) {
        return !empty($m['syncedLyrics']);
    }));

    foreach ($queries as $query) {
        $search = requestJson('lrclib', 'search', ['q' => $query], [], true);
        $matches = is_array($search) && array_is_list($search) ? $search : resultItems($search);
        if (!$matches) {
            continue;
        }
        foreach ($matches as $match) {
            if (is_array($match)) {
                $rawMatches[] = $match;
                if (!empty($match['syncedLyrics'])) {
                    $foundSyncedCount++;
                }
            }
        }
        // Stop early once we have multiple synced options
        if ($foundSyncedCount >= 3) {
            break;
        }
    }

    // Deduplicate synced candidates
    $syncedCandidates = [];
    $seenKeys = [];
    $plainFallback = null;

    foreach ($rawMatches as $match) {
        if (!is_array($match)) {
            continue;
        }
        $synced = is_string($match['syncedLyrics'] ?? null) ? trim($match['syncedLyrics']) : '';
        $plain = is_string($match['plainLyrics'] ?? null) ? trim($match['plainLyrics']) : '';

        if ($plainFallback === null && $plain !== '') {
            $plainFallback = $match;
        }
        if ($synced === '') {
            continue;
        }
        $dedupeKey = !empty($match['id']) ? 'id:' . $match['id'] : 'hash:' . md5($synced);
        if (isset($seenKeys[$dedupeKey])) {
            continue;
        }
        $seenKeys[$dedupeKey] = true;
        $syncedCandidates[] = formatLrclibCandidate($match, $trackDuration);
    }

    // Sort candidates so closest duration to our audio track is always #1
    if ($trackDuration > 0 && count($syncedCandidates) > 1) {
        usort($syncedCandidates, function ($a, $b) {
            $diffA = $a['diff'] === null ? PHP_INT_MAX : abs($a['diff']);
            $diffB = $b['diff'] === null ? PHP_INT_MAX : abs($b['diff']);
            return $diffA <=> $diffB;
        });
    }

    $syncedCandidates = array_slice($syncedCandidates, 0, 10);

    if ($syncedCandidates) {
        $best = $syncedCandidates[0];
        return [
            'synced' => $best['synced_lyrics'],
            'plain' => $best['plain_lyrics'] ?: ($plainFallback['plainLyrics'] ?? ''),
            'duration' => $best['duration'],
            'candidates' => $syncedCandidates,
        ];
    }

    return [
        'synced' => '',
        'plain' => $plainFallback['plainLyrics'] ?? '',
        'duration' => isset($plainFallback['duration']) && is_numeric($plainFallback['duration'])
            ? (float) $plainFallback['duration']
            : null,
        'candidates' => [],
    ];
}

function isMissingField($value)
{
    return $value === null || $value === '' || $value === [];
}

function textValue($value)
{
    if (is_string($value) || is_numeric($value)) {
        return decodeText($value);
    }
    if (is_array($value)) {
        foreach (['name', 'title', 'label'] as $key) {
            if (isset($value[$key]) && is_string($value[$key])) {
                return decodeText($value[$key]);
            }
        }
    }
    return '';
}

function addCoverCandidate(&$song, $url, $source, $label = '')
{
    if (!validHttpUrl($url)) {
        return;
    }
    foreach ($song['cover_candidates'] as $existing) {
        if ($existing['url'] === $url) {
            return;
        }
    }
    $song['cover_candidates'][] = [
        'url' => $url,
        'source' => $source,
        'label' => $label !== '' ? $label : $source,
    ];
}

function addPosterCandidate(&$song, $url, $source, $label = '')
{
    if (!validHttpUrl($url)) {
        return;
    }
    foreach ($song['poster_candidates'] as $existing) {
        if ($existing['url'] === $url) {
            return;
        }
    }
    $song['poster_candidates'][] = [
        'url' => $url,
        'source' => $source,
        'label' => $label !== '' ? $label : $source,
    ];
}

function addCanvasCandidate(&$song, $url, $thumbnail, $title, $source)
{
    if (!validHttpUrl($url)) {
        return;
    }
    foreach ($song['canvas_candidates'] as $existing) {
        if ($existing['url'] === $url) {
            return;
        }
    }
    $song['canvas_candidates'][] = [
        'url' => $url,
        'thumbnail' => validHttpUrl($thumbnail) ? $thumbnail : '',
        'title' => decodeText($title) ?: 'Canvas video',
        'source' => $source,
    ];
}

function addSingerHints(&$song, $items)
{
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $artistCollection = $item['artists'] ?? [];
        $artists = is_array($artistCollection) && isset($artistCollection['primary'])
            ? $artistCollection['primary']
            : ($artistCollection ?: ($item['primaryArtists'] ?? []));
        if (is_array($artists) && isset($artists['name'])) {
            $artists = [$artists];
        }
        if (!is_array($artists)) {
            continue;
        }
        foreach ($artists as $artist) {
            if (!is_array($artist)) {
                continue;
            }
            $name = decodeText($artist['name'] ?? '');
            $photo = imageUrl($artist);
            if ($name === '' || !validHttpUrl($photo)) {
                continue;
            }
            $photo = preg_replace('/\b\d{2,4}x\d{2,4}\b/', '500x500', $photo);
            if (!isset($song['singer_hints'][$name])) {
                $song['singer_hints'][$name] = $photo;
            }
        }
    }
}

function normalizedArtistName($name)
{
    $name = is_string($name) ? $name : '';
    $name = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
    $normalized = preg_replace('/[^\p{L}\p{N}\s]+/u', '', $name);
    $normalized = trim(preg_replace('/\s+/u', ' ', is_string($normalized) ? $normalized : $name));
    $normalized = preg_replace('/(^|\s)(\p{L})\s+(?=\p{L}(?![\p{L}\p{N}]))/u', '$1$2', $normalized);
    return is_string($normalized) ? $normalized : '';
}

function cleanBiography($text, $maxLength = 500)
{
    $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim(preg_replace('/\s+/u', ' ', $text));
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $maxLength, 'UTF-8');
    }
    return substr($text, 0, $maxLength);
}

function addArtistPhotoCandidate(&$candidates, $url, $source)
{
    global $config;
    if (!validHttpUrl($url)) {
        return;
    }
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    if (!hostMatchesAny($host, $config['download_hosts'] ?? [])) {
        return;
    }
    foreach ($candidates as $candidate) {
        if ($candidate['url'] === $url) {
            return;
        }
    }
    $candidates[] = ['url' => $url, 'source' => $source];
}

function artistLookupAction($input)
{
    global $config;
    $names = $input['names'] ?? [];
    if (!is_array($names)) {
        throw new InvalidArgumentException('Singer names must be provided as a list.');
    }
    $names = array_slice(array_values(array_unique(array_filter(array_map(function ($name) {
        return is_string($name) ? decodeText($name) : '';
    }, $names)))), 0, 5);
    $hints = is_array($input['hints'] ?? null) ? $input['hints'] : [];
    $artists = [];

    foreach ($names as $name) {
        if ($name === '') {
            continue;
        }
        $photos = [];
        $hintPhoto = '';
        foreach ($hints as $hintName => $hintValue) {
            if (normalizedArtistName((string) $hintName) !== normalizedArtistName($name)) {
                continue;
            }
            if (is_string($hintValue)) {
                $hintPhoto = $hintValue;
            } elseif (is_array($hintValue)) {
                $hintPhoto = imageUrl($hintValue);
            }
            break;
        }
        if ($hintPhoto !== '') {
            $hintPhoto = preg_replace('/\b\d{2,4}x\d{2,4}\b/', '500x500', $hintPhoto);
            addArtistPhotoCandidate($photos, $hintPhoto, 'JioSaavn');
        }

        $deezer = requestJson('deezer', 'artist_search', ['q' => $name], [], true);
        $deezerArtist = is_array($deezer['data'][0] ?? null) ? $deezer['data'][0] : [];
        addArtistPhotoCandidate(
            $photos,
            $deezerArtist['picture_xl'] ?? $deezerArtist['picture_big'] ?? '',
            'Deezer'
        );

        $audioDb = requestJson('theaudiodb', 'artist', ['s' => $name], [], true);
        $audioDbArtist = is_array($audioDb['artists'][0] ?? null) ? $audioDb['artists'][0] : [];
        addArtistPhotoCandidate($photos, $audioDbArtist['strArtistThumb'] ?? '', 'TheAudioDB');
        addArtistPhotoCandidate($photos, $audioDbArtist['strArtistCutout'] ?? '', 'TheAudioDB');

        $wikiSearchQuery = [
            'action' => 'query',
            'list' => 'search',
            'srsearch' => $name . ' singer',
            'srlimit' => 1,
            'format' => 'json',
        ];
        $wikiSearch = requestJson('wikipedia', 'search', $wikiSearchQuery, [], true);
        $wikiTitle = $wikiSearch['query']['search'][0]['title'] ?? '';
        if (!is_string($wikiTitle) || $wikiTitle === '') {
            $wikiSearchQuery['srsearch'] = $name;
            $wikiSearch = requestJson('wikipedia', 'search', $wikiSearchQuery, [], true);
            $wikiTitle = $wikiSearch['query']['search'][0]['title'] ?? '';
        }
        $wikiSummary = is_string($wikiTitle) && $wikiTitle !== ''
            ? requestJson('wikipedia', 'summary', ['title' => $wikiTitle], [], true)
            : null;
        $wikiImage = $wikiSummary['originalimage']['source']
            ?? $wikiSummary['thumbnail']['source']
            ?? '';
        addArtistPhotoCandidate($photos, $wikiImage, 'Wikipedia');

        $bio = cleanBiography($audioDbArtist['strBiographyEN'] ?? '');
        if ($bio === '') {
            $bio = cleanBiography($wikiSummary['extract'] ?? '');
        }
        $artists[] = [
            'name' => $name,
            'bio' => $bio,
            'photo_candidates' => $photos,
        ];
    }

    return ['artists' => $artists];
}

function addWikipediaPosterCandidate(&$song)
{
    $album = trim((string) ($song['album'] ?? ''));
    if ($album === '' || !empty($song['poster_candidates'])) {
        return;
    }
    $summary = requestJson('wikipedia', 'summary', ['title' => $album], [], true);
    if (!is_array($summary) || !isset($summary['originalimage'])) {
        $summary = requestJson('wikipedia', 'summary', ['title' => $album . ' film'], [], true);
    }
    $image = $summary['originalimage'] ?? [];
    if (is_array($image)
        && is_numeric($image['width'] ?? null)
        && is_numeric($image['height'] ?? null)
        && (int) $image['width'] > (int) $image['height']) {
        addPosterCandidate($song, $image['source'] ?? '', 'wikipedia', 'Wikipedia');
    }
}

function fillSongField(&$song, $field, $value, $provider)
{
    global $providerSources;
    if (isMissingField($song[$field] ?? null) && !isMissingField($value)) {
        $song[$field] = $value;
        $song['field_sources'][$field] = $provider;
        $providerSources[$provider] = true;
        return true;
    }
    return false;
}

function fillNormalizedSong(&$song, $item, $provider)
{
    $normalized = normalizedSong($item, $provider);
    if (!empty($normalized['thumbnail'])) {
        addCoverCandidate($song, $normalized['thumbnail'], $provider);
    }
    fillSongField($song, 'title', cleanTitle($normalized['title']), $provider);
    fillSongField($song, 'singers', $normalized['singers'], $provider);
    fillSongField($song, 'album', $normalized['album'], $provider);
    fillSongField($song, 'duration_sec', $normalized['duration'], $provider);
    fillSongField($song, 'cover_url', $normalized['thumbnail'], $provider);
    fillSongField($song, 'language', $normalized['language'], $provider);
    fillSongField($song, 'genre', $normalized['genre'], $provider);
    fillSongField($song, 'release_year', $normalized['release_year'], $provider);
    if (fillSongField($song, 'preview_url', $normalized['preview_url'], $provider)) {
        $song['preview_source'] = $provider;
    }
    if (fillSongField($song, 'audio_url', $normalized['audio_url'], $provider)) {
        $song['audio_source'] = $provider;
        $song['audio_license'] = $normalized['audio_license'];
    }
}

function fillMusicBrainzSong(&$song, $recording)
{
    $provider = 'musicbrainz';
    fillSongField($song, 'title', cleanTitle((string) ($recording['title'] ?? '')), $provider);

    $singers = [];
    $credits = is_array($recording['artist-credit'] ?? null) ? $recording['artist-credit'] : [];
    foreach ($credits as $credit) {
        if (!is_array($credit)) {
            continue;
        }
        $artist = $credit['artist'] ?? [];
        $name = $credit['name'] ?? ($artist['name'] ?? '');
        if (is_string($name) && trim($name) !== '') {
            $singers[] = decodeText($name);
        }
    }
    fillSongField($song, 'singers', array_values(array_unique($singers)), $provider);

    $releases = is_array($recording['releases'] ?? null) ? $recording['releases'] : [];
    $firstRelease = isset($releases[0]) && is_array($releases[0]) ? $releases[0] : [];
    fillSongField($song, 'album', decodeText($firstRelease['title'] ?? ''), $provider);
    $textRepresentation = is_array($recording['text-representation'] ?? null)
        ? $recording['text-representation']
        : [];
    $language = $recording['language'] ?? $textRepresentation['language'] ?? '';
    fillSongField($song, 'language', is_string($language) ? decodeText($language) : '', $provider);
    $year = yearFromDate($recording['first-release-date'] ?? $firstRelease['date'] ?? '');
    fillSongField($song, 'release_year', $year, $provider);
    $tags = is_array($recording['tags'] ?? null) ? $recording['tags'] : [];
    $genre = isset($tags[0]['name']) ? decodeText($tags[0]['name']) : '';
    fillSongField($song, 'genre', $genre, $provider);
    if (isset($recording['length']) && is_numeric($recording['length'])) {
        fillSongField($song, 'duration_sec', (int) round($recording['length'] / 1000), $provider);
    }
}

function lyricsValue($item)
{
    if (!is_array($item)) {
        return '';
    }
    $moreInfo = is_array($item['more_info'] ?? null) ? $item['more_info'] : [];
    foreach ([
        $item['lyrics'] ?? null,
        $item['lyric'] ?? null,
        $moreInfo['lyrics'] ?? null,
    ] as $lyrics) {
        if (is_string($lyrics) && trim($lyrics) !== '') {
            return trim(strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $lyrics)));
        }
    }
    return '';
}

function fieldIsMissing($song, $field)
{
    return isMissingField($song[$field] ?? null);
}

function anyFieldMissing($song, $fields)
{
    foreach ($fields as $field) {
        if (fieldIsMissing($song, $field)) {
            return true;
        }
    }
    return false;
}

function fillDiscogsRelease(&$song, $release)
{
    $provider = 'discogs';
    $cover = $release['cover_image'] ?? $release['thumb'] ?? '';
    if ($cover !== '') {
        addCoverCandidate($song, $cover, $provider);
    }
    fillSongField($song, 'album', decodeText($release['title'] ?? ''), $provider);
    fillSongField($song, 'singers', artistNames($release), $provider);
    fillSongField($song, 'release_year', yearFromDate($release['year'] ?? ''), $provider);
    fillSongField($song, 'cover_url', $cover, $provider);
    $genres = is_array($release['genre'] ?? null) ? $release['genre'] : [];
    fillSongField($song, 'genre', decodeText($genres[0] ?? ''), $provider);
}

function jiosaavnDetail($id)
{
    if (trim((string) $id) === '') {
        return null;
    }
    $payload = requestJson('jiosaavn', 'song', ['id' => $id]);
    if (!is_array($payload)) {
        return null;
    }
    $data = unwrapData($payload);
    if (array_is_list($data)) {
        return isset($data[0]) && is_array($data[0]) ? $data[0] : null;
    }
    foreach ([
        $data['songs']['results'] ?? null,
        $data['songs'] ?? null,
        $data['results'] ?? null,
    ] as $songs) {
        if (is_array($songs) && array_is_list($songs)
            && isset($songs[0]) && is_array($songs[0])) {
            return $songs[0];
        }
    }
    return isset($data['song']) && is_array($data['song']) ? $data['song'] : $data;
}

function jiosaavnLyrics($id)
{
    if (trim((string) $id) === '') {
        return '';
    }
    $payload = requestJson('jiosaavn', 'lyrics', ['id' => $id], [], true);
    $data = unwrapData($payload);
    return lyricsValue($data);
}

function detailAction($input)
{
    global $config, $warnings, $providerSources;
    $selected = $input['selection'] ?? [];
    if (!is_array($selected)) {
        throw new InvalidArgumentException('Choose a song from the search results first.');
    }

    $source = in_array($selected['source'] ?? '', [
        'jiosaavn',
        'itunes',
        'deezer',
        'piped',
        'audius',
        'jamendo',
    ], true)
        ? $selected['source']
        : 'jiosaavn';

    $selectedSingers = is_array($selected['singers'] ?? null)
        ? array_values(array_filter(array_map('decodeText', $selected['singers'])))
        : array_values(array_filter(array_map('decodeText', preg_split('/[,;&]/', (string) ($selected['singers'] ?? '')))));
    $selectedTitle = cleanTitle((string) ($selected['title'] ?? ''));
    $selectedMetadata = normalizedSong($selected, $source);
    $title = $selectedTitle ?: cleanTitle($selectedMetadata['title']);
    $artist = $selectedMetadata['singers'][0] ?? ($selectedSingers[0] ?? '');

    $providerSources = [];
    $song = [
        'title' => '',
        'album' => '',
        'singers' => [],
        'language' => '',
        'genre' => '',
        'release_year' => null,
        'duration_sec' => null,
        'cover_url' => '',
        'cover_candidates' => [],
        'poster_candidates' => [],
        'canvas_candidates' => [],
        'singer_hints' => [],
        'canvas_url' => '',
        'audio_url' => '',
        'audio_license' => [],
        'preview_url' => '',
        'preview_source' => '',
        'synced_lyrics' => '',
        'plain_lyrics' => '',
        'lrclib_candidates' => [],
        'artist_bio' => '',
        'song_facts' => '',
        'fanart_url' => '',
        'audio_source' => '',
        'lyrics_source' => '',
        'sync_confidence' => '',
        'field_sources' => [],
    ];
    fillNormalizedSong($song, $selected, $source);

    // STEP 0 (Optional): Verome paired audio + synced lyrics
    $veromeAudio = '';
    $veromeSyncedLyrics = '';
    $pairedLyricsLocked = false;
    if (trim((string) ($config['providers']['verome']['base_url'] ?? '')) !== '') {
        $verome = requestJson('verome', 'search', ['q' => trim($title . ' ' . $artist)], [], true);
        $veromeItem = resultItems($verome)[0] ?? [];
        $veromeId = is_array($veromeItem) ? (string) ($veromeItem['id'] ?? $veromeItem['videoId'] ?? '') : '';
        if ($veromeId !== '') {
            $veromeAudio = veromeStreamUrl($veromeId);
            $veromeSyncedLyrics = veromeLyrics($title, $artist);
        }
    }
    $veromePairReady = $veromeAudio !== '' && is_string($veromeSyncedLyrics)
        && trim($veromeSyncedLyrics) !== '';

    if ($veromePairReady) {
        $song['audio_url'] = $veromeAudio;
        $song['synced_lyrics'] = trim($veromeSyncedLyrics);
        $song['audio_source'] = 'verome';
        $song['lyrics_source'] = 'verome';
        $song['sync_confidence'] = 'paired';
        $song['field_sources']['audio_url'] = 'verome';
        $song['field_sources']['synced_lyrics'] = 'verome';
        $providerSources['verome'] = true;
        $pairedLyricsLocked = true;
    }

    // STEP 1: JioSaavn (Mirror Failover) — richest single call
    $saavnItem = null;
    $saavnSearchItem = null;
    $saavnId = '';
    $jiosaavnNeeded = anyFieldMissing($song, ['audio_url', 'language', 'release_year', 'cover_url', 'album', 'singers']);
    if ($jiosaavnNeeded) {
        if ($source === 'jiosaavn' && !empty($selected['source_id'])) {
            $saavnId = (string) $selected['source_id'];
            $saavnItem = jiosaavnDetail($saavnId);
        } elseif ($title !== '') {
            $saavnSearch = requestJson('jiosaavn', 'search', [
                'query' => trim(stripAllBrackets($title) . ' ' . $artist),
                'page' => 0,
                'limit' => 8,
            ]);
            $saavnSearchItems = resultItems($saavnSearch);
            $saavnSearchItem = $saavnSearchItems[0] ?? null;
            $saavnItem = $saavnSearchItem;
            if (is_array($saavnSearchItem) && !empty($saavnSearchItem['id'])) {
                $saavnId = (string) $saavnSearchItem['id'];
                if (bestAudioUrl($saavnSearchItem) === '') {
                    $saavnItem = jiosaavnDetail($saavnId) ?: $saavnSearchItem;
                }
            }
        }
    }

    $saavnSearchItems = $saavnSearchItems ?? [];
    if (!$saavnSearchItems && $title !== '') {
        $saavnSearch = requestJson('jiosaavn', 'search', [
            'query' => trim(stripAllBrackets($title) . ' ' . $artist),
            'page' => 0,
            'limit' => 8,
        ], [], true);
        $saavnSearchItems = resultItems($saavnSearch);
    }

    $singerHintItems = array_slice($saavnSearchItems, 0, 3);
    if (is_array($saavnItem)) {
        array_unshift($singerHintItems, $saavnItem);
    }
    if ($source === 'jiosaavn') {
        array_unshift($singerHintItems, $selected);
    }
    addSingerHints($song, $singerHintItems);

    foreach (array_slice($saavnSearchItems, 0, 3) as $saavnCandidate) {
        if (is_array($saavnCandidate)) {
            $candidateCover = normalizedSong($saavnCandidate, 'jiosaavn')['thumbnail'] ?? '';
            addCoverCandidate($song, $candidateCover, 'jiosaavn', 'JioSaavn');
        }
    }

    if (is_array($saavnItem)) {
        fillNormalizedSong($song, $saavnItem, 'jiosaavn');
        $moreInfo = is_array($saavnItem['more_info'] ?? null) ? $saavnItem['more_info'] : [];
        fillSongField(
            $song,
            'language',
            ucfirst(strtolower(textValue($saavnItem['language'] ?? $moreInfo['language'] ?? ''))),
            'jiosaavn'
        );
        fillSongField(
            $song,
            'release_year',
            yearFromDate($saavnItem['year'] ?? $saavnItem['releaseDate'] ?? $moreInfo['year'] ?? ''),
            'jiosaavn'
        );
        if (!$pairedLyricsLocked && fieldIsMissing($song, 'audio_url')) {
            $audioUrl = bestAudioUrl($saavnItem) ?: bestAudioUrl($saavnSearchItem);
            if ($audioUrl !== '') {
                fillSongField($song, 'audio_url', $audioUrl, 'jiosaavn');
                $song['audio_source'] = 'jiosaavn';
            }
        }
    }

    $title = (string) ($song['title'] ?: $selectedTitle);
    $singersForLookup = $song['singers'] ?: $selectedSingers;
    $artist = $singersForLookup[0] ?? $artist;

    // STEP 2: LRCLIB — Synced Lyrics + Version Candidates
    if (!$pairedLyricsLocked && fieldIsMissing($song, 'synced_lyrics')) {
        $lrclib = lrclibLyrics($title, $singersForLookup, $song['duration_sec'] ?? 0);
        $song['lrclib_candidates'] = $lrclib['candidates'] ?? [];
        fillSongField($song, 'synced_lyrics', $lrclib['synced'], 'lrclib');
        fillSongField($song, 'plain_lyrics', $lrclib['plain'], 'lrclib');
        if (!isMissingField($song['synced_lyrics']) || !isMissingField($song['plain_lyrics'])) {
            $song['lyrics_source'] = 'lrclib';
        }
        if ($lrclib['synced'] && $lrclib['duration'] !== null && $song['duration_sec'] !== null) {
            $song['sync_confidence'] = abs($song['duration_sec'] - $lrclib['duration']) <= 2 ? 'high' : 'verify';
        } elseif ($lrclib['synced']) {
            $song['sync_confidence'] = 'verify';
        }
    }

    // STEP 3: iTunes music search — collect high-resolution square covers from the top matches.
    $cleanTitle = stripAllBrackets($title);
    $itunesMusicResults = [];
    if (trim($cleanTitle . ' ' . $artist) !== '') {
        $itunesPayload = requestJson('itunes', 'search', [
            'term' => trim($cleanTitle . ' ' . $artist),
            'media' => 'music',
            'country' => 'IN',
            'limit' => 5,
        ], [], true);
        $itunesMusicResults = is_array($itunesPayload['results'] ?? null) ? $itunesPayload['results'] : [];
        if (!empty($itunesMusicResults[0]) && is_array($itunesMusicResults[0])) {
            fillNormalizedSong($song, $itunesMusicResults[0], 'itunes');
        }
        foreach (array_slice($itunesMusicResults, 0, 3) as $itunesItem) {
            if (is_array($itunesItem)) {
                $cover = normalizedSong($itunesItem, 'itunes')['thumbnail'] ?? '';
                addCoverCandidate($song, $cover, 'itunes', 'iTunes');
            }
        }
    }

    // STEP 4: TheAudioDB — artist art, album/track covers, genre, and release year.
    foreach (array_slice($singersForLookup, 0, 2) as $candidateArtist) {
        if ($candidateArtist === '') {
            continue;
        }
        $artistInfo = requestJson('theaudiodb', 'artist', ['s' => $candidateArtist], [], true);
        $artistRecord = $artistInfo['artists'][0] ?? null;
        if (is_array($artistRecord)) {
            fillSongField($song, 'genre', decodeText($artistRecord['strGenre'] ?? ''), 'theaudiodb');
            fillSongField($song, 'artist_bio', decodeText($artistRecord['strBiographyEN'] ?? ''), 'theaudiodb');
            foreach ([
                'strArtistFanart',
                'strArtistFanart2',
                'strArtistFanart3',
                'strArtistFanart4',
                'strArtistWideThumb',
            ] as $posterField) {
                addPosterCandidate($song, $artistRecord[$posterField] ?? '', 'theaudiodb', 'TheAudioDB');
            }
            addCoverCandidate(
                $song,
                $artistRecord['strArtistThumb'] ?? '',
                'theaudiodb',
                'TheAudioDB Artist'
            );
        }
    }

    if ($artist !== '' && $song['album'] !== '') {
        $albumPayload = requestJson('theaudiodb', 'album', [
            's' => $artist,
            'a' => $song['album'],
        ], [], true);
        foreach (($albumPayload['album'] ?? []) as $albumRecord) {
            if (!is_array($albumRecord)) {
                continue;
            }
            $albumCover = $albumRecord['strAlbumThumb'] ?? '';
            addCoverCandidate($song, $albumCover, 'theaudiodb', 'TheAudioDB Album');
            foreach ([
                'strArtistFanart',
                'strArtistFanart2',
                'strArtistFanart3',
                'strArtistFanart4',
                'strArtistWideThumb',
            ] as $posterField) {
                addPosterCandidate($song, $albumRecord[$posterField] ?? '', 'theaudiodb', 'TheAudioDB Album');
            }
            fillSongField($song, 'genre', decodeText($albumRecord['strGenre'] ?? ''), 'theaudiodb');
            fillSongField(
                $song,
                'release_year',
                yearFromDate((string) ($albumRecord['intYearReleased'] ?? '')),
                'theaudiodb'
            );
            break;
        }
    }
    if ($artist !== '' && $cleanTitle !== '') {
        $trackPayload = requestJson('theaudiodb', 'track', [
            's' => $artist,
            't' => $cleanTitle,
        ], [], true);
        foreach (($trackPayload['track'] ?? []) as $trackRecord) {
            if (!is_array($trackRecord)) {
                continue;
            }
            addCoverCandidate(
                $song,
                $trackRecord['strTrackThumb'] ?? '',
                'theaudiodb',
                'TheAudioDB Track'
            );
            foreach ([
                'strArtistFanart',
                'strArtistFanart2',
                'strArtistFanart3',
                'strArtistFanart4',
                'strArtistWideThumb',
            ] as $posterField) {
                addPosterCandidate($song, $trackRecord[$posterField] ?? '', 'theaudiodb', 'TheAudioDB Track');
            }
            fillSongField($song, 'genre', decodeText($trackRecord['strGenre'] ?? ''), 'theaudiodb');
            fillSongField(
                $song,
                'release_year',
                yearFromDate((string) ($trackRecord['intYearReleased'] ?? '')),
                'theaudiodb'
            );
            break;
        }
    }

    // STEP 5: Music videos provide landscape posters and optional looping preview clips.
    if (trim($cleanTitle . ' ' . $artist) !== '') {
        $itunesVideoPayload = requestJson('itunes', 'search', [
            'term' => trim($cleanTitle . ' ' . $artist),
            'media' => 'music',
            'entity' => 'musicVideo',
            'country' => 'IN',
            'limit' => 3,
        ], [], true);
        foreach (($itunesVideoPayload['results'] ?? []) as $videoItem) {
            if (!is_array($videoItem)) {
                continue;
            }
            $poster = (string) ($videoItem['artworkUrl100'] ?? $videoItem['artworkUrl60'] ?? '');
            if ($poster !== '') {
                $poster = preg_replace('/\d+x\d+bb/', '1000x1000bb', $poster);
                addPosterCandidate($song, $poster, 'itunes', 'iTunes Music Video');
            }
            $videoUrl = $videoItem['previewUrl'] ?? '';
            if (validHttpUrl($videoUrl)) {
                $canvasThumb = $poster !== ''
                    ? $poster
                    : ($videoItem['artworkUrl100'] ?? '');
                addCanvasCandidate(
                    $song,
                    $videoUrl,
                    $canvasThumb,
                    $videoItem['trackName'] ?? $videoItem['collectionName'] ?? $title,
                    'itunes'
                );
            }
        }
    }

    // STEP 6: Piped's zero-key video search supplies YouTube landscape stills.
    if ($cleanTitle !== '') {
        $pipedVideoPayload = requestJson('piped', 'search', [
            'q' => trim($cleanTitle . ' ' . $artist . ' official video'),
            'filter' => 'videos',
        ], [], true);
        foreach (array_slice(resultItems($pipedVideoPayload), 0, 3) as $videoResult) {
            if (!is_array($videoResult)) {
                continue;
            }
            $videoId = (string) ($videoResult['videoId'] ?? $videoResult['id'] ?? '');
            $resultUrl = (string) ($videoResult['url'] ?? '');
            if ($videoId === '' && preg_match('/[?&]v=([A-Za-z0-9_-]{6,})/', $resultUrl, $match)) {
                $videoId = $match[1];
            }
            if (!preg_match('/^[A-Za-z0-9_-]{6,}$/', $videoId)) {
                continue;
            }
            addPosterCandidate(
                $song,
                'https://i.ytimg.com/vi/' . rawurlencode($videoId) . '/maxresdefault.jpg',
                'piped',
                'YouTube Official Video'
            );
        }
    }

    // STEP 5: Piped API (Mirror Failover) — full-length audio fallback if JioSaavn didn't supply audio
    if (!$pairedLyricsLocked && fieldIsMissing($song, 'audio_url') && $title !== '') {
        $pipedId = $source === 'piped' ? (string) ($selected['source_id'] ?? '') : '';
        $pipedData = pipedFullAudio(stripAllBrackets($title), $artist, $pipedId);
        if (is_array($pipedData) && !empty($pipedData['audio_url'])) {
            fillSongField($song, 'audio_url', $pipedData['audio_url'], 'piped');
            $song['audio_source'] = 'piped';
            if (!empty($pipedData['thumbnail'])) {
                addCoverCandidate($song, $pipedData['thumbnail'], 'piped');
                fillSongField($song, 'cover_url', $pipedData['thumbnail'], 'piped');
            }
            fillSongField($song, 'duration_sec', $pipedData['duration'] ?? null, 'piped');
        }
    }

    // STEP 7: Deezer search and album detail add more HD covers and reliable album metadata.
    if (trim($cleanTitle . ' ' . $artist) !== '') {
        $deezerPayload = requestJson('deezer', 'search', [
            'q' => trim($cleanTitle . ' ' . $artist),
        ], [], true);
        $deezerItems = is_array($deezerPayload['data'] ?? null) ? $deezerPayload['data'] : [];
        $deezer = $deezerItems[0] ?? null;
        foreach (array_slice($deezerItems, 0, 3) as $deezerItem) {
            if (is_array($deezerItem)) {
                $album = is_array($deezerItem['album'] ?? null) ? $deezerItem['album'] : [];
                addCoverCandidate(
                    $song,
                    $album['cover_xl'] ?? $album['cover_big'] ?? $album['cover_medium'] ?? '',
                    'deezer',
                    'Deezer'
                );
            }
        }
        if (is_array($deezer)) {
            fillNormalizedSong($song, $deezer, 'deezer');
            $album = is_array($deezer['album'] ?? null) ? $deezer['album'] : [];
            $albumId = (string) ($album['id'] ?? '');
            if ($albumId !== '') {
                $deezerAlbum = requestJson('deezer', 'album', ['id' => $albumId], [], true);
                if (is_array($deezerAlbum)) {
                    $albumHdCover = $deezerAlbum['cover_xl'] ?? $deezerAlbum['cover_big'] ?? '';
                    addCoverCandidate(
                        $song,
                        $albumHdCover,
                        'deezer',
                        'Deezer HD Album'
                    );
                    fillSongField($song, 'cover_url', $albumHdCover, 'deezer');
                    $genres = is_array($deezerAlbum['genres']['data'] ?? null)
                        ? $deezerAlbum['genres']['data']
                        : [];
                    fillSongField($song, 'genre', decodeText($genres[0]['name'] ?? ''), 'deezer');
                    fillSongField(
                        $song,
                        'release_year',
                        yearFromDate((string) ($deezerAlbum['release_date'] ?? '')),
                        'deezer'
                    );
                }
            }
        }
    }

    // STEP 8: MusicBrainz plus Cover Art Archive for release artwork.
    if ($title !== '' || $artist !== '') {
        $queryParts = [];
        $cleanForMb = $cleanTitle;
        if ($cleanForMb !== '') {
            $queryParts[] = 'recording:"' . addcslashes($cleanForMb, '"\\') . '"';
        }
        if ($artist !== '') {
            $queryParts[] = 'artist:"' . addcslashes($artist, '"\\') . '"';
        }
        $musicBrainz = requestJson('musicbrainz', 'recording', [
            'query' => implode(' AND ', $queryParts),
            'fmt' => 'json',
            'limit' => 5,
            'inc' => 'releases',
        ], [], true);
        $recording = $musicBrainz['recordings'][0] ?? null;
        if (is_array($recording)) {
            fillMusicBrainzSong($song, $recording);
            $releases = is_array($recording['releases'] ?? null) ? $recording['releases'] : [];
            $release = is_array($releases[0] ?? null) ? $releases[0] : [];
            $releaseGroupId = (string) ($release['release-group']['id'] ?? '');
            $releaseId = (string) ($release['id'] ?? '');
            $artworkPayload = null;
            if ($releaseGroupId !== '') {
                $artworkPayload = requestJson(
                    'coverartarchive',
                    'release_group',
                    ['id' => $releaseGroupId],
                    [],
                    true
                );
            }
            if (empty($artworkPayload['images']) && $releaseId !== '') {
                $artworkPayload = requestJson(
                    'coverartarchive',
                    'release',
                    ['id' => $releaseId],
                    [],
                    true
                );
            }
            $artworkCount = 0;
            foreach (($artworkPayload['images'] ?? []) as $artwork) {
                if (!is_array($artwork)
                    || (!(bool) ($artwork['front'] ?? false) && !(bool) ($artwork['approved'] ?? false))) {
                    continue;
                }
                $thumbnails = is_array($artwork['thumbnails'] ?? null) ? $artwork['thumbnails'] : [];
                $artworkUrl = $thumbnails['1200'] ?? $thumbnails['large'] ?? $artwork['image'] ?? '';
                if (!validHttpUrl($artworkUrl)) {
                    continue;
                }
                addCoverCandidate($song, $artworkUrl, 'coverartarchive', 'Cover Art Archive');
                $artworkCount++;
                if ($artworkCount >= 3) {
                    break;
                }
            }
        }
    }

    // STEP 8: Plain lyrics fallbacks (JioSaavn lyrics endpoint -> Lyrics.ovh) only if BOTH lyrics are empty
    if (!$pairedLyricsLocked && fieldIsMissing($song, 'synced_lyrics') && fieldIsMissing($song, 'plain_lyrics')) {
        $saavnLyrics = lyricsValue($saavnItem) ?: lyricsValue($saavnSearchItem);
        if ($saavnLyrics === '' && $saavnId !== '') {
            $saavnLyrics = jiosaavnLyrics($saavnId);
        }
        if ($saavnLyrics !== '') {
            fillSongField($song, 'plain_lyrics', $saavnLyrics, 'jiosaavn');
            $song['lyrics_source'] = 'jiosaavn';
        }
    }
    if (!$pairedLyricsLocked && fieldIsMissing($song, 'synced_lyrics') && fieldIsMissing($song, 'plain_lyrics')
        && $title !== '' && $artist !== '') {
        $lyricsPayload = requestJson('lyrics_ovh', 'lyrics', [
            'artist' => $artist,
            'title' => stripAllBrackets($title),
        ], [], true);
        $lyrics = $lyricsPayload['lyrics'] ?? '';
        if (is_string($lyrics) && trim($lyrics) !== '') {
            fillSongField($song, 'plain_lyrics', trim($lyrics), 'lyrics_ovh');
            $song['lyrics_source'] = 'lyrics_ovh';
        }
    }

    // STEP 9: Licensed Audio Fallbacks (Audius -> Jamendo) only if audio_url is STILL empty
    if (!$pairedLyricsLocked && fieldIsMissing($song, 'audio_url') && $title !== '') {
        $audiusPayload = requestJson('audius', 'search', [
            'query' => trim(stripAllBrackets($title) . ' ' . $artist),
            'app_name' => 'SingIT',
        ], [], true);
        foreach (resultItems($audiusPayload) as $audiusTrack) {
            $audiusAudio = licensedAudioInfo($audiusTrack, 'audius');
            if ($audiusAudio) {
                $audiusNorm = normalizedSong($audiusTrack, 'audius');
                if (!empty($audiusNorm['thumbnail'])) {
                    addCoverCandidate($song, $audiusNorm['thumbnail'], 'audius');
                }
                fillSongField($song, 'audio_url', $audiusAudio['url'], 'audius');
                $song['audio_source'] = 'audius';
                $song['audio_license'] = $audiusAudio['license'];
                break;
            }
        }
    }

    $jamendoClientId = trim((string) ($config['api_keys']['JAMENDO_CLIENT_ID'] ?? ''));
    if (!$pairedLyricsLocked && fieldIsMissing($song, 'audio_url')
        && $jamendoClientId !== '' && $title !== '') {
        $jamendoPayload = requestJson('jamendo', 'tracks', [
            'client_id' => $jamendoClientId,
            'format' => 'json',
            'search' => trim(stripAllBrackets($title) . ' ' . $artist),
            'limit' => 5,
            'include' => 'licenses',
        ], [], true);
        foreach (resultItems($jamendoPayload) as $jamendoTrack) {
            $jamendoAudio = licensedAudioInfo($jamendoTrack, 'jamendo');
            if ($jamendoAudio) {
                $jamendoNorm = normalizedSong($jamendoTrack, 'jamendo');
                if (!empty($jamendoNorm['thumbnail'])) {
                    addCoverCandidate($song, $jamendoNorm['thumbnail'], 'jamendo');
                }
                fillSongField($song, 'audio_url', $jamendoAudio['url'], 'jamendo');
                $song['audio_source'] = 'jamendo';
                $song['audio_license'] = $jamendoAudio['license'];
                break;
            }
        }
    }

    // STEP 10: Optional Keyed Metadata Fallbacks (Discogs -> Genius)
    $discogsToken = trim((string) ($config['api_keys']['DISCOGS_TOKEN'] ?? ''));
    if ($discogsToken !== '' && anyFieldMissing($song, ['album', 'singers', 'release_year', 'genre', 'cover_url'])
        && trim($title . ' ' . $artist) !== '') {
        $discogs = requestJson('discogs', 'search', [
            'q' => trim(stripAllBrackets($title) . ' ' . $artist),
            'type' => 'release',
        ], ['Authorization' => 'Discogs token=' . $discogsToken], true);
        $release = $discogs['results'][0] ?? null;
        if (is_array($release)) {
            fillDiscogsRelease($song, $release);
        }
    }

    $geniusToken = trim((string) ($config['api_keys']['GENIUS_TOKEN'] ?? ''));
    if ($geniusToken !== '' && anyFieldMissing($song, ['title', 'singers', 'album', 'release_year'])
        && trim($title . ' ' . $artist) !== '') {
        $geniusPayload = requestJson('genius', 'search', [
            'q' => trim(stripAllBrackets($title) . ' ' . $artist),
        ], ['Authorization' => 'Bearer ' . $geniusToken], true);
        $geniusResult = $geniusPayload['response']['hits'][0]['result'] ?? null;
        if (is_array($geniusResult)) {
            $geniusItem = [
                'title' => $geniusResult['title'] ?? '',
                'artist' => $geniusResult['primary_artist']['name'] ?? '',
                'album' => $geniusResult['album']['name'] ?? '',
                'thumbnail' => $geniusResult['song_art_image_url'] ?? '',
                'releaseDate' => $geniusResult['release_date_for_display'] ?? '',
            ];
            fillNormalizedSong($song, $geniusItem, 'genius');
            $description = $geniusResult['description']['plain'] ?? $geniusResult['description_preview'] ?? '';
            fillSongField($song, 'song_facts', is_string($description) ? $description : '', 'genius');
        }
    }

    addWikipediaPosterCandidate($song);
    if (empty($song['fanart_url']) && !empty($song['poster_candidates'][0]['url'])) {
        $song['fanart_url'] = $song['poster_candidates'][0]['url'];
    }
    if (empty($song['canvas_url']) && !empty($song['canvas_candidates'][0]['url'])) {
        $song['canvas_url'] = $song['canvas_candidates'][0]['url'];
    }

    $song['metadata_source'] = $song['field_sources']['title'] ?? $source;
    $missingFields = [];
    foreach ([
        'title' => 'title',
        'singers' => 'singers',
        'album' => 'album',
        'language' => 'language',
        'genre' => 'genre',
        'duration_sec' => 'duration',
        'cover_url' => 'cover art',
        'audio_url' => 'original audio',
    ] as $field => $label) {
        if (fieldIsMissing($song, $field)) {
            $missingFields[] = $label;
        }
    }
    if (fieldIsMissing($song, 'synced_lyrics') && fieldIsMissing($song, 'plain_lyrics')) {
        $missingFields[] = 'lyrics';
    }

    $ingredientSources = [
        'Audio' => [],
        'Preview' => [],
        'Lyrics' => [],
        'Metadata' => [],
    ];
    foreach ($song['field_sources'] as $field => $provider) {
        if (in_array($field, ['song_facts', 'fanart_url'], true)) {
            continue;
        }
        $category = $field === 'audio_url'
            ? 'Audio'
            : ($field === 'preview_url'
                ? 'Preview'
                : (in_array($field, ['synced_lyrics', 'plain_lyrics'], true) ? 'Lyrics' : 'Metadata'));
        if (!in_array($provider, $ingredientSources[$category], true)) {
            $ingredientSources[$category][] = $provider;
        }
    }

    return [
        'song' => $song,
        'providers_used' => array_keys($providerSources),
        'ingredient_sources' => $ingredientSources,
        'missing_fields' => $missingFields,
        'warnings' => array_values(array_unique($warnings)),
    ];
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    respond(400, ['success' => false, 'error' => 'Invalid request body.']);
}

try {
    if (($input['action'] ?? '') === 'search') {
        $query = trim((string) ($input['query'] ?? ''));
        if ($query === '' || strlen($query) > 160) {
            respond(400, ['success' => false, 'error' => 'Enter a song title (up to 160 characters).']);
        }

        // Stop-early search order: JioSaavn (mirrors) -> iTunes -> Deezer -> Piped -> Audius -> Jamendo
        $saavn = requestJson('jiosaavn', 'search', [
            'query' => $query,
            'page' => 0,
            'limit' => 10,
        ]);
        $items = array_map(function ($item) {
            return normalizedSong($item, 'jiosaavn');
        }, resultItems($saavn));

        if (!$items) {
            $itunes = requestJson('itunes', 'search', ['term' => $query, 'media' => 'music', 'limit' => 5]);
            $items = array_map(function ($item) {
                return normalizedSong($item, 'itunes');
            }, $itunes['results'] ?? []);
        }
        if (!$items) {
            $deezer = requestJson('deezer', 'search', ['q' => $query]);
            $items = array_map(function ($item) {
                return normalizedSong($item, 'deezer');
            }, $deezer['data'] ?? []);
        }
        if (!$items) {
            $piped = requestJson('piped', 'search', ['q' => $query, 'filter' => 'music_songs'], [], true);
            $items = array_map(function ($item) {
                return normalizedSong($item, 'piped');
            }, resultItems($piped));
        }
        if (!$items) {
            $audius = requestJson('audius', 'search', [
                'query' => $query,
                'app_name' => 'SingIT',
            ], [], true);
            $items = array_map(function ($item) {
                return normalizedSong($item, 'audius');
            }, resultItems($audius));
        }
        $jamendoClientId = trim((string) ($config['api_keys']['JAMENDO_CLIENT_ID'] ?? ''));
        if (!$items && $jamendoClientId !== '') {
            $jamendo = requestJson('jamendo', 'tracks', [
                'client_id' => $jamendoClientId,
                'format' => 'json',
                'search' => $query,
                'limit' => 5,
                'include' => 'licenses',
            ], [], true);
            $items = array_map(function ($item) {
                return normalizedSong($item, 'jamendo');
            }, resultItems($jamendo));
        }

        respond(200, [
            'success' => true,
            'results' => array_slice($items, 0, 5),
            'warnings' => array_values(array_unique($warnings)),
        ]);
    }

    if (($input['action'] ?? '') === 'details') {
        $result = detailAction($input);
        respond(200, ['success' => true] + $result);
    }

    if (($input['action'] ?? '') === 'artist_lookup') {
        respond(200, ['success' => true] + artistLookupAction($input));
    }

    respond(400, ['success' => false, 'error' => 'Unknown action.']);
} catch (InvalidArgumentException $exception) {
    respond(400, ['success' => false, 'error' => $exception->getMessage()]);
} catch (Throwable $exception) {
    error_log('Music ingestion request failed: ' . $exception->getMessage());
    respond(500, [
        'success' => false,
        'error' => $exception->getMessage(),
    ]);
}