<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

if (!isset($data['text']) || trim($data['text']) === '') {
    http_response_code(400);
    echo json_encode(["error" => "No text provided"]);
    exit;
}

require_once __DIR__ . '/../qr_lib/phpqrcode.php';

ob_start();
QRcode::png($data['text'], null, QR_ECLEVEL_L, 4);
$pngData = ob_get_contents();
ob_end_clean();

echo json_encode([
    "qr_code" => base64_encode($pngData)
]);

