<?php
$baseDir = '/home/pi/dev/photos';

// Get current folder from query parameter
$currentFolder = $_GET['folder'] ?? '';
$fullPath = realpath($baseDir . '/' . $currentFolder);

// Security check
if (!$fullPath || strpos($fullPath, $baseDir) !== 0 || !is_dir($fullPath)) {
    die("<h2>Folder not found or inaccessible.</h2>");
}

// List folders
$folders = array_filter(scandir($fullPath), function($f) use ($fullPath) {
    return $f !== '.' && $f !== '..' && is_dir("$fullPath/$f");
});

// List images
$images = array_filter(scandir($fullPath), function($f) use ($fullPath) {
    return preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $f) && is_file("$fullPath/$f");
});

// Back folder
$backFolder = '';
if ($currentFolder) {
    $parts = explode('/', $currentFolder);
    array_pop($parts);
    $backFolder = implode('/', $parts);
}

// Sort images alphabetically
sort($images);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Photo Viewer</title>
<style>
body { font-family: Arial, sans-serif; margin: 0; background: #111; color: #fff; display: flex; flex-direction: column; min-height: 100vh;}
header { padding: 10px; background: #222; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; }
header h1 { margin: 0; font-size: 1.5em; }
nav a { display: inline-block; padding: 8px 15px; margin: 5px; background: #1e90ff; color: #fff; text-decoration: none; border-radius: 5px; transition: 0.3s; }
nav a:hover { background: #0b63c5; }
.folders { padding: 10px; background: #222; margin: 0; display: flex; flex-wrap: wrap; }
.folders a { display: inline-block; padding: 10px; margin: 5px; background: #333; border-radius: 5px; transition: 0.3s; }
.folders a:hover { background: #1e90ff; }
#main-image { width: 80%; max-height: 500px; object-fit: contain; border: 3px solid #333; margin: 20px auto 10px auto; display: block; }
#filename { text-align: center; margin-bottom: 20px; font-size: 1.1em; }
#snapshot-btn { display: block; margin: 10px auto; padding: 10px 20px; font-size: 1em; cursor: pointer; background: #1e90ff; color: #fff; border: none; border-radius: 5px; transition: 0.3s; }
#snapshot-btn:hover { background: #0b63c5; }
#carousel-container { position: fixed; bottom: 0; left: 0; right: 0; background: #222; border-top: 1px solid #444; padding: 10px; overflow-x: auto; white-space: nowrap; display: flex; align-items: center; }
#carousel-container img { height: 100px; margin-right: 10px; cursor: pointer; border: 2px solid #444; transition: 0.3s; }
#carousel-container img:hover { border-color: #1e90ff; }
#carousel-container img.selected { border-color: #ff9900; }
</style>
</head>
<body>

<header>
<h1>Photo Viewer</h1>
<?php if ($currentFolder): ?>
<nav>
    <a href="?folder=<?php echo urlencode($backFolder); ?>">&larr; Back</a>
    <a href="?">Return to folders</a>
</nav>
<?php endif; ?>
</header>

<?php if ($folders): ?>
<div class="folders">
<?php foreach ($folders as $f): ?>
    <a href="?folder=<?php echo urlencode(($currentFolder ? $currentFolder.'/' : '') . $f); ?>"><?php echo htmlspecialchars($f); ?></a>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($images): ?>
<button id="snapshot-btn">Take Snapshot</button>
<img id="main-image" src="photo.php?file=<?php echo urlencode($currentFolder.'/'.$images[0]); ?>" alt="">
<div id="filename"><?php echo htmlspecialchars($images[0]); ?></div>

<div id="carousel-container">
<?php foreach ($images as $img): ?>
    <img src="photo.php?file=<?php echo urlencode($currentFolder.'/'.$img); ?>" alt="<?php echo htmlspecialchars($img); ?>" onclick="showImage(this)">
<?php endforeach; ?>
</div>
<?php endif; ?>

<script>
// Show selected image
function showImage(img) {
    document.getElementById('main-image').src = img.src;
    document.getElementById('filename').textContent = img.alt;

    // Highlight selected thumbnail
    document.querySelectorAll('#carousel-container img').forEach(i => i.classList.remove('selected'));
    img.classList.add('selected');

    // Smooth scroll to center thumbnail
    const container = document.getElementById('carousel-container');
    const imgCenter = img.offsetLeft + img.offsetWidth/2;
    const scrollPos = imgCenter - container.offsetWidth/2;
    container.scrollTo({ left: scrollPos, behavior: 'smooth' });
}

// Auto-select first image
window.onload = function() {
    const firstImg = document.querySelector('#carousel-container img');
    if(firstImg) showImage(firstImg);
}

// Snapshot button handler
document.getElementById('snapshot-btn').addEventListener('click', () => {
    const mainImage = document.getElementById('main-image');
    const filenameDiv = document.getElementById('filename');

    // Add timestamp to force reload
    const snapshotSrc = 'snapshot.php?ts=' + new Date().getTime();

    mainImage.src = snapshotSrc;
    filenameDiv.textContent = 'Live Snapshot';
});
</script>

</body>
</html>
