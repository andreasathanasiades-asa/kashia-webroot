<?php
$dir = '/home/pi/dev/photos';
echo "realpath: " . realpath($dir);

if (is_dir($dir)) {
    echo "Folder exists!\n";
    $folders = scandir($dir);
    echo "Contents:\n";
    print_r($folders);
} else {
    echo "Folder NOT found!";
}
?>

