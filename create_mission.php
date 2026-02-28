<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Sécurité : Seul le Super Admin (Fondateur) peut créer des quêtes
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: index.php"); 
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['mission_title']);
    $description = trim($_POST['mission_desc'] ?? "Une nouvelle mission impériale vient d'être décrétée."); // Optionnel si tu ajoutes un champ desc
    $xp = (int)$_POST['xp_reward'];
    
    // Type d'action par défaut pour la validation automatique
    $action_type = 'post'; 

    if (!empty($title) && $xp > 0) {
        try {
            // OPTIONNEL : On vide la table quests pour qu'il n'y ait qu'UN SEUL décret à la fois
            // Supprime les deux barres // ci-dessous si tu veux que chaque nouvelle quête remplace la précédente
            $pdo->query("TRUNCATE TABLE quests"); 

            // Insertion du nouveau décret
            $stmt = $pdo->prepare("INSERT INTO quests (title, description, xp_reward, action_type) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $description, $xp, $action_type]);

            // Redirection vers le tableau de bord avec succès
            header("Location: admin.php?success=mission_deployee");
            exit();
        } catch (PDOException $e) {
            header("Location: admin.php?error=db_failure");
            exit();
        }
    }
}

// Si accès direct ou données manquantes
header("Location: admin.php?error=data_missing");
exit();