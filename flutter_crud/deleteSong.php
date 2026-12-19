<?php
include("connection.php");
require 'vendor/autoload.php';

use Cloudinary\Cloudinary;

header('Content-Type: application/json');

$sid = $_POST['sid'] ?? 0;

if ($sid) {
    $stmt_assets = $con->prepare("SELECT image, poster, instrumental, vocal, original FROM song WHERE sid = ?");
    $stmt_assets->bind_param("i", $sid);
    $stmt_assets->execute();
    $result = $stmt_assets->get_result();
    $song_row = $result->fetch_assoc();
    $stmt_assets->close();

    $imageUrl = $song_row['image'] ?? '';
    $posterUrl = $song_row['poster'] ?? '';
    $instrumentalUrl = $song_row['instrumental'] ?? '';
    $vocalUrl = $song_row['vocal'] ?? '';
    $originalUrl = $song_row['original'] ?? '';

    $stmt = $con->prepare("DELETE FROM song WHERE sid = ?");
    $stmt->bind_param("i", $sid);

    try {
        $success = $stmt->execute();
        $rows_deleted = $stmt->affected_rows;
        $stmt->close();

        if ($success && $rows_deleted > 0) {
            try {
                require_once __DIR__ . '/includes/cloudinary_uploader.php';
$cloudinary = singitCloudinaryClient();

                $deleteFromCloudinary = function ($url, $resourceType = 'image') use ($cloudinary) {
                    if (!empty($url)) {
                        $urlParts = parse_url($url);
                        $cloudinaryPath = is_array($urlParts) ? ($urlParts['path'] ?? '') : '';
                        $urlHost = is_array($urlParts) ? strtolower($urlParts['host'] ?? '') : '';
                        if ($urlHost === 'res.cloudinary.com'
                            && strpos($cloudinaryPath, '/do3hihcwa/upload/') === 0) {
                            $parsedUrl = $cloudinaryPath;
                            $parts = explode('upload/', $parsedUrl);
                            $filePart = preg_replace('/^v\d+\//', '', $parts[1] ?? '');
                            $publicId = pathinfo($filePart, PATHINFO_DIRNAME) . '/' . pathinfo($filePart, PATHINFO_FILENAME);
                            $publicId = trim($publicId, '/');

                            $cloudinary->uploadApi()->destroy($publicId, [
                                'resource_type' => $resourceType
                            ]);
                        }
                    }
                };

                $deleteStoredMedia = function ($path, $resourceType = 'image', $deleteLicenseSidecar = false) use ($deleteFromCloudinary) {
                    if (is_string($path) && strpos($path, 'admin/uploads/') === 0) {
                        $uploadsRoot = realpath(__DIR__ . '/../admin/uploads');
                        $localPath = realpath(__DIR__ . '/../' . $path);
                        if ($uploadsRoot && $localPath && strpos($localPath, $uploadsRoot . DIRECTORY_SEPARATOR) === 0) {
                            if (!unlink($localPath)) {
                                error_log('Unable to delete local song media: ' . $localPath);
                            }
                            $licenseSidecarPath = $localPath . '.license.json';
                            if ($deleteLicenseSidecar && is_file($licenseSidecarPath)
                                && !unlink($licenseSidecarPath)) {
                                error_log('Unable to delete local audio license sidecar: ' . $licenseSidecarPath);
                            }
                        }
                        return;
                    }
                    $deleteFromCloudinary($path, $resourceType);
                };

                $deleteStoredMedia($imageUrl, 'image');
                if ($posterUrl !== $imageUrl) {
                    $deleteStoredMedia($posterUrl, 'image');
                }
                $deleteStoredMedia($instrumentalUrl, 'video');
                $deleteStoredMedia($vocalUrl, 'video');
                $deleteStoredMedia($originalUrl, 'video', true);

            } catch (Exception $e) {
                error_log("Cloudinary Delete Failed: " . $e->getMessage());
            }

            echo json_encode([
                'status' => 'success',
                'message' => 'Song and associated files deleted successfully! The list is refreshing.'
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Delete failed. Song not found or database error.'
            ]);
        }
    } catch (mysqli_sql_exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Database error: This Song is linked elsewhere and cannot be deleted.'
        ]);
    }

} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid or missing Song ID.']);
}
?>