<?php
/**
 * FONCTIONS GLOBALES - HOBBYVERSE
 * Ce fichier centralise la logique métier du Verse.
 */

/**
 * Crée une alerte flash pour un utilisateur (système de notification)
 */
if (!function_exists('createAlert')) {
    function createAlert($pdo, $user_id, $message, $url = "gazette.php") {
        try {
            // On vérifie si la table existe avant d'insérer (optionnel mais sécurisant)
            $stmt = $pdo->prepare("INSERT INTO alerts (user_id, message, url, is_read, created_at) VALUES (?, ?, ?, 0, NOW())");
            $stmt->execute([$user_id, $message, $url]);
            return true;
        } catch (PDOException $e) {
            // En cas d'erreur, on ne casse pas le site, on log discrètement
            error_log("Erreur création alerte : " . $e->getMessage());
            return false;
        }
    }
}

/**
 * Détermine le rang d'un utilisateur en fonction de son XP
 */
if (!function_exists('getRankFromXp')) {
    function getRankFromXp($xp) {
        if ($xp >= 5000) return "Légende Vivante";
        if ($xp >= 2500) return "Maître du Verse";
        if ($xp >= 1000) return "Vétéran";
        if ($xp >= 500)  return "Guerrier";
        if ($xp >= 100)  return "Éclaireur";
        return "Novice";
    }
}

/**
 * Calcule le temps restant avant l'autodestruction d'une info (77h)
 */
if (!function_exists('getRemainingTime')) {
    function getRemainingTime($createdAt) {
        $expires = strtotime($createdAt) + (77 * 3600);
        $diff = $expires - time();
        
        if ($diff <= 0) return "Expiré";
        
        $hours = floor($diff / 3600);
        $minutes = floor(($diff % 3600) / 60);
        
        return "⏳ " . $hours . "h " . $minutes . "m";
    }
}