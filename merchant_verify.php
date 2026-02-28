<?php
require_once 'config/db.php';
include 'views/header.php';

// Sécurité : Seul un admin ou un marchand connecté peut valider un code
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['p_code'])) {
    // Nettoyage rigoureux du code
    $code = strtoupper(substr(preg_replace('/[^A-Z0-9]/', '', $_POST['p_code']), 0, 6));
    
    // 1. Trouver la transaction PENDING avec les infos marchand
    $stmt = $pdo->prepare("
        SELECT t.*, m.name as merchant_name, m.id as m_id 
        FROM transactions t 
        JOIN merchants m ON t.merchant_id = m.id 
        WHERE t.p_code = ? AND t.status = 'pending'
    ");
    $stmt->execute([$code]);
    $t = $stmt->fetch();

    if ($t) {
        try {
            $pdo->beginTransaction();

            // 2. Marquer la transaction comme complétée et livrée
            $updateTrans = $pdo->prepare("UPDATE transactions SET status = 'completed', delivery_status = 'delivered' WHERE id = ?");
            $updateTrans->execute([$t['id']]);

            // 3. CRUCIAL : Transférer les HP sur la balance du marchand
            // On utilise abs() car dans pay.php on a enregistré le montant en négatif (-X HP)
            $real_amount = abs($t['amount_hp']);
            
            $updateMerchant = $pdo->prepare("UPDATE merchants SET balance = balance + ? WHERE id = ?");
            $updateMerchant->execute([$real_amount, $t['m_id']]);

            // 4. Notification pour l'utilisateur
            $notifMsg = "✅ Paiement confirmé ! Votre code " . $code . " a été validé par " . $t['merchant_name'] . " (" . number_format($real_amount) . " HP).";
            $insNotif = $pdo->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'payment')");
            $insNotif->execute([$t['user_id'], $notifMsg]);

            $pdo->commit();
            
            $msg = "<div style='background: rgba(46, 204, 113, 0.1); border: 1px solid #2ecc71; color: #2ecc71; padding: 15px; border-radius: 10px; margin-bottom: 20px;'>
                        ✅ <strong>Encaissement Réussi !</strong><br>
                        Le montant de <strong>" . number_format($real_amount) . " HP</strong> a été ajouté à votre balance marchand.
                    </div>";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $msg = "<div style='background: rgba(231, 76, 60, 0.1); border: 1px solid #e74c3c; color: #e74c3c; padding: 15px; border-radius: 10px; margin-bottom: 20px;'>❌ Erreur critique : Impossible de valider le transfert.</div>";
        }
    } else {
        $msg = "<div style='background: rgba(231, 76, 60, 0.1); border: 1px solid #e74c3c; color: #e74c3c; padding: 15px; border-radius: 10px; margin-bottom: 20px;'>
                    ❌ <strong>Code Invalide :</strong> Le code est incorrect, a déjà été utilisé ou la transaction a été annulée.
                </div>";
    }
}
?>

<div class="container" style="max-width: 500px; text-align: center; margin-top: 50px; padding-bottom: 100px;">
    <div style="background: #0d0d0d; padding: 40px; border-radius: 20px; border: 1px solid #222; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
        <h2 style="font-family: 'Cinzel'; color: var(--or-africain); margin-bottom: 10px;">VALIDATION MARCHAND</h2>
        <p style="color: #666; font-size: 0.85em; margin-bottom: 30px; line-height: 1.4;">
            Entrez le code de 6 caractères fourni par le client pour libérer les fonds.
        </p>
        
        <?= $msg ?>
        
        <form method="POST" style="margin-top: 10px;">
            <div style="margin-bottom: 25px;">
                <label style="display:block; color:#444; font-size:0.7em; margin-bottom:10px; text-transform:uppercase; letter-spacing:1px;">Code de retrait client</label>
                <input type="text" name="p_code" placeholder="------" maxlength="6" required autocomplete="off"
                       style="width: 100%; background: #000; border: 2px solid #222; color: var(--or-africain); padding: 20px; font-size: 2.5em; text-align: center; border-radius: 12px; text-transform: uppercase; font-family: 'monospace'; letter-spacing: 8px; outline: none; transition: 0.3s;"
                       onfocus="this.style.borderColor='var(--or-africain)';"
                       onblur="this.style.borderColor='#222'">
            </div>
            
            <button type="submit" style="width: 100%; background: var(--or-africain); color: #000; border: none; padding: 18px; font-weight: 900; cursor: pointer; border-radius: 10px; font-family: 'Cinzel'; text-transform: uppercase; letter-spacing: 1px; transition: 0.3s;">
                VALIDER LA TRANSACTION
            </button>
        </form>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #1a1a1a; display: flex; justify-content: space-between; align-items: center;">
            <a href="index.php" style="color: #444; text-decoration: none; font-size: 0.75em; text-transform: uppercase;">Accueil</a>
            <a href="admin_merchants.php" style="color: #444; text-decoration: none; font-size: 0.75em; text-transform: uppercase; border: 1px solid #222; padding: 5px 10px; border-radius: 4px;">Gestion</a>
        </div>
    </div>
</div>

<?php include 'views/footer.php'; ?>