<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Vérification de sécurité Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: index.php"); exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['question'])) {
    $question = htmlspecialchars($_POST['question']);
    $user_id = $_SESSION['user_id'];
    
    // Transformer la chaîne "Option 1, Option 2" en tableau JSON
    $options_raw = explode(',', $_POST['options']);
    $options = array_map('trim', $options_raw); // Nettoie les espaces
    $options_json = json_encode($options);

    try {
        $pdo->beginTransaction();

        // 1. Créer un post spécial pour le sondage
        $stmtPost = $pdo->prepare("INSERT INTO posts (user_id, content) VALUES (?, ?)");
        $content = "🗳️ NOUVEAU SONDAGE : " . $question;
        $stmtPost->execute([$user_id, $content]);
        $post_id = $pdo->lastInsertId();

        // 2. Créer le sondage lié à ce post
        $stmtPoll = $pdo->prepare("INSERT INTO polls (post_id, question, options) VALUES (?, ?, ?)");
        $stmtPoll->execute([$post_id, $question, $options_json]);

        $pdo->commit();
        header("Location: index.php"); exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Erreur lors de la création du sondage : " . $e->getMessage());
    }
}