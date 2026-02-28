<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id']) || !isset($_POST['poll_id'])) {
    header("Location: index.php"); exit();
}

$user_id = $_SESSION['user_id'];
$poll_id = (int)$_POST['poll_id'];
$choice = (int)$_POST['choice'];

try {
    $stmt = $pdo->prepare("INSERT INTO poll_votes (poll_id, user_id, choice_index) VALUES (?, ?, ?)");
    $stmt->execute([$poll_id, $user_id, $choice]);

    // Bonus d'XP pour avoir voté
    $pdo->prepare("UPDATE users SET xp = xp + 1 WHERE id = ?")->execute([$user_id]);

} catch (PDOException $e) {
    // Si l'utilisateur a déjà voté, l'insertion échouera à cause de UNIQUE KEY
}

header("Location: " . $_SERVER['HTTP_REFERER']);
exit();