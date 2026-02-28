<?php
require_once 'config/db.php';
@include_once 'includes/functions.php'; 

if (session_status() === PHP_SESSION_NONE) { session_start(); }

$work_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// --- LOGIQUE DE TRAITEMENT DES COMMENTAIRES ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['work_comment']) && isset($_SESSION['user_id'])) {
    $content = trim($_POST['work_comment']);
    $user_id = $_SESSION['user_id'];
    $image_name = null;

    if (isset($_FILES['comment_image']) && $_FILES['comment_image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['comment_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['comment_image']['size'] < 2000000) {
            $image_name = time() . '_' . uniqid() . '.' . $ext;
            if (!is_dir('uploads/comments/')) { mkdir('uploads/comments/', 0777, true); }
            move_uploaded_file($_FILES['comment_image']['tmp_name'], 'uploads/comments/' . $image_name);
        }
    }
    
    if (!empty($content) || $image_name) {
        $ins = $pdo->prepare("INSERT INTO work_comments (work_id, user_id, content, image_path) VALUES (?, ?, ?, ?)");
        $ins->execute([$work_id, $user_id, $content, $image_name]);
        
        $stmtCheck = $pdo->prepare("SELECT user_id, title FROM works WHERE id = ?");
        $stmtCheck->execute([$work_id]);
        $workData = $stmtCheck->fetch();

        if ($workData && $workData['user_id'] != $user_id) {
            $notifMsg = "a laissé une critique sur votre œuvre : " . $workData['title'];
            $insNotif = $pdo->prepare("INSERT INTO notifications (user_id, sender_id, message, link, type) VALUES (?, ?, ?, ?, 'comment')");
            $insNotif->execute([$workData['user_id'], $user_id, $notifMsg, "work_details.php?id=$work_id"]);
        }

        $pdo->prepare("UPDATE users SET xp = xp + 5 WHERE id = ?")->execute([$user_id]);
        header("Location: work_details.php?id=" . $work_id . "#comments-list");
        exit;
    }
}

// --- RÉCUPÉRATION DES DONNÉES ---
$stmt = $pdo->prepare("SELECT w.*, c.name as cat_name, u.username as author_name 
                       FROM works w 
                       LEFT JOIN categories c ON w.category_id = c.id 
                       LEFT JOIN users u ON w.user_id = u.id
                       WHERE w.id = ? LIMIT 1");
$stmt->execute([$work_id]);
$work = $stmt->fetch();

// --- DÉTECTION DU TYPE DE RELIQUE (Pour le bouton) ---
$is_pdf = false;
$check_dir = "uploads/scans/$work_id/1/";
if (is_dir($check_dir)) {
    $files = scandir($check_dir);
    foreach ($files as $f) {
        if (strtolower(pathinfo($f, PATHINFO_EXTENSION)) === 'pdf') {
            $is_pdf = true; break;
        }
    }
}

include 'views/header.php';

if (!$work) {
    echo "<div class='container' style='margin-top:100px; text-align:center;'>
            <h2 style='color:var(--or-africain); font-family:\"Cinzel\";'>📜 Relique Perdue</h2>
            <p style='color:#666;'>Cette œuvre n'existe plus dans les archives de l'Empire.</p>
            <a href='library.php' style='color:var(--or-africain); text-decoration:none; font-weight:bold;'>[ RETOURNER À LA BIBLIOTHÈQUE ]</a>
          </div>";
    include 'views/footer.php'; exit;
}
?>

<style>
    :root { --glow-gold: 0 0 20px rgba(197, 160, 89, 0.3); }
    .work-cover { transition: transform 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275); border: 2px solid #1a1a1a !important; box-shadow: 0 20px 50px rgba(0,0,0,0.8); }
    .work-cover:hover { transform: scale(1.03) rotate(1deg); border-color: var(--or-africain) !important; box-shadow: var(--glow-gold); }
    .description-box { position: relative; overflow: hidden; background: linear-gradient(145deg, #0a0a0a 0%, #050505 100%); border-right: 1px solid #1a1a1a; border-bottom: 1px solid #1a1a1a; }
    .description-box::before { content: "DESCRIPTION"; position: absolute; top: 5px; right: 10px; font-family: 'Cinzel'; font-size: 0.6em; color: rgba(197, 160, 89, 0.1); letter-spacing: 5px; }
    .comment-card { background: #080808; border: 1px solid #111; border-left: 3px solid #222; transition: 0.3s; margin-bottom: 20px; }
    .comment-card:hover { border-left-color: var(--or-africain); background: #0d0d0d; }
    .hud-button { background: transparent; color: var(--or-africain); border: 1px solid var(--or-africain); padding: 12px; font-family: 'Cinzel'; font-weight: bold; letter-spacing: 2px; clip-path: polygon(5% 0, 100% 0, 95% 100%, 0% 100%); transition: 0.3s; cursor: pointer; text-decoration: none; text-align: center; display: block; }
    .hud-button:hover { background: var(--or-africain); color: black; box-shadow: var(--glow-gold); }
    .btn-read { background: #8b0000; color: white; border: 1px solid #8b0000; margin-bottom: 10px; }
    .btn-read:hover { background: white !important; color: black !important; border-color: white !important; }
</style>

<div class="container" style="padding-bottom: 100px; max-width: 1200px;">
    
    <div style="margin-top: 30px; display: flex; align-items: center; gap: 10px;">
        <span style="color: var(--or-africain);">«</span>
        <a href="library.php" style="color: #666; text-decoration: none; font-family: 'Cinzel'; font-size: 0.8em; letter-spacing: 1px;">Retourner aux Chroniques</a>
    </div>

    <div style="display: flex; gap: 50px; margin-top: 40px; flex-wrap: wrap;">
        
        <div style="flex: 1; min-width: 320px;">
            <div style="position: sticky; top: 120px;">
                <img src="uploads/works/<?= !empty($work['image_path']) ? $work['image_path'] : 'default_work.jpg' ?>" class="work-cover" style="width: 100%; border-radius: 4px;">
                
                <div style="margin-top: 25px; display: flex; flex-direction: column; gap: 10px;">
                    <a href="salle_lecture.php?work_id=<?= $work['id'] ?>&chapter=1" class="hud-button btn-read">
                        <?= $is_pdf ? '📖 LIRE LE GRIMOIRE' : '👁️ VOIR LE CHAPITRE' ?>
                    </a>
                    
                    <button onclick="copyWorkLink(this)" class="hud-button">SHARE RELIC</button>
                    
                    <div style="text-align: center; font-size: 0.6em; color: #444; font-family: 'Montserrat'; letter-spacing: 2px; margin-top: 10px;">
                        ID ARCHIVE: #RELIQUE_00<?= $work['id'] ?>
                    </div>
                </div>
            </div>
        </div>

        <div style="flex: 2; min-width: 350px;">
            <div style="border-bottom: 1px solid #1a1a1a; padding-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="color: #8b0000; font-family: 'Cinzel'; font-size: 0.7em; font-weight: bold; letter-spacing: 3px;">
                        [ <?= strtoupper(htmlspecialchars($work['cat_name'] ?? 'Relique')); ?> ]
                    </span>
                    <span style="color: #333; font-family: monospace; font-size: 0.8em;"><?= isset($work['created_at']) ? date('Y/m/d', strtotime($work['created_at'])) : date('Y/m/d'); ?></span>
                </div>
                
                <h1 style="font-family: 'Cinzel'; color: var(--or-africain); margin: 15px 0 5px 0; font-size: 3em; text-shadow: 2px 2px 0px rgba(0,0,0,1); line-height: 1.1;">
                    <?= htmlspecialchars($work['title'] ?? 'Œuvre Inconnue'); ?>
                </h1>
                
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 20px; height: 1px; background: var(--or-africain);"></div>
                    <p style="color: #666; font-size: 0.9em;">Maître d'œuvre : 
                        <span style="color: #bbb; font-weight: bold;">
                            <?= htmlspecialchars($work['author_name'] ?? 'Anonyme'); ?>
                        </span>
                    </p>
                </div>
            </div>
            
            <div class="description-box" style="line-height: 1.9; color: #aaa; margin-top: 40px; padding: 40px; border-radius: 4px; border-left: 5px solid var(--or-africain); font-size: 1.05em;">
                <?= nl2br(htmlspecialchars($work['description'] ?? 'Aucune description disponible.')); ?>
            </div>

            <div style="margin-top: 80px;">
                <h3 style="font-family: 'Cinzel'; color: var(--or-africain); margin-bottom: 40px; display: flex; align-items: center; gap: 20px;">
                    💬 ANALYSE DES CITOYENS <div style="flex: 1; height: 1px; background: linear-gradient(90deg, #1a1a1a, transparent);"></div>
                </h3>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <form method="POST" enctype="multipart/form-data" style="margin-bottom: 50px; background: #0a0a0a; padding: 25px; border-radius: 4px; border: 1px solid #151515;">
                        <textarea name="work_comment" placeholder="Laissez une trace dans l'histoire..." style="width: 100%; background: #000; border: 1px solid #222; color: white; padding: 15px; border-radius: 4px; font-family: 'Montserrat'; outline: none; resize: none;" rows="3" required></textarea>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px;">
                            <label style="cursor: pointer; color: #555; font-size: 0.7em; font-weight: bold; font-family: 'Cinzel'; transition: 0.3s;" onmouseover="this.style.color='var(--or-africain)'">
                                📷 <span id="file-status">AJOUTER UN VISUEL</span>
                                <input type="file" name="comment_image" style="display: none;" onchange="document.getElementById('file-status').innerText = 'IMAGE PRÊTE !';">
                            </label>
                            <button type="submit" style="background: var(--or-africain); color: black; border: none; padding: 8px 30px; font-weight: 900; font-family: 'Cinzel'; cursor: pointer; border-radius: 2px;">SCELLER</button>
                        </div>
                    </form>
                <?php endif; ?>

                <div id="comments-list">
                    <?php
                    $stmtComm = $pdo->prepare("SELECT wc.*, u.username, u.xp FROM work_comments wc JOIN users u ON wc.user_id = u.id WHERE wc.work_id = ? ORDER BY wc.created_at DESC");
                    $stmtComm->execute([$work_id]);
                    while($com = $stmtComm->fetch()): 
                        $rank = function_exists('getRankFromXp') ? getRankFromXp($com['xp']) : "Citoyen";
                    ?>
                        <div class="comment-card" style="padding: 25px; border-radius: 4px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 30px; height: 30px; background: #000; border: 1px solid var(--or-africain); display: flex; align-items: center; justify-content: center; font-size: 0.7em; color: var(--or-africain); font-family: 'Cinzel';">
                                        <?= strtoupper(substr($com['username'], 0, 1)) ?>
                                    </div>
                                    <strong style="color: #fff; font-family: 'Cinzel'; font-size: 0.9em;"><?= htmlspecialchars($com['username']); ?></strong>
                                    <span style="background: rgba(197,160,89,0.1); color: var(--or-africain); font-size: 0.55em; padding: 2px 8px; border-radius: 10px; font-weight: 800; letter-spacing: 1px;"><?= strtoupper($rank) ?></span>
                                </div>
                                <small style="color: #333; font-family: monospace; font-size: 0.75em;"><?= date('H:i • d/m', strtotime($com['created_at'])); ?></small>
                            </div>
                            
                            <p style="color: #888; margin: 0; line-height: 1.6; font-size: 0.95em;">
                                <?= nl2br(htmlspecialchars($com['content'])); ?>
                            </p>
                            
                            <?php if(!empty($com['image_path'])): ?>
                                <div style="margin-top: 20px; border: 1px solid #1a1a1a; padding: 5px; background: #000; display: inline-block; border-radius: 4px;">
                                    <img src="uploads/comments/<?= $com['image_path'] ?>" style="max-width: 100%; max-height: 400px; border-radius: 2px;">
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function copyWorkLink(btn) {
    const el = document.createElement('textarea');
    el.value = window.location.href;
    document.body.appendChild(el);
    el.select();
    document.execCommand('copy');
    document.body.removeChild(el);
    
    const originalText = btn.innerText;
    btn.innerText = 'LIEN COPIÉ !';
    btn.style.color = '#fff';
    setTimeout(() => {
        btn.innerText = originalText;
        btn.style.color = 'var(--or-africain)';
    }, 2000);
}
</script>

<?php include 'views/footer.php'; ?>