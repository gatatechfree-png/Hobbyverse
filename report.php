<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$post_id = isset($_GET['post_id']) ? (int)$_GET['post_id'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reason'])) {
    $reporter_id = $_SESSION['user_id'];
    $post_id = (int)$_POST['post_id'];
    $reason = htmlspecialchars($_POST['reason']);

    $stmt = $pdo->prepare("INSERT INTO reports (reporter_id, post_id, reason) VALUES (?, ?, ?)");
    $stmt->execute([$reporter_id, $post_id, $reason]);

    // Optionnel : Envoyer une notif au Super Admin s'il existe
    $stmtAdmin = $pdo->query("SELECT id FROM users WHERE role = 'super_admin' LIMIT 1");
    $admin = $stmtAdmin->fetch();
    if ($admin) {
        addNotification($pdo, $admin['id'], "🚩 Nouveau signalement sur le post #$post_id", "admin_reports.php");
    }

    header("Location: index.php?reported=1");
    exit();
}

include 'views/header.php';
?>

<div style="max-width: 500px; margin: 50px auto;">
    <div class="card" style="border-top: 4px solid var(--rouge-torii);">
        <h2 style="font-family: 'Cinzel'; color: var(--or-africain);">Signaler un contenu</h2>
        <p style="font-size: 0.9em; color: #777;">Aidez-nous à maintenir l'harmonie dans le Hobbyverse. Pourquoi signalez-vous ce post ?</p>
        
        <form method="POST">
            <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
            
            <select name="reason" style="width: 100%; background: #222; border: 1px solid #444; color: white; padding: 10px; border-radius: 5px; margin-bottom: 20px;" required>
                <option value="">-- Choisir une raison --</option>
                <option value="Harcèlement">Harcèlement ou haine</option>
                <option value="Spam">Spam ou publicité</option>
                <option value="Contenu inapproprié">Contenu inapproprié / Adulte</option>
                <option value="Autre">Autre raison</option>
            </select>

            <div style="display: flex; gap: 10px;">
                <button type="submit" style="flex: 2; background: var(--rouge-torii); color: white; border: none; padding: 10px; font-weight: bold; cursor: pointer; border-radius: 5px;">ENVOYER LE SIGNALEMENT</button>
                <a href="index.php" style="flex: 1; text-align: center; background: #333; color: white; text-decoration: none; padding: 10px; border-radius: 5px; font-size: 0.9em; line-height: 20px;">Annuler</a>
            </div>
        </form>
    </div>
</div>