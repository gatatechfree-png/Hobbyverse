<?php
// Paramètres de connexion
$host = 'localhost';
$dbname = 'hobbyverse_db';
$username = 'root'; 
$password = '';      

try {
    /**
     * CONFIGURATION ULTIME : Force l'UTF8mb4 (indispensable pour les accents et émojis)
     */
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET NAMES utf8mb4");

} catch (PDOException $e) {
    die("Erreur de connexion à la base Hobbyverse : " . $e->getMessage());
}

/**
 * NOUVELLE FONCTION UNIVERSELLE : Nettoyage et affichage parfait
 * Utilise cette fonction PARTOUT : <?= display_text($variable) ?>
 */
function display_text($content) {
    if ($content === null || $content === '') return "";
    
    // 1. Décodage profond : transforme &#039; en ' et &amp; en &
    $content = htmlspecialchars_decode($content, ENT_QUOTES);
    
    // 2. Sécurisation UTF-8 : empêche les failles XSS sans casser l'orthographe
    $safe = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
    
    // 3. Retour à la ligne automatique
    return nl2br($safe);
}

// --- CONFIGURATION FINANCIÈRE (INCHANGÉE) ---
$packs_definition = [
    ['hp' => 500,  'price_xof' => 1000, 'label' => 'Pack Genin', 'icon' => '🪙'],
    ['hp' => 3000, 'price_xof' => 5000, 'label' => 'Pack Chunin', 'icon' => '📜'],
    ['hp' => 10000,'price_xof' => 15000,'label' => 'Pack Jonin',  'icon' => '👑']
];

function getLocalPrice($price_xof, $currency_code) {
    $rates = ['XOF' => 1, 'MRU' => 0.065, 'EUR' => 0.0015, 'GNF' => 13.5, 'USD' => 0.0016];
    $rate = $rates[$currency_code] ?? 1;
    return number_format($price_xof * $rate, 0, '.', ' ') . ' ' . $currency_code;
}

// --- RÉCOMPENSES & OBJECTIFS ---

function giveDailyReward($pdo, $user_id, $action_type, $xp_amount) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM daily_rewards WHERE user_id = ? AND action = ? AND DATE(received_at) = CURDATE()");
    $stmt->execute([$user_id, $action_type]);
    if ($stmt->fetchColumn() == 0) {
        $pdo->prepare("UPDATE users SET xp = xp + ? WHERE id = ?")->execute([$xp_amount, $user_id]);
        $pdo->prepare("INSERT INTO daily_rewards (user_id, action, xp_given) VALUES (?, ?, ?)")->execute([$user_id, $action_type, $xp_amount]);
        addNotification($pdo, $user_id, "🎯 Objectif accompli ! Tu as gagné +$xp_amount XP !");
        return true;
    }
    return false;
}

// --- FONCTIONS GLOBALES ---

function getRankFromXp($xp) {
    if ($xp >= 5000) return "Légende";
    if ($xp >= 1000) return "Vétéran";
    if ($xp >= 500) return "Initié";
    return "Novice";
}

function addNotification($pdo, $user_id, $message, $link = null) {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $message, $link]);
        return true;
    } catch (PDOException $e) { return false; }
}

function getActiveFlashChallenge($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM flash_challenges WHERE expires_at > NOW() AND is_active = 1 LIMIT 1");
    $stmt->execute();
    return $stmt->fetch();
}

function checkAndAssignBadges($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT xp FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $userXp = $stmt->fetchColumn();
    $stmtBadges = $pdo->prepare("SELECT id FROM badges WHERE xp_threshold <= ? AND xp_threshold > 0 AND id NOT IN (SELECT badge_id FROM user_badges WHERE user_id = ?)");
    $stmtBadges->execute([$userXp, $user_id]);
    foreach ($stmtBadges->fetchAll() as $badge) {
        $pdo->prepare("INSERT IGNORE INTO user_badges (user_id, badge_id) VALUES (?, ?)")->execute([$user_id, $badge['id']]);
        addNotification($pdo, $user_id, "🎖️ Félicitations ! Tu as débloqué un nouveau badge !");
    }
}

function processMentions($pdo, $content, $sender_id, $post_id) {
    // On décode avant de chercher les @mentions pour éviter les bugs d'apostrophes
    $content = htmlspecialchars_decode($content, ENT_QUOTES);
    preg_match_all('/@([a-zA-Z0-9_]+)/', $content, $matches);
    foreach (array_unique($matches[1]) as $username) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $receiver = $stmt->fetch();
        if ($receiver && $receiver['id'] != $sender_id) {
            addNotification($pdo, $receiver['id'], "📢 @$username, on parle de toi !", "index.php#post-$post_id");
            $link = '<a href="profil.php?id='.$receiver['id'].'" style="color:var(--or-africain);font-weight:bold;text-decoration:none;">@'.$username.'</a>';
            $content = str_replace('@'.$username, $link, $content);
        }
    }
    return $content;
}
?>