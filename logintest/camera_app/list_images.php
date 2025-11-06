<?php
$baseDir = '/home/pi/dev/photos';

if (!isset($_GET['folder'])) {
    http_response_code(400);
    echo json_encode([]);
    exit;
}

$folder = basename($_GET['folder']); // prevent directory traversal
$dirPath = "$baseDir/$folder";

if (!is_dir($dirPath)) {
    http_response_code(404);
    echo json_encode([]);
    exit;
}

$images = array_filter(scandir($dirPath), function($file) use ($dirPath) {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    return in_array($ext, ['jpg', 'jpeg', 'png', 'gif']) && is_file("$dirPath/$file");
});

header('Content-Type: application/json');
echo json_encode(array_values($images));
?>

