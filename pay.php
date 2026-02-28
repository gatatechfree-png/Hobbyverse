<?php
require_once 'config/db.php';
include 'views/header.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$user_id = $_SESSION['user_id'];
$merchant_id = isset($_GET['merchant_id']) ? (int)$_GET['merchant_id'] : 0;

// On récupère le marchand et on vérifie s'il est actif
$stmt = $pdo->prepare("SELECT * FROM merchants WHERE id = ? AND accepts_hp = 1");
$stmt->execute([$merchant_id]);
$merchant = $stmt->fetch();

if (!$merchant) { 
    echo "<div class='container' style='margin-top:100px; text-align:center; color:#fff;'><h2>Accès refusé</h2><p>Ce marchand n'accepte pas encore les HP ou n'existe pas.</p></div>";
    include 'views/footer.php';
    exit; 
}

$error = "";
$success_code = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['amount'])) {
    $amount = (int)$_POST['amount'];
    
    // Protection contre les montants négatifs ou nuls
    if ($amount <= 0) {
        $error = "Le montant doit être supérieur à 0 HP.";
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Vérifier le solde avec verrouillage (FOR UPDATE)
            $stmtBalance = $pdo->prepare("SELECT money FROM users WHERE id = ? FOR UPDATE");
            $stmtBalance->execute([$user_id]);
            $current_balance = $stmtBalance->fetchColumn();

            if ($current_balance >= $amount) {
                // Génération d'un code unique
                $chars = "23456789ABCDEFGHJKLMNPQRSTUVWXYZ";
                $p_code = "";
                for ($i = 0; $i < 6; $i++) { $p_code .= $chars[mt_rand(0, strlen($chars) - 1)]; }
                
                // 2. Débiter immédiatement l'utilisateur
                $updateUser = $pdo->prepare("UPDATE users SET money = money - ? WHERE id = ?");
                $updateUser->execute([$amount, $user_id]);

                // 3. Créer la transaction (Montant négatif car c'est une dépense dans l'historique)
                $ins = $pdo->prepare("INSERT INTO transactions (user_id, merchant_id, amount_hp, p_code, status, delivery_status, description, created_at) VALUES (?, ?, ?, ?, 'pending', 'pending', ?, NOW())");
                
                // On enregistre le montant en NÉGATIF pour ton Journal de Fortune (débit)
                $amount_for_history = -$amount; 
                $description = "Paiement sécurisé généré pour : " . $merchant['name'];
                
                $ins->execute([$user_id, $merchant_id, $amount_for_history, $p_code, $description]);
                
                $pdo->commit();
                $success_code = $p_code;
            } else {
                $pdo->rollBack();
                $error = "Solde insuffisant. Il vous manque " . ($amount - $current_balance) . " HP.";
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $error = "Une erreur technique est survenue. L'or est resté dans votre coffre.";
        }
    }
}
?>

<div class="container" style="max-width: 500px; text-align: center; margin-top: 50px; padding-bottom: 100px;">
    <div style="background: #0d0d0d; padding: 30px; border-radius: 20px; border: 1px solid var(--or-africain); box-shadow: 0 15px 40px rgba(0,0,0,0.8);">
        
        <div style="margin-bottom: 20px;">
            <img src="uploads/merchants/<?= htmlspecialchars($merchant['logo_path']) ?>" onerror="this.src='assets/img/default_shop.jpg'" style="width: 70px; height: 70px; border-radius: 50%; border: 2px solid var(--or-africain); object-fit: cover;">
        </div>

        <h2 style="font-family: 'Cinzel'; color: var(--or-africain); margin-bottom: 5px;">PAIEMENT SÉCURISÉ</h2>
        <p style="color: #888; font-size: 0.9em;">Destinataire : <span style="color: #fff; font-weight: bold;"><?= htmlspecialchars($merchant['name']) ?></span></p>

        <?php if ($success_code): ?>
            <div style="background: rgba(39, 174, 96, 0.05); border: 2px dashed #27ae60; padding: 30px; border-radius: 15px; margin: 25px 0; position: relative;">
                <p style="color: #27ae60; font-weight: bold; font-size: 0.8em; text-transform: uppercase; letter-spacing: 1px;">Code de retrait à fournir :</p>
                <h1 style="font-size: 3.5em; letter-spacing: 8px; color: #fff; margin: 15px 0; font-family: 'monospace';"><?= $success_code ?></h1>
                <div style="font-size: 0.8em; color: #666; line-height: 1.4;">
                    Scellez cette transaction en donnant ce code au marchand.<br>
                    <strong>L'argent est actuellement en séquestre.</strong>
                </div>
            </div>
            
            <a href="history.php" style="display: block; background: #1a1a1a; color: #fff; text-decoration: none; padding: 15px; border-radius: 10px; font-weight: bold; font-size: 0.9em; transition: 0.3s; border: 1px solid #333;" onmouseover="this.style.borderColor='var(--or-africain)'">
                VOIR MON HISTORIQUE
            </a>
            <p style="margin-top: 15px;"><a href="index.php" style="color: #444; text-decoration: none; font-size: 0.8em;">Retour à l'accueil</a></p>

        <?php else: ?>
            <form method="POST" style="margin-top: 30px;">
                <div style="margin-bottom: 25px;">
                    <label style="display: block; color: #666; margin-bottom: 12px; font-size: 0.8em; text-transform: uppercase;">Montant du Trésor (HP)</label>
                    <div style="position: relative;">
                        <input type="number" name="amount" required min="1" placeholder="0" style="width: 100%; background: #000; border: 1px solid #222; color: var(--or-africain); font-size: 2.5em; text-align: center; padding: 15px; border-radius: 12px; outline: none; border-bottom: 3px solid var(--or-africain); font-family: 'Cinzel';">
                        <span style="position: absolute; right: 20px; top: 50%; transform: translateY(-50%); color: #3498db; font-weight: bold;">HP</span>
                    </div>
                    <?php if($error): ?> 
                        <p style="color: #e74c3c; font-size: 0.85em; margin-top: 10px; background: rgba(231, 76, 60, 0.1); padding: 8px; border-radius: 5px;">⚠️ <?= $error ?></p> 
                    <?php endif; ?>
                </div>

                <div style="background: rgba(212, 175, 55, 0.05); padding: 15px; border-radius: 10px; margin-bottom: 25px; border: 1px solid rgba(212,175,55,0.1);">
                    <p style="color: #666; font-size: 0.75em; margin: 0; line-height: 1.5;">
                        🛡️ <strong>Séquestre Hobbyverse</strong> : L'argent est retiré de votre compte mais ne sera versé au marchand qu'une fois le code validé.
                    </p>
                </div>

                <button type="submit" style="width: 100%; background: var(--or-africain); color: black; border: none; padding: 18px; border-radius: 12px; font-weight: bold; font-family: 'Cinzel'; cursor: pointer; font-size: 1em; transition: 0.3s; box-shadow: 0 5px 15px rgba(212,175,55,0.2);" onmouseover="this.style.background='#fff';">
                    SCELLER LE PAIEMENT
                </button>
            </form>
            
            <p style="margin-top: 25px;">
                <a href="merchants.php" style="color: #444; text-decoration: none; font-size: 0.8em; transition: 0.3s;" onmouseover="this.style.color='#666'">← Choisir un autre marchand</a>
            </p>
        <?php endif; ?>
    </div>
</div>

<?php include 'views/footer.php'; ?>