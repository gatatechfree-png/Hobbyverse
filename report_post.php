<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (isset($_GET['id']) && isset($_SESSION['user_id'])) {
    // On incrémente un compteur de signalement (ajoute une colonne 'reports' int DEFAULT 0 dans ta table posts)
    $stmt = $pdo->prepare("UPDATE posts SET reports = reports + 1 WHERE id = ?");
    $stmt->execute([$_GET['id']]);
}
header("Location: index.php?msg=signale");
exit();