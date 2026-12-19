<?php

$environmentFile = trim((string) getenv('SINGIT_CLOUDINARY_ENV_FILE'));
if ($environmentFile === '') {
    $environmentFile = dirname(__DIR__, 3)
        . DIRECTORY_SEPARATOR . 'private'
        . DIRECTORY_SEPARATOR . 'SingIT'
        . DIRECTORY_SEPARATOR . '.env';
}

$localEnvironment = [];
if (is_file($environmentFile)) {
    if (!is_readable($environmentFile)) {
        throw new RuntimeException('The local Cloudinary environment file is not readable.');
    }
    $lines = file($environmentFile, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        throw new RuntimeException('Unable to read the local Cloudinary environment file.');
    }
    foreach ($lines as $line) {
        if (preg_match('/^\s*(CLOUDINARY_URL|CLOUDINARY_CLOUD_NAME|CLOUDINARY_API_KEY|CLOUDINARY_API_SECRET)\s*=\s*(.*?)\s*$/', $line, $match)) {
            $value = trim($match[2]);
            if (strlen($value) >= 2
                && (($value[0] === '"' && substr($value, -1) === '"')
                    || ($value[0] === "'" && substr($value, -1) === "'"))) {
                $value = substr($value, 1, -1);
            }
            $localEnvironment[$match[1]] = $value;
        }
    }
}

$getCredential = function ($name) use ($localEnvironment) {
    $environmentValue = getenv($name);
    if (is_string($environmentValue) && trim($environmentValue) !== '') {
        return trim($environmentValue);
    }
    return trim((string) ($localEnvironment[$name] ?? ''));
};

$cloudUrl = $getCredential('CLOUDINARY_URL');
$cloudName = $getCredential('CLOUDINARY_CLOUD_NAME');
$apiKey = $getCredential('CLOUDINARY_API_KEY');
$apiSecret = $getCredential('CLOUDINARY_API_SECRET');

if ($cloudUrl !== '' && preg_match('#^cloudinary://([^:]+):([^@]+)@([^/]+)$#', $cloudUrl, $matches)) {
    $apiKey = $apiKey !== '' ? $apiKey : $matches[1];
    $apiSecret = $apiSecret !== '' ? $apiSecret : $matches[2];
    $cloudName = $cloudName !== '' ? $cloudName : $matches[3];
}

return [
    'cloud_name' => $cloudName,
    'api_key' => $apiKey,
    'api_secret' => $apiSecret,
    'folders' => [
        'covers' => 'singit/covers',
        'posters' => 'singit/posters',
        'audio' => 'singit/audio',
        'stems' => 'singit/stems',
        'canvas' => 'singit/canvas',
        'artists' => 'singit/artists',
        'genres' => 'singit/genres',
        'languages' => 'singit/languages',
    ],
];
