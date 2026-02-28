<?php
require_once 'config/db.php';
include 'views/header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// --- LOGIQUE : LIBÉRER L'ARGENT (SÉQUESTRE) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_received'])) {
    $t_id = (int)$_POST['t_id'];
    
    // On vérifie que la transaction appartient bien à l'user et est en statut "expédié"
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ? AND user_id = ? AND delivery_status = 'shipped'");
    $stmt->execute([$t_id, $user_id]);
    $t = $stmt->fetch();

    if ($t) {
        try {
            $pdo->beginTransaction();

            // 1. Calcul de la commission sur la valeur absolue (car le montant est stocké en négatif)
            $total_hp = abs($t['amount_hp']);
            $commission = $total_hp * 0.10; // 10% de frais de service
            $net_vendeur = $total_hp - $commission;

            // 2. Créditer la balance du marchand (le net)
            $pdo->prepare("UPDATE merchants SET balance = balance + ? WHERE id = ?")
                ->execute([$net_vendeur, $t['merchant_id']]);
            
            // 3. Marquer comme livré et complété
            $pdo->prepare("UPDATE transactions SET delivery_status = 'delivered', status = 'completed' WHERE id = ?")
                ->execute([$t_id]);

            // 4. Notification pour le marchand (Optionnel mais recommandé)
            $msg_marchand = "Fonds libérés ! Vous avez reçu " . number_format($net_vendeur) . " HP (après commission).";
            $pdo->prepare("INSERT INTO notifications (user_id, message, type) 
                          SELECT user_id, ?, 'payment' FROM merchants WHERE id = ?")
                ->execute([$msg_marchand, $t['merchant_id']]);
            
            $pdo->commit();
            echo "<script>alert('Confirmation réussie ! Le vendeur a été payé.'); window.location='my_purchases.php';</script>";
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "<script>alert('Erreur technique. Veuillez réessayer.');</script>";
        }
    }
}

// --- RÉCUPÉRATION DES ACHATS ---
try {
    $stmt = $pdo->prepare("
        SELECT t.*, m.name as shop_name, m.logo_path 
        FROM transactions t 
        INNER JOIN merchants m ON t.merchant_id = m.id 
        WHERE t.user_id = ? 
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $purchases = $stmt->fetchAll();
} catch (PDOException $e) {
    $purchases = [];
    $error_debug = $e->getMessage();
}
?>

<div class="container" style="margin-top: 50px; margin-bottom: 80px;">
    <div style="max-width: 800px; margin: 0 auto;">
        <h2 style="font-family: 'Cinzel'; color: var(--or-africain); border-bottom: 2px solid #1a1a1a; padding-bottom: 15px;">
            📜 MON HISTORIQUE & SUIVI COLIS
        </h2>

        <?php if ($purchases): ?>
            <div style="display: flex; flex-direction: column; gap: 20px; margin-top: 30px;">
                <?php foreach ($purchases as $p): ?>
                    <div style="background: #0d0d0d; border: 1px solid #1a1a1a; border-radius: 12px; padding: 25px; transition: 0.3s;">
                        
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                            <div style="display: flex; align-items: center; gap: 15px;">
                                <img src="uploads/merchants/<?= htmlspecialchars($p['logo_path']) ?>" 
                                     onerror="this.src='assets/img/default_shop.jpg'" 
                                     style="width: 50px; height: 50px; border-radius: 8px; object-fit: cover; border: 1px solid #222;">
                                <div>
                                    <h4 style="margin: 0; color: #fff; font-family: 'Cinzel';"><?= htmlspecialchars($p['shop_name']) ?></h4>
                                    <small style="color: #444;">ID #<?= $p['id'] ?> • <?= date('d/m/Y', strtotime($p['created_at'])) ?></small>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="color: <?= ($p['amount_hp'] < 0) ? '#e74c3c' : '#2ecc71' ?>; font-weight: 800; font-size: 1.1em; font-family: 'Cinzel';">
                                    <?= ($p['amount_hp'] > 0 ? '+' : '') . number_format($p['amount_hp'], 0, '.', ' ') ?> HP
                                </div>
                                
                                <div style="margin-top: 5px;">
                                    <?php if($p['delivery_status'] == 'pending'): ?>
                                        <span style="background: rgba(230, 126, 34, 0.1); color: #e67e22; font-size: 0.7em; padding: 4px 8px; border-radius: 4px; border: 1px solid #e67e22;">⏳ EN PRÉPARATION</span>
                                    <?php elseif($p['delivery_status'] == 'shipped'): ?>
                                        <span style="background: rgba(52, 152, 219, 0.1); color: #3498db; font-size: 0.7em; padding: 4px 8px; border-radius: 4px; border: 1px solid #3498db;">🚚 EN ROUTE</span>
                                    <?php else: ?>
                                        <span style="background: rgba(46, 204, 113, 0.1); color: #2ecc71; font-size: 0.7em; padding: 4px 8px; border-radius: 4px; border: 1px solid #2ecc71;">✅ REÇU</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <?php if(!empty($p['tracking_info'])): ?>
                            <div style="background: #111; padding: 12px; border-radius: 8px; border-left: 3px solid #3498db; margin-bottom: 15px;">
                                <small style="color: #555; display: block; text-transform: uppercase; font-size: 0.7em; margin-bottom: 5px;">Note du marchand :</small>
                                <span style="color: #bbb; font-size: 0.9em;"><?= htmlspecialchars($p['tracking_info']) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($p['delivery_status'] === 'shipped'): ?>
                            <form method="POST">
                                <input type="hidden" name="t_id" value="<?= $p['id'] ?>">
                                <button type="submit" name="confirm_received" 
                                        onclick="return confirm('Confirmez-vous la réception ? Cela transfèrera les HP au vendeur.')"
                                        style="width: 100%; background: transparent; color: #2ecc71; border: 1px solid #2ecc71; padding: 12px; border-radius: 8px; font-weight: bold; cursor: pointer; transition: 0.3s; font-family: 'Cinzel';"
                                        onmouseover="this.style.background='#2ecc71'; this.style.color='#000';">
                                    CONFIRMER LA RÉCEPTION
                                </button>
                            </form>
                        <?php endif; ?>

                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 80px 20px; background: #0d0d0d; border-radius: 15px; border: 1px dashed #222; margin-top: 30px;">
                <div style="font-size: 3em; margin-bottom: 20px;">📦</div>
                <h3 style="color: #fff; font-family: 'Cinzel'; margin-bottom: 10px;">Votre inventaire est vide</h3>
                <p style="color: #555; font-size: 0.9em;">Vous n'avez pas encore effectué d'achats dans le Hobbyverse.</p>
                <a href="merchants.php" style="display: inline-block; margin-top: 20px; color: var(--or-africain); text-decoration: none; border: 1px solid var(--or-africain); padding: 10px 25px; border-radius: 5px;">Explorer les boutiques</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'views/footer.php'; ?>