<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: index.php"); exit();
}

$user_id = $_SESSION['user_id'];
$post_id = (int)$_GET['id'];

// 1. Vérifier si on a déjà liké
$check = $pdo->prepare("SELECT id FROM post_likes WHERE post_id = ? AND user_id = ?");
$check->execute([$post_id, $user_id]);
$existing = $check->fetch();

if ($existing) {
    // Si déjà liké, on retire le like (Unlike)
    $pdo->prepare("DELETE FROM post_likes WHERE id = ?")->execute([$existing['id']]);
} else {
    // Sinon, on ajoute le like
    $pdo->prepare("INSERT INTO post_likes (post_id, user_id) VALUES (?, ?)")->execute([$post_id, $user_id]);

    // 2. Récupérer l'auteur du post pour le notifier et lui donner de l'XP
    $stmtAuthor = $pdo->prepare("SELECT user_id FROM posts WHERE id = ?");
    $stmtAuthor->execute([$post_id]);
    $postAuthorId = $stmtAuthor->fetchColumn();

    if ($postAuthorId && $postAuthorId != $user_id) {
        // Notification à l'auteur
        $msg = $_SESSION['username'] . " a aimé votre publication !";
        addNotification($pdo, $postAuthorId, $msg, "index.php#post-" . $post_id);
        
        // Bonus d'XP pour l'auteur (Optionnel : +2 XP)
        $pdo->prepare("UPDATE users SET xp = xp + 2 WHERE id = ?")->execute([$postAuthorId]);
    }
}

// Retour à la page d'où on vient
header("Location: " . $_SERVER['HTTP_REFERER']);
exit();