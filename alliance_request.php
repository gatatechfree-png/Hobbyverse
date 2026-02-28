<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$senderId = $_SESSION['user_id'];
$receiverId = intval($_GET['id']);

if ($senderId === $receiverId) { header("Location: profil.php"); exit(); }

// 1. Vérifier si une alliance existe déjà
$stmt = $pdo->prepare("SELECT id FROM alliances WHERE (user_id_1 = ? AND user_id_2 = ?) OR (user_id_1 = ? AND user_id_2 = ?)");
$stmt->execute([$senderId, $receiverId, $receiverId, $senderId]);

if (!$stmt->fetch()) {
    // 2. Créer la demande
    $ins = $pdo->prepare("INSERT INTO alliances (user_id_1, user_id_2, status) VALUES (?, ?, 'pending')");
    $ins->execute([$senderId, $receiverId]);

    // 3. Envoyer une notification (CORRIGÉ : on ajoute sender_id)
    $notifMsg = $_SESSION['username'] . " souhaite sceller une alliance avec vous. 🤝";
    
    // On précise bien sender_id pour que le bouton Accepter fonctionne plus tard
    $notif = $pdo->prepare("INSERT INTO notifications (user_id, sender_id, message, type, is_read, created_at) VALUES (?, ?, ?, 'alliance', 0, NOW())");
    $notif->execute([$receiverId, $senderId, $notifMsg]);
}

header("Location: profil.php?id=" . $receiverId . "&request_sent=1");
exit();