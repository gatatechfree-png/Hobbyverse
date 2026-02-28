<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $sender_id = $_SESSION['user_id'];
    $receiver_id = (int)$_POST['receiver_id'];
    $message = htmlspecialchars($_POST['message']);
    $redirect = $_POST['redirect'] ?? 'profil';

    if (!empty($message)) {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$sender_id, $receiver_id, $message]);

        // Optionnel : Notifier le destinataire
        $notif_msg = $_SESSION['username'] . " vous a envoyé un message secret.";
        $pdo->prepare("INSERT INTO notifications (user_id, message, type, link) VALUES (?, ?, 'message', ?)")
            ->execute([$receiver_id, $notif_msg, "messages.php?id=".$sender_id]);
    }

    if ($redirect === 'messages') {
        header("Location: messages.php?id=" . $receiver_id);
    } else {
        header("Location: profil.php?id=" . $receiver_id . "&sent=1");
    }
    exit();
}