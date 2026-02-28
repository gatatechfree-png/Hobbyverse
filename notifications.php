<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$user_id = $_SESSION['user_id'];

// 1. Marquer comme lues (uniquement celles qui ne le sont pas)
$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0")->execute([$user_id]);

// 2. Récupérer les notifications avec une limite de 50
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

include 'views/header.php';
?>

<div style="max-width: 800px; margin: 40px auto; padding: 0 20px; min-height: 70vh;">
    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--or-africain, #d4af37); padding-bottom: 15px; margin-bottom: 30px;">
        <h2 style="font-family: 'Cinzel'; color: var(--or-africain, #d4af37); margin: 0; display: flex; align-items: center; gap: 15px;">
            <span style="font-size: 1.2em;">📯</span> Notifications
        </h2>
        <?php if (!empty($notifications)): ?>
            <a href="actions/delete_notif.php?action=clear_all" 
               onclick="return confirm('Voulez-vous vider tous vos parchemins de notifications ?')"
               style="text-decoration: none; color: #666; font-size: 0.7em; font-weight: bold; border: 1px solid #333; padding: 8px 15px; border-radius: 4px; transition: 0.3s; text-transform: uppercase; letter-spacing: 1px;">
                🗑️ Tout effacer
            </a>
        <?php endif; ?>
    </div>

    <?php if (empty($notifications)): ?>
        <div style="text-align: center; padding: 80px 20px; background: #0a0a0a; border-radius: 15px; border: 1px dashed #222;">
            <p style="color: #444; margin: 0; font-style: italic; font-family: 'Cinzel';">Le silence règne dans vos quartiers. Aucune nouvelle pour le moment.</p>
        </div>
    <?php else: ?>
        <?php foreach ($notifications as $n): 
            // Système d'icônes intelligent
            $icon = "📢";
            $type = $n['type'] ?? '';
            $msg = $n['message'];

            if($type === 'alliance' || strpos($msg, 'allié') !== false) { $icon = "🤝"; $type = 'alliance'; }
            elseif($type === 'shipping' || strpos($msg, 'expédié') !== false) $icon = "📦";
            elseif($type === 'withdrawal' || strpos($msg, 'retrait') !== false) $icon = "💰";
            elseif(strpos($msg, 'badge') !== false) $icon = "🎖️";
            elseif(strpos($msg, 'message') !== false) $icon = "✉️";
            elseif(strpos($msg, 'XP') !== false) $icon = "✨";
            elseif(strpos($msg, 'Code :') !== false) $icon = "🎫"; // Pour ton inventaire shop
            elseif(strpos($msg, 'comment') !== false || strpos($msg, 'avis') !== false) $icon = "💬";
        ?>
            <div class="notif-card" style="position: relative; display: flex; flex-direction: column; background: <?php echo $n['is_read'] ? '#0d0d0d' : '#141414'; ?>; border-left: 4px solid <?php echo $n['is_read'] ? '#222' : 'var(--or-africain, #d4af37)'; ?>; margin-bottom: 12px; padding: 20px; border-radius: 8px; transition: 0.3s; border-top: 1px solid #1a1a1a; border-right: 1px solid #1a1a1a; border-bottom: 1px solid #1a1a1a;">
                
                <a href="actions/delete_notif.php?id=<?php echo $n['id']; ?>" 
                   style="position: absolute; top: 12px; right: 12px; text-decoration: none; color: #333; font-size: 1.3rem; transition: 0.3s; line-height: 1;"
                   onmouseover="this.style.color='#e74c3c'"
                   onmouseout="this.style.color='#333'">
                    &times;
                </a>

                <div style="display: flex; align-items: center; gap: 20px;">
                    <div style="font-size: 1.8rem; min-width: 50px; text-align: center; filter: drop-shadow(0 0 5px rgba(0,0,0,0.5));">
                        <?php echo $icon; ?>
                    </div>
                    
                    <div style="flex: 1; padding-right: 25px;">
                        <p style="margin: 0 0 8px 0; color: #ddd; line-height: 1.5; font-size: 0.95em;">
                            <?php echo htmlspecialchars($msg); ?>
                        </p>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <small style="color: #444; font-weight: bold; text-transform: uppercase; font-size: 0.7em; letter-spacing: 1px;">
                                🕒 <?php echo date('d M • H:i', strtotime($n['created_at'])); ?>
                            </small>
                            <?php if(!$n['is_read']): ?>
                                <span style="width: 6px; height: 6px; background: var(--or-africain, #d4af37); border-radius: 50%;"></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($n['link']) && $type !== 'alliance'): ?>
                        <a href="<?php echo htmlspecialchars($n['link']); ?>" class="btn-voir">
                            DÉCOUVRIR
                        </a>
                    <?php endif; ?>
                </div>

                <?php if ($type === 'alliance'): 
                    $sender_id = intval($n['sender_id'] ?? 0);
                    $notif_id = $n['id']; 
                ?>
                    <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #222; display: flex; align-items: center; gap: 15px;">
                        <?php if ($sender_id > 0): ?>
                            <a href="actions/alliance_confirm.php?action=accept&from=<?php echo $sender_id; ?>&notif_id=<?php echo $notif_id; ?>" 
                               style="background: var(--or-africain, #d4af37); color: black; padding: 10px 20px; border-radius: 4px; text-decoration: none; font-weight: bold; font-size: 0.75em; text-transform: uppercase;">
                                Sceller l'Alliance
                            </a>
                            <a href="actions/alliance_confirm.php?action=decline&from=<?php echo $sender_id; ?>&notif_id=<?php echo $notif_id; ?>" 
                               style="color: #666; font-size: 0.75em; text-decoration: none; font-weight: bold; text-transform: uppercase;">
                                Décliner
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<style>
    .notif-card:hover {
        transform: translateX(8px);
        background: #181818 !important;
        border-color: #333 !important;
        box-shadow: -5px 5px 15px rgba(0,0,0,0.3);
    }
    .btn-voir {
        background: rgba(212, 175, 55, 0.05); 
        color: var(--or-africain, #d4af37); 
        text-decoration: none; 
        padding: 8px 16px; 
        border-radius: 4px; 
        font-weight: bold; 
        font-size: 0.7em; 
        border: 1px solid rgba(212, 175, 55, 0.2); 
        transition: 0.3s;
        letter-spacing: 1px;
    }
    .btn-voir:hover {
        background: var(--or-africain, #d4af37); 
        color: black;
        box-shadow: 0 0 10px rgba(212, 175, 55, 0.3);
    }
</style>

<?php include 'views/footer.php'; ?>