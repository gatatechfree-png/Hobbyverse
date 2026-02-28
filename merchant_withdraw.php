<?php
require_once 'config/db.php';
include 'views/header.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$user_id = $_SESSION['user_id'];

// 1. Récupérer les infos du marchand
$stmt = $pdo->prepare("SELECT * FROM merchants WHERE user_id = ?");
$stmt->execute([$user_id]);
$merchant = $stmt->fetch();

if (!$merchant) {
    echo "<div class='container' style='margin-top:100px; text-align:center; color:#fff;'><h2>Accès Marchand requis</h2><p>Vous n'avez pas de boutique enregistrée.</p></div>";
    include 'views/footer.php'; exit;
}

$message = "";

// 2. Traitement du retrait
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['withdraw_amount'])) {
    $amount = (int)$_POST['withdraw_amount'];
    $method = htmlspecialchars($_POST['payment_method']);
    $details = htmlspecialchars($_POST['payment_details']);

    if ($amount >= 500 && $amount <= $merchant['balance']) {
        try {
            $pdo->beginTransaction();
            
            // On retire de la balance immédiatement
            $upd = $pdo->prepare("UPDATE merchants SET balance = balance - ? WHERE id = ?");
            $upd->execute([$amount, $merchant['id']]);
            
            // On enregistre la demande proprement
            $ins = $pdo->prepare("INSERT INTO withdraw_requests (merchant_id, amount_hp, method, details, status) VALUES (?, ?, ?, ?, 'pending')");
            $ins->execute([$merchant['id'], $amount, $method, $details]);
            
            // Notification Admin
            $notif_msg = "💰 Nouveau retrait : {$merchant['name']} ({$amount} HP via {$method})";
            $pdo->prepare("INSERT INTO notifications (user_id, message, type) VALUES (1, ?, 'withdrawal')")
                ->execute([$notif_msg]);
            
            $pdo->commit();
            $message = "success";
            
            // Rafraîchir la balance affichée
            $merchant['balance'] -= $amount;
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "error";
        }
    } else {
        $message = "invalid";
    }
}
?>

<div class="container" style="max-width: 600px; margin-top: 50px; padding-bottom: 100px;">
    <div style="background: #0d0d0d; padding: 40px; border-radius: 20px; border: 1px solid #222; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
        
        <h2 style="font-family: 'Cinzel'; color: var(--or-africain); text-align: center;">MON COFFRE-FORT</h2>
        
        <div style="text-align: center; margin: 30px 0; padding: 20px; background: rgba(212,175,55,0.05); border-radius: 15px; border: 1px solid #1a1a1a;">
            <p style="color: #666; margin: 0; font-size: 0.8em; letter-spacing: 2px;">SOLDE DISPONIBLE</p>
            <h1 style="color: #fff; font-size: 3em; margin: 10px 0;">
                <?= number_format($merchant['balance'], 0, '.', ' ') ?> 
                <span style="font-size: 0.4em; color: var(--or-africain);">HP</span>
            </h1>
        </div>

        <?php if($message === "success"): ?>
            <div style="background: rgba(46, 204, 113, 0.1); color: #2ecc71; padding: 15px; border-radius: 8px; text-align: center; font-size: 0.9em; border: 1px solid #2ecc71; margin-bottom: 20px;">
                ✅ Demande de transfert enregistrée !
            </div>
        <?php elseif($message === "invalid"): ?>
            <div style="background: rgba(231, 76, 60, 0.1); color: #e74c3c; padding: 15px; border-radius: 8px; text-align: center; font-size: 0.9em; border: 1px solid #e74c3c; margin-bottom: 20px;">
                ⚠️ Montant invalide ou solde insuffisant.
            </div>
        <?php endif; ?>

        <form method="POST" style="display: flex; flex-direction: column; gap: 20px;">
            <div>
                <label style="color: #aaa; font-size: 0.8em; display: block; margin-bottom: 8px;">MONTANT À RETIRER (MIN. 500 HP)</label>
                <input type="number" name="withdraw_amount" min="500" max="<?= $merchant['balance'] ?>" required 
                       style="width: 100%; background: #1a1a1a; border: 1px solid #333; color: #fff; padding: 12px; border-radius: 5px; font-size: 1.2em;">
            </div>

            <div>
                <label style="color: #aaa; font-size: 0.8em; display: block; margin-bottom: 8px;">MÉTHODE DE PAIEMENT</label>
                <select name="payment_method" style="width: 100%; background: #1a1a1a; border: 1px solid #333; color: #fff; padding: 12px; border-radius: 5px;">
                    <option value="Orange Money">Orange Money</option>
                    <option value="Wave">Wave</option>
                    <option value="MTN">MTN MoMo</option>
                    <option value="Bankily">Bankily</option>
                    <option value="Masrivi">Masrivi</option>
                    <option value="PayPal">PayPal</option>
                </select>
            </div>

            <div>
                <label style="color: #aaa; font-size: 0.8em; display: block; margin-bottom: 8px;">DÉTAILS DU COMPTE (TÉLÉPHONE / EMAIL)</label>
                <input type="text" name="payment_details" placeholder="Numéro ou email de réception" required 
                       style="width: 100%; background: #1a1a1a; border: 1px solid #333; color: #fff; padding: 12px; border-radius: 5px;">
            </div>

            <button type="submit" style="background: var(--or-africain); color: #000; border: none; padding: 18px; border-radius: 8px; font-weight: bold; font-family: 'Cinzel'; cursor: pointer; font-size: 1em;">
                DEMANDER LE TRANSFERT
            </button>
        </form>
        
        <p style="text-align: center; color: #444; font-size: 0.75em; margin-top: 25px;">
            Les fonds sont déduits de votre solde et transférés manuellement par nos administrateurs après vérification.
        </p>
    </div>
</div>

<?php include 'views/footer.php'; ?>