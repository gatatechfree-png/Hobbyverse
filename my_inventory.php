<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$user_id = $_SESSION['user_id'];

// Récupération des coupons via les notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND message LIKE '%Code :%' ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$myCoupons = $stmt->fetchAll();

include 'views/header.php';
?>

<div class="container" style="max-width: 800px; margin: 50px auto; padding: 0 20px;">
    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 30px;">
        <h1 style="font-family: 'Cinzel'; color: #fff; margin: 0; font-size: 2em;">🎒 MON INVENTAIRE</h1>
        <div style="flex-grow: 1; height: 2px; background: linear-gradient(to right, #3498db, transparent);"></div>
    </div>
    
    <div style="display: grid; gap: 20px;">
        <?php if (empty($myCoupons)): ?>
            <div style="text-align: center; padding: 60px; background: #0d0d0d; border-radius: 20px; border: 1px dashed #333;">
                <p style="color: #666; font-size: 1.1em;">Ton sac est vide pour le moment...</p>
                <a href="shop.php" style="display: inline-block; margin-top: 15px; color: #3498db; text-decoration: none; font-weight: bold; border: 1px solid #3498db; padding: 10px 25px; border-radius: 5px; transition: 0.3s;" onmouseover="this.style.background='#3498db'; this.style.color='#fff';" onmouseout="this.style.background='transparent'; this.style.color='#3498db';">
                    Aller au Shop
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($myCoupons as $notif): 
                // Extraction intelligente du code pour le bouton copier
                preg_match('/Code\s*:\s*([A-Z0-0\-_]+)/i', $notif['message'], $matches);
                $cleanCode = $matches[1] ?? "";
            ?>
                <div style="background: #0d0d0d; border: 1px solid #1a1a1a; padding: 25px; border-radius: 15px; display: flex; justify-content: space-between; align-items: center; transition: 0.3s;" onmouseover="this.style.borderColor='#3498db'">
                    <div style="flex-grow: 1;">
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                            <span style="background: rgba(52, 152, 219, 0.2); color: #3498db; font-size: 0.7em; padding: 4px 10px; border-radius: 4px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">Coupon</span>
                            <small style="color: #444;"><?= date('d/m/Y à H:i', strtotime($notif['created_at'])) ?></small>
                        </div>
                        
                        <div style="color: #eee; font-size: 1.05em; line-height: 1.5;">
                            <?= htmlspecialchars($notif['message']) ?>
                        </div>
                    </div>

                    <?php if($cleanCode): ?>
                    <div style="margin-left: 20px;">
                        <button onclick="copyToClipboard('<?= $cleanCode ?>', this)" 
                                style="background: #1a1a1a; color: #fff; border: 1px solid #333; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-weight: bold; font-family: 'Cinzel'; transition: 0.3s; white-space: nowrap;">
                            COPIER LE CODE
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function copyToClipboard(text, btn) {
    navigator.clipboard.writeText(text).then(() => {
        const originalText = btn.innerText;
        btn.innerText = "COPIÉ !";
        btn.style.background = "#27ae60";
        btn.style.borderColor = "#27ae60";
        
        setTimeout(() => {
            btn.innerText = originalText;
            btn.style.background = "#1a1a1a";
            btn.style.borderColor = "#333";
        }, 2000);
    });
}
</script>

<?php include 'views/footer.php'; ?>