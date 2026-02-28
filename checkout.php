<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id']) || !isset($_GET['pack'])) { header("Location: wallet.php"); exit(); }

$user_id = $_SESSION['user_id'];
$pack_hp = (int)$_GET['pack'];

// Vérification du pack
$selected_pack = null;
foreach ($packs_definition as $p) {
    if ($p['hp'] == $pack_hp) { $selected_pack = $p; break; }
}
if (!$selected_pack) { die("Pack invalide."); }

// LOGIQUE DE VALIDATION (Factuelle)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment'])) {
    // ICI : Normalement on vérifie le retour de l'API (Orange/Wave/CinetPay)
    // Pour ton test, j'ai mis un code secret "1234" pour simuler un vrai paiement
    if ($_POST['payment_code'] === "1234") { 
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE users SET money = money + ? WHERE id = ?")->execute([$pack_hp, $user_id]);
            $pdo->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'payment')")
                ->execute([$user_id, "Recharge de $pack_hp HP réussie ! ⛩️", "success"]);
            $pdo->commit();
            header("Location: wallet.php?status=success"); exit();
        } catch (Exception $e) { $pdo->rollBack(); die("Erreur DB"); }
    } else {
        $error = "Code de paiement invalide. Le paiement a échoué.";
    }
}

include 'views/header.php';
?>

<div class="container" style="max-width: 500px; margin: 60px auto;">
    <div style="background: #0d0d0d; padding: 40px; border-radius: 20px; border: 1px solid var(--or-africain); text-align: center;">
        <h2 style="font-family: 'Cinzel'; color: #fff;">FINALISER LE PAIEMENT</h2>
        <p style="color: #666;">Pack : <?= $selected_pack['label'] ?></p>
        
        <div style="background: #1a1a1a; padding: 20px; border-radius: 10px; margin: 20px 0; border: 1px dashed var(--or-africain);">
            <span style="font-size: 2em; color: #2ecc71; font-weight: bold;">
                <?= number_format($selected_pack['price_xof'], 0, '.', ' ') ?> XOF
            </span>
        </div>

        <?php if(isset($error)): ?>
            <p style="color: #e74c3c; font-size: 0.8em;"><?= $error ?></p>
        <?php endif; ?>

        <form method="POST">
            <p style="font-size: 0.8em; color: #888;">Entrez le code de confirmation (Simulé: 1234)</p>
            <input type="text" name="payment_code" placeholder="Code de transaction" required 
                   style="width: 100%; padding: 10px; background: #222; border: 1px solid #333; color: #fff; margin-bottom: 10px; text-align: center;">
            
            <button type="submit" name="confirm_payment" style="width: 100%; background: #2ecc71; color: #fff; padding: 15px; border: none; border-radius: 8px; font-weight: bold; cursor: pointer;">
                CONFIRMER LE PAIEMENT
            </button>
        </form>

        <a href="wallet.php" style="display: block; margin-top: 20px; color: #444; text-decoration: none; font-size: 0.8em;">Annuler</a>
    </div>
</div>

<?php include 'views/footer.php'; ?>