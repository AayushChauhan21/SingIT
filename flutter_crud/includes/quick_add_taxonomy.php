<?php

function quickAddTaxonomyRespond($status, $payload)
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function quickAddTaxonomyNormalizeName($name)
{
    $name = function_exists('mb_strtolower')
        ? mb_strtolower($name, 'UTF-8')
        : strtolower($name);
    $normalized = preg_replace('/[^\p{L}\p{N}\s]+/u', '', $name);
    $normalized = trim(preg_replace('/\s+/u', ' ', is_string($normalized) ? $normalized : $name));
    $normalized = preg_replace('/(^|\s)(\p{L})\s+(?=\p{L}(?![\p{L}\p{N}]))/u', '$1$2', $normalized);
    return is_string($normalized) ? $normalized : '';
}

function quickAddTaxonomyLength($value)
{
    $matched = preg_match_all('/./us', $value, $characters);
    return $matched === false ? strlen($value) : $matched;
}

function quickAddTaxonomyTruncate($value, $length)
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $length, 'UTF-8');
    }
    if (preg_match_all('/./us', $value, $characters) !== false) {
        return implode('', array_slice($characters[0], 0, $length));
    }
    return substr($value, 0, $length);
}

function quickAddTaxonomyDuplicate($con, $definition, $normalizedName)
{
    $query = $con->prepare(
        'SELECT ' . $definition['id'] . ', name, image FROM ' . $definition['table']
    );
    if (!$query) {
        throw new RuntimeException('Unable to check for an existing ' . $definition['label'] . '.');
    }
    $query->execute();
    $query->bind_result($id, $name, $image);
    while ($query->fetch()) {
        if (quickAddTaxonomyNormalizeName((string) $name) === $normalizedName) {
            $item = [
                $definition['id'] => (int) $id,
                'name' => (string) $name,
                'image' => $image,
            ];
            $query->close();
            return $item;
        }
    }
    $query->close();
    return null;
}

function quickAddTaxonomyEndpoint($type)
{
    $definitions = [
        'genre' => [
            'table' => 'genre',
            'id' => 'gid',
            'label' => 'genre',
            'max_length' => 10,
            'image_nullable' => true,
            'folder' => 'genres',
        ],
        'language' => [
            'table' => 'language',
            'id' => 'lid',
            'label' => 'language',
            'max_length' => 15,
            'image_nullable' => false,
            'folder' => 'languages',
        ],
    ];
    if (!isset($definitions[$type])) {
        quickAddTaxonomyRespond(400, ['success' => false, 'error' => 'Invalid item type.']);
    }
    $definition = $definitions[$type];
    $responseKey = $definition['label'];

    header('Content-Type: application/json; charset=utf-8');
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        quickAddTaxonomyRespond(405, ['success' => false, 'error' => 'POST is required.']);
    }
    if (empty($_SESSION['id'])) {
        quickAddTaxonomyRespond(401, ['success' => false, 'error' => 'Admin sign-in is required.']);
    }
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!is_string($csrfToken) || empty($_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        quickAddTaxonomyRespond(403, [
            'success' => false,
            'error' => 'The request token is invalid. Refresh the page and try again.',
        ]);
    }

    try {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            quickAddTaxonomyRespond(400, [
                'success' => false,
                'error' => ucfirst($responseKey) . ' name is required.',
            ]);
        }
        if (quickAddTaxonomyLength($name) > $definition['max_length']) {
            $name = quickAddTaxonomyTruncate($name, $definition['max_length']);
            $name = trim($name);
        }
        $normalizedName = quickAddTaxonomyNormalizeName($name);
        if ($normalizedName === '') {
            quickAddTaxonomyRespond(400, [
                'success' => false,
                'error' => ucfirst($responseKey) . ' name must contain a letter or number.',
            ]);
        }

        include __DIR__ . '/../connection.php';
        require_once __DIR__ . '/cloudinary_uploader.php';
        $cloudinaryConfig = require __DIR__ . '/../../config/cloudinary.php';

        $duplicate = quickAddTaxonomyDuplicate($con, $definition, $normalizedName);
        if ($duplicate !== null) {
            quickAddTaxonomyRespond(200, [
                'success' => true,
                'already_exists' => true,
                $responseKey => $duplicate,
            ]);
        }

        $image = $definition['image_nullable'] ? null : '';
        if (!empty($_FILES['imageFile'])
            && ($_FILES['imageFile']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $image = uploadCloudinaryFormFile(
                'imageFile',
                'image',
                $cloudinaryConfig['folders'][$definition['folder']]
            );
        }

        if ($definition['image_nullable'] && $image === null) {
            $insert = $con->prepare(
                'INSERT INTO ' . $definition['table'] . ' (name) VALUES (?)'
            );
        } else {
            $insert = $con->prepare(
                'INSERT INTO ' . $definition['table'] . ' (name, image) VALUES (?, ?)'
            );
        }
        if (!$insert) {
            throw new RuntimeException('Unable to prepare the ' . $responseKey . ' insert.');
        }
        if ($definition['image_nullable'] && $image === null) {
            $insert->bind_param('s', $name);
        } else {
            $insert->bind_param('ss', $name, $image);
        }
        if (!$insert->execute()) {
            throw new RuntimeException('Unable to save the ' . $responseKey . ': ' . $insert->error);
        }
        $item = [
            $definition['id'] => (int) $insert->insert_id,
            'name' => $name,
            'image' => $image,
        ];
        $insert->close();

        quickAddTaxonomyRespond(201, [
            'success' => true,
            'already_exists' => false,
            $responseKey => $item,
        ]);
    } catch (Throwable $exception) {
        error_log('Quick-add ' . $responseKey . ' failed: ' . $exception->getMessage());
        quickAddTaxonomyRespond(500, [
            'success' => false,
            'error' => $exception->getMessage(),
        ]);
    }
}
