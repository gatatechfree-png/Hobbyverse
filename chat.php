<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$user_id = $_SESSION['user_id'];
$contact_id = isset($_GET['id']) ? $_GET['id'] : null;

if (!$contact_id) { header("Location: index.php"); exit(); }

// --- FONCTION AVATAR RÉUTILISABLE (IDENTITÉ VISUELLE DU VERSE) ---
function renderGataAvatar($id, $username, $size = 40) {
    $hash = md5($id . "gata_salt"); 
    $color = "#" . substr($hash, 0, 6); 
    $cells = str_split(substr($hash, 6, 9)); 
    $initial = strtoupper(substr($username, 0, 1));

    $html = '<div title="'.$username.'" style="position: relative; width: '.$size.'px; height: '.$size.'px; border-radius: 50%; border: 2px solid var(--or-africain); overflow: hidden; background: #000; flex-shrink: 0;">';
    $html .= '<div style="display: grid; grid-template-columns: repeat(3, 1fr); width: 100%; height: 100%; opacity: 0.5;">';
    foreach ($cells as $char) {
        $op = (ord($char) % 2 == 0) ? '1' : '0.1';
        $html .= '<div style="background: '.$color.'; opacity: '.$op.';"></div>';
    }
    $html .= '</div>';
    $html .= '<div style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-family: \'Cinzel\'; font-size: '.($size/2.2).'px; color: white; text-shadow: 1px 1px 5px #000; z-index: 2;">'.$initial.'</div>';
    $html .= '</div>';
    return $html;
}

// 1. Envoyer un message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['msg'])) {
    $msg = htmlspecialchars($_POST['msg']);
    $pdo->prepare("INSERT INTO private_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)")
        ->execute([$user_id, $contact_id, $msg]);
    header("Location: chat.php?id=".$contact_id); exit();
}

// 2. Récupérer les messages
$stmt = $pdo->prepare("
    SELECT * FROM private_messages 
    WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) 
    ORDER BY created_at ASC
");
$stmt->execute([$user_id, $contact_id, $contact_id, $user_id]);
$messages = $stmt->fetchAll();

// 3. Infos du contact & moi-même
$u = $pdo->prepare("SELECT id, username FROM users WHERE id IN (?, ?)");
$u->execute([$contact_id, $user_id]);
$users_info = $u->fetchAll(PDO::FETCH_UNIQUE);

$contact_name = $users_info[$contact_id]['username'];

include 'views/header.php';
?>

<div class="container" style="max-width: 800px; margin: 20px auto;">
    
    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
        <?= renderGataAvatar($contact_id, $contact_name, 50); ?>
        <h3 style="color: var(--or-africain); font-family: 'Cinzel'; margin: 0; letter-spacing: 2px;">
            Canal Privé : <?= htmlspecialchars($contact_name); ?>
        </h3>
    </div>

    <div style="background: #0d0d0d; border-radius: 15px; padding: 25px; height: 500px; overflow-y: auto; margin-bottom: 20px; border: 1px solid #1a1a1a; box-shadow: inset 0 0 20px rgba(0,0,0,0.8);">
        <?php foreach($messages as $m): 
            $isMe = ($m['sender_id'] == $user_id);
            $current_sender_name = $isMe ? $_SESSION['username'] : $contact_name;
        ?>
            <div style="display: flex; gap: 12px; flex-direction: <?= $isMe ? 'row-reverse' : 'row'; ?>; margin-bottom: 20px; align-items: flex-end;">
                
                <?= renderGataAvatar($m['sender_id'], $current_sender_name, 35); ?>

                <div style="max-width: 70%; position: relative;">
                    <div style="padding: 12px 18px; border-radius: <?= $isMe ? '15px 15px 2px 15px' : '15px 15px 15px 2px'; ?>; 
                                background: <?= $isMe ? 'var(--or-africain)' : '#1a1a1a'; ?>; 
                                color: <?= $isMe ? 'black' : 'white'; ?>;
                                border: <?= $isMe ? 'none' : '1px solid #333'; ?>;
                                box-shadow: 0 4px 15px rgba(0,0,0,0.3);">
                        
                        <div style="font-size: 0.95em; line-height: 1.4;">
                            <?= nl2br(htmlspecialchars($m['message'])); ?>
                        </div>
                        
                        <div style="font-size: 0.6em; margin-top: 8px; opacity: 0.6; text-align: right; font-weight: bold;">
                            <?= date('H:i', strtotime($m['created_at'])); ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <form method="POST" style="display: flex; gap: 10px; background: #1a1a1a; padding: 15px; border-radius: 10px; border: 1px solid #333;">
        <input type="text" name="msg" placeholder="Transmettre un message crypté..." required 
               style="flex: 1; background: #000; border: 1px solid #444; color: white; padding: 12px; border-radius: 5px; outline: none; transition: 0.3s;"
               onfocus="this.style.borderColor='var(--or-africain)'" onblur="this.style.borderColor='#444'">
        
        <button type="submit" style="background: var(--or-africain); border: none; padding: 0 30px; font-weight: 900; font-family: 'Cinzel'; border-radius: 5px; cursor: pointer; transition: 0.3s; color: black;">
            ENVOYER
        </button>
    </form>

</div>

<script>
    // Auto-scroll vers le bas
    const chatBox = document.querySelector('div[style*="overflow-y: auto"]');
    chatBox.scrollTop = chatBox.scrollHeight;
</script>

</body>
</html>