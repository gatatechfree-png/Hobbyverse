<?php
require_once '../config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) { exit; }

$userId = $_SESSION['user_id'];
$notifId = isset($_GET['id']) ? intval($_GET['id']) : null;
$action = isset($_GET['action']) ? $_GET['action'] : '';

try {
    if ($action === 'clear_all') {
        // Option 1 : Suppression totale
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ?");
        $stmt->execute([$userId]);
        
    } elseif ($action === 'read_all') {
        // Option 2 : Tout marquer comme lu (si tu as une colonne 'is_read')
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$userId]);

    } elseif ($notifId) {
        // Suppression d'une seule notification
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
        $stmt->execute([$notifId, $userId]);
    }
} catch (Exception $e) {
    // On échoue silencieusement ou on log l'erreur
}

// Redirection intelligente : on retourne d'où on vient ou vers notifications.php par défaut
$referer = $_SERVER['HTTP_REFERER'] ?? '../notifications.php';
header("Location: " . $referer);
exit();