<?php
require_once 'config/db.php';
@include_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$my_id = $_SESSION['user_id'];
$contact_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['to']) ? (int)$_GET['to'] : null);

// --- LOGIQUE : MARQUER COMME LU ---
if ($contact_id) {
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND is_read = 0")
        ->execute([$my_id, $contact_id]);
}

// --- LOGIQUE D'UPLOAD ET ENVOI ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_msg'])) {
    $msg = trim($_POST['message']);
    $receiver_id = (int)$_POST['receiver_id'];
    $file_path = null;

    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'zip', 'rar', 'mp4', 'mp3'];
        $ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_name = "MEDIA_" . time() . "_" . uniqid() . "." . $ext;
            $upload_dir = 'uploads/messages/';
            if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }
            
            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_dir . $new_name)) {
                $file_path = $upload_dir . $new_name;
            }
        }
    }

    if (!empty($msg) || $file_path) {
        $ins = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, file_path, created_at) VALUES (?, ?, ?, ?, NOW())");
        $ins->execute([$my_id, $receiver_id, $msg, $file_path]);
        header("Location: messages.php?id=" . $receiver_id);
        exit();
    }
}

// 1. Récupération des contacts
$stmtList = $pdo->prepare("
    SELECT DISTINCT u.id, u.username, 
    (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) as unread_count
    FROM users u 
    JOIN messages m ON (u.id = m.sender_id OR u.id = m.receiver_id) 
    WHERE (m.sender_id = ? OR m.receiver_id = ?) AND u.id != ?
");
$stmtList->execute([$my_id, $my_id, $my_id, $my_id]);
$contacts = $stmtList->fetchAll();

// 2. Récupération de la discussion
$target_user = null; $chat_messages = [];
if ($contact_id) {
    $st = $pdo->prepare("SELECT id, username FROM users WHERE id = ?");
    $st->execute([$contact_id]);
    $target_user = $st->fetch();
    if ($target_user) {
        $stmtChat = $pdo->prepare("SELECT * FROM messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) ORDER BY created_at ASC");
        $stmtChat->execute([$my_id, $contact_id, $contact_id, $my_id]);
        $chat_messages = $stmtChat->fetchAll();
    }
}

include 'views/header.php'; 
?>

<style>
    :root {
        --chat-bg: #050505;
        --sidebar-bg: #0a0a0a;
        --accent: var(--or-africain);
        --glass: rgba(255, 255, 255, 0.03);
    }

    .chat-wrapper {
        display: flex;
        height: 82vh;
        margin-top: 20px;
        background: var(--chat-bg);
        border: 1px solid #1a1a1a;
        border-radius: 4px;
        overflow: hidden;
        box-shadow: 0 20px 50px rgba(0,0,0,0.8);
    }

    /* Sidebar des contacts */
    .contact-sidebar {
        width: 320px;
        background: var(--sidebar-bg);
        border-right: 1px solid #1a1a1a;
        display: flex;
        flex-direction: column;
    }

    .sidebar-header {
        padding: 25px;
        font-family: 'Cinzel';
        font-weight: 900;
        color: var(--accent);
        letter-spacing: 3px;
        font-size: 0.8em;
        border-bottom: 1px solid #1a1a1a;
        background: linear-gradient(to right, rgba(197,160,89,0.05), transparent);
    }

    .contact-list { overflow-y: auto; flex: 1; }
    
    .contact-link {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 20px;
        text-decoration: none;
        color: #666;
        border-bottom: 1px solid rgba(255,255,255,0.02);
        transition: all 0.3s;
    }

    .contact-link:hover { background: var(--glass); color: #fff; }
    
    .contact-link.active {
        background: rgba(197, 160, 89, 0.05);
        border-left: 4px solid var(--accent);
        color: #fff;
    }

    .avatar-mini {
        width: 40px; height: 40px;
        background: #000;
        border: 1px solid #222;
        display: flex; align-items: center; justify-content: center;
        font-family: 'Cinzel'; font-weight: bold; color: var(--accent);
        border-radius: 2px;
    }

    /* Zone de Chat */
    .chat-area {
        flex: 1;
        display: flex;
        flex-direction: column;
        background-image: radial-gradient(circle at center, #0a0a0a 0%, #050505 100%);
        position: relative;
    }

    .chat-header {
        padding: 20px 30px;
        background: rgba(0,0,0,0.8);
        backdrop-filter: blur(10px);
        border-bottom: 1px solid #1a1a1a;
        display: flex;
        justify-content: space-between;
        align-items: center;
        z-index: 10;
    }

    #chat-box {
        flex: 1;
        padding: 30px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 20px;
        scroll-behavior: smooth;
    }

    /* Bulles de message Masterpiece */
    .msg-row { display: flex; width: 100%; margin-bottom: 5px; }
    .msg-row.me { justify-content: flex-end; }

    .msg-content {
        max-width: 60%;
        padding: 15px 20px;
        position: relative;
        font-size: 0.95em;
        line-height: 1.6;
        border-radius: 4px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    }

    .me .msg-content {
        background: var(--accent);
        color: #000;
        font-weight: 500;
        border-bottom-right-radius: 20px;
        clip-path: polygon(0 0, 100% 0, 100% 85%, 95% 100%, 0 100%);
    }

    .them .msg-content {
        background: #151515;
        color: #ccc;
        border: 1px solid #222;
        border-bottom-left-radius: 20px;
        clip-path: polygon(0 0, 100% 0, 100% 100%, 5% 100%, 0 85%);
    }

    /* Input Area */
    .input-box {
        padding: 25px;
        background: #0a0a0a;
        border-top: 1px solid #1a1a1a;
    }

    .input-container {
        display: flex;
        gap: 15px;
        background: #000;
        padding: 10px;
        border: 1px solid #222;
        border-radius: 4px;
        transition: 0.3s;
    }

    .input-container:focus-within { border-color: var(--accent); box-shadow: 0 0 15px rgba(197,160,89,0.2); }

    .chat-input {
        flex: 1;
        background: transparent;
        border: none;
        color: #fff;
        outline: none;
        font-family: 'Montserrat';
        font-size: 0.9em;
    }

    .btn-send {
        background: var(--accent);
        border: none;
        padding: 10px 25px;
        font-family: 'Cinzel';
        font-weight: 900;
        cursor: pointer;
        clip-path: polygon(15% 0, 100% 0, 85% 100%, 0% 100%);
        transition: 0.3s;
    }

    .btn-send:hover { transform: scale(1.05); filter: brightness(1.1); }

    /* Matrix Rain Overlay */
    .matrix-bg {
        position: absolute;
        top: 0; left: 0; width: 100%; height: 100%;
        pointer-events: none;
        opacity: 0.03;
        z-index: 0;
        overflow: hidden;
        font-family: monospace;
        font-size: 10px;
        color: var(--accent);
    }
</style>

<div class="chat-wrapper">
    <div class="contact-sidebar">
        <div class="sidebar-header">STATIONS ACTIVES</div>
        <div class="contact-list">
            <?php foreach($contacts as $c): ?>
                <a href="messages.php?id=<?= $c['id']; ?>" class="contact-link <?= ($contact_id == $c['id']) ? 'active' : ''; ?>">
                    <div class="avatar-mini"><?= strtoupper(substr($c['username'],0,1)); ?></div>
                    <div style="flex:1">
                        <div style="font-weight: bold; font-size: 0.9em;"><?= htmlspecialchars($c['username']); ?></div>
                        <div style="font-size: 0.7em; opacity: 0.5;">Frequence sécurisée</div>
                    </div>
                    <?php if($c['unread_count'] > 0): ?>
                        <span style="background:var(--accent); color:#000; font-size:0.6em; padding:3px 7px; border-radius:50%; font-weight:900;"><?= $c['unread_count'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="chat-area">
        <div class="matrix-bg">
            <?php for($i=0; $i<30; $i++) echo "CRYPT_".bin2hex(random_bytes(4))."_STATION_".$_SESSION['username']."_TIME_".time()." <br>"; ?>
        </div>

        <?php if($target_user): ?>
            <div class="chat-header">
                <div>
                    <span style="color: var(--accent); font-family: 'Cinzel'; letter-spacing: 2px; font-weight: 900;">
                        <span style="font-size: 0.6em; vertical-align: middle; margin-right: 10px;">🟢</span> <?= strtoupper($target_user['username']); ?>
                    </span>
                    <div style="font-size: 0.6em; color: #444; margin-top: 4px; letter-spacing: 1px;">CANAL DE TRANSMISSION PRIVÉ</div>
                </div>
                <div style="font-family: 'Cinzel'; font-size: 0.7em; color: #333;">ID: <?= str_pad($target_user['id'], 5, '0', STR_PAD_LEFT); ?></div>
            </div>

            <div id="chat-box">
                <?php foreach($chat_messages as $m): $isMe = ($m['sender_id'] == $my_id); ?>
                    <div class="msg-row <?= $isMe ? 'me' : 'them'; ?>">
                        <div class="msg-content">
                            <?php if($m['message']): ?>
                                <div style="margin-bottom: 5px;"><?= nl2br(htmlspecialchars($m['message'])); ?></div>
                            <?php endif; ?>

                            <?php if($m['file_path']): ?>
                                <div style="margin: 10px 0; border-radius: 4px; overflow: hidden; border: 1px solid rgba(0,0,0,0.1);">
                                    <?php 
                                    $ext = strtolower(pathinfo($m['file_path'], PATHINFO_EXTENSION));
                                    if(in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                        <img src="<?= $m['file_path']; ?>" style="max-width: 100%; display: block; filter: contrast(1.1);" onclick="window.open(this.src)">
                                    <?php else: ?>
                                        <a href="<?= $m['file_path']; ?>" target="_blank" style="display: flex; align-items: center; gap: 10px; color: inherit; text-decoration: none; padding: 12px; background: rgba(0,0,0,0.1); font-size: 0.8em; font-weight: bold;">
                                            📁 FICHIER .<?= strtoupper($ext); ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <div style="font-size: 0.6em; opacity: 0.6; text-align: right; font-weight: 900;">
                                <?= date('H:i', strtotime($m['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="input-box">
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="input-container">
                        <input type="hidden" name="receiver_id" value="<?= $contact_id; ?>">
                        
                        <label for="attachment" style="cursor: pointer; padding: 5px 10px; display: flex; align-items: center; color: #444; hover: color: var(--accent);">
                            <span style="font-size: 1.2em;">📎</span>
                            <input type="file" name="attachment" id="attachment" style="display: none;" onchange="showFileName(this)">
                        </label>

                        <input type="text" name="message" id="chat-input" class="chat-input" placeholder="Ecrivez votre message..." autocomplete="off">
                        
                        <button type="submit" name="send_msg" class="btn-send">ENVOYER</button>
                    </div>
                    <div id="file-name-display" style="font-size: 0.65em; color: var(--accent); margin-top: 8px; font-family: 'Cinzel'; display: none;"></div>
                </form>
            </div>

        <?php else: ?>
            <div style="flex: 1; display: flex; align-items: center; justify-content: center; flex-direction: column; opacity: 0.15;">
                <div style="font-size: 5rem; margin-bottom: 20px;">🛡️</div>
                <div style="font-family: 'Cinzel'; letter-spacing: 5px;">Hobbyverse Encrypted Chat</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    const chatBox = document.getElementById("chat-box");
    if(chatBox) { chatBox.scrollTop = chatBox.scrollHeight; }

    function showFileName(input) {
        const display = document.getElementById('file-name-display');
        if (input.files.length > 0) {
            display.style.display = "block";
            display.innerHTML = "📡 CHARGEMENT MEDIA : " + input.files[0].name.toUpperCase();
            document.querySelector('.input-container').style.borderColor = "var(--or-africain)";
        }
    }
</script>

<?php include 'views/footer.php'; ?>