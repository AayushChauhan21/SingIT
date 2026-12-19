<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

function quickAddArtistRespond($status, $payload)
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function quickAddArtistNormalizeName($name)
{
    $name = function_exists('mb_strtolower')
        ? mb_strtolower($name, 'UTF-8')
        : strtolower($name);
    $normalized = preg_replace('/[^\p{L}\p{N}\s]+/u', '', $name);
    $normalized = trim(preg_replace('/\s+/u', ' ', is_string($normalized) ? $normalized : $name));
    $normalized = preg_replace('/(^|\s)(\p{L})\s+(?=\p{L}(?![\p{L}\p{N}]))/u', '$1$2', $normalized);
    return is_string($normalized) ? $normalized : '';
}

function quickAddArtistLength($value)
{
    $matched = preg_match_all('/./us', $value, $characters);
    return $matched === false ? strlen($value) : $matched;
}

function quickAddArtistFindDuplicate($con, $normalizedName)
{
    $query = $con->prepare('SELECT arid, name, photo FROM artist');
    if (!$query) {
        throw new RuntimeException('Unable to check for an existing singer.');
    }
    $query->execute();
    $query->bind_result($arid, $name, $photo);
    while ($query->fetch()) {
        if (quickAddArtistNormalizeName((string) $name) === $normalizedName) {
            $artist = [
                'arid' => (int) $arid,
                'name' => (string) $name,
                'photo' => $photo,
            ];
            $query->close();
            return $artist;
        }
    }
    $query->close();
    return null;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    quickAddArtistRespond(405, ['success' => false, 'error' => 'POST is required.']);
}
if (empty($_SESSION['id'])) {
    quickAddArtistRespond(401, ['success' => false, 'error' => 'Admin sign-in is required.']);
}
$csrfToken = $_POST['csrf_token'] ?? '';
if (!is_string($csrfToken) || empty($_SESSION['csrf_token'])
    || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
    quickAddArtistRespond(403, ['success' => false, 'error' => 'The request token is invalid. Refresh the page and try again.']);
}

try {
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        quickAddArtistRespond(400, ['success' => false, 'error' => 'Singer name is required.']);
    }
    if (quickAddArtistLength($name) > 20) {
        quickAddArtistRespond(400, ['success' => false, 'error' => 'Singer name must be 20 characters or fewer for the current artist table.']);
    }
    $normalizedName = quickAddArtistNormalizeName($name);
    if ($normalizedName === '') {
        quickAddArtistRespond(400, ['success' => false, 'error' => 'Singer name must contain at least one letter or number.']);
    }

    include __DIR__ . '/connection.php';
    require_once __DIR__ . '/includes/cloudinary_uploader.php';
    $cloudinaryConfig = require __DIR__ . '/../config/cloudinary.php';

    $duplicate = quickAddArtistFindDuplicate($con, $normalizedName);
    if ($duplicate !== null) {
        quickAddArtistRespond(200, [
            'success' => true,
            'already_exists' => true,
            'artist' => $duplicate,
        ]);
    }

    $description = trim((string) ($_POST['description'] ?? ''));
    if (quickAddArtistLength($description) > 500) {
        $description = function_exists('mb_substr')
            ? mb_substr($description, 0, 500, 'UTF-8')
            : substr($description, 0, 500);
    }
    $photo = null;
    if (!empty($_FILES['photoFile']) && ($_FILES['photoFile']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $photo = uploadCloudinaryFormFile(
            'photoFile',
            'image',
            $cloudinaryConfig['folders']['artists']
        );
    } else {
        $photoUrl = trim((string) ($_POST['photoUrl'] ?? ''));
        if ($photoUrl !== '') {
            $mediaConfig = require __DIR__ . '/../config/music_apis.php';
            if (!singitAllowedMediaUrl($photoUrl, $mediaConfig['download_hosts'] ?? [])) {
                quickAddArtistRespond(400, ['success' => false, 'error' => 'Singer photo URL host is not approved.']);
            }
            $photo = uploadToCloudinary(
                $photoUrl,
                'image',
                $cloudinaryConfig['folders']['artists']
            );
        }
    }

    $insert = $con->prepare('INSERT INTO artist (name, photo, description) VALUES (?, ?, ?)');
    if (!$insert) {
        throw new RuntimeException('Unable to prepare the singer insert.');
    }
    $insert->bind_param('sss', $name, $photo, $description);
    if (!$insert->execute()) {
        throw new RuntimeException('Unable to save the singer: ' . $insert->error);
    }
    $artist = [
        'arid' => (int) $insert->insert_id,
        'name' => $name,
        'photo' => $photo,
    ];
    $insert->close();

    quickAddArtistRespond(201, [
        'success' => true,
        'already_exists' => false,
        'artist' => $artist,
    ]);
} catch (Throwable $exception) {
    error_log('Quick-add artist failed: ' . $exception->getMessage());
    quickAddArtistRespond(500, [
        'success' => false,
        'error' => $exception->getMessage(),
    ]);
}
