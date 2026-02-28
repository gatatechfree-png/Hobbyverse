<?php 
require_once 'config/db.php'; 

if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
} 

$displayName = isset($_SESSION['username']) ? $_SESSION['username'] : "Visiteur";

// --- LOGIQUE UTILISATEUR, FINANCIÈRE & NOTIFICATIONS (CONSERVÉE À 100%) ---
$notifCount = 0;
$msgCount = 0;
$userHP = 0;
$userNation = "Citoyen";
$userFlag = "🏳️";
$nationColor = "#c5a059"; 
$newGazette = false;
$latestAlert = null;

if (isset($_SESSION['user_id'])) {
    $u_id = $_SESSION['user_id'];
    $checkColumn = $pdo->query("SHOW COLUMNS FROM countries LIKE 'flag_icon'");
    $hasFlagColumn = $checkColumn->fetch();
    $flagField = $hasFlagColumn ? "c.flag_icon" : "'🏳️' as flag_icon";

    $stmtUser = $pdo->prepare("
        SELECT u.id as u_id, u.country_id, u.money, c.name as country_name, c.color_code, $flagField 
        FROM users u 
        LEFT JOIN countries c ON u.country_id = c.id 
        WHERE u.id = ?
    ");
    $stmtUser->execute([$u_id]);
    $userData = $stmtUser->fetch(PDO::FETCH_ASSOC);
    
    if ($userData) {
        $userHP = $userData['money'];
        $userNation = $userData['country_name'] ?? "Sans Nation";
        $userFlag = $userData['flag_icon'] ?? "🏳️";
        $nationColor = !empty($userData['color_code']) ? $userData['color_code'] : "#c5a059";
        $_SESSION['nation'] = $userNation;

        if ($userData['country_id']) {
            $stmtGazette = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE country_id_filter = ? AND created_at > NOW() - INTERVAL 1 DAY");
            $stmtGazette->execute([$userData['country_id']]);
            if ($stmtGazette->fetchColumn() > 0) { $newGazette = true; }
        }
    }

    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmtCount->execute([$u_id]);
    $notifCount = $stmtCount->fetchColumn();

    $stmtMsg = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmtMsg->execute([$u_id]);
    $msgCount = $stmtMsg->fetchColumn();

    try {
        $stmtAlert = $pdo->prepare("SELECT * FROM alerts WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 1");
        $stmtAlert->execute([$u_id]);
        $latestAlert = $stmtAlert->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) { }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hobbyverse | Hub Culturel</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;700&family=Cinzel:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --noir-encre: #0a0a0a;
            --beige-washi: #f4efe6;
            --rouge-torii: #e74c3c;
            --or-africain: #c5a059;
            --nav-height: 85px;
        }

        /* --- PROTECTION FRONT-END --- */
        body { 
            background: var(--noir-encre); 
            color: var(--beige-washi); 
            font-family: 'Montserrat', sans-serif; 
            margin: 0;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }

        @media print {
            body { display: none !important; }
        }

        nav { 
            background: rgba(5, 5, 5, 0.98); 
            height: var(--nav-height); 
            padding: 0 5%; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            border-bottom: 1px solid rgba(197, 160, 89, 0.15); 
            position: sticky; top: 0; z-index: 1000; backdrop-filter: blur(15px); 
        }

        .logo-container { display: flex; align-items: center; text-decoration: none; gap: 15px; }
        .logo-img { height: 50px; width: auto; filter: drop-shadow(0 0 8px rgba(197, 160, 89, 0.2)); }
        .logo-text { font-family: 'Cinzel', serif; color: var(--or-africain); font-size: 1.3rem; letter-spacing: 3px; }

        .nav-links { display: flex; align-items: center; gap: 20px; }
        .nav-links a { color: #888; text-decoration: none; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1.5px; transition: 0.3s; font-weight: 600; }
        .nav-links a:hover { color: var(--or-africain); }

        .link-universe { color: var(--or-africain) !important; position: relative; }
        .link-universe::after {
            content: ''; position: absolute; bottom: -5px; left: 0; width: 100%; height: 1px; 
            background: linear-gradient(90deg, transparent, var(--or-africain), transparent);
            box-shadow: 0 0 10px var(--or-africain);
        }

        .search-bar { display: flex; align-items: center; background: #111; border-radius: 4px; border: 1px solid #222; padding: 2px 10px; }
        .search-bar input { background: transparent; border: none; color: white; padding: 8px; outline: none; font-size: 0.75rem; width: 120px; transition: 0.4s; }
        .search-bar input:focus { width: 200px; }

        .hp-display { 
            background: rgba(197, 160, 89, 0.08); border: 1px solid rgba(197, 160, 89, 0.3); padding: 6px 14px; border-radius: 4px; color: var(--or-africain) !important; font-weight: 800 !important; display: flex; align-items: center; gap: 8px;
        }

        .badge { background: var(--rouge-torii); color: white; font-size: 0.6rem; min-width: 18px; height: 18px; display: flex; align-items: center; justify-content: center; border-radius: 50%; position: absolute; top: -10px; right: -12px; font-weight: bold; border: 2px solid var(--noir-encre); }
        
        .flash-alert {
            background: linear-gradient(90deg, transparent, rgba(197, 160, 89, 0.1), transparent);
            border-bottom: 1px solid rgba(197, 160, 89, 0.2);
            padding: 12px; text-align: center; animation: pulseRadar 3s infinite;
        }
        @keyframes pulseRadar { 0% { opacity: 0.7; } 50% { opacity: 1; } 100% { opacity: 0.7; } }

        @keyframes gazettePulse {
            0% { filter: drop-shadow(0 0 2px var(--or-africain)); transform: scale(1); }
            50% { filter: drop-shadow(0 0 10px var(--or-africain)); transform: scale(1.15); }
            100% { filter: drop-shadow(0 0 2px var(--or-africain)); transform: scale(1); }
        }
        .gazette-new { animation: gazettePulse 2s infinite ease-in-out; }

        .admin-tag { padding: 4px 10px; border-radius: 3px; font-size: 0.6rem; color: white !important; font-weight: 900; text-decoration: none; letter-spacing: 1px; }
        .tag-shop { background: #d35400; }
        .tag-global { background: #c0392b; }

        @media (max-width: 1100px) {
            .logo-text, .search-bar { display: none; }
            nav { padding: 0 1rem; }
        }
    </style>
</head>
<body>
    <nav>
        <a href="index.php" class="logo-container">
            <img src="assets/img/logo_hobbyverse.png" alt="Logo" class="logo-img">
            <span class="logo-text">HOBBYVERSE</span>
        </a>

        <div class="nav-links">
            <form action="search.php" method="GET" class="search-bar">
                <input type="text" name="q" placeholder="RECHERCHER..." required>
                <button type="submit" style="background:none; border:none; cursor:pointer; font-size: 0.8rem;">🔍</button>
            </form>

            <a href="univers.php" class="link-universe">L'Univers</a>
            <a href="index.php">Missions</a>
            <a href="library.php">Bibliothèque</a>
            <a href="nations.php">Nations</a>
            <a href="shop.php">Boutique</a>
            
            <?php if(isset($_SESSION['user_id'])): ?>
                <div style="display: flex; align-items: center; gap: 20px; margin-left: 10px; border-left: 1px solid #222; padding-left: 20px;">
                    <?php if($userNation !== "Sans Nation" && $userNation !== "Citoyen"): ?>
                        <a href="gazette.php" 
                           title="Gazette de <?= htmlspecialchars($userNation) ?>" 
                           class="gazette-icon <?= $newGazette ? 'gazette-new' : '' ?>" 
                           style="color: <?= $newGazette ? $nationColor : '#444' ?>; font-size: 1.3rem;">
                           📜
                        </a>
                    <?php endif; ?>

                    <a href="my_inventory.php" title="Mon Inventaire" style="font-size: 1.2rem;">🎒</a>
                    
                    <a href="wallet.php" class="hp-display">
                        🪙 <?php echo number_format($userHP, 0, '.', ' '); ?> <span style="font-size: 0.55rem; opacity: 0.7;">HP</span>
                    </a>

                    <a href="notifications.php" style="position: relative; font-size: 1.1rem;" title="Notifications">
                        🔔 <?php if($notifCount > 0): ?><span class="badge"><?php echo $notifCount; ?></span><?php endif; ?>
                    </a>

                    <a href="messages.php" style="position: relative; font-size: 1.1rem;" title="Messages">
                        ✉️ <?php if($msgCount > 0): ?><span class="badge"><?php echo $msgCount; ?></span><?php endif; ?>
                    </a>

                    <a href="profil.php" style="display: flex; flex-direction: column; line-height: 1.1; text-align: right;">
                        <strong style="color: <?php echo $nationColor; ?>; font-size: 0.85rem;"><?php echo htmlspecialchars($displayName); ?></strong>
                        <span style="font-size: 0.6rem; color: #555; text-transform: uppercase; font-weight: bold;">
                             <?php echo $userFlag; ?> <?php echo htmlspecialchars($userNation); ?>
                        </span>
                    </a>
                    
                    <?php if(isset($_SESSION['role']) && ($_SESSION['role'] === 'super_admin' || $_SESSION['role'] === 'admin')): ?>
                        <div style="display: flex; flex-direction: column; gap: 3px;">
                            <a href="admin_shop.php" class="admin-tag tag-shop">LOGISTIQUE</a>
                            <a href="admin_dashboard.php" class="admin-tag tag-global">CONSEIL</a>
                        </div>
                    <?php endif; ?>
                    
                    <a href="logout.php" style="color: var(--rouge-torii); font-size: 0.65rem; font-weight: 900; border: 1px solid var(--rouge-torii); padding: 4px 8px; border-radius: 3px;">QUITTER</a>
                </div>
            <?php else: ?>
                <a href="login.php">Connexion</a>
                <a href="register.php" style="background: var(--or-africain); color: black; padding: 10px 20px; border-radius: 4px; font-weight: 800; font-size: 0.7rem;">REJOINDRE</a>
            <?php endif; ?>
        </div>
    </nav>

    <?php if($latestAlert): ?>
    <div id="flash-banner" class="flash-alert">
        <a href="<?= htmlspecialchars($latestAlert['url']) ?>" style="text-decoration: none; color: var(--or-africain); font-family: 'Cinzel'; font-size: 0.75rem; letter-spacing: 1px;">
            <span style="margin-right: 10px;">⚠️</span> ALERTE : <?= htmlspecialchars($latestAlert['message']) ?> 
            <span style="text-decoration: underline; margin-left: 10px; opacity: 0.8;">[CONSULTER]</span>
        </a>
        <button onclick="dismissAlert(<?= $latestAlert['id'] ?>)" style="background:none; border:none; color: #555; cursor:pointer; margin-left: 20px; font-weight: bold;">✕</button>
    </div>
    <script>
    function dismissAlert(id) {
        fetch('mark_alert_read.php?id=' + id).then(() => {
            document.getElementById('flash-banner').style.display = 'none';
        });
    }
    </script>
    <?php endif; ?>

    <script>
        // 1. Bloquer le clic droit
        document.addEventListener('contextmenu', event => event.preventDefault());

        // 2. Flou si perte de focus (Changement d'onglet)
        window.addEventListener('blur', function() {
            document.body.style.filter = "blur(15px)";
            document.title = "⚠️ TRANSMISSION INTERROMPUE";
        });
        window.addEventListener('focus', function() {
            document.body.style.filter = "none";
            document.title = "Hobbyverse | Hub Culturel";
        });

        // 3. Bloquer Raccourcis Impression / Sauvegarde
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && (e.keyCode == 80 || e.keyCode == 83)) {
                e.preventDefault();
                alert("🔒 Action restreinte par l'Absolu.");
            }
        });
    </script>

    <div class="container" style="max-width: 1300px; margin: 40px auto; padding: 0 20px;">