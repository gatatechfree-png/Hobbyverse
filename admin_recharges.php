<?php
require_once 'config/db.php';
include 'views/header.php';

// Sécurité : Uniquement pour le Super Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') { 
    header("Location: index.php"); 
    exit; 
}

$message_ui = "";

// LOGIQUE DE VALIDATION (APPROUVER)
if (isset($_GET['approve'])) {
    $req_id = (int)$_GET['approve'];
    
    // On récupère la requête avec un verrou pour éviter les doubles clics
    $stmt = $pdo->prepare("SELECT * FROM recharge_requests WHERE id = ? AND status = 'pending'");
    $stmt->execute([$req_id]);
    $req = $stmt->fetch();

    if ($req) {
        try {
            $pdo->beginTransaction();
            
            // 1. Créditer l'utilisateur
            $updateMoney = $pdo->prepare("UPDATE users SET money = money + ? WHERE id = ?");
            $updateMoney->execute([$req['amount_hp'], $req['user_id']]);
            
            // 2. Marquer la requête comme complétée
            $updateReq = $pdo->prepare("UPDATE recharge_requests SET status = 'completed' WHERE id = ?");
            $updateReq->execute([$req_id]);
            
            // 3. Notification officielle
            $notif = "✅ Votre recharge de " . number_format($req['amount_hp'], 0, '.', ' ') . " HP a été validée. Merci de votre confiance !";
            $pdo->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'system')")
                ->execute([$req['user_id'], $notif]);
            
            $pdo->commit();
            $message_ui = "success_approved";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message_ui = "error";
        }
    }
}

// LOGIQUE DE REJET (REFUSER)
if (isset($_GET['reject'])) {
    $req_id = (int)$_GET['reject'];
    $pdo->prepare("UPDATE recharge_requests SET status = 'rejected' WHERE id = ? AND status = 'pending'")
        ->execute([$req_id]);
    $message_ui = "success_rejected";
}

// Récupération des demandes en attente
$requests = $pdo->query("
    SELECT r.*, u.username 
    FROM recharge_requests r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.status = 'pending' 
    ORDER BY r.created_at DESC
")->fetchAll();
?>

<div class="container" style="margin-top: 50px; margin-bottom: 100px; max-width: 900px;">
    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #1a1a1a; padding-bottom: 20px; margin-bottom: 30px;">
        <h2 style="font-family: 'Cinzel'; color: var(--or-africain); margin: 0;">
            🛡️ VALIDATION DES PAIEMENTS
        </h2>
        <span style="background: #1a1a1a; color: #666; padding: 5px 15px; border-radius: 20px; font-size: 0.8em;">
            <?= count($requests) ?> demande(s) en attente
        </span>
    </div>

    <?php if($message_ui === "success_approved"): ?>
        <div style="background: rgba(46, 204, 113, 0.1); color: #2ecc71; padding: 15px; border-radius: 8px; border: 1px solid #2ecc71; margin-bottom: 20px; font-size: 0.9em;">
            ✅ Paiement validé et HP transférés avec succès.
        </div>
    <?php elseif($message_ui === "success_rejected"): ?>
        <div style="background: rgba(231, 76, 60, 0.1); color: #e74c3c; padding: 15px; border-radius: 8px; border: 1px solid #e74c3c; margin-bottom: 20px; font-size: 0.9em;">
            ❌ La demande a été rejetée.
        </div>
    <?php endif; ?>
    
    <div style="display: flex; flex-direction: column; gap: 15px;">
        <?php if($requests): ?>
            <?php foreach($requests as $r): ?>
            <div style="background: #0d0d0d; border: 1px solid #1a1a1a; border-radius: 12px; padding: 20px; display: flex; justify-content: space-between; align-items: center; transition: 0.3s;" onmouseover="this.style.borderColor='var(--or-africain)'" onmouseout="this.style.borderColor='#1a1a1a'">
                
                <div style="display: flex; align-items: center; gap: 20px;">
                    <div style="text-align: center;">
                        <a href="uploads/proofs/<?= $r['proof_img'] ?>" target="_blank">
                            <img src="uploads/proofs/<?= $r['proof_img'] ?>" style="width: 70px; height: 70px; object-fit: cover; border-radius: 10px; border: 2px solid #222; transition: 0.3s;" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'">
                        </a>
                        <div style="color: #3498db; font-size: 0.65em; margin-top: 5px; text-transform: uppercase; font-weight: bold;">Cliquer pour voir</div>
                    </div>

                    <div>
                        <div style="font-size: 1.2em; color: #fff; font-family: 'Cinzel';"><?= htmlspecialchars($r['username']) ?></div>
                        <div style="color: var(--or-africain); font-weight: 800; font-size: 1.1em; margin: 3px 0;">
                            <?= number_format($r['amount_hp'], 0, '.', ' ') ?> HP
                        </div>
                        <div style="color: #555; font-size: 0.8em;">
                            Montant reçu : <span style="color: #bbb;"><?= number_format($r['price_real'], 0, '.', ' ') ?> MRU/CFA</span><br>
                            Date : <?= date('d/m/Y H:i', strtotime($r['created_at'])) ?>
                        </div>
                    </div>
                </div>

                <div style="display: flex; gap: 10px;">
                    <a href="?approve=<?= $r['id'] ?>" 
                       onclick="return confirm('Confirmez-vous avoir reçu les fonds sur votre compte mobile ?')"
                       style="background: #27ae60; color: white; padding: 12px 20px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 0.85em; text-transform: uppercase; letter-spacing: 1px;">
                        Approuver
                    </a>
                    
                    <a href="?reject=<?= $r['id'] ?>" 
                       onclick="return confirm('Voulez-vous vraiment rejeter ce reçu ?')"
                       style="background: transparent; color: #c0392b; padding: 12px 20px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 0.85em; border: 1px solid #c0392b; text-transform: uppercase; letter-spacing: 1px;">
                        Rejeter
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="text-align: center; padding: 80px 20px; background: #0d0d0d; border-radius: 15px; border: 1px dashed #222;">
                <div style="font-size: 3em; opacity: 0.2; margin-bottom: 15px;">🏦</div>
                <p style="color: #444; font-family: 'Cinzel'; letter-spacing: 1px;">Le coffre est à jour. Aucune demande en attente.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'views/footer.php'; ?>