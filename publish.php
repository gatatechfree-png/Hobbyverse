<?php
require_once 'config/db.php';
@include_once 'includes/functions.php'; 

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $manga_name = trim($_POST['manga_name']);
    $title      = trim($_POST['title']);
    $desc       = trim($_POST['description']);
    $category   = $_POST['category']; // Récupération de la catégorie
    $cover_name = "default.jpg";

    try {
        $pdo->beginTransaction();

        // 1. GESTION DE LA COUVERTURE
        if (isset($_FILES['cover']) && $_FILES['cover']['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
            $cover_name = time() . '_relique_' . $user_id . '.' . $ext;
            
            if (!is_dir('uploads/works/')) { mkdir('uploads/works/', 0777, true); }
            if (!is_dir('uploads/posts/')) { mkdir('uploads/posts/', 0777, true); }
            
            move_uploaded_file($_FILES['cover']['tmp_name'], 'uploads/works/' . $cover_name);
            copy('uploads/works/' . $cover_name, 'uploads/posts/' . $cover_name);
        }

        // 2. INSERTION DE L'OEUVRE
        // On enregistre maintenant la catégorie choisie
        $ins = $pdo->prepare("INSERT INTO works (title, description, image_path, user_id, category_id) VALUES (?, ?, ?, ?, ?)");
        $ins->execute([$manga_name . " - " . $title, $desc, $cover_name, $user_id, $category]);
        $work_id = $pdo->lastInsertId();

        // 3. TRAITEMENT DU FICHIER
        if (isset($_FILES['zip_file']) && $_FILES['zip_file']['error'] === 0) {
            $file_ext = strtolower(pathinfo($_FILES['zip_file']['name'], PATHINFO_EXTENSION));
            $path = "uploads/scans/$work_id/1/";
            if (!is_dir($path)) { mkdir($path, 0777, true); }

            if ($file_ext === 'zip' || $file_ext === 'cbz') {
                $zip = new ZipArchive;
                if ($zip->open($_FILES['zip_file']['tmp_name']) === TRUE) {
                    $zip->extractTo($path);
                    $zip->close();
                }
            } else {
                $target_file = $path . time() . "_" . $_FILES['zip_file']['name'];
                move_uploaded_file($_FILES['zip_file']['tmp_name'], $target_file);
            }
        }

        // 4. LOGIQUE DE "HYPE" PAR CATÉGORIE
        $emoji = "📜";
        if($category == 1) $emoji = "⛩️ [MANGA]";
        if($category == 2) $emoji = "🦸 [COMICS]";
        if($category == 3) $emoji = "📖 [ROMAN/WEBNOVEL]";

        $hype_msg = "$emoji **NOUVELLE RELIQUE DISPONIBLE**\nLe **" . strtoupper($title) . "** de l'œuvre **" . strtoupper($manga_name) . "** vient d'être scellé dans nos archives.";

        $post_content = $hype_msg . "\n\n🔥 [ CLIQUER ICI POUR DÉCOUVRIR ](work_details.php?id=" . $work_id . ")";

        $pdo->prepare("INSERT INTO posts (user_id, content, image_path) VALUES (?, ?, ?)")
            ->execute([$user_id, $post_content, $cover_name]);

        $pdo->prepare("UPDATE users SET xp = xp + 50 WHERE id = ?")->execute([$user_id]);
        if(function_exists('checkQuest')) { checkQuest($pdo, $user_id, 'post'); }

        $pdo->commit();
        header("Location: index.php"); exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Erreur : " . $e->getMessage();
    }
}

include 'views/header.php';
?>

<div class="container" style="margin-top: 50px; max-width: 600px;">
    <div style="background: #0d0d0d; border: 1px solid #1a1a1a; padding: 30px; border-radius: 4px;">
        <h2 style="font-family: 'Cinzel'; color: var(--or-africain); text-align: center; margin-bottom: 30px;">📤 PUBLIER UNE RELIQUE</h2>
        
        <form method="POST" enctype="multipart/form-data">
            
            <div style="margin-bottom: 20px;">
                <label style="font-size: 0.7em; color: #444; letter-spacing: 2px;">TYPE D'OEUVRE</label>
                <select name="category" class="echo-input" style="width: 100%; margin-top: 5px; cursor: pointer;">
                    <option value="1">MANGA / MANHWA</option>
                    <option value="2">COMICS</option>
                    <option value="3">ROMAN / WEBNOVEL</option>
                    <option value="4">AUTRE ARCHIVE</option>
                </select>
            </div>

            <label style="font-size: 0.7em; color: #444; letter-spacing: 2px;">NOM DE LA SÉRIE</label>
            <input type="text" name="manga_name" class="echo-input" style="margin-bottom: 20px; width:100%;" placeholder="ex: Berserk" required>

            <label style="font-size: 0.7em; color: #444; letter-spacing: 2px;">NUMÉRO DU CHAPITRE / TOME</label>
            <input type="text" name="title" class="echo-input" style="margin-bottom: 20px; width:100%;" placeholder="ex: Chapitre 01" required>

            <label style="font-size: 0.7em; color: #444; letter-spacing: 2px;">SYNOPSIS OU DESCRIPTION</label>
            <textarea name="description" class="echo-input" style="margin-bottom: 20px; height: 60px; width:100%;" placeholder="De quoi parle cette oeuvre ?"></textarea>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
                <div>
                    <label style="font-size: 0.6em; color: var(--or-africain);">COVER</label>
                    <input type="file" name="cover" accept="image/*" required style="font-size: 0.7em; margin-top: 10px;">
                </div>
                <div>
                    <label style="font-size: 0.6em; color: var(--or-africain);">FICHIER (CBZ, ZIP...)</label>
                    <input type="file" name="zip_file" required style="font-size: 0.7em; margin-top: 10px;">
                </div>
            </div>

            <button type="submit" style="background: var(--or-africain); color: black; border: none; padding: 15px; width: 100%; font-family: 'Cinzel'; font-weight: 900; cursor: pointer; clip-path: polygon(5% 0, 100% 0, 95% 100%, 0% 100%); transition: 0.3s;">
                INSCRIRE DANS LA LÉGENDE
            </button>
        </form>
    </div>
</div>
<?php include 'views/footer.php'; ?>