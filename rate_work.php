<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Sécurité : Il faut être connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['work_id'], $_POST['rating'])) {
    $user_id = $_SESSION['user_id'];
    $work_id = (int)$_POST['work_id'];
    $rating = (int)$_POST['rating'];

    // Validation de la note (entre 1 et 5)
    if ($rating < 1) $rating = 1;
    if ($rating > 5) $rating = 5;

    try {
        $pdo->beginTransaction();

        // 1. Vérifier si l'utilisateur a déjà noté cette œuvre
        $check = $pdo->prepare("SELECT id FROM ratings WHERE user_id = ? AND work_id = ?");
        $check->execute([$user_id, $work_id]);
        $existing = $check->fetch();

        if ($existing) {
            // Mise à jour de la note existante
            $stmt = $pdo->prepare("UPDATE ratings SET rating = ? WHERE id = ?");
            $stmt->execute([$rating, $existing['id']]);
        } else {
            // Nouvelle note + Gain de 5 XP
            $stmt = $pdo->prepare("INSERT INTO ratings (work_id, user_id, rating) VALUES (?, ?, ?)");
            $stmt->execute([$work_id, $user_id, $rating]);
            
            $pdo->prepare("UPDATE users SET xp = xp + 5 WHERE id = ?")->execute([$user_id]);
        }

        $pdo->commit();
        // Retour à la bibliothèque (avec ancre si possible)
        header("Location: oeuvres.php"); exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Erreur lors de la notation : " . $e->getMessage());
    }
}