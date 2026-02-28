<?php
require_once 'config/db.php';
session_start();

// 1. Sécurité : Vérification stricte du rôle
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: index.php");
    exit();
}

// 2. Vérification de l'ID et jeton de sécurité (optionnel mais conseillé)
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // Empêcher l'auto-suppression
    if ($id === (int)$_SESSION['user_id']) {
        header("Location: admin_dashboard.php?error=self_delete");
        exit();
    }

    try {
        $pdo->beginTransaction();

        // OPTION A : La suppression totale (Attention aux clés étrangères)
        // Si tu as configuré "ON DELETE CASCADE" dans ta DB, c'est bon.
        // Sinon, il vaut mieux "Désactiver" le compte :
        
        /* $stmt = $pdo->prepare("UPDATE users SET status = 'banned' WHERE id = ?"); 
        */

        // Si tu tiens à la suppression physique :
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);

        $pdo->commit();
        header("Location: admin_dashboard.php?msg=user_deleted");
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        header("Location: admin_dashboard.php?error=db_error");
        exit();
    }
}

header("Location: admin_dashboard.php");
exit();