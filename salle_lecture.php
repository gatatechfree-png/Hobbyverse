<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$work_id = isset($_GET['work_id']) ? (int)$_GET['work_id'] : 0;
$chapter = isset($_GET['chapter']) ? (int)$_GET['chapter'] : 1;

// 1. Vérification de l'œuvre
$stmt = $pdo->prepare("SELECT title FROM works WHERE id = ?");
$stmt->execute([$work_id]);
$work = $stmt->fetch();

if (!$work) { die("⚠️ Cette relique est introuvable."); }

// 2. Scan récursif pour trouver les fichiers peu importe où ils sont dans le dossier
$dir = "uploads/scans/$work_id/$chapter/";
$images = [];
$pdf_file = null;
$other_file = null;

if (is_dir($dir)) {
    // RecursiveDirectoryIterator permet de fouiller dans les sous-dossiers créés par le ZIP
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($iterator as $file) {
        if ($file->isDir()) continue;
        
        $ext = strtolower(pathinfo($file->getFilename(), PATHINFO_EXTENSION));
        $filePath = $file->getPathname();

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
            $images[] = $filePath;
        } elseif ($ext === 'pdf') {
            $pdf_file = $filePath;
        } elseif (!in_array($ext, ['zip', 'cbz', 'db'])) { // On ignore les archives et fichiers système
            $other_file = $filePath;
        }
    }
    // Tri naturel pour éviter d'avoir la page 10 avant la page 2
    if (!empty($images)) natsort($images);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($work['title']) ?> - Archive</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;900&family=Montserrat:wght@300;600&display=swap" rel="stylesheet">
    <style>
        :root { --or-africain: #c5a059; --bg-dark: #050505; }
        body { background: var(--bg-dark); margin: 0; color: white; font-family: 'Montserrat', sans-serif; overflow-x: hidden; }
        
        /* HUD Supérieur */
        .reader-hud {
            position: fixed; top: 0; left: 0; right: 0; height: 60px;
            background: rgba(0,0,0,0.95); border-bottom: 1px solid #1a1a1a;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 20px; z-index: 1000; backdrop-filter: blur(10px);
        }

        .hud-title { font-family: 'Cinzel'; color: var(--or-africain); font-size: 0.85em; letter-spacing: 2px; text-transform: uppercase; text-shadow: 0 0 10px rgba(197, 160, 89, 0.3); }

        /* Conteneurs */
        .pages-container { max-width: 900px; margin: 80px auto 20px auto; line-height: 0; }
        .scan-page { width: 100%; display: block; border: none; margin: 0; }
        
        .pdf-container { width: 100%; height: calc(100vh - 60px); margin-top: 60px; border: none; }

        .back-btn {
            color: #888; text-decoration: none; font-size: 0.7em; font-weight: bold;
            transition: 0.3s; border: 1px solid #333; padding: 8px 15px; font-family: 'Cinzel';
            letter-spacing: 1px;
        }
        .back-btn:hover { color: var(--or-africain); border-color: var(--or-africain); background: rgba(197, 160, 89, 0.05); box-shadow: 0 0 15px rgba(197, 160, 89, 0.1); }

        .download-zone {
            text-align: center; padding: 80px 20px; background: #080808;
            border: 1px dashed #222; margin: 120px auto; max-width: 500px; border-radius: 4px;
        }

        .progress-bar {
            position: fixed; bottom: 0; left: 0; height: 3px;
            background: var(--or-africain); box-shadow: 0 0 10px var(--or-africain);
            width: 0%; transition: 0.1s; z-index: 1001;
        }
    </style>
</head>
<body>

    <div class="reader-hud">
        <a href="work_details.php?id=<?= $work_id ?>" class="back-btn">⬅ RETOUR</a>
        <div class="hud-title"><?= htmlspecialchars($work['title']) ?> — CHAPITRE <?= $chapter ?></div>
        <div style="width: 80px;"></div>
    </div>

    <div class="main-content">
        <?php if (!empty($images)): ?>
            <div class="pages-container">
                <?php foreach ($images as $index => $img): ?>
                    <img src="<?= $img ?>" class="scan-page" alt="Page <?= $index + 1 ?>" loading="lazy">
                <?php endforeach; ?>
            </div>

        <?php elseif ($pdf_file): ?>
            <iframe src="<?= $pdf_file ?>#toolbar=0" class="pdf-container"></iframe>

        <?php elseif ($other_file): ?>
            <div class="download-zone">
                <h2 style="font-family: 'Cinzel'; color: var(--or-africain);">📜 FORMAT SPÉCIAL</h2>
                <p style="color: #666; font-size: 0.9em; margin-bottom: 30px;">
                    Cette archive contient un fichier (<?= strtoupper(pathinfo($other_file, PATHINFO_EXTENSION)) ?>) qui nécessite une lecture externe.
                </p>
                <a href="<?= $other_file ?>" class="back-btn" style="font-size: 1em; padding: 15px 30px;" download>
                    TÉLÉCHARGER LA RELIQUE
                </a>
            </div>

        <?php else: ?>
            <div style="text-align: center; margin-top: 200px; opacity: 0.3;">
                <h1 style="font-family: 'Cinzel';">📜 ARCHIVE VIDE</h1>
                <p>Aucun parchemin n'a été trouvé. Vérifiez l'extraction du ZIP.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="progress-bar" id="readerProgress"></div>

    <script>
        window.onscroll = function() {
            let winScroll = document.body.scrollTop || document.documentElement.scrollTop;
            let height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            if (height > 0) {
                let scrolled = (winScroll / height) * 100;
                document.getElementById("readerProgress").style.width = scrolled + "%";
            }
        };
    </script>

</body>
</html>