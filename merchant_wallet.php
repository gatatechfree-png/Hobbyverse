<?php
require_once 'config/db.php';
include 'views/header.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

// On récupère les infos fraîches du marchand
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM merchants WHERE user_id = ?");
$stmt->execute([$user_id]);
$merchant = $stmt->fetch();

if (!$merchant) {
    echo "<div class='container' style='margin-top:50px; color:#fff;'>Accès réservé aux marchands.</div>";
    include 'views/footer.php'; exit;
}

$msg_status = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_withdraw'])) {
    $amount = (int)$_POST['amount_hp'];
    $info = htmlspecialchars(trim($_POST['payout_info']));

    // Validation : minimum 1000 HP et solde suffisant
    if ($amount >= 1000 && $amount <= $merchant['balance']) {
        try {
            $pdo->beginTransaction();

            // 1. Débiter la balance du marchand (Séquestre de retrait)
            $update = $pdo->prepare("UPDATE merchants SET balance = balance - ? WHERE id = ?");
            $update->execute([$amount, $merchant['id']]);

            // 2. Créer la demande de retrait
            $ins = $pdo->prepare("INSERT INTO withdraw_requests (merchant_id, amount_hp, payout_info, status) VALUES (?, ?, ?, 'pending')");
            $ins->execute([$merchant['id'], $amount, $info]);

            $pdo->commit();
            
            // On rafraîchit les infos du marchand après le débit
            $stmt->execute([$user_id]);
            $merchant = $stmt->fetch();
            
            $msg_status = "success";
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg_status = "error_db";
        }
    } else {
        $msg_status = "error_funds";
    }
}

// Récupérer l'historique des retraits
$withdraws = $pdo->prepare("SELECT * FROM withdraw_requests WHERE merchant_id = ? ORDER BY created_at DESC LIMIT 10");
$withdraws->execute([$merchant['id']]);
$history = $withdraws->fetchAll();
?>

<div class="container" style="max-width: 800px; margin-top: 50px; padding-bottom: 100px;">
    
    <div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px;">
        
        <div>
            <h2 style="font-family: 'Cinzel'; color: var(--or-africain); font-size: 1.4em;">💰 RETRAIT</h2>
            
            <div style="background: #0d0d0d; padding: 25px; border-radius: 15px; border: 1px solid #1a1a1a; margin: 20px 0; text-align: center;">
                <span style="color: #444; text-transform: uppercase; font-size: 0.7em; letter-spacing: 1px;">Solde Actuel</span>
                <div style="font-size: 2.2em; font-weight: 900; color: #fff; margin: 5px 0;">
                    <?= number_format($merchant['balance'], 0, '.', ' ') ?> <small style="font-size: 0.4em; color: var(--or-africain);">HP</small>
                </div>
            </div>

            <?php if($msg_status === "success"): ?>
                <div style="background:rgba(46, 204, 113, 0.1); border:1px solid #2ecc71; color:#2ecc71; padding:10px; border-radius:8px; font-size:0.8em; margin-bottom:15px;">
                    ✅ Demande envoyée ! Versement sous 24h.
                </div>
            <?php elseif($msg_status === "error_funds"): ?>
                <div style="background:rgba(231, 76, 60, 0.1); border:1px solid #e74c3c; color:#e74c3c; padding:10px; border-radius:8px; font-size:0.8em; margin-bottom:15px;">
                    ❌ Solde insuffisant (Min. 1000 HP).
                </div>
            <?php endif; ?>

            <form method="POST" style="background: #080808; padding: 20px; border-radius: 12px; border: 1px solid #111;">
                <label style="color: #666; font-size: 0.75em; text-transform: uppercase;">Montant à retirer</label>
                <input type="number" name="amount_hp" min="1000" placeholder="Min. 1000" required 
                       style="width: 100%; padding: 12px; background: #000; border: 1px solid #222; color: #fff; margin: 8px 0 20px 0; border-radius: 6px;">
                
                <label style="color: #666; font-size: 0.75em; text-transform: uppercase;">Mode & Coordonnées</label>
                <textarea name="payout_info" placeholder="Bankily: +222... ou Wave: +225..." required 
                          style="width: 100%; padding: 12px; background: #000; border: 1px solid #222; color: #fff; margin: 8px 0 20px 0; border-radius: 6px; height: 80px; font-size: 0.9em;"></textarea>

                <button type="submit" name="request_withdraw" style="width: 100%; background: var(--or-africain); color: #000; border: none; padding: 15px; font-weight: bold; cursor: pointer; border-radius: 8px; font-family: 'Cinzel';">
                    VALIDER LA DEMANDE
                </button>
            </form>
        </div>

        <div>
            <h2 style="font-family: 'Cinzel'; color: #444; font-size: 1.4em;">📜 HISTORIQUE</h2>
            <div style="margin-top: 20px;">
                <?php if($history): ?>
                    <?php foreach($history as $w): ?>
                        <div style="background: #0a0a0a; border: 1px solid #111; padding: 15px; border-radius: 10px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <div style="color: #fff; font-weight: bold;"><?= number_format($w['amount_hp'], 0, '.', ' ') ?> HP</div>
                                <div style="color: #444; font-size: 0.75em;"><?= date('d/m/Y', strtotime($w['created_at'])) ?></div>
                            </div>
                            <div>
                                <?php if($w['status'] == 'pending'): ?>
                                    <span style="color: #e67e22; font-size: 0.7em; font-weight: bold; border: 1px solid #e67e22; padding: 3px 8px; border-radius: 4px;">EN ATTENTE</span>
                                <?php elseif($w['status'] == 'completed'): ?>
                                    <span style="color: #2ecc71; font-size: 0.7em; font-weight: bold; border: 1px solid #2ecc71; padding: 3px 8px; border-radius: 4px;">PAYÉ</span>
                                <?php else: ?>
                                    <span style="color: #c0392b; font-size: 0.7em; font-weight: bold; border: 1px solid #c0392b; padding: 3px 8px; border-radius: 4px;">REJETÉ</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #333; font-style: italic; font-size: 0.9em;">Aucun retrait effectué.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<?php include 'views/footer.php'; ?>