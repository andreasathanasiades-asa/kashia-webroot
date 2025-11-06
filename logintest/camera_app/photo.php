<?php
$file = $_GET['file'] ?? '';
$baseDir = '/home/pi/dev/photos';
$path = realpath($baseDir.'/'.$file);

// Security check: prevent access outside baseDir
if (!$path || strpos($path, $baseDir) !== 0 || !is_file($path)) {
    http_response_code(404);
    die("File not found");
}

// Determine MIME type
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$mime = match($ext) {
    'jpg','jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    default => 'application/octet-stream'
};

// Output the image
header("Content-Type: $mime");
readfile($path);
exit;

