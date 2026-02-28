<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (isset($_GET['id']) && isset($_SESSION['user_id'])) {
    $post_id = $_GET['id'];
    $user_id = $_SESSION['user_id'];

    // Vérifier si c'est l'auteur ou l'admin (Gata)
    $check = $pdo->prepare("SELECT user_id FROM posts WHERE id = ?");
    $check->execute([$post_id]);
    $post = $check->fetch();

    if ($post && ($post['user_id'] == $user_id || $_SESSION['role'] === 'admin')) {
        // Suppression du post (et des échos liés via parent_id)
        $pdo->prepare("DELETE FROM posts WHERE id = ? OR parent_id = ?")->execute([$post_id, $post_id]);
    }
}
header("Location: index.php");
exit();