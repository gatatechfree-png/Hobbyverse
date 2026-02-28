function checkQuest($pdo, $user_id, $action_type) {
    // 1. Chercher si une quête correspond à cette action (ex: 'comment')
    $stmt = $pdo->prepare("SELECT id, xp_reward, title FROM quests WHERE action_type = ?");
    $stmt->execute([$action_type]);
    $quest = $stmt->fetch();

    if ($quest) {
        // 2. Vérifier si l'utilisateur n'a pas DÉJÀ fait cette quête aujourd'hui 
        $check = $pdo->prepare("SELECT id FROM user_quests WHERE user_id = ? AND quest_id = ? AND DATE(completed_at) = CURDATE()");
        $check->execute([$user_id, $quest['id']]);
        
        if (!$check->fetch()) {
            // 3. Calcul du gain de HP (10% de l'XP)
            $hp_reward = ceil($quest['xp_reward'] * 0.1); 

            // 4. MISE À JOUR : On donne l'XP ET les Hobby-Pièces (money)
            $update = $pdo->prepare("UPDATE users SET xp = xp + ?, money = money + ? WHERE id = ?");
            $update->execute([$quest['xp_reward'], $hp_reward, $user_id]);
            
            // 5. Enregistrer la quête comme terminée
            $pdo->prepare("INSERT INTO user_quests (user_id, quest_id, completed_at) VALUES (?, ?, NOW())")
                ->execute([$user_id, $quest['id']]);
            
            // --- NOUVEAUTÉ : 6. Enregistrer la transaction dans l'historique ---
            $descTransaction = "Récompense Quête : " . $quest['title'];
            $insTrans = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description, created_at) VALUES (?, ?, 'quest', ?, NOW())");
            $insTrans->execute([$user_id, $hp_reward, $descTransaction]);
            
            // 7. Envoyer la notification de succès
            $msg = "🏆 Quête accomplie : " . $quest['title'] . " (+" . $quest['xp_reward'] . " XP & +" . $hp_reward . " HP)";
            $pdo->prepare("INSERT INTO notifications (user_id, message, type, created_at) VALUES (?, ?, 'quest', NOW())")
                ->execute([$user_id, $msg]);
        }
    }
}