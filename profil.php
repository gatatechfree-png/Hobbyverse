<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$user_id = isset($_GET['id']) ? $_GET['id'] : (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);
if (!$user_id) { header("Location: login.php"); exit(); }

// --- FONCTION INTELLIGENTE D'AVATAR (BLASON DE DONNÉES) ---
function renderGataAvatar($id, $username, $size = 130) {
    $hash = md5($id . "gata_salt"); 
    $color = "#" . substr($hash, 0, 6); 
    $cells = str_split(substr($hash, 6, 9)); 
    $initial = strtoupper(substr($username, 0, 1));

    $html = '<div style="position: relative; width: '.$size.'px; height: '.$size.'px; border-radius: 50%; border: 3px solid var(--or-africain); overflow: hidden; background: #000; box-shadow: 0 0 20px rgba(197, 160, 89, 0.2);">';
    $html .= '<div style="display: grid; grid-template-columns: repeat(3, 1fr); width: 100%; height: 100%; opacity: 0.6;">';
    foreach ($cells as $char) {
        $op = (ord($char) % 2 == 0) ? '1' : '0.1';
        $html .= '<div style="background: '.$color.'; opacity: '.$op.';"></div>';
    }
    $html .= '</div>';
    $html .= '<div style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-family: \'Cinzel\'; font-size: 3.5rem; color: white; text-shadow: 2px 2px 10px rgba(0,0,0,0.8); z-index: 2;">'.$initial.'</div>';
    $html .= '</div>';
    return $html;
}

if (function_exists('checkAndAssignBadges')) {
    checkAndAssignBadges($pdo, $user_id);
}

$stmt = $pdo->prepare("
    SELECT users.*, countries.name as country_name, countries.flag_icon 
    FROM users 
    LEFT JOIN countries ON users.country_id = countries.id 
    WHERE users.id = ?
");
$stmt->execute([$user_id]);
$profile = $stmt->fetch();

if (!$profile) { die("Utilisateur introuvable."); }

$stmtAllies = $pdo->prepare("
    SELECT users.id, users.username, users.money
    FROM users 
    JOIN alliances ON (users.id = alliances.user_id_1 OR users.id = alliances.user_id_2)
    WHERE (alliances.user_id_1 = ? OR alliances.user_id_2 = ?) 
    AND alliances.status = 'accepted' 
    AND users.id != ?
    LIMIT 6
");
$stmtAllies->execute([$user_id, $user_id, $user_id]);
$allies = $stmtAllies->fetchAll();

$stmtTitle = $pdo->prepare("
    SELECT st.* FROM shop_titles st
    JOIN user_titles ut ON st.id = ut.title_id
    WHERE ut.user_id = ?
    ORDER BY st.price_xp DESC LIMIT 1
");
$stmtTitle->execute([$user_id]);
$bestTitle = $stmtTitle->fetch();

$stmtBadges = $pdo->prepare("
    SELECT b.* FROM badges b
    JOIN user_badges ub ON b.id = ub.badge_id
    WHERE ub.user_id = ?
");
$stmtBadges->execute([$user_id]);
$userBadges = $stmtBadges->fetchAll();

$rank = "Novice"; $nextLevelXp = 100;
if($profile['xp'] >= 100) { $rank = "Initié"; $nextLevelXp = 500; }
if($profile['xp'] >= 500) { $rank = "Vétéran"; $nextLevelXp = 1000; }
if($profile['xp'] >= 1000) { $rank = "Légende"; $nextLevelXp = 5000; }
if($profile['username'] === 'Joy Boy') $rank = "L'Originel";

$xpProgress = ($profile['xp'] / $nextLevelXp) * 100;
if($xpProgress > 100) $xpProgress = 100;

include 'views/header.php';
?>

<style>
    @keyframes rotateShield {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    @keyframes pulseGlow {
        0% { opacity: 0.3; transform: scale(1); }
        50% { opacity: 0.6; transform: scale(1.05); }
        100% { opacity: 0.3; transform: scale(1); }
    }
</style>

<div style="display: flex; gap: 30px; flex-wrap: wrap; margin-top: 20px; animation: fadeIn 0.8s ease-out;">
    
    <div style="flex: 1; min-width: 320px; background: #1a1a1a; padding: 40px 30px; border-radius: 15px; border-top: 5px solid var(--or-africain); text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.5); position: relative; overflow: hidden;">
        
        <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; 
                    pointer-events: none; opacity: 0.03; font-size: 11px; color: white; 
                    z-index: 1; overflow: hidden; user-select: none; line-height: 1.5;">
            <?php for($i=0; $i<60; $i++) echo "Dossier confidentiel - Utilisateur: ".htmlspecialchars($profile['username'])." | "; ?>
        </div>

        <div style="position: relative; z-index: 2;">
            <?php if ($bestTitle): ?>
                <div style="margin-bottom: 20px;">
                    <span style="border: 1px solid <?= $bestTitle['color_hex']; ?>; color: <?= $bestTitle['color_hex']; ?>; padding: 4px 12px; border-radius: 4px; background: rgba(0,0,0,0.6); font-size: 0.7em; font-weight: bold; text-transform: uppercase; letter-spacing: 2px; box-shadow: 0 0 10px <?= $bestTitle['color_hex']; ?>44;">
                        🛡️ <?= htmlspecialchars($bestTitle['title_name']); ?>
                    </span>
                </div>
            <?php endif; ?>

            <div style="position: relative; width: 200px; height: 200px; margin: 0 auto 25px; display: flex; align-items: center; justify-content: center;">
                <div style="position: absolute; inset: 0; border-radius: 50%; border: 1px dashed rgba(197, 160, 89, 0.4); animation: rotateShield 30s linear infinite;"></div>
                <div style="position: absolute; width: 140%; height: 140%; background: radial-gradient(circle, rgba(197, 160, 89, 0.1) 0%, rgba(0,0,0,0) 70%); animation: pulseGlow 4s ease-in-out infinite;"></div>
                
                <div style="position: relative; z-index: 5;">
                    <?= renderGataAvatar($profile['id'], $profile['username'], 140); ?>
                </div>
            </div>
            
            <h2 style="margin: 0; color: white; font-family: 'Cinzel'; letter-spacing: 2px; font-size: 2em;"><?= htmlspecialchars($profile['username']); ?></h2>
            
            <p style="font-style: italic; color: #ddd; font-size: 0.9em; margin: 15px 0; background: rgba(0,0,0,0.3); padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.05);">
                "<?= htmlspecialchars($profile['mood'] ?? 'Explore le Hobbyverse...'); ?>"
            </p>

            <p style="color: var(--rouge-torii); font-weight: 900; text-transform: uppercase; letter-spacing: 3px; font-size: 0.9em; margin-bottom: 20px;">
                <span style="opacity: 0.5;">—</span> <?= $rank; ?> <span style="opacity: 0.5;">—</span>
            </p>

            <div style="margin: 15px 0; display: flex; justify-content: center; gap: 8px; flex-wrap: wrap;">
                <?php foreach($userBadges as $badge): ?>
                    <div title="<?= htmlspecialchars($badge['description']); ?>" style="background: #000; border: 1px solid #333; padding: 6px 14px; border-radius: 20px; display: flex; align-items: center; gap: 8px; transition: 0.3s;" onmouseover="this.style.borderColor='var(--or-africain)'" onmouseout="this.style.borderColor='#333'">
                        <span style="font-size: 1.1em;"><?= $badge['icon']; ?></span>
                        <span style="font-size: 0.65em; font-weight: 900; color: var(--or-africain); letter-spacing: 1px;"><?= strtoupper(htmlspecialchars($badge['name'])); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="width: 100%; background: #000; height: 10px; border-radius: 10px; margin: 25px 0 8px; overflow: hidden; border: 1px solid #333; box-shadow: inset 0 2px 5px rgba(0,0,0,0.5);">
                <div style="width: <?= $xpProgress; ?>%; background: linear-gradient(90deg, var(--or-africain), #fff); height: 100%; box-shadow: 0 0 15px var(--or-africain);"></div>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <small style="color: #666; font-size: 0.7em; font-weight: bold;"><?= number_format($profile['xp']); ?> XP</small>
                <small style="color: #666; font-size: 0.7em; font-weight: bold;">OBJECTIF : <?= $nextLevelXp; ?> XP</small>
            </div>
            
            <div style="margin-top: 35px; display: flex; flex-direction: column; gap: 12px;">
                <?php if(isset($_SESSION['user_id']) && $_SESSION['user_id'] == $profile['id']): ?>
                    <a href="edit_profile.php" style="text-decoration: none; background: #222; border: 1px solid #444; color: white; padding: 12px; border-radius: 6px; font-size: 0.9em; transition: 0.3s; font-weight: bold;" onmouseover="this.style.background='#333'">MODIFIER L'IDENTITÉ</a>
                    <a href="shop.php" style="text-decoration: none; background: var(--or-africain); color: black; padding: 12px; border-radius: 6px; font-weight: 900; font-size: 0.9em; font-family: 'Cinzel'; transition: 0.3s;" onmouseover="this.style.filter='brightness(1.2)'">🏛️ TRÉSORERIE XP / HP</a>
                    <a href="my_inventory.php" style="text-decoration: none; background: #3498db; color: white; padding: 12px; border-radius: 6px; font-weight: 900; font-size: 0.9em; transition: 0.3s;" onmouseover="this.style.background='#2980b9'">🎒 MES COUPONS</a>
                
                <?php elseif(isset($_SESSION['user_id'])): ?>
                    <?php
                    $stmtCheck = $pdo->prepare("SELECT status FROM alliances WHERE (user_id_1 = ? AND user_id_2 = ?) OR (user_id_1 = ? AND user_id_2 = ?)");
                    $stmtCheck->execute([$_SESSION['user_id'], $user_id, $user_id, $_SESSION['user_id']]);
                    $alliance = $stmtCheck->fetch();

                    if (!$alliance): ?>
                        <a href="alliance_request.php?id=<?= $user_id; ?>" style="text-decoration: none; background: var(--or-africain); color: black; padding: 14px; border-radius: 6px; font-weight: 900; font-size: 0.9em; font-family: 'Cinzel'; text-align: center;">🤝 SCELLER UNE ALLIANCE</a>
                    <?php elseif ($alliance['status'] === 'pending'): ?>
                        <div style="background: #333; color: #aaa; padding: 14px; border-radius: 6px; font-size: 0.9em; border: 1px dashed #555; text-align: center;">⏳ DEMANDE EN ATTENTE...</div>
                    <?php else: ?>
                        <div style="background: rgba(197, 160, 89, 0.1); color: var(--or-africain); padding: 14px; border-radius: 6px; font-size: 0.9em; border: 1px solid var(--or-africain); font-weight: bold; text-align: center;">⚔️ ALLIÉS FIDÈLES</div>
                    <?php endif; ?>

                    <a href="messages.php?to=<?= $user_id; ?>" style="text-decoration: none; background: #222; border: 1px solid #444; color: white; padding: 12px; border-radius: 6px; font-size: 0.9em; text-align: center; font-weight: bold;">✉️ ENVOYER UN MESSAGE</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div style="flex: 2; min-width: 400px;">
        <h3 style="font-family: 'Cinzel'; color: var(--or-africain); margin-top: 0; display: flex; align-items: center; gap: 15px; letter-spacing: 2px;">
            <span style="background: var(--or-africain); width: 50px; height: 2px; display: inline-block;"></span>
            ALLIÉS DE LA NATION
        </h3>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 20px; margin-top: 25px;">
            <?php foreach($allies as $ally): ?>
                <a href="profil.php?id=<?= $ally['id']; ?>" style="text-decoration: none; background: #111; padding: 20px; border-radius: 12px; border: 1px solid #222; text-align: center; transition: 0.4s; position: relative; overflow: hidden;" onmouseover="this.style.borderColor='var(--or-africain)'; this.style.transform='translateY(-5px)'" onmouseout="this.style.borderColor='#222'; this.style.transform='translateY(0)'">
                    <div style="margin: 0 auto 15px; width: fit-content;">
                        <?= renderGataAvatar($ally['id'], $ally['username'], 60); ?>
                    </div>
                    <div style="color: white; font-size: 0.9em; font-weight: bold; font-family: 'Cinzel';"><?= htmlspecialchars($ally['username']); ?></div>
                    <div style="font-size: 0.7em; color: var(--or-africain); margin-top: 5px; opacity: 0.7;">MEMBRE ACTIF</div>
                </a>
            <?php endforeach; ?>
            
            <?php if(empty($allies)): ?>
                <div style="grid-column: 1 / -1; background: rgba(255,255,255,0.02); padding: 40px; border-radius: 15px; border: 1px dashed #333; text-align: center;">
                    <p style="color: #555; font-style: italic; font-size: 0.9em; letter-spacing: 1px;">"Seul on va plus vite, ensemble on va plus loin. Aucune alliance scellée."</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>