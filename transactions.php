<?php
require_once 'config/db.php';
include 'views/header.php';

if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}
$user_id = $_SESSION['user_id'];

// Récupérer l'historique avec le nom de la boutique pour plus de clarté
try {
    // Note : J'ai ajouté l'alias 't_id' pour éviter les conflits d'ID entre tables
    $stmt = $pdo->prepare("
        SELECT t.*, t.id as t_id, m.name as shop_name 
        FROM transactions t 
        LEFT JOIN merchants m ON t.merchant_id = m.id 
        WHERE t.user_id = ? 
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $history = $stmt->fetchAll();
} catch (PDOException $e) {
    $history = [];
    $error_sql = $e->getMessage();
}
?>

<div class="container" style="max-width: 950px; margin-top: 50px; margin-bottom: 80px;">
    <h2 style="font-family: 'Cinzel'; color: var(--or-africain); margin-bottom: 30px; display: flex; align-items: center; gap: 15px;">
        📜 Journal de Fortune
    </h2>

    <?php if (empty($history)): ?>
        <p style="color: #444; text-align: center; font-style: italic; padding: 50px; background: #0a0a0a; border-radius: 10px; border: 1px dashed #222;">
            Votre livre de comptes est encore vierge. Partez à l'aventure pour gagner vos premières pièces !
        </p>
    <?php else: ?>
        <div style="background: #0d0d0d; border-radius: 12px; border: 1px solid #222; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
            <table style="width: 100%; border-collapse: collapse; color: #ccc; font-size: 0.9em;">
                <thead>
                    <tr style="background: #151515; text-align: left; color: #666; font-size: 0.8em; text-transform: uppercase; letter-spacing: 1px;">
                        <th style="padding: 20px;">Date & Origine</th>
                        <th style="padding: 20px;">Détails de l'Opération</th>
                        <th style="padding: 20px; text-align: center;">Statut</th>
                        <th style="padding: 20px; text-align: right;">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $t): ?>
                        <?php 
                            // LOGIQUE CORRIGÉE : 
                            // Si c'est une recharge, le montant est positif (+). 
                            // Si c'est un achat de pack ou produit, le montant est négatif (-).
                            // On vérifie si merchant_id est présent pour savoir si c'est un achat (dépense)
                            $is_recharge = empty($t['merchant_id']); 
                            
                            $val = $t['amount_hp'];
                            $display_amount = ($val > 0 ? "+ " : "") . number_format($val, 0, '.', ' ');
                            $amount_color = ($val > 0) ? "#2ecc71" : "#e74c3c";
                        ?>
                        <tr style="border-bottom: 1px solid #1a1a1a; transition: 0.3s;" onmouseover="this.style.background='#111'" onmouseout="this.style.background='transparent'">
                            <td style="padding: 20px;">
                                <span style="color: #888; display: block; font-size: 0.85em;"><?= date('d/m/Y', strtotime($t['created_at'])) ?></span>
                                <small style="color: #444;"><?= date('H:i', strtotime($t['created_at'])) ?></small>
                            </td>
                            <td style="padding: 20px;">
                                <span style="font-weight: bold; color: #eee; font-size: 1em;">
                                    <?= !empty($t['shop_name']) ? htmlspecialchars($t['shop_name']) : "Recharge Hobbyverse" ?>
                                </span><br>
                                <small style="color: #666; font-size: 0.75em; text-transform: uppercase; letter-spacing: 0.5px;">
                                    Réf: <?= !empty($t['p_code']) ? $t['p_code'] : 'TRX-' . $t['t_id'] ?>
                                </small>
                            </td>
                            <td style="padding: 20px; text-align: center;">
                                <?php if(!empty($t['delivery_status'])): ?>
                                    <?php 
                                        $status_color = "#e67e22"; // pending
                                        $status_text = "EN ATTENTE";
                                        if($t['delivery_status'] == 'shipped') { $status_color = "#3498db"; $status_text = "EXPÉDIÉ"; }
                                        if($t['delivery_status'] == 'delivered') { $status_color = "#27ae60"; $status_text = "LIVRÉ"; }
                                    ?>
                                    <span style="font-size: 0.65em; padding: 3px 8px; border-radius: 4px; background: rgba(0,0,0,0.5); border: 1px solid <?= $status_color ?>; color: <?= $status_color ?>; font-weight: bold;">
                                        <?= $status_text ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: #333;">—</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 20px; text-align: right; font-weight: bold; font-family: 'Cinzel'; font-size: 1.1em; color: <?= $amount_color ?>;">
                                <?= $display_amount ?> HP
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div style="margin-top: 40px; text-align: center; display: flex; justify-content: center; gap: 20px;">
        <a href="wallet.php" style="color: #666; text-decoration: none; font-size: 0.8em; border: 1px solid #333; padding: 12px 25px; border-radius: 5px; transition: 0.3s;" onmouseover="this.style.borderColor='var(--or-africain)'; this.style.color='var(--or-africain)'" onmouseout="this.style.borderColor='#333'; this.style.color='#666'">
            ⬅️ MON PORTEFEUILLE
        </a>
        <a href="my_purchases.php" style="color: var(--or-africain); text-decoration: none; font-size: 0.8em; border: 1px solid var(--or-africain); padding: 12px 25px; border-radius: 5px; font-weight: bold; transition: 0.3s; background: rgba(212, 175, 55, 0.05);" onmouseover="this.style.background='var(--or-africain)'; this.style.color='black'" onmouseout="this.style.background='transparent'; this.style.color='var(--or-africain)'">
            📦 SUIVRE MES COLIS
        </a>
    </div>
</div>

<?php include 'views/footer.php'; ?>