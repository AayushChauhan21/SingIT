<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['id'])) {
    http_response_code(403);
    exit('Admin sign-in is required.');
}

include __DIR__ . '/connection.php';

$adminUrl = '../admin/view_songs.php';
$createdFiles = [];
$warnings = [];

function finishWithMessage($status, $message, $url)
{
    $_SESSION['status'] = $status;
    $_SESSION['message'] = $message;
    header('Location: ' . $url);
    exit;
}

function mediaDirectory($type)
{
    $directories = [
        'songs' => __DIR__ . '/../admin/uploads/songs',
        'covers' => __DIR__ . '/../admin/uploads/covers',
    ];
    if (!isset($directories[$type])) {
        throw new RuntimeException('Invalid media directory.');
    }
    if (!is_dir($directories[$type]) && !mkdir($directories[$type], 0755, true) && !is_dir($directories[$type])) {
        throw new RuntimeException('Unable to create the local media directory.');
    }
    return $directories[$type];
}

function allowedMediaUrl($url, $hosts)
{
    if (!is_string($url) || strlen($url) > 2048) {
        return false;
    }
    $parts = parse_url($url);
    if (empty($parts['scheme']) || strtolower($parts['scheme']) !== 'https' || empty($parts['host'])) {
        return false;
    }
    $host = strtolower($parts['host']);
    return mediaHostMatches($host, $hosts);
}

function mediaHostMatches($host, $hosts)
{
    $host = strtolower((string) $host);
    foreach ($hosts as $allowedHost) {
        $allowedHost = strtolower($allowedHost);
        if ($host === $allowedHost || substr($host, -strlen('.' . $allowedHost)) === '.' . $allowedHost) {
            return true;
        }
    }
    return false;
}

function validAudioLicenseInfo($licenseInfo)
{
    $trackParts = is_array($licenseInfo) && is_string($licenseInfo['track_url'] ?? null)
        ? parse_url($licenseInfo['track_url'])
        : false;
    if (!is_array($licenseInfo)
        || !in_array($licenseInfo['provider'] ?? '', ['audius', 'jamendo'], true)
        || ($licenseInfo['download_allowed'] ?? false) !== true
        || !is_string($licenseInfo['attribution'] ?? null)
        || trim($licenseInfo['attribution']) === ''
        || strlen($licenseInfo['attribution']) > 1000
        || !is_string($licenseInfo['track_url'] ?? null)
        || strlen($licenseInfo['track_url']) > 2048
        || $licenseInfo['track_url'] === ''
        || !filter_var($licenseInfo['track_url'], FILTER_VALIDATE_URL)
        || empty($trackParts['scheme'])
        || strtolower($trackParts['scheme']) !== 'https'
        || empty($trackParts['host'])
        || !is_string($licenseInfo['license_url'] ?? null)
        || !filter_var($licenseInfo['license_url'] ?? '', FILTER_VALIDATE_URL)) {
        return false;
    }
    return (bool) (
        preg_match(
            '#^https?://creativecommons\.org/licenses/by(?:-sa|-nd)?/(2\.0|2\.5|3\.0|4\.0)/?$#i',
            $licenseInfo['license_url']
        ) || preg_match(
            '#^https?://creativecommons\.org/licenses/publicdomain/zero/1\.0/?$#i',
            $licenseInfo['license_url']
        )
    );
}

function extensionForMime($mime, $kind)
{
    $types = $kind === 'image'
        ? ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']
        : [
            'audio/mpeg' => 'mp3',
            'audio/mp3' => 'mp3',
            'audio/mp4' => 'm4a',
            'audio/x-m4a' => 'm4a',
            'audio/aac' => 'aac',
            'video/mp4' => 'm4a',
            'application/octet-stream' => 'mp3',
        ];
    return $types[$mime] ?? null;
}

function saveUploadedMedia($field, $directory, $kind, &$createdFiles)
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES[$field]['tmp_name'])) {
        throw new RuntimeException('The uploaded file could not be read.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
    $extension = extensionForMime($mime, $kind);
    if ($extension === null) {
        throw new RuntimeException('Unsupported ' . $kind . ' file type.');
    }
    $path = mediaDirectory($directory) . DIRECTORY_SEPARATOR . bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $path)) {
        throw new RuntimeException('Unable to store the uploaded ' . $kind . ' locally.');
    }
    $createdFiles[] = $path;
    return 'admin/uploads/' . $directory . '/' . basename($path);
}

function saveRemoteMedia($url, $directory, $kind, &$createdFiles, &$warnings, $licenseInfo = null)
{
    $config = require __DIR__ . '/../config/music_apis.php';
    if (!is_string($url) || strlen($url) > 2048) {
        throw new RuntimeException('The media URL is invalid.');
    }
    $currentUrl = $url;
    $maxSize = $kind === 'image' ? 12 * 1024 * 1024 : 80 * 1024 * 1024;
    $allowedHosts = $config['download_hosts'];
    $veromeHost = parse_url($config['providers']['verome']['base_url'], PHP_URL_HOST);
    if (is_string($veromeHost) && $veromeHost !== '') {
        $allowedHosts[] = $veromeHost;
    }
    if ($kind === 'audio') {
        $sourceHost = parse_url($url, PHP_URL_HOST);
        if (mediaHostMatches($sourceHost, $config['preview_audio_hosts'] ?? [])) {
            throw new RuntimeException('Preview clips cannot be saved as original audio. Upload a full, licensed track instead.');
        }
        $licensedProvider = '';
        foreach ($config['licensed_audio_hosts'] ?? [] as $provider => $providerHosts) {
            if (mediaHostMatches($sourceHost, $providerHosts)) {
                $licensedProvider = $provider;
                break;
            }
        }
        $isLicensedProvider = $licensedProvider !== '';
        if ($isLicensedProvider && !validAudioLicenseInfo($licenseInfo)) {
            throw new RuntimeException('This provider audio is missing a verifiable download license and attribution.');
        }
        if ($licenseInfo !== null && !validAudioLicenseInfo($licenseInfo)) {
            throw new RuntimeException('The audio license information is invalid.');
        }
        if (is_array($licenseInfo)) {
            if (($licenseInfo['provider'] ?? '') !== $licensedProvider) {
                throw new RuntimeException('The audio URL does not match the licensed provider.');
            }
        }
    }

    for ($redirect = 0; $redirect <= 3; $redirect++) {
        if (!allowedMediaUrl($currentUrl, $allowedHosts)) {
            throw new RuntimeException('The media URL host is not an approved provider.');
        }

        $location = '';
        $headers = [];
        foreach ($config['headers']['default'] as $name => $value) {
            $headers[] = $name . ': ' . $value;
        }
        $curl = curl_init($currentUrl);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => $config['media_download_timeout_seconds'] ?? $config['timeout_seconds'],
            CURLOPT_CONNECTTIMEOUT => $config['timeout_seconds'],
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_HEADERFUNCTION => function ($curl, $headerLine) use (&$location) {
                if (stripos($headerLine, 'Location:') === 0) {
                    $location = trim(substr($headerLine, strlen('Location:')));
                }
                return strlen($headerLine);
            },
        ]);
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $host = preg_replace('/:\d+$/', '', $host);
        if ($host === 'localhost' || $host === '127.0.0.1') {
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
        }
        $body = curl_exec($curl);
        $curlError = curl_error($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($body === false || $curlError !== '') {
            throw new RuntimeException('Media cURL error: ' . $curlError . ' (HTTP ' . $status . ').');
        }
        if ($status >= 300 && $status < 400) {
            if ($location === '' || $redirect === 3) {
                throw new RuntimeException('The media provider returned too many redirects (HTTP ' . $status . ').');
            }
            if (strpos($location, '/') === 0) {
                $parts = parse_url($currentUrl);
                $location = $parts['scheme'] . '://' . $parts['host']
                    . (isset($parts['port']) ? ':' . $parts['port'] : '') . $location;
            }
            $currentUrl = $location;
            continue;
        }
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('The media provider could not deliver this file (HTTP ' . $status . ').');
        }
        if (strlen($body) === 0 || strlen($body) > $maxSize) {
            throw new RuntimeException('The downloaded media is empty or exceeds the size limit.');
        }

        $temporaryPath = tempnam(mediaDirectory($directory), 'download_');
        if ($temporaryPath === false || file_put_contents($temporaryPath, $body) === false) {
            throw new RuntimeException('Unable to write the downloaded media temporarily.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        $extension = extensionForMime($mime, $kind);
        if ($extension === null) {
            unlink($temporaryPath);
            throw new RuntimeException('The media provider returned an unsupported file.');
        }
        $finalPath = mediaDirectory($directory) . DIRECTORY_SEPARATOR . bin2hex(random_bytes(16)) . '.' . $extension;
        if (!rename($temporaryPath, $finalPath)) {
            unlink($temporaryPath);
            throw new RuntimeException('Unable to save the downloaded media locally.');
        }
        if ($kind === 'audio' && is_array($licenseInfo)) {
            $sidecarPath = $finalPath . '.license.json';
            $sidecar = [
                'provider' => $licenseInfo['provider'],
                'attribution' => trim((string) $licenseInfo['attribution']),
                'track_url' => $licenseInfo['track_url'],
                'license_url' => $licenseInfo['license_url'],
                'saved_at' => gmdate('c'),
            ];
            $encodedSidecar = json_encode($sidecar, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($encodedSidecar === false || file_put_contents($sidecarPath, $encodedSidecar, LOCK_EX) === false) {
                if (is_file($sidecarPath)) {
                    unlink($sidecarPath);
                }
                unlink($finalPath);
                throw new RuntimeException('The audio was downloaded but its license sidecar could not be saved.');
            }
            $createdFiles[] = $sidecarPath;
        }
        $createdFiles[] = $finalPath;
        return 'admin/uploads/' . $directory . '/' . basename($finalPath);
    }

    return null;
}

function trySaveRemoteMedia($url, $directory, $kind, &$createdFiles, &$warnings, $licenseInfo = null)
{
    try {
        return saveRemoteMedia($url, $directory, $kind, $createdFiles, $warnings, $licenseInfo);
    } catch (RuntimeException $exception) {
        error_log('Local media download rejected: ' . $exception->getMessage());
        $warnings[] = $exception->getMessage() . ' Use a manual upload if needed.';
        return null;
    }
}

function secondsToTime($seconds)
{
    if ($seconds === '' || $seconds === null) {
        return null;
    }
    if (!is_numeric($seconds) || (int) $seconds < 0 || (int) $seconds > 3020399) {
        throw new RuntimeException('Duration must be between 0 and 838 hours.');
    }
    $seconds = (int) $seconds;
    return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
}

function textLength($text)
{
    $matched = preg_match_all('/./us', $text, $characters);
    return $matched === false ? strlen($text) : $matched;
}

function textLimit($text, $limit)
{
    if (preg_match_all('/./us', $text, $characters) === false) {
        return substr($text, 0, $limit);
    }
    return implode('', array_slice($characters[0], 0, $limit));
}

function selectedIds($field)
{
    $values = $_POST[$field] ?? [];
    $values = is_array($values) ? $values : [$values];
    $ids = [];
    foreach ($values as $value) {
        foreach (explode(',', (string) $value) as $id) {
            $id = (int) trim($id);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
    }
    return array_values($ids);
}

function resolveNamedRelation($con, $type, $name, $bio = '')
{
    $definitions = [
        'artist' => ['table' => 'artist', 'id' => 'arid', 'max' => 20],
        'genre' => ['table' => 'genre', 'id' => 'gid', 'max' => 10],
        'language' => ['table' => 'language', 'id' => 'lid', 'max' => 15],
    ];
    if (!isset($definitions[$type])) {
        throw new RuntimeException('Invalid song metadata type.');
    }
    $definition = $definitions[$type];
    $name = trim($name);
    if ($name === '') {
        return null;
    }
    if (textLength($name) > $definition['max']) {
        throw new RuntimeException(ucfirst($type) . ' name is too long for the current database column.');
    }

    $query = $con->prepare('SELECT ' . $definition['id'] . ' FROM ' . $definition['table'] . ' WHERE LOWER(name) = LOWER(?) LIMIT 1');
    $query->bind_param('s', $name);
    $query->execute();
    $query->bind_result($id);
    if ($query->fetch()) {
        $query->close();
        if ($type === 'artist' && trim($bio) !== '') {
            $update = $con->prepare("UPDATE artist SET description = ? WHERE arid = ? AND (description IS NULL OR description = '')");
            $shortBio = textLimit($bio, 500);
            $update->bind_param('si', $shortBio, $id);
            $update->execute();
            $update->close();
        }
        return (int) $id;
    }
    $query->close();

    if ($type === 'artist') {
        $insert = $con->prepare('INSERT INTO artist (name, description) VALUES (?, ?)');
        $shortBio = trim($bio) === '' ? null : textLimit($bio, 500);
        $insert->bind_param('ss', $name, $shortBio);
    } elseif ($type === 'genre') {
        $insert = $con->prepare('INSERT INTO genre (name) VALUES (?)');
        $insert->bind_param('s', $name);
    } else {
        $emptyImage = '';
        $insert = $con->prepare('INSERT INTO language (name, image) VALUES (?, ?)');
        $insert->bind_param('ss', $name, $emptyImage);
    }
    $insert->execute();
    $newId = $insert->insert_id;
    $insert->close();
    return (int) $newId;
}

function saveRelations($con, $songId, $table, $column, $ids)
{
    $insert = $con->prepare('INSERT INTO ' . $table . ' (' . $column . ', song_id) VALUES (?, ?)');
    foreach (array_unique($ids) as $id) {
        $id = (int) $id;
        $insert->bind_param('ii', $id, $songId);
        $insert->execute();
    }
    $insert->close();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['insert'])) {
    finishWithMessage('error', 'Invalid song submission.', $adminUrl);
}

if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
    finishWithMessage('error', 'The request token expired. Refresh the Add Song page and try again.', $adminUrl);
}

try {
    $name = trim((string) ($_POST['trackName'] ?? ''));
    if ($name === '' || textLength($name) > 50) {
        throw new RuntimeException('Song title is required and must be 50 characters or fewer.');
    }
    $album = trim((string) ($_POST['albumName'] ?? ''));
    if (textLength($album) > 100) {
        throw new RuntimeException('Album name must be 100 characters or fewer.');
    }
    $duration = secondsToTime($_POST['duration'] ?? '');
    $syncedLyrics = trim((string) ($_POST['syncedLyrics'] ?? ''));
    $plainLyrics = trim((string) ($_POST['plainLyrics'] ?? ''));
    $lyrics = $syncedLyrics !== '' ? $syncedLyrics : $plainLyrics;

    $con->begin_transaction();
    $imagePath = saveUploadedMedia('manualImage', 'covers', 'image', $createdFiles);
    if ($imagePath === null && !empty($_POST['albumImageUrl'])) {
        $imagePath = trySaveRemoteMedia($_POST['albumImageUrl'], 'covers', 'image', $createdFiles, $warnings);
    }
    if ($imagePath === null) {
        $imagePath = 'admin/favicon_1.png';
        $warnings[] = 'No cover was available; the default local artwork was used.';
    }

    $originalPath = saveUploadedMedia('audio_original', 'songs', 'audio', $createdFiles);
    if ($originalPath === null && !empty($_POST['originalAudioUrl'])) {
        $audioLicense = null;
        if (!empty($_POST['originalAudioLicenseJson'])) {
            $audioLicense = json_decode((string) $_POST['originalAudioLicenseJson'], true);
            if (!is_array($audioLicense)) {
                throw new RuntimeException('The selected audio license details are invalid.');
            }
        }
        $originalPath = trySaveRemoteMedia(
            $_POST['originalAudioUrl'],
            'songs',
            'audio',
            $createdFiles,
            $warnings,
            $audioLicense
        );
    }
    if ($originalPath === null) {
        $warnings[] = 'No original audio was stored; the song will not have original playback until audio is added.';
    }

    $vocalPath = saveUploadedMedia('audio_vocal', 'songs', 'audio', $createdFiles);
    $instrumentalPath = saveUploadedMedia('audio_i', 'songs', 'audio', $createdFiles);
    if (!$vocalPath || !$instrumentalPath) {
        $warnings[] = 'The karaoke mixer needs both vocal and instrumental stems; upload them to enable stem mixing.';
    }
    $posterPath = saveUploadedMedia('posterImage', 'covers', 'image', $createdFiles);
    if ($posterPath === null && !empty($_POST['posterImageUrl'])) {
        $posterPath = trySaveRemoteMedia($_POST['posterImageUrl'], 'covers', 'image', $createdFiles, $warnings);
    }
    $posterPath = $posterPath ?: $imagePath;

    $artistIds = selectedIds('artistId');
    $singerNames = array_filter(array_map('trim', explode(',', (string) ($_POST['sourceSingers'] ?? ''))));
    foreach (array_values($singerNames) as $index => $singerName) {
        if (textLength($singerName) > 20 && $artistIds) {
            $warnings[] = 'A singer name exceeded the database limit; selected artist entries were kept.';
            continue;
        }
        $artistBio = $index === 0 ? (string) ($_POST['artistBio'] ?? '') : '';
        $artistIds[] = resolveNamedRelation($con, 'artist', $singerName, $artistBio);
    }
    $genreIds = selectedIds('genreId');
    $genreName = trim((string) ($_POST['sourceGenre'] ?? ''));
    if ($genreName !== '') {
        if (textLength($genreName) > 10 && $genreIds) {
            $warnings[] = 'The source genre exceeded the database limit; selected genres were kept.';
        } else {
            $genreIds[] = resolveNamedRelation($con, 'genre', $genreName);
        }
    }
    $languageIds = selectedIds('languageId');
    $languageName = trim((string) ($_POST['sourceLanguage'] ?? ''));
    if ($languageName !== '') {
        if (textLength($languageName) > 15 && $languageIds) {
            $warnings[] = 'The source language exceeded the database limit; selected languages were kept.';
        } else {
            $languageIds[] = resolveNamedRelation($con, 'language', $languageName);
        }
    }
    $artistIds = array_values(array_unique(array_filter($artistIds)));
    $genreIds = array_values(array_unique(array_filter($genreIds)));
    $languageIds = array_values(array_unique(array_filter($languageIds)));
    if (!$artistIds || !$genreIds || !$languageIds) {
        throw new RuntimeException('Select or provide at least one singer, genre, and language.');
    }

    $stmt = $con->prepare(
        'INSERT INTO song (name, image, poster, length, lyrics, album, instrumental, vocal, original)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'sssssssss',
        $name,
        $imagePath,
        $posterPath,
        $duration,
        $lyrics,
        $album,
        $instrumentalPath,
        $vocalPath,
        $originalPath
    );
    $stmt->execute();
    $songId = $stmt->insert_id;
    $stmt->close();

    saveRelations($con, $songId, 'artist_song', 'artist_id', $artistIds);
    saveRelations($con, $songId, 'genre_song', 'genre_id', $genreIds);
    saveRelations($con, $songId, 'language_song', 'language_id', $languageIds);
    $con->commit();
    $con->close();

    $message = 'Song saved with local media paths.';
    if ($warnings) {
        $message .= ' ' . implode(' ', array_unique($warnings));
    }
    finishWithMessage('success', $message, $adminUrl);
} catch (Throwable $exception) {
    if (isset($con) && $con instanceof mysqli) {
        $con->rollback();
    }
    error_log('Song save failed: ' . $exception->getMessage());
    foreach ($createdFiles as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }
    finishWithMessage('error', $exception instanceof RuntimeException
        ? $exception->getMessage()
        : 'The song could not be saved. Check the database schema and try again.', $adminUrl);
}
