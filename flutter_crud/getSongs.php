<?php
include("connection.php");
include_once __DIR__ . '/media_url.php';

$sql = "SELECT * FROM song ORDER BY sid DESC";
$result = mysqli_query($con, $sql);

header("Content-Type: application/json");
$songs = [];
while ($row = mysqli_fetch_assoc($result)) {
    foreach (['image', 'poster', 'instrumental', 'vocal', 'original', 'canvas_video', 'canvas_url', 'canvas'] as $field) {
        if (array_key_exists($field, $row)) {
            $row[$field] = publicMediaUrl($row[$field]);
        }
    }
    $songs[] = $row;
}

echo json_encode($songs);
?>