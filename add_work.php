<?php
require_once 'config/db.php';
@include_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// --- 1. LOGIQUE DE TRAITEMENT (Avant tout affichage HTML) ---
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // On récupère le texte sans encodage forcé pour éviter de "casser" les apostrophes
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $cat_id = (int)$_POST['category_id'];
    $user_id = $_SESSION['user_id'];
    $image_name = 'default_work.jpg'; 

    // Gestion de l'image
    if (isset($_FILES['work_image']) && $_FILES['work_image']['error'] === 0) {
        $ext = strtolower(pathinfo($_FILES['work_image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        
        if (in_array($ext, $allowed)) {
            $image_name = time() . '_' . uniqid() . '.' . $ext;
            if (!is_dir('uploads/works/')) {
                mkdir('uploads/works/', 0777, true);
            }
            move_uploaded_file($_FILES['work_image']['tmp_name'], 'uploads/works/' . $image_name);
        }
    }

    $stmt = $pdo->prepare("INSERT INTO works (title, description, category_id, image_path) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$title, $desc, $cat_id, $image_name])) {
        $new_id = $pdo->lastInsertId();
        
        // Bonus XP pour le contributeur
        $pdo->prepare("UPDATE users SET xp = xp + 20 WHERE id = ?")->execute([$user_id]);
        
        header("Location: work_details.php?id=" . $new_id);
        exit;
    }
}

// --- 2. AFFICHAGE ---
include 'views/header.php';
?>

<div class="container">
    <div class="card" style="max-width: 600px; margin: 40px auto; border-top: 4px solid var(--or-africain); background: #0a0a0a; padding: 30px; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
        <h2 style="font-family: 'Cinzel'; color: var(--or-africain); text-align: center; margin-bottom: 25px; letter-spacing: 2px;">📜 AJOUTER UNE ŒUVRE</h2>
        
        <form method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 15px;">
            
            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label style="color: #ccc; font-size: 0.8em; text-transform: uppercase; letter-spacing: 1px;">Titre de l'œuvre</label>
                <input type="text" name="title" placeholder="Ex: L'Attaque des Titans" required 
                       style="background: #111; border: 1px solid #333; color: white; padding: 12px; border-radius: 5px; outline: none; font-family: 'Montserrat';">
            </div>

            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label style="color: #ccc; font-size: 0.8em; text-transform: uppercase; letter-spacing: 1px;">Catégorie</label>
                <select name="category_id" style="background: #111; border: 1px solid #333; color: white; padding: 12px; border-radius: 5px; outline: none; cursor: pointer;">
                    <?php
                    $cats = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
                    foreach($cats as $c) {
                        echo "<option value='{$c['id']}'>" . htmlspecialchars(strtoupper($c['name'])) . "</option>";
                    }
                    ?>
                </select>
            </div>

            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label style="color: #ccc; font-size: 0.8em; text-transform: uppercase; letter-spacing: 1px;">Description / Synopsis</label>
                <textarea name="description" rows="5" placeholder="Résumez l'intrigue en quelques lignes..." required 
                          style="background: #111; border: 1px solid #333; color: white; padding: 12px; border-radius: 5px; resize: none; outline: none; font-family: 'Montserrat'; line-height: 1.5;"></textarea>
            </div>

            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label style="color: #ccc; font-size: 0.8em; text-transform: uppercase; letter-spacing: 1px;">Image de couverture</label>
                <div style="background: #111; border: 1px dashed #444; padding: 10px; border-radius: 5px; text-align: center;">
                    <input type="file" name="work_image" accept="image/*" style="color: #666; font-size: 0.8em; cursor: pointer;">
                </div>
            </div>

            <button type="submit" style="background: var(--or-africain); color: black; border: none; padding: 15px; font-weight: bold; border-radius: 5px; cursor: pointer; margin-top: 15px; transition: 0.3s; letter-spacing: 1px; font-family: 'Cinzel';" onmouseover="this.style.background='#fff'" onmouseout="this.style.background='var(--or-africain)'">
                ENREGISTRER DANS LES ARCHIVES
            </button>
            
            <a href="library.php" style="text-align: center; color: #555; text-decoration: none; font-size: 0.8em; margin-top: 10px; font-family: 'Cinzel';">← Retourner à la bibliothèque</a>
        </form>
    </div>
</div>

<?php include 'views/footer.php'; ?>