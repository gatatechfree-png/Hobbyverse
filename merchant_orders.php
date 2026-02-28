<?php
require_once 'config/db.php';
include 'views/header.php';

// Sécurité : Vérification de connexion
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// On récupère la boutique associée à cet utilisateur
$stmt = $pdo->prepare("SELECT id, name FROM merchants WHERE user_id = ?");
$stmt->execute([$user_id]);
$merchant = $stmt->fetch();

if (!$merchant) {
    echo "<div class='container' style='margin-top:100px; text-align:center; color:#fff;'>
            <h2>Accès réservé</h2>
            <p>Vous n'êtes pas enregistré comme marchand sur la plateforme.</p>
          </div>";
    include 'views/footer.php';
    exit;
}

$merchant_id = $merchant['id'];

// --- LOGIQUE : MARQUER COMME ENVOYÉ ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_shipped'])) {
    $t_id = (int)$_POST['transaction_id'];
    $tracking = htmlspecialchars(trim($_POST['tracking_info']));
    
    // Sécurité : On vérifie que la transaction appartient bien à ce marchand
    $check = $pdo->prepare("SELECT user_id FROM transactions WHERE id = ? AND merchant_id = ?");
    $check->execute([$t_id, $merchant_id]);
    $u_id = $check->fetchColumn();

    if ($u_id) {
        $update = $pdo->prepare("UPDATE transactions SET delivery_status = 'shipped', tracking_info = ? WHERE id = ?");
        $update->execute([$tracking, $t_id]);
        
        // Notification pour le client
        $msg = "🚀 Votre commande chez " . $merchant['name'] . " a été expédiée ! Suivi : " . $tracking;
        $pdo->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'shipping')")
            ->execute([$u_id, $msg]);
            
        echo "<script>alert('Expédition confirmée !'); window.location='merchant_orders.php';</script>";
    }
}

// --- RÉCUPÉRATION DES COMMANDES ---
// On prend les transactions où le montant est négatif (débit client) pour afficher le montant brut
$stmt = $pdo->prepare("
    SELECT t.*, u.username, u.email 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.merchant_id = ? 
    ORDER BY t.created_at DESC
");
$stmt->execute([$merchant_id]);
$orders = $stmt->fetchAll();
?>

<div class="container" style="margin-top: 50px; margin-bottom: 100px;">
    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #1a1a1a; padding-bottom: 15px;">
        <h2 style="font-family: 'Cinzel'; color: var(--or-africain); margin: 0;">📦 GESTION DES COMMANDES</h2>
        <div style="text-align: right;">
            <small style="color: #555;">Boutique :</small>
            <div style="color: #fff; font-weight: bold;"><?= htmlspecialchars($merchant['name']) ?></div>
        </div>
    </div>

    <div style="margin-top: 30px; display: flex; flex-direction: column; gap: 20px;">
        <?php if($orders): ?>
            <?php foreach ($orders as $o): ?>
                <div style="background: #0d0d0d; border: 1px solid #1a1a1a; padding: 25px; border-radius: 12px; transition: 0.3s;" onmouseover="this.style.borderColor='#333'">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <div>
                            <span style="color: #444; font-size: 0.75em; text-transform: uppercase; letter-spacing: 1px;">Commande #<?= $o['id'] ?></span>
                            <h4 style="margin: 5px 0; color: #fff; font-family: 'Cinzel';">Client : <?= htmlspecialchars($o['username']) ?></h4>
                            <p style="color: #666; font-size: 0.85em; margin-bottom: 5px;"><?= $o['email'] ?></p>
                            <p style="color: var(--or-africain); font-weight: 800; font-size: 1.2em;"><?= number_format(abs($o['amount_hp']), 0, '.', ' ') ?> HP</p>
                        </div>
                        
                        <div style="text-align: right;">
                            <?php if ($o['delivery_status'] === 'pending'): ?>
                                <span style="background: rgba(230, 126, 34, 0.1); color: #e67e22; padding: 6px 15px; border-radius: 5px; font-size: 0.75em; border: 1px solid #e67e22; font-weight: bold;">⏳ À EXPÉDIER</span>
                            <?php elseif ($o['delivery_status'] === 'shipped'): ?>
                                <span style="background: rgba(52, 152, 219, 0.1); color: #3498db; padding: 6px 15px; border-radius: 5px; font-size: 0.75em; border: 1px solid #3498db; font-weight: bold;">🚚 EN ROUTE</span>
                            <?php else: ?>
                                <span style="background: rgba(46, 204, 113, 0.1); color: #2ecc71; padding: 6px 15px; border-radius: 5px; font-size: 0.75em; border: 1px solid #2ecc71; font-weight: bold;">✅ LIVRÉ</span>
                            <?php endif; ?>
                            <div style="margin-top: 10px; color: #444; font-size: 0.75em;">
                                <?= date('d/m/Y H:i', strtotime($o['created_at'])) ?>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #111;">
                        <?php if ($o['delivery_status'] === 'pending'): ?>
                            <form method="POST" style="display: flex; gap: 10px;">
                                <input type="hidden" name="transaction_id" value="<?= $o['id'] ?>">
                                <input type="text" name="tracking_info" placeholder="Infos de livraison (ex: Colis envoyé par GP, Reçu #...)" required 
                                       style="flex-grow: 1; background: #000; border: 1px solid #222; color: #fff; padding: 12px; border-radius: 8px; outline: none; transition: 0.3s;"
                                       onfocus="this.style.borderColor='var(--or-africain)'">
                                <button type="submit" name="mark_shipped" style="background: var(--or-africain); color: #000; border: none; padding: 0 25px; font-weight: bold; border-radius: 8px; cursor: pointer; font-family: 'Cinzel';">
                                    EXPÉDIER
                                </button>
                            </form>
                        <?php else: ?>
                            <div style="background: #050505; padding: 15px; border-radius: 8px; border-left: 3px solid #333;">
                                <small style="color: #444; display: block; margin-bottom: 5px; text-transform: uppercase;">Informations de suivi transmises :</small>
                                <span style="color: #aaa; font-size: 0.9em;"><?= htmlspecialchars($o['tracking_info']) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="text-align: center; padding: 100px; background: #0d0d0d; border-radius: 20px; border: 1px dashed #222;">
                <p style="color: #444; font-family: 'Cinzel'; font-size: 1.2em;">Aucune commande pour le moment.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'views/footer.php'; ?>