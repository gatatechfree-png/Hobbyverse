<?php
require_once 'config/db.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = htmlspecialchars($_POST['title']);
    $desc  = htmlspecialchars($_POST['description']);
    $chap  = (int)$_POST['chapter'];
    $cover_name = "default.jpg";

    // A. GESTION DE LA COUVERTURE
    if (isset($_FILES['cover']) && $_FILES['cover']['error'] === 0) {
        $ext = pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION);
        $cover_name = "cover_" . time() . "." . $ext;
        if (!is_dir('uploads/works/')) { mkdir('uploads/works/', 0777, true); }
        move_uploaded_file($_FILES['cover']['tmp_name'], 'uploads/works/' . $cover_name);
    }

    // B. INSERTION BDD (Corrigé avec category_id)
    try {
        // On insère l'œuvre en liant l'ID 1 (Manga) que tu as créé
        $ins = $pdo->prepare("INSERT INTO works (title, description, image_path, category_id) VALUES (?, ?, ?, ?)");
        $ins->execute([$title, $desc, $cover_name, 1]);
        $work_id = $pdo->lastInsertId();

        // C. CRÉATION AUTO DES DOSSIERS DE SCANS
        $path = "uploads/scans/$work_id/$chap/";
        if (!is_dir($path)) {
            mkdir($path, 0777, true);
        }

        // D. UPLOAD MASSIF DES PAGES
        if (!empty($_FILES['pages']['name'][0])) {
            foreach ($_FILES['pages']['tmp_name'] as $key => $tmp_name) {
                $ext = pathinfo($_FILES['pages']['name'][$key], PATHINFO_EXTENSION);
                $new_name = sprintf("%02d", $key + 1) . "." . $ext;
                move_uploaded_file($tmp_name, $path . $new_name);
            }
        }
        $message = "✅ L'œuvre « $title » a été scellée avec succès !";

    } catch (PDOException $e) {
        // Si ça plante, on affiche l'erreur SQL pour débugger proprement
        $message = "❌ Erreur BDD : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>SCRIPTORIUM - PANNEAU DE CONTRÔLE</title>
    <style>
        body { background: #050505; color: #c5a059; font-family: 'Cinzel', serif; display: flex; justify-content: center; padding: 20px; }
        .panel { background: #0a0a0a; padding: 40px; border: 2px solid #1a1a1a; border-top: 4px solid #c5a059; width: 600px; box-shadow: 0 20px 50px rgba(0,0,0,0.9); }
        h2 { text-align: center; letter-spacing: 5px; margin-bottom: 30px; }
        label { display: block; margin-top: 20px; font-size: 0.8em; color: #666; letter-spacing: 2px; }
        input, textarea { width: 100%; background: #000; border: 1px solid #222; color: white; padding: 12px; margin-top: 5px; box-sizing: border-box; font-family: 'Montserrat', sans-serif; }
        input:focus { border-color: #c5a059; outline: none; }
        button { width: 100%; background: #c5a059; color: black; border: none; padding: 20px; font-weight: 900; font-family: 'Cinzel'; cursor: pointer; margin-top: 30px; transition: 0.3s; clip-path: polygon(5% 0, 100% 0, 95% 100%, 0% 100%); }
        button:hover { background: #fff; transform: scale(1.02); }
        .msg { background: rgba(255,255,255,0.05); color: #fff; border-left: 4px solid #c5a059; padding: 15px; text-align: center; margin-bottom: 20px; font-size: 0.9em; }
        .file-custom { background: #111; border: 1px dashed #333; padding: 20px; text-align: center; cursor: pointer; }
    </style>
</head>
<body>
    <div class="panel">
        <h2>🏯 SCRIPTORIUM</h2>
        
        <?php if($message) echo "<div class='msg'>$message</div>"; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <label>TITRE DE LA RELIQUE</label>
            <input type="text" name="title" placeholder="Ex: Solo Leveling" required>

            <label>RÉCIT / DESCRIPTION</label>
            <textarea name="description" rows="4" placeholder="De quoi parle cette œuvre..."></textarea>

            <div style="display: flex; gap: 20px;">
                <div style="flex: 1;">
                    <label>AFFICHE (COVER)</label>
                    <input type="file" name="cover" accept="image/*" required>
                </div>
                <div style="flex: 1;">
                    <label>CHAPITRE N°</label>
                    <input type="number" name="chapter" value="1">
                </div>
            </div>

            <label>PAGES DU CHAPITRE (SÉLECTION MULTIPLE)</label>
            <div class="file-custom">
                <input type="file" name="pages[]" multiple required>
                <p style="font-size: 0.6em; color: #444;">GLISSE TES IMAGES ICI OU CLIQUE</p>
            </div>

            <button type="submit">SCELLER DANS LES ARCHIVES</button>
        </form>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="library.php" style="color: #444; text-decoration: none; font-size: 0.8em; letter-spacing: 2px;">← RETOUR À LA BIBLIOTHÈQUE</a>
        </div>
    </div>
</body>
</html>