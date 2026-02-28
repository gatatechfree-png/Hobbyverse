<?php
require_once '../config/db.php'; // Ou 'config/db.php' selon l'emplacement
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    die("Accès refusé.");
}

$type = $_GET['type'] ?? null;
$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    if ($type === 'work') {
        $stmt = $pdo->prepare("DELETE FROM works WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: ../library.php?success=1");
    } elseif ($type === 'post') {
        $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: ../index.php?success=1");
    } elseif ($type === 'comment') {
        $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: ../index.php?success=1");
    }
}
exit();