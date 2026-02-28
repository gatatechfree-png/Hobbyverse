<?php
require_once 'config/db.php';
session_start();

// Sécurité : Uniquement pour l'admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: index.php");
    exit;
}

$success_msg = "";

// --- LOGIQUE DE TRAITEMENT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. AJOUT MARCHAND
    if (isset($_POST['add_merchant'])) {
        // On récupère les données brutes (les requêtes préparées gèrent la sécurité)
        $m_name = trim($_POST['m_name']);
        $m_site = trim($_POST['m_site']);
        $logo_name = 'default_shop.png';

        if (isset($_FILES['m_logo']) && $_FILES['m_logo']['error'] === 0) {
            $upload_dir = 'assets/img/merchants/';
            if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }

            $ext = strtolower(pathinfo($_FILES['m_logo']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (in_array($ext, $allowed)) {
                $logo_name = "logo_" . time() . "." . $ext;
                move_uploaded_file($_FILES['m_logo']['tmp_name'], $upload_dir . $logo_name);
            }
        }

        $stmt = $pdo->prepare("INSERT INTO merchants (name, website, logo) VALUES (?, ?, ?)");
        $stmt->execute([$m_name, $m_site, $logo_name]);
        header("Location: admin_shop.php?success=Marchand enregistré");
        exit;
    }

    // 2. AJOUT COUPON
    if (isset($_POST['add_coupon'])) {
        $stmt = $pdo->prepare("INSERT INTO shop_coupons (merchant_id, title, description, promo_code, hp_cost, stock) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            (int)$_POST['merchant_id'],
            trim($_POST['title']),
            trim($_POST['desc']),
            trim($_POST['code']),
            (int)$_POST['hp_cost'],
            (int)$_POST['stock']
        ]);
        header("Location: admin_shop.php?success=Offre publiée");
        exit;
    }
}

if (isset($_GET['success'])) { $success_msg = htmlspecialchars($_GET['success']); }
$merchants = $pdo->query("SELECT * FROM merchants ORDER BY name ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin Shop - HobbyVerse</title>
    <style>
        :root { --main-blue: #3498db; --main-orange: #e67e22; --dark-bg: #0a0a0a; --card-bg: #111; }
        body { background: var(--dark-bg); color: white; font-family: 'Segoe UI', sans-serif; padding: 20px; }
        .container { max-width: 900px; margin: auto; }
        .grid-forms { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        form { background: var(--card-bg); padding: 25px; border-radius: 12px; border: 1px solid #222; height: fit-content; }
        h1 { font-family: 'Cinzel', serif; color: var(--main-blue); text-align: center; margin-bottom: 40px; }
        h3 { margin-top: 0; color: #fff; border-bottom: 1px solid #333; padding-bottom: 10px; }
        label { display: block; margin-top: 15px; color: #666; font-size: 0.8em; text-transform: uppercase; }
        input, select, textarea { width: 100%; padding: 12px; margin-top: 5px; background: #050505; border: 1px solid #333; color: white; border-radius: 6px; box-sizing: border-box; }
        button { border: none; padding: 15px; cursor: pointer; border-radius: 6px; font-weight: bold; width: 100%; margin-top: 20px; transition: 0.3s; }
        .btn-blue { background: var(--main-blue); color: white; }
        .btn-orange { background: var(--main-orange); color: white; }
        .btn-blue:hover, .btn-orange:hover { opacity: 0.8; transform: translateY(-2px); }
        .alert { background: rgba(46, 204, 113, 0.1); color: #2ecc71; padding: 15px; border-radius: 8px; border: 1px solid #2ecc71; margin-bottom: 30px; text-align: center; }
        
        @media (max-width: 768px) { .grid-forms { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div class="container">
    <div style="text-align: left; margin-bottom: 20px;">
        <a href="admin_dashboard.php" style="color: #666; text-decoration: none;">← Retour Dashboard</a>
    </div>

    <h1>🏛️ GESTION DU SHOP</h1>

    <?php if ($success_msg): ?>
        <div class="alert">✅ <?= $success_msg ?> avec succès !</div>
    <?php endif; ?>

    <div class="grid-forms">
        <form method="POST" enctype="multipart/form-data">
            <h3>🤝 Partenaire</h3>
            <label>Nom de l'enseigne</label>
            <input type="text" name="m_name" placeholder="ex: L'Antre du Geek" required>
            
            <label>Lien boutique</label>
            <input type="url" name="m_site" placeholder="https://...">
            
            <label>Logo (PNG/JPG)</label>
            <input type="file" name="m_logo" accept="image/*">
            
            <button type="submit" name="add_merchant" class="btn-blue">ENREGISTRER LE MARCHAND</button>
        </form>

        <form method="POST">
            <h3>🎫 Nouvelle Offre</h3>
            <label>Marchand associé</label>
            <select name="merchant_id" required>
                <option value="">-- Choisir un marchand --</option>
                <?php foreach($merchants as $m): ?>
                    <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <label>Titre de l'offre</label>
            <input type="text" name="title" placeholder="ex: -15% sur tout le site" required>
            
            <label>Détails / Conditions</label>
            <textarea name="desc" placeholder="Infos de livraison, date de validité..."></textarea>
            
            <label>Code Promo (Secret)</label>
            <input type="text" name="code" placeholder="ex: HOBBY15" required style="border-color: #444;">
            
            <div style="display: flex; gap: 10px;">
                <div style="flex: 1;">
                    <label>Prix (HP)</label>
                    <input type="number" name="hp_cost" value="1000" required>
                </div>
                <div style="flex: 1;">
                    <label>Stock</label>
                    <input type="number" name="stock" value="10" required>
                </div>
            </div>

            <button type="submit" name="add_coupon" class="btn-orange">PUBLIER L'OFFRE</button>
        </form>
    </div>
</div>

</body>
</html>