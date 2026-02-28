<?php
require_once 'config/db.php';
// On charge les fonctions pour createAlert, getRankFromXp et display_text
@include_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$user_id = $_SESSION['user_id'];

// 1. Récupérer les infos du pays et le rang de l'utilisateur
$stmtUser = $pdo->prepare("
    SELECT users.country_id, users.xp, countries.name as country_name, countries.color_code 
    FROM users 
    JOIN countries ON users.country_id = countries.id 
    WHERE users.id = ?
");
$stmtUser->execute([$user_id]);
$userData = $stmtUser->fetch();

if (!$userData) {
    die("Vous devez appartenir à une nation pour accéder à la Gazette. <a href='edit_profile.php'>Choisir une nation</a>");
}

$country_id = $userData['country_id'];
$country_name = $userData['country_name'];
$user_color = $userData['color_code'];

// 2. Traitement des nouveaux messages ou réponses
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gazette_msg'])) {
    // MODIFICATION : On garde le texte brut (trim pour les espaces)
    $msg = trim($_POST['gazette_msg']);
    $parent_id = isset($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;

    if (!empty($msg)) {
        // Les requêtes préparées protègent déjà contre les injections SQL
        $stmt = $pdo->prepare("INSERT INTO posts (user_id, content, country_id_filter, parent_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $msg, $country_id, $parent_id]);
        
        // --- ALERTE POUR RÉPONSE ---
        if ($parent_id) {
            $stmtOwner = $pdo->prepare("SELECT user_id FROM posts WHERE id = ?");
            $stmtOwner->execute([$parent_id]);
            $owner = $stmtOwner->fetch();
            
            if ($owner && $owner['user_id'] != $user_id && function_exists('createAlert')) {
                $alertMsg = $_SESSION['username'] . " a répondu à votre transmission.";
                createAlert($pdo, $owner['user_id'], $alertMsg, "gazette.php");
            }
        }
        header("Location: gazette.php"); exit();
    }
}

// 3. Récupérer les messages (Seulement ceux de la nation ET moins de 77h)
$stmtPosts = $pdo->prepare("
    SELECT posts.*, users.username, users.xp as user_xp,
    (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id) as rally_count
    FROM posts 
    JOIN users ON posts.user_id = users.id 
    WHERE posts.country_id_filter = ? 
    AND posts.parent_id IS NULL
    AND posts.created_at > NOW() - INTERVAL 77 HOUR
    ORDER BY posts.created_at DESC LIMIT 30
");
$stmtPosts->execute([$country_id]);
$gazettePosts = $stmtPosts->fetchAll();

include 'views/header.php';
?>

<style>
    .missive { background: #0d0d0d; border: 1px solid #1a1a1a; transition: 0.3s; position: relative; }
    .missive:hover { border-color: <?php echo $user_color; ?>; }
    .countdown { font-family: 'monospace'; font-size: 0.75em; color: #e67e22; border: 1px solid #e67e22; padding: 2px 8px; border-radius: 4px; }
    .reply-card { background: #050505; border-left: 2px solid <?php echo $user_color; ?>; margin-left: 45px; margin-top: 10px; padding: 15px; border-radius: 0 8px 8px 0; }
    .rally-btn { background: transparent; border: 1px solid #333; color: #555; padding: 5px 12px; border-radius: 20px; cursor: pointer; font-family: 'Cinzel'; font-size: 0.7em; transition: 0.3s; text-decoration: none; display: inline-block; }
    .rally-btn:hover { background: <?php echo $user_color; ?>; color: white; border-color: <?php echo $user_color; ?>; box-shadow: 0 0 10px <?php echo $user_color; ?>; }
    .reply-action { color: #444; cursor: pointer; font-size: 0.7em; font-family: 'Cinzel'; transition: 0.3s; font-weight: bold; }
    .reply-action:hover { color: <?php echo $user_color; ?>; }
</style>

<div style="max-width: 850px; margin: 30px auto; padding: 0 20px;">
    
    <div style="background: linear-gradient(135deg, <?php echo $user_color; ?>44 0%, #000 100%); padding: 40px; border-radius: 15px; text-align: center; margin-bottom: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); border: 1px solid <?php echo $user_color; ?>22;">
        <h1 style="font-family: 'Cinzel'; color: white; margin: 0; text-transform: uppercase; letter-spacing: 5px;">
            GAZETTE : <?php echo htmlspecialchars($country_name); ?>
        </h1>
        <p style="color: <?php echo $user_color; ?>; font-size: 0.8em; margin-top: 10px; font-weight: bold; letter-spacing: 1px;">
            ⚠️ TRANSMISSIONS VOLATILES - SECRETS DE NATION
        </p>
    </div>

    <div style="background: #0d0d0d; border-radius: 12px; padding: 25px; margin-bottom: 40px; border: 1px solid #1a1a1a;">
        <form method="POST">
            <textarea name="gazette_msg" placeholder="Diffuser une info stratégique aux membres de <?php echo htmlspecialchars($country_name); ?>..." 
                      style="width: 100%; background: #050505; border: 1px solid #222; color: white; padding: 15px; border-radius: 8px; resize: none; font-family: 'Montserrat';" rows="2" required></textarea>
            <button type="submit" style="margin-top: 15px; background: <?php echo $user_color; ?>; color: white; border: none; padding: 12px; border-radius: 5px; font-family: 'Cinzel'; font-weight: bold; cursor: pointer; width: 100%; letter-spacing: 2px;">DIFFUSER LE DÉCRET</button>
        </form>
    </div>

    <div style="display: flex; flex-direction: column; gap: 30px;">
        <?php foreach ($gazettePosts as $p): 
            $expiresAt = strtotime($p['created_at']) + (77 * 3600);
            $secondsLeft = $expiresAt - time();
            $hoursLeft = max(0, floor($secondsLeft / 3600));
            $user_rank = function_exists('getRankFromXp') ? getRankFromXp($p['user_xp']) : "Citoyen";
        ?>
            <div class="missive-container">
                <div class="missive" style="padding: 25px; border-radius: 12px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 35px; height: 35px; background: #000; border: 1px solid <?php echo $user_color; ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: <?php echo $user_color; ?>; font-weight: bold;">
                                <?php echo strtoupper(substr($p['username'], 0, 1)); ?>
                            </div>
                            <div>
                                <strong style="color: white; font-size: 0.9em; display: block;"><?php echo htmlspecialchars($p['username']); ?></strong>
                                <span style="font-size: 0.6em; color: <?php echo $user_color; ?>; text-transform: uppercase; font-weight: bold; letter-spacing: 1px;"><?php echo $user_rank; ?></span>
                            </div>
                        </div>
                        <span class="countdown">⌛ <?php echo $hoursLeft; ?>H RESTANTES</span>
                    </div>

                    <p style="margin: 0 0 20px 0; color: #ccc; line-height: 1.6; font-size: 0.95em;">
                        <?php echo display_text($p['content']); ?>
                    </p>

                    <div style="display: flex; gap: 15px; align-items: center;">
                        <a href="like_post.php?id=<?php echo $p['id']; ?>" class="rally-btn">⚔️ RALLIEMENT (<?php echo $p['rally_count']; ?>)</a>
                        <span class="reply-action" onclick="document.getElementById('reply-form-<?php echo $p['id']; ?>').style.display = 'block'">💬 RÉPONDRE</span>
                    </div>
                </div>

                <?php
                $stmtRep = $pdo->prepare("SELECT posts.*, users.username FROM posts JOIN users ON posts.user_id = users.id WHERE parent_id = ? ORDER BY created_at ASC");
                $stmtRep->execute([$p['id']]);
                while($rep = $stmtRep->fetch()): ?>
                    <div class="reply-card">
                        <strong style="color: <?php echo $user_color; ?>; font-size: 0.75em;"><?php echo htmlspecialchars($rep['username']); ?> :</strong>
                        <span style="color: #999; font-size: 0.85em;">
                            <?php echo display_text($rep['content']); ?>
                        </span>
                    </div>
                <?php endwhile; ?>

                <div id="reply-form-<?php echo $p['id']; ?>" style="display:none; margin-left: 45px; margin-top: 10px;">
                    <form method="POST" style="display: flex; gap: 10px;">
                        <input type="hidden" name="parent_id" value="<?php echo $p['id']; ?>">
                        <input type="text" name="gazette_msg" placeholder="Votre réponse au décret..." style="flex: 1; background: #000; border: 1px solid #333; color: white; padding: 10px; border-radius: 4px; font-size: 0.85em;">
                        <button type="submit" style="background: <?php echo $user_color; ?>; border: none; color: white; padding: 5px 20px; border-radius: 4px; cursor: pointer; font-family: 'Cinzel'; font-size: 0.8em;">OK</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
        
        <?php if(empty($gazettePosts)): ?>
            <div style="text-align: center; color: #444; padding: 50px; border: 1px dashed #222; border-radius: 12px;">
                <p>Aucune transmission active. Le silence règne sur <?php echo htmlspecialchars($country_name); ?>.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'views/footer.php'; ?>