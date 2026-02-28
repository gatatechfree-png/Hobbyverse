<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Vérification stricte du rôle
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    exit("Accès refusé : Autorité insuffisante.");
}

$action = $_GET['action'] ?? null;
$id = (int)($_GET['id'] ?? 0);

if ($id && $action) {
    try {
        if ($action === 'ban') {
            // Suppression de l'utilisateur (Ban définitif)
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
        } 
        elseif ($action === 'promote') {
            // Promotion au rang de modérateur
            $stmt = $pdo->prepare("UPDATE users SET role = 'moderator' WHERE id = ?");
            $stmt->execute([$id]);
        } 
        elseif ($action === 'resolve_report') {
            // Marquer le signalement comme traité (le fait disparaître du Dashboard)
            $stmt = $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?");
            $stmt->execute([$id]);
        }
    } catch (PDOException $e) {
        die("Erreur lors de l'action admin : " . $e->getMessage());
    }
}

// Redirection vers le dashboard avec un petit paramètre de succès
header("Location: admin.php?success=1");
exit();