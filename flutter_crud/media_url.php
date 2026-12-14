<?php

function publicMediaUrl($path)
{
    if (!is_string($path) || $path === '') {
        return $path;
    }
    if (filter_var($path, FILTER_VALIDATE_URL)) {
        return $path;
    }
    if (strpos($path, 'admin/') !== 0) {
        return $path;
    }

    $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/flutter_crud'));
    $projectRoot = rtrim(dirname($scriptDirectory), '/.');
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $protocol . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $projectRoot . '/' . ltrim($path, '/');
}
