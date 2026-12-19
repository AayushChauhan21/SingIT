<?php

require_once __DIR__ . '/../vendor/autoload.php';

function singitCloudinaryConfig()
{
    static $config;
    if ($config === null) {
        $config = require __DIR__ . '/../../config/cloudinary.php';
        foreach (['cloud_name', 'api_key', 'api_secret'] as $required) {
            if (empty($config[$required])) {
                throw new RuntimeException(
                    'Cloudinary credentials are not configured. Set CLOUDINARY_CLOUD_NAME, '
                    . 'CLOUDINARY_API_KEY, and CLOUDINARY_API_SECRET on the server, or set CLOUDINARY_URL.'
                );
            }
        }
    }
    return $config;
}

function singitCloudinaryClient()
{
    static $client;
    if ($client === null) {
        $config = singitCloudinaryConfig();
        $client = new \Cloudinary\Cloudinary([
            'cloud' => [
                'cloud_name' => $config['cloud_name'],
                'api_key' => $config['api_key'],
                'api_secret' => $config['api_secret'],
            ],
        ]);
    }
    return $client;
}

function singitAllowedMediaUrl($url, $hosts)
{
    if (!is_string($url) || strlen($url) > 4096 || !filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }
    $parts = parse_url($url);
    if (!is_array($parts)
        || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
        || empty($parts['host'])
        || isset($parts['user'])
        || isset($parts['pass'])) {
        return false;
    }

    $host = strtolower($parts['host']);
    foreach ($hosts as $allowedHost) {
        $allowedHost = strtolower((string) $allowedHost);
        if ($host === $allowedHost || substr($host, -strlen('.' . $allowedHost)) === '.' . $allowedHost) {
            return true;
        }
    }
    return false;
}

function singitResolveMediaRedirect($currentUrl, $location)
{
    $parts = parse_url($currentUrl);
    if (strpos($location, '//') === 0) {
        return $parts['scheme'] . ':' . $location;
    }
    if (parse_url($location, PHP_URL_SCHEME)) {
        return $location;
    }

    $base = $parts['scheme'] . '://' . $parts['host']
        . (isset($parts['port']) ? ':' . $parts['port'] : '');
    if (strpos($location, '/') === 0) {
        return $base . $location;
    }
    if (strpos($location, '?') === 0) {
        return $base . ($parts['path'] ?? '/') . $location;
    }
    $path = $parts['path'] ?? '/';
    return $base . substr($path, 0, strrpos($path, '/') + 1) . $location;
}

function singitDownloadRemoteMedia($url, $hosts, $maxBytes = 100000000, $timeout = 120, $connectTimeout = 10)
{
    if (!singitAllowedMediaUrl($url, $hosts)) {
        throw new RuntimeException('The media URL is invalid or its host is not approved.');
    }

    $temporaryPath = tempnam(sys_get_temp_dir(), 'singit_media_');
    if ($temporaryPath === false) {
        throw new RuntimeException('Unable to allocate a temporary media file.');
    }
    $file = fopen($temporaryPath, 'wb');
    if ($file === false) {
        unlink($temporaryPath);
        throw new RuntimeException('Unable to open the temporary media file.');
    }

    $redirectBaseUrl = $url;
    $rejectedHost = '';
    $downloadedBytes = 0;
    $tooLarge = false;
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => $connectTimeout,
        CURLOPT_USERAGENT => 'SingIT/1.0',
        CURLOPT_WRITEFUNCTION => function ($curl, $chunk) use ($file, &$downloadedBytes, &$tooLarge, $maxBytes) {
            $chunkLength = strlen($chunk);
            if ($downloadedBytes + $chunkLength > $maxBytes) {
                $tooLarge = true;
                return 0;
            }
            $written = fwrite($file, $chunk);
            if ($written === false || $written !== $chunkLength) {
                return 0;
            }
            $downloadedBytes += $written;
            return $written;
        },
        CURLOPT_HEADERFUNCTION => function ($curl, $headerLine) use (&$redirectBaseUrl, &$rejectedHost, $hosts) {
            if (stripos($headerLine, 'Location:') === 0) {
                $redirectUrl = singitResolveMediaRedirect(
                    $redirectBaseUrl,
                    trim(substr($headerLine, strlen('Location:')))
                );
                $redirectBaseUrl = $redirectUrl;
                if (!singitAllowedMediaUrl($redirectUrl, $hosts)) {
                    $redirectHost = parse_url($redirectUrl, PHP_URL_HOST);
                    $rejectedHost = is_string($redirectHost) && $redirectHost !== ''
                        ? strtolower($redirectHost)
                        : '(unknown)';
                    return 0;
                }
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

    $success = curl_exec($curl);
    $curlError = curl_error($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $effectiveUrl = curl_getinfo($curl, CURLINFO_EFFECTIVE_URL);
    curl_close($curl);
    fclose($file);

    if ($rejectedHost !== '') {
        unlink($temporaryPath);
        throw new RuntimeException('Media redirect host rejected: "' . $rejectedHost . '".');
    }
    if ($tooLarge) {
        unlink($temporaryPath);
        throw new RuntimeException('Downloaded media exceeds the upload size limit.');
    }
    if (is_string($effectiveUrl) && !singitAllowedMediaUrl($effectiveUrl, $hosts)) {
        $effectiveHost = parse_url($effectiveUrl, PHP_URL_HOST);
        $effectiveHost = is_string($effectiveHost) && $effectiveHost !== ''
            ? strtolower($effectiveHost)
            : '(unknown)';
        unlink($temporaryPath);
        throw new RuntimeException('Media redirect host rejected: "' . $effectiveHost . '".');
    }
    if ($success === false || $curlError !== '' || $status < 200 || $status >= 300) {
        unlink($temporaryPath);
        throw new RuntimeException(
            'Media download failed: HTTP ' . $status . '; cURL error: '
            . ($curlError !== '' ? $curlError : '(none)') . '.'
        );
    }

    $size = filesize($temporaryPath);
    if ($size === false || $size === 0 || $size > $maxBytes) {
        unlink($temporaryPath);
        throw new RuntimeException('Downloaded media is empty or exceeds the size limit.');
    }

    return $temporaryPath;
}

function uploadToCloudinary($source, $resourceType, $folder)
{
    if (!in_array($resourceType, ['image', 'video'], true)) {
        throw new InvalidArgumentException('Unsupported Cloudinary resource type.');
    }
    $config = singitCloudinaryConfig();
    $mediaConfig = require __DIR__ . '/../../config/music_apis.php';
    $hosts = $mediaConfig['download_hosts'];
    $temporaryPath = null;
    $uploadPath = $source;

    if (is_string($source) && filter_var($source, FILTER_VALIDATE_URL)) {
        $maxBytes = $resourceType === 'image' ? 12 * 1024 * 1024 : 100 * 1024 * 1024;
        $temporaryPath = singitDownloadRemoteMedia(
            $source,
            $hosts,
            $maxBytes,
            (int) ($mediaConfig['media_download_timeout_seconds'] ?? 120),
            (int) ($mediaConfig['connect_timeout_seconds'] ?? 10)
        );
        $uploadPath = $temporaryPath;
    }
    if (!is_string($uploadPath) || !is_file($uploadPath) || !is_readable($uploadPath)) {
        if ($temporaryPath !== null && is_file($temporaryPath)) {
            unlink($temporaryPath);
        }
        throw new RuntimeException('The media file is missing or unreadable.');
    }

    try {
        $result = singitCloudinaryClient()->uploadApi()->upload($uploadPath, [
            'resource_type' => $resourceType,
            'folder' => $folder,
        ]);
        $secureUrl = $result['secure_url'] ?? '';
        if (!is_string($secureUrl) || !filter_var($secureUrl, FILTER_VALIDATE_URL)
            || strtolower((string) parse_url($secureUrl, PHP_URL_SCHEME)) !== 'https') {
            throw new RuntimeException('Cloudinary did not return a valid secure_url.');
        }
        return $secureUrl;
    } catch (RuntimeException $exception) {
        throw $exception;
    } catch (Throwable $exception) {
        throw new RuntimeException('Cloudinary upload failed: ' . $exception->getMessage(), 0, $exception);
    } finally {
        if ($temporaryPath !== null && is_file($temporaryPath)) {
            unlink($temporaryPath);
        }
    }
}

function uploadCloudinaryFormFile($field, $resourceType, $folder)
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK
        || empty($_FILES[$field]['tmp_name'])
        || !is_uploaded_file($_FILES[$field]['tmp_name'])) {
        throw new RuntimeException('The uploaded ' . $field . ' file could not be read.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
    $extension = strtolower(pathinfo((string) ($_FILES[$field]['name'] ?? ''), PATHINFO_EXTENSION));
    $isSupported = $resourceType === 'image'
        ? is_string($mime) && strpos($mime, 'image/') === 0
        : ($field === 'canvasVideoFile'
            ? (in_array($mime, ['video/mp4', 'video/webm'], true)
                || ($mime === 'application/octet-stream' && in_array($extension, ['mp4', 'webm'], true)))
            : (is_string($mime) && (strpos($mime, 'audio/') === 0
                || in_array($mime, ['video/mp4', 'application/ogg'], true)
                || ($mime === 'application/octet-stream'
                    && in_array($extension, ['mp3', 'm4a', 'mp4', 'aac', 'ogg', 'wav', 'webm'], true)))));
    if (!$isSupported) {
        throw new RuntimeException('The uploaded ' . $field . ' file has an unsupported media type.');
    }

    return uploadToCloudinary($_FILES[$field]['tmp_name'], $resourceType, $folder);
}
