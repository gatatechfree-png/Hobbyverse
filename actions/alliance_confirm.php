<?php
require_once '../config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id']) || !isset($_GET['from'])) {
    header("Location: ../notifications.php");
    exit();
}

$myId = $_SESSION['user_id'];
$senderId = intval($_GET['from']);
$action = $_GET['action'] ?? 'decline';
$notifId = isset($_GET['notif_id']) ? intval($_GET['notif_id']) : null; // Optionnel : pour supprimer la notif précise

// Vérification de sécurité : l'expéditeur existe-t-il toujours ?
$checkUser = $pdo->prepare("SELECT id FROM users WHERE id = ?");
$checkUser->execute([$senderId]);
$userExists = $checkUser->fetch();

if (!$userExists) {
    header("Location: ../notifications.php?error=user_not_found");
    exit();
}

try {
    $pdo->beginTransaction();

    if ($action === 'accept') {
        // 1. Mise à jour du statut de l'alliance
        $stmt = $pdo->prepare("UPDATE alliances SET status = 'accepted' 
                                WHERE (user_id_1 = ? AND user_id_2 = ?) 
                                OR (user_id_1 = ? AND user_id_2 = ?)");
        $stmt->execute([$senderId, $myId, $myId, $senderId]);
        
        // 2. Notification de retour pour l'expéditeur
        $msg = $_SESSION['username'] . " a accepté votre alliance ! ⚔️";
        $notif = $pdo->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
        $notif->execute([$senderId, $msg]);

    } else {
        // Si on décline, on supprime la demande d'alliance
        $stmt = $pdo->prepare("DELETE FROM alliances 
                                WHERE ((user_id_1 = ? AND user_id_2 = ?) 
                                OR (user_id_1 = ? AND user_id_2 = ?)) 
                                AND status = 'pending'");
        $stmt->execute([$senderId, $myId, $myId, $senderId]);
    }

    // 3. NETTOYAGE : Supprimer la notification de demande pour qu'elle disparaisse de l'écran
    // On supprime la notification qui concernait cette demande d'alliance
    $cleanup = $pdo->prepare("DELETE FROM notifications WHERE user_id = ? AND message LIKE ?");
    $cleanup->execute([$myId, "%souhaite devenir votre allié%"]);

    $pdo->commit();
    header("Location: ../notifications.php?success=1");
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    die("Erreur lors de l'opération : " . $e->getMessage());
}