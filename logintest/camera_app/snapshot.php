<?php
// snapshot.php — request a one-off snapshot via the watcher in camera_capture.py

header('Content-Type: application/json');

// Hardcode the photo_path (from mycamera.config)
$photoPath   = "/home/pi/dev/photos";   // adjust if different
$requestFile = $photoPath . "/snapshot_request.txt";

// Remove any stale file
if (file_exists($requestFile)) {
    @unlink($requestFile);
}

// Create empty request file → signals the watcher
if (@file_put_contents($requestFile, "") === false) {
    echo json_encode(["success" => false, "error" => "Cannot write request file"]);
    exit;
}

// Wait up to 10 seconds for snapshot to be taken
$timeout = 10;
$elapsed = 0;
$result  = "";
while ($elapsed < $timeout) {
    if (file_exists($requestFile)) {
        $contents = trim(@file_get_contents($requestFile));
        if ($contents !== "" && $contents !== "BUSY" && $contents !== "ERROR") {
            $result = $contents;
            break;
        }
    }
    usleep(200000); // 0.2 sec
    $elapsed += 0.2;
}

if ($result === "") {
    echo json_encode([
        "success" => false,
        "error"   => "Snapshot not ready in time"
    ]);
} else {
    echo json_encode([
        "success" => true,
        "file"    => $result
    ]);
}
?>

