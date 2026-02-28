<?php
require_once 'config/db.php';
@include_once 'includes/functions.php'; 

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if(!function_exists('getRankFromXp')) {
    function getRankFromXp($xp) { return "Aventurier"; }
}

// --- LOGIQUE DE SUPPRESSION ---
if (isset($_GET['delete_id']) && isset($_SESSION['user_id'])) {
    $del_id = (int)$_GET['delete_id'];
    $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ? AND user_id = ?");
    $stmt->execute([$del_id, $_SESSION['user_id']]);
    header("Location: index.php"); exit();
}

function checkQuest($pdo, $user_id, $type) {
    $today = date('Y-m-d');
    // On ne vérifie que les quêtes encore valides (moins de 24h)
    $stmt = $pdo->prepare("SELECT * FROM quests WHERE action_type = ? AND created_at >= NOW() - INTERVAL 24 HOUR");
    $stmt->execute([$type]);
    $quest = $stmt->fetch();
    if ($quest) {
        $check = $pdo->prepare("SELECT COUNT(*) FROM user_quests WHERE user_id = ? AND quest_id = ? AND completed_at = ?");
        $check->execute([$user_id, $quest['id'], $today]);
        if ($check->fetchColumn() == 0) {
            $pdo->prepare("INSERT INTO user_quests (user_id, quest_id, completed_at) VALUES (?, ?, ?)")->execute([$user_id, $quest['id'], $today]);
            $pdo->prepare("UPDATE users SET xp = xp + ? WHERE id = ?")->execute([$quest['xp_reward'], $user_id]);
            return $quest;
        }
    }
    return false;
}

// --- FONCTION DE RENDU DES POSTS ---
function renderEmpireContent($content) {
    $content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
    $pattern = '/\[([^\]]+)\]\(([^\)]+)\)/';
    $replacement = '<br><a href="$2" class="hud-link-btn" style="display:inline-block; margin-top:10px; padding: 8px 20px; font-size: 0.75em; text-decoration:none; border: 1px solid var(--or-africain); color: var(--or-africain); font-family: \'Cinzel\'; font-weight: bold; letter-spacing: 2px; clip-path: polygon(10% 0, 100% 0, 90% 100%, 0% 100%); background: rgba(197, 160, 89, 0.05); transition: 0.3s;"> $1 </a>';
    $content = preg_replace($pattern, $replacement, $content);
    return nl2br($content);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    if (isset($_POST['comment_text']) && isset($_POST['parent_id'])) {
        $content = trim($_POST['comment_text']);
        $parent_id = (int)$_POST['parent_id'];
        if (!empty($content)) {
            $pdo->prepare("INSERT INTO posts (user_id, content, parent_id) VALUES (?, ?, ?)")->execute([$user_id, $content, $parent_id]);
            $pdo->prepare("UPDATE users SET xp = xp + 5 WHERE id = ?")->execute([$user_id]);
            header("Location: index.php#post-" . $parent_id); exit();
        }
    }
    
    if (isset($_POST['post_content'])) {
        $content = trim($_POST['post_content']);
        $image_name = null;

        if (isset($_FILES['post_image']) && $_FILES['post_image']['name'] !== '') {
            if ($_FILES['post_image']['error'] === 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'cbz'];
                $ext = strtolower(pathinfo($_FILES['post_image']['name'], PATHINFO_EXTENSION));
                
                if (in_array($ext, $allowed)) {
                    $image_name = time() . '_' . uniqid() . '.' . $ext;
                    if (!is_dir('uploads/posts/')) { mkdir('uploads/posts/', 0777, true); }
                    move_uploaded_file($_FILES['post_image']['tmp_name'], 'uploads/posts/' . $image_name);
                }
            } else {
                $err = $_FILES['post_image']['error'];
                $msg = ($err === 1 || $err === 2) ? "Fichier trop lourd pour le serveur." : "Erreur upload code: $err";
                die("<div style='background:red; color:white; padding:20px; font-family:sans-serif;'>$msg</div>");
            }
        }

        if (!empty($content) || $image_name) {
            try {
                $pdo->beginTransaction();
                $stmtUser = $pdo->prepare("SELECT xp FROM users WHERE id = ?");
                $stmtUser->execute([$user_id]);
                $oldXp = $stmtUser->fetchColumn() ?? 0;
                $oldRank = getRankFromXp($oldXp);
                
                $pdo->prepare("INSERT INTO posts (user_id, content, image_path, country_id_filter) VALUES (?, ?, ?, NULL)")->execute([$user_id, $content, $image_name]);
                
                $xp_gain = $image_name ? 15 : 10;
                $pdo->prepare("UPDATE users SET xp = xp + ? WHERE id = ?")->execute([$xp_gain, $user_id]);
                
                checkQuest($pdo, $user_id, 'post');
                
                $newRank = getRankFromXp($oldXp + $xp_gain);
                if ($oldRank !== $newRank) { $_SESSION['level_up'] = $newRank; }
                $pdo->commit();
                header("Location: index.php"); exit();
            } catch (Exception $e) { $pdo->rollBack(); die("Erreur : " . $e->getMessage()); }
        }
    }
}

$view = (isset($_GET['view']) && $_GET['view'] === 'allies') ? 'allies' : 'all';
$my_id = $_SESSION['user_id'] ?? null;

if ($view === 'allies' && $my_id) {
    $stmt = $pdo->prepare("SELECT DISTINCT p.*, u.username, u.xp, u.id as user_id, c.name as country_name, (SELECT COUNT(*) FROM post_likes WHERE post_id = p.id) as likes_count FROM posts p JOIN users u ON p.user_id = u.id LEFT JOIN countries c ON u.country_id = c.id JOIN alliances a ON (a.user_id_1 = p.user_id OR a.user_id_2 = p.user_id) WHERE ((a.user_id_1 = :my_id OR a.user_id_2 = :my_id) AND a.status = 'accepted' AND p.user_id != :my_id) AND p.country_id_filter IS NULL AND p.parent_id IS NULL ORDER BY p.created_at DESC LIMIT 30");
    $stmt->execute(['my_id' => $my_id]);
} else {
    $stmt = $pdo->query("SELECT p.*, u.username, u.xp, u.id as user_id, c.name as country_name, (SELECT COUNT(*) FROM post_likes WHERE post_id = p.id) as likes_count FROM posts p JOIN users u ON p.user_id = u.id LEFT JOIN countries c ON u.country_id = c.id WHERE p.country_id_filter IS NULL AND p.parent_id IS NULL AND p.created_at > NOW() - INTERVAL 77 HOUR ORDER BY p.created_at DESC LIMIT 40");
}
$posts = $stmt->fetchAll();

include 'views/header.php';
?>

<style>
    :root { --glow: 0 0 15px var(--or-africain); }
    body { background-color: #050505; color: #eee; }
    .post-card { transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); box-shadow: 0 10px 30px rgba(0,0,0,0.5); border: 1px solid #1a1a1a !important; position: relative; overflow: hidden; }
    .post-card:hover { border-color: var(--or-africain) !important; box-shadow: var(--glow); }
    .avatar-shield { position: relative; z-index: 1; transition: 0.5s; }
    .post-card:hover .avatar-shield { box-shadow: var(--glow); transform: rotate(5deg); }
    .action-btn { text-transform: uppercase; letter-spacing: 1px; font-family: 'Cinzel', serif; transition: 0.3s; opacity: 0.6; }
    .action-btn:hover { opacity: 1; color: var(--or-africain) !important; text-shadow: var(--glow); }
    .echo-input { width: 100%; background: #000; border: 1px solid #333; color: #fff; padding: 12px; border-radius: 4px; font-size: 0.85em; outline: none; transition: 0.3s; }
    .echo-input:focus { border-color: var(--or-africain); box-shadow: inset 0 0 10px rgba(197,160,89,0.2); }
    .quest-item { position: relative; border-radius: 0 12px 12px 0 !important; border-left: 3px solid #333 !important; background: linear-gradient(90deg, #0d0d0d 0%, #050505 100%) !important; overflow: hidden; }
    .quest-done { border-left-color: #2ecc71 !important; background: linear-gradient(90deg, rgba(46,204,113,0.1) 0%, #050505 100%) !important; }
    .hud-link-btn:hover { background: var(--or-africain) !important; color: black !important; }
    
    .mission-progress-bg { position: absolute; bottom: 0; left: 0; width: 100%; height: 2px; background: rgba(255,255,255,0.05); }
    .mission-progress-fill { height: 100%; background: var(--or-africain); box-shadow: 0 0 10px var(--or-africain); }

    ::-webkit-scrollbar { width: 6px; }
    ::-webkit-scrollbar-thumb { background: var(--or-africain); border-radius: 10px; }
</style>

<div class="container" style="margin-top: 30px;">
    <div style="display: flex; gap: 40px; align-items: flex-start;">
        <div style="flex: 2;">
            
            <?php if(isset($_SESSION['user_id'])): ?>
            <a href="publish.php" style="text-decoration: none;">
                <div style="background: linear-gradient(135deg, #0d0d0d 0%, #151515 100%); border: 1px solid var(--or-africain); padding: 15px 25px; margin-bottom: 20px; border-radius: 4px; display: flex; align-items: center; gap: 20px; transition: 0.3s; box-shadow: 0 5px 15px rgba(0,0,0,0.3);"
                     onmouseover="this.style.boxShadow='var(--glow)';" onmouseout="this.style.boxShadow='none';">
                    <span style="font-size: 1.5em; filter: drop-shadow(0 0 5px var(--or-africain));">📤</span>
                    <div>
                        <div style="font-family: 'Cinzel'; color: var(--or-africain); font-weight: 900; letter-spacing: 2px; font-size: 0.9em;">PUBLIER UNE RELIQUE</div>
                        <div style="font-size: 0.6em; color: #555; text-transform: uppercase; letter-spacing: 1px;">Manga, Comics, Roman & Scans</div>
                    </div>
                    <div style="margin-left: auto; color: var(--or-africain); font-family: 'Cinzel'; font-weight: bold; font-size: 1.2em;">➔</div>
                </div>
            </a>

            <div style="background: #0d0d0d; border-radius: 12px; padding: 30px; margin-bottom: 50px; border: 1px solid #1a1a1a; box-shadow: inset 0 0 20px #000;">
                <form method="POST" enctype="multipart/form-data">
                    <textarea name="post_content" placeholder="Inscrivez votre légende dans les annales..." style="width: 100%; background: transparent; border: none; border-bottom: 1px solid #222; color: white; padding: 10px; border-radius: 0; resize: none; font-size: 1.1em; font-family: 'Montserrat';" rows="2" required></textarea>
                    
                    <div id="poll-fields" style="display:none; margin-top: 15px; background: rgba(0,0,0,0.5); padding: 20px; border-radius: 8px; border: 1px dashed var(--or-africain);">
                        <label style="color: var(--or-africain); font-size: 0.75em; font-weight: bold; letter-spacing: 2px;">📊 SONDAGE DE GUERRE</label>
                        <input type="text" name="poll_question" placeholder="Question..." style="width: 100%; background: #111; border: 1px solid #333; color: white; margin: 10px 0; padding: 12px;">
                        <input type="text" name="poll_options[]" placeholder="Choix 1" style="width: 100%; background: #111; border: 1px solid #333; color: white; padding: 10px; margin-bottom: 5px;">
                        <input type="text" name="poll_options[]" placeholder="Choix 2" style="width: 100%; background: #111; border: 1px solid #333; color: white; padding: 10px;">
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 25px;">
                        <div style="display: flex; gap: 25px;">
                            <label style="cursor: pointer; color: #666; font-size: 0.75em; font-weight: 900; display: flex; align-items: center; gap: 8px;">🖼️ <input type="file" name="post_image" accept="image/*,.cbz" style="display:none;"> VISUEL / CBZ</label>
                            <span onclick="document.getElementById('poll-fields').style.display='block'" style="cursor: pointer; color: #666; font-size: 0.75em; font-weight: 900; display: flex; align-items: center; gap: 8px;">📊 VOTE</span>
                        </div>
                        <button type="submit" style="background: var(--or-africain); color: black; border: none; padding: 12px 40px; font-weight: 900; cursor: pointer; border-radius: 2px; font-family: 'Cinzel'; clip-path: polygon(10% 0, 100% 0, 90% 100%, 0% 100%); transition: 0.3s;">PUBLIER</button>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <div style="display: flex; gap: 40px; margin-bottom: 40px; padding-left: 10px;">
                <a href="index.php?view=all" style="text-decoration: none; font-family: 'Cinzel'; font-weight: 900; font-size: 0.8em; letter-spacing: 2px; color: <?php echo $view === 'all' ? 'var(--or-africain)' : '#444'; ?>;">[ LE MONDE ]</a>
                <?php if ($my_id): ?><a href="index.php?view=allies" style="text-decoration: none; font-family: 'Cinzel'; font-weight: 900; font-size: 0.8em; letter-spacing: 2px; color: <?php echo $view === 'allies' ? 'var(--or-africain)' : '#444'; ?>;">[ ALLIANCE ]</a><?php endif; ?>
            </div>

            <?php foreach ($posts as $post): ?>
                <div class="post-card" id="post-<?php echo $post['id']; ?>" style="background: #0d0d0d; border-radius: 4px; padding: 30px; margin-bottom: 35px;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <div style="display: flex; align-items: center; gap: 20px;">
                            <div class="avatar-shield" style="width: 55px; height: 55px; background: #000; border-radius: 4px; display: flex; align-items: center; justify-content: center; border: 2px solid var(--or-africain); color: var(--or-africain); font-family: 'Cinzel'; font-size: 1.5em;">
                                <?php echo strtoupper(substr($post['username'], 0, 1)); ?>
                            </div>
                            <div>
                                <a href="profil.php?id=<?php echo $post['user_id']; ?>" style="text-decoration: none; color: #fff; font-weight: 900; font-family: 'Cinzel'; letter-spacing: 1px;"><?php echo htmlspecialchars($post['username']); ?></a>
                                <div style="font-size: 0.65em; color: var(--or-africain); text-transform: uppercase; font-weight: 800; margin-top: 3px;">
                                    <span style="background: rgba(197,160,89,0.1); padding: 2px 8px; border-radius: 10px;"><?php echo getRankFromXp($post['xp']); ?></span> 
                                    <span style="color: #444; margin: 0 5px;">•</span> 
                                    <span style="color: #666;"><?php echo $post['country_name'] ?? 'Nomade'; ?></span>
                                </div>
                            </div>
                        </div>
                        <div style="display: flex; gap: 15px; align-items: center;">
                            <small style="color: #333; font-family: monospace;"><?php echo date('H:i', strtotime($post['created_at'])); ?></small>
                            <?php if($post['user_id'] == $my_id): ?>
                                <a href="index.php?delete_id=<?php echo $post['id']; ?>" onclick="return confirm('Effacer ce fragment de mémoire ?');" class="action-btn" style="text-decoration:none;">🗑️</a>
                            <?php else: ?>
                                <a href="report.php?id=<?php echo $post['id']; ?>" class="action-btn" style="text-decoration:none;">🚩</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div style="margin: 25px 0; color: #bbb; line-height: 1.8; font-size: 1em; letter-spacing: 0.3px;">
                        <?php echo renderEmpireContent($post['content']); ?>
                    </div>
                    
                    <?php if(!empty($post['image_path'])): ?>
                    <div style="position: relative; border: 1px solid #1a1a1a; padding: 5px; background: #000; border-radius: 4px;">
                        <?php if(strtolower(pathinfo($post['image_path'], PATHINFO_EXTENSION)) === 'cbz'): ?>
                            <div style="padding: 20px; text-align:center; color: var(--or-africain); font-family:'Cinzel';">
                                📚 ARCHIVE CBZ DÉPOSÉE<br>
                                <a href="uploads/posts/<?php echo $post['image_path']; ?>" download style="color:white; font-size:0.8em; text-decoration:underline;">TÉLÉCHARGER L'ARCHIVE</a>
                            </div>
                        <?php else: ?>
                            <img src="uploads/posts/<?php echo $post['image_path']; ?>" style="width: 100%; border-radius: 2px; max-height: 500px; object-fit: cover; filter: contrast(1.1);">
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div style="margin-top: 25px; display: flex; gap: 30px;">
                        <a href="like_post.php?id=<?php echo $post['id']; ?>" class="action-btn" style="text-decoration: none; color: #444; font-size: 0.7em; font-weight: 900;">🔥 SOUTIEN (<?php echo $post['likes_count']; ?>)</a>
                        <span onclick="document.getElementById('echo-box-<?php echo $post['id']; ?>').style.display='block'" class="action-btn" style="color: #444; font-size: 0.7em; font-weight: 900; cursor: pointer;">💬 ÉCHOS</span>
                    </div>

                    <div style="margin-top: 20px; border-left: 2px solid #111; padding-left: 20px;">
                        <?php
                        $stmtE = $pdo->prepare("SELECT p.*, u.username FROM posts p JOIN users u ON p.user_id = u.id WHERE p.parent_id = ? ORDER BY p.created_at ASC LIMIT 5");
                        $stmtE->execute([$post['id']]);
                        while($echo = $stmtE->fetch()): ?>
                            <div style="font-size: 0.85em; margin-bottom: 12px; color: #777; display:flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.02); padding: 5px 10px; border-radius: 4px;">
                                <span><b style="color: var(--or-africain); font-family: 'Cinzel';"><?php echo htmlspecialchars($echo['username']); ?></b> : <?php echo renderEmpireContent($echo['content']); ?></span>
                                <?php if($echo['user_id'] == $my_id): ?>
                                    <a href="index.php?delete_id=<?php echo $echo['id']; ?>" style="text-decoration:none; opacity:0.3;">🗑️</a>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    </div>

                    <?php if($my_id): ?>
                    <div id="echo-box-<?php echo $post['id']; ?>" style="display:none; margin-top: 15px;">
                        <form method="POST" style="display: flex; gap: 10px;">
                            <input type="hidden" name="parent_id" value="<?php echo $post['id']; ?>">
                            <input type="text" name="comment_text" class="echo-input" placeholder="Répondre à l'appel..." required>
                            <button type="submit" style="background: #111; border:1px solid #222; color: var(--or-africain); padding: 0 20px; cursor:pointer;">➔</button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if($my_id): ?>
        <div style="flex: 0.8;">
            <div style="background: #0d0d0d; border: 1px solid #1a1a1a; padding: 25px; position: sticky; top: 110px; border-radius: 4px;">
                <h4 style="font-family: 'Cinzel'; color: var(--or-africain); margin: 0 0 25px 0; font-size: 1em; letter-spacing: 3px; text-align: center; border-bottom: 1px solid #1a1a1a; padding-bottom: 15px;">📜 MISSIONS DU JOUR</h4>
                <?php
                $today = date('Y-m-d');
                $qQuery = $pdo->prepare("
                    SELECT q.*, 
                    (SELECT COUNT(*) FROM user_quests uq WHERE uq.quest_id = q.id AND uq.user_id = ? AND uq.completed_at = ?) as is_done 
                    FROM quests q 
                    WHERE q.created_at >= NOW() - INTERVAL 24 HOUR
                    ORDER BY q.created_at DESC
                ");
                $qQuery->execute([$my_id, $today]);
                $activeQuests = $qQuery->fetchAll();

                if (empty($activeQuests)): ?>
                    <div style="text-align: center; color: #444; font-family: 'Cinzel'; font-size: 0.7em; padding: 20px;">--- AUCUN ORDRE ACTIF ---</div>
                <?php else:
                    foreach($activeQuests as $dq): 
                        $createdAt = strtotime($dq['created_at']);
                        $expiresAt = $createdAt + (24 * 3600);
                        $remaining = $expiresAt - time();
                        $percent = ($remaining / (24 * 3600)) * 100;
                        if($percent < 0) $percent = 0;
                ?>
                    <div class="quest-item <?php echo $dq['is_done'] ? 'quest-done' : ''; ?>" style="padding: 15px; margin-bottom: 15px; min-height: 70px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; position: relative; z-index: 2;">
                            <div>
                                <div style="font-size: 0.65em; color: #444; font-weight: 900; margin-bottom: 4px;"><?php echo $dq['is_done'] ? 'TERMINEE' : 'EN COURS'; ?></div>
                                <div style="font-size: 0.75em; font-weight: bold; color: <?php echo $dq['is_done'] ? '#2ecc71' : '#eee'; ?>;"><?php echo htmlspecialchars($dq['title']); ?></div>
                            </div>
                            <div style="text-align: right;">
                                <span style="font-size: 0.8em; color: var(--or-africain); font-family: 'Cinzel'; font-weight: bold;">+<?php echo $dq['xp_reward']; ?></span>
                                <div style="font-size: 0.5em; color: #444;">EXP</div>
                            </div>
                        </div>
                        <?php if(!$dq['is_done']): ?>
                        <div class="mission-progress-bg">
                            <div class="mission-progress-fill" style="width: <?php echo $percent; ?>%;"></div>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php endif; ?>
                <div style="margin-top: 20px; font-size: 0.6em; color: #333; text-align: center; letter-spacing: 1px;">AUTODÉSTRUCTION : 24H APRÈS DÉPLOIEMENT</div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php if (isset($_SESSION['level_up'])): ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    Swal.fire({ 
        title: 'ASCENSION !', 
        text: 'Tu as atteint le rang de <?php echo $_SESSION['level_up']; ?> !', 
        background: '#050505', 
        color: '#fff', 
        confirmButtonColor: '#c5a059', 
        confirmButtonText: 'POUR LA GLOIRE',
        backdrop: 'rgba(197,160,89,0.1)',
        showClass: { popup: 'animate__animated animate__zoomIn' }
    });
</script>
<?php unset($_SESSION['level_up']); endif; ?>
</body></html>