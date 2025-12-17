<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$imagePath = $_GET['path'] ?? '';

if (empty($imagePath)) {
    http_response_code(400);
    echo json_encode(['exists' => false, 'error' => 'No path provided']);
    exit;
}

// Clean the path and make it safe
$imagePath = ltrim($imagePath, '/');
$baseDir = dirname(dirname(dirname(__DIR__))); // Go up to project root
$fullPath = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $imagePath);

// Check if file exists and is readable
$exists = file_exists($fullPath) && is_readable($fullPath);

echo json_encode([
    'exists' => $exists,
    'path' => $imagePath
]);
?>