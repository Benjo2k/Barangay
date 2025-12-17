<?php
// backend/api/settings/upload_background.php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../utils/Response.php';
require_once __DIR__ . '/../../../utils/FileUpload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method not allowed', 405);
}

if (!isset($_FILES['background'])) {
    Response::error('No file uploaded with key "background"', 400);
}

// Validate image using existing helper
$validation = FileUpload::validateFile($_FILES['background']);
if (!$validation['success']) {
    Response::error($validation['message'], 400);
}

// Destination path: uploads/background.jpg (keep original extension)
$ext = strtolower(pathinfo($_FILES['background']['name'], PATHINFO_EXTENSION));
$baseDir = dirname(dirname(dirname(__DIR__))); // project root
$uploadsDir = $baseDir . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
if (!file_exists($uploadsDir)) {
    mkdir($uploadsDir, 0755, true);
}

$destRelative = 'uploads/background.' . $ext;
$destAbs = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $destRelative);

// Remove existing background.* if exists (jpg/png/gif)
foreach (['jpg','jpeg','png','gif','webp'] as $oldExt) {
    $old = $baseDir . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'background.' . $oldExt;
    if (file_exists($old)) {
        @unlink($old);
    }
}

if (!move_uploaded_file($_FILES['background']['tmp_name'], $destAbs)) {
    Response::error('Failed to save uploaded file', 500);
}

Response::success('Background updated', [ 'path' => $destRelative ]);
