<?php
$baseDir = '/home/pi/dev/photos';

// Current folder (relative to $baseDir)
$currentFolder = $_GET['folder'] ?? '';
$currentFolder = ltrim($currentFolder, '/');

// Resolve and security-check path
$fullPath = realpath($baseDir . '/' . $currentFolder);
if (!$fullPath || strpos($fullPath, $baseDir) !== 0 || !is_dir($fullPath)) {
    die("<h2>Folder not found or inaccessible.</h2>");
}

// List subfolders
$folders = array_values(array_filter(scandir($fullPath), function($f) use ($fullPath) {
    return $f !== '.' && $f !== '..' && is_dir("$fullPath/$f");
}));

// List images
$images = array_values(array_filter(scandir($fullPath), function($f) use ($fullPath) {
    return preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $f) && is_file("$fullPath/$f");
}));

// Back folder
$backFolder = '';
if ($currentFolder) {
    $parts = explode('/', $currentFolder);
    array_pop($parts);
    $backFolder = implode('/', $parts);
}

// ---- CHANGED: sort oldest -> newest so newest is on the RIGHT in the carousel
usort($images, function($a, $b) use ($fullPath) {
    return filemtime("$fullPath/$a") <=> filemtime("$fullPath/$b");
});

// Default image = newest (last in array)
$defaultImage = $images ? end($images) : null;
reset($images);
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
nav a, header button { display: inline-block; padding: 8px 15px; margin: 5px; background: #1e90ff; color: #fff; text-decoration: none; border-radius: 5px; transition: 0.3s; border: none; cursor: pointer; }
nav a:hover, header button:hover { background: #0b63c5; }
#snapStatus { margin-left: 10px; font-size: 0.9em; color: #ff9900; }
.folders { padding: 10px; background: #222; margin: 0; display: flex; flex-wrap: wrap; }
.folders a { display: inline-block; padding: 10px; margin: 5px; background: #333; border-radius: 5px; transition: 0.3s; color: #fff; text-decoration: none; }
.folders a:hover { background: #1e90ff; }
#main-image { width: 80%; max-height: 500px; object-fit: contain; border: 3px solid #333; margin: 20px auto 10px auto; display: block; background:#000; }
#filename { text-align: center; margin-bottom: 20px; font-size: 1.1em; }
#carousel-container { position: fixed; bottom: 0; left: 0; right: 0; background: #222; border-top: 1px solid #444; padding: 10px; overflow-x: auto; white-space: nowrap; display: flex; align-items: center; }
#carousel-container img { height: 100px; margin-right: 10px; cursor: pointer; border: 2px solid #444; transition: 0.3s; }
#carousel-container img:hover { border-color: #1e90ff; }
#carousel-container img.selected { border-color: #ff9900; }
</style>
</head>
<body>

<header>
  <h1>Photo Viewer</h1>
  <nav>
    <?php if ($currentFolder): ?>
      <a href="?folder=<?php echo urlencode($backFolder); ?>">&larr; Back</a>
      <a href="?">Return to folders</a>
    <?php endif; ?>
    <button onclick="takeSnapshot()">📸 Take Snapshot</button>
    <span id="snapStatus"></span>
  </nav>
</header>

<?php if ($folders): ?>
<div class="folders">
  <?php foreach ($folders as $f): ?>
    <a href="?folder=<?php echo urlencode(($currentFolder ? $currentFolder.'/' : '') . $f); ?>">
      <?php echo htmlspecialchars($f); ?>
    </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($defaultImage): ?>
  <img id="main-image" src="photo.php?file=<?php echo urlencode(($currentFolder ? $currentFolder.'/' : '').$defaultImage); ?>" alt="">
  <div id="filename"><?php echo htmlspecialchars($defaultImage); ?></div>
<?php else: ?>
  <p style="padding:20px;">No images found in this folder.</p>
  <img id="main-image" style="display:none;" alt="">
  <div id="filename"></div>
<?php endif; ?>

<?php if ($images): ?>
<div id="carousel-container">
  <?php foreach ($images as $img): ?>
    <img
      src="photo.php?file=<?php echo urlencode(($currentFolder ? $currentFolder.'/' : '').$img); ?>"
      alt="<?php echo htmlspecialchars($img); ?>"
      onclick="showImage(this)"
      <?php if ($img === $defaultImage) echo 'class="selected"'; ?>
    >
  <?php endforeach; ?>
</div>
<?php endif; ?>

<script>
// Show selected image (keep your original behavior) 
function showImage(img) {
    const main = document.getElementById('main-image');
    main.src = img.src;
    document.getElementById('filename').textContent = img.alt;

    document.querySelectorAll('#carousel-container img').forEach(i => i.classList.remove('selected'));
    img.classList.add('selected');

    // Smooth scroll to center thumbnail
    const container = document.getElementById('carousel-container');
    const imgCenter = img.offsetLeft + img.offsetWidth/2;
    const scrollPos = imgCenter - container.offsetWidth/2;
    container.scrollTo({ left: scrollPos, behavior: 'smooth' });
}

// On load, select the LAST (newest) thumbnail instead of the first
window.onload = function() {
    const imgs = document.querySelectorAll('#carousel-container img');
    if (imgs.length) showImage(imgs[imgs.length - 1]);
}

// Refresh carousel periodically but keep selection if possible 
function refreshCarousel() {
    fetch(window.location.href, { cache: "no-store" })
    .then(response => response.text())
    .then(html => {
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const newCarousel = doc.querySelector('#carousel-container');
        if (newCarousel) {
            const oldCarousel = document.getElementById('carousel-container');
            const mainSrc = document.getElementById('main-image').src;

            oldCarousel.innerHTML = newCarousel.innerHTML;

            // Reselect currently shown image if it still exists; otherwise pick newest (last)
            let matched = false;
            const imgs = oldCarousel.querySelectorAll('img');
            imgs.forEach(img => {
                if (img.src === mainSrc) {
                    showImage(img);
                    matched = true;
                }
            });
            if (!matched && imgs.length) {
                showImage(imgs[imgs.length - 1]); // newest
            }
        }
    })
    .catch(err => console.error('Failed to refresh carousel:', err));
}
setInterval(refreshCarousel, 10000);

// Take snapshot and append to the RIGHT; show large immediately (handles paths with subfolders)
function takeSnapshot() {
    const folder = "<?php echo $currentFolder; ?>";
    const status = document.getElementById('snapStatus');
    status.textContent = "Taking snapshot...";

    fetch("snapshot.php?folder=" + encodeURIComponent(folder), { cache: "no-store" })
      .then(async res => {
          const raw = await res.text();
          let data = null;
          try { data = JSON.parse(raw); } catch (e) {}
          if (!data || !data.success) throw new Error((data && data.error) || ("Invalid response: " + raw.slice(0,200)));

          const file = data.file; // may include a subfolder like "2025-08-25_13-27-37/SNAP_...jpg"
          const relPath = file.includes('/') ? file : (folder ? (folder + "/" + file) : file);
          const src = "photo.php?file=" + encodeURIComponent(relPath) + "&t=" + Date.now();

          const car = document.getElementById('carousel-container');
          if (car) {
              const img = document.createElement('img');
              img.src = src;
              img.alt = file;
              img.onclick = () => showImage(img);
              car.appendChild(img);   // newest on the RIGHT
              showImage(img);         // show immediately in large view
          }

          status.textContent = "Snapshot saved: " + file;
          setTimeout(() => { status.textContent = ""; }, 2000);
      })
      .catch(err => {
          alert("Snapshot failed: " + err.message);
          status.textContent = "";
      });
}
</script>

</body>
</html>
