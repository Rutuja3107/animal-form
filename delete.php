<?php
require_once __DIR__ . '/config.php';

// Accept id via GET for simplicity (could be POST for stricter semantics)
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    redirect('index.php');
}

// Fetch record to get image path
$stmt = $mysqli->prepare('SELECT image_path FROM animals WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$row) {
    redirect('index.php');
}

// Delete record
$stmt = $mysqli->prepare('DELETE FROM animals WHERE id = ?');
$stmt->bind_param('i', $id);
if ($stmt->execute()) {
    $stmt->close();
    // Remove image file
    $fullPath = __DIR__ . DIRECTORY_SEPARATOR . $row['image_path'];
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
} else {
    if ($stmt) { $stmt->close(); }
}

redirect('index.php');


