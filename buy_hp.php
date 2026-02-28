<?php
require_once 'config/db.php';
include 'views/header.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$success = false;
$error = "";

if (isset($_POST['order_pack']) && isset($_FILES['proof'])) {
    $hp = (int)$_POST['hp'];
    $price = (float)$_POST['price'];
    $pack = htmlspecialchars($_POST['pack_name']);
    
    // Gestion de l'upload
    $target_dir = "uploads/proofs/";
    if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }

    $file_extension = strtolower(pathinfo($_FILES["proof"]["name"], PATHINFO_EXTENSION));
    $new_filename = "proof_" . time() . "_" . $_SESSION['user_id'] . "." . $file_extension;
    $target_file = $target_dir . $new_filename;

    // Vérification du format
    $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
    if (in_array($file_extension, $allowed)) {
        if (move_uploaded_file($_FILES["proof"]["tmp_name"], $target_file)) {
            $ins = $pdo->prepare("INSERT INTO recharge_requests (user_id, pack_name, amount_hp, price_real, proof_img, status) VALUES (?, ?, ?, ?, ?, 'pending')");
            $ins->execute([$_SESSION['user_id'], $pack, $hp, $price, $new_filename]);
            $success = true;
        } else {
            $error = "Erreur lors du téléchargement de la preuve.";
        }
    } else {
        $error = "Format de fichier non autorisé (JPG, PNG, PDF uniquement).";
    }
}
?>

<div class="container" style="max-width: 800px; margin: 50px auto; padding-bottom: 80px;">
    <?php if ($success): ?>
        <div style="background: #0d0d0d; padding: 40px; border: 1px solid var(--or-africain); border-radius: 20px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
            <div style="font-size: 4em; margin-bottom: 20px;">📜</div>
            <h2 style="font-family: 'Cinzel'; color: var(--or-africain);">CANDIDATURE AU TRÉSOR REÇUE</h2>
            <p style="color: #bbb; line-height: 1.6;">
                Votre preuve de paiement a été transmise aux Grands Sages.<br>
                Votre compte sera crédité de <strong><?= number_format($hp, 0, '.', ' ') ?> HP</strong> après vérification manuelle (généralement sous 15-30 min).
            </p>
            <div style="margin-top: 30px;">
                <a href="index.php" style="color: var(--or-africain); text-decoration: none; border: 1px solid var(--or-africain); padding: 10px 25px; border-radius: 5px; font-size: 0.9em;">RETOURNER À LA CITÉ</a>
            </div>
        </div>
    <?php else: ?>
        <h2 style="font-family: 'Cinzel'; color: var(--or-africain); text-align: center; margin-bottom: 10px;">RECHARGER VOS HP</h2>
        <p style="color: #666; text-align: center; font-size: 0.9em; margin-bottom: 40px;">Échangez votre monnaie contre la puissance du Hobbyverse.</p>

        <?php if($error): ?>
            <p style="background: rgba(231, 76, 60, 0.1); color: #e74c3c; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 20px;"><?= $error ?></p>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
            <?php 
            $packs = [
                ['name' => 'Pack Aventurier', 'hp' => 1000, 'price' => 10, 'label' => '6 500 CFA'],
                ['name' => 'Pack Héros', 'hp' => 5500, 'price' => 50, 'label' => '32 500 CFA'],
                ['name' => 'Pack Légende', 'hp' => 12000, 'price' => 100, 'label' => '65 000 CFA']
            ];
            foreach($packs as $p): ?>
            <div style="background: #0d0d0d; border: 1px solid #1a1a1a; padding: 25px; border-radius: 15px; text-align: center; transition: 0.3s;" onmouseover="this.style.borderColor='var(--or-africain)'" onmouseout="this.style.borderColor='#1a1a1a'">
                <h3 style="color: #fff; font-family: 'Cinzel'; margin-bottom: 10px;"><?= $p['name'] ?></h3>
                <div style="font-size: 2.2em; color: var(--or-africain); font-weight: 800; margin-bottom: 5px;"><?= number_format($p['hp'], 0, '.', ' ') ?> <span style="font-size: 0.4em;">HP</span></div>
                <div style="color: #555; font-size: 0.85em; margin-bottom: 20px;">Prix: <?= $p['label'] ?></div>
                
                <button onclick="openModal('<?= $p['name'] ?>', <?= $p['hp'] ?>, <?= $p['price'] ?>, '<?= $p['label'] ?>')" style="width: 100%; background: #1a1a1a; color: #fff; border: 1px solid #333; padding: 12px; border-radius: 8px; cursor: pointer; font-weight: bold; font-family: 'Cinzel'; transition: 0.3s;">CHOISIR</button>
            </div>
            <?php endforeach; ?>
        </div>

        <div id="paymentModal" style="display:none; position: fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.9); z-index:1000; align-items:center; justify-content:center; padding: 20px;">
            <div style="background:#0d0d0d; max-width:500px; width:100%; padding:30px; border-radius:20px; border: 1px solid var(--or-africain); position: relative;">
                <span onclick="closeModal()" style="position: absolute; right: 20px; top: 15px; color: #555; cursor: pointer; font-size: 1.5em;">&times;</span>
                <h3 id="modalTitle" style="color: var(--or-africain); font-family: 'Cinzel'; margin-bottom: 20px;"></h3>
                
                <div style="background: #000; padding: 15px; border-radius: 10px; font-size: 0.9em; margin-bottom: 25px; border-left: 3px solid #e67e22;">
                    <p style="margin: 5px 0; color: #fff;">1. Envoyez <strong id="modalPrice"></strong> par :</p>
                    <p style="margin: 5px 0; color: #e67e22;">• Orange Money : <strong>+225 XX XX XX XX</strong></p>
                    <p style="margin: 5px 0; color: #3498db;">• Wave : <strong>+225 XX XX XX XX</strong></p>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="pack_name" id="form_pack">
                    <input type="hidden" name="hp" id="form_hp">
                    <input type="hidden" name="price" id="form_price">
                    
                    <label style="display: block; color: #888; font-size: 0.8em; margin-bottom: 10px;">2. JOINDRE LE REÇU (Capture d'écran)</label>
                    <input type="file" name="proof" required style="width: 100%; color: #666; margin-bottom: 20px;">
                    
                    <button type="submit" name="order_pack" style="width: 100%; background: var(--or-africain); color: #000; padding: 15px; border: none; border-radius: 10px; font-weight: bold; font-family: 'Cinzel'; cursor: pointer;">CONFIRMER L'ENVOI</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function openModal(name, hp, price, label) {
    document.getElementById('paymentModal').style.display = 'flex';
    document.getElementById('modalTitle').innerText = name;
    document.getElementById('modalPrice').innerText = label;
    document.getElementById('form_pack').value = name;
    document.getElementById('form_hp').value = hp;
    document.getElementById('form_price').value = price;
}
function closeModal() {
    document.getElementById('paymentModal').style.display = 'none';
}
</script>

<?php include 'views/footer.php'; ?>