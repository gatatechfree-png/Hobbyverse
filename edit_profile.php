<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$user_id = $_SESSION['user_id'];
$success = false;

// Récupérer les infos actuelles
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_mood = htmlspecialchars($_POST['mood']);
    
    if (strlen($new_mood) <= 100) {
        $update = $pdo->prepare("UPDATE users SET mood = ? WHERE id = ?");
        $update->execute([$new_mood, $user_id]);
        $success = true;
        $user['mood'] = $new_mood; // Mise à jour locale pour l'affichage immédiat
    }
}

include 'views/header.php';
?>

<div style="max-width: 600px; margin: 40px auto;">
    <div class="card" style="border-top: 4px solid var(--or-africain);">
        <h2 style="font-family: 'Cinzel'; color: var(--or-africain);">⚙️ Paramètres du Profil</h2>
        
        <?php if ($success): ?>
            <div style="background: rgba(46, 204, 113, 0.2); color: #2ecc71; padding: 10px; border-radius: 5px; margin-bottom: 20px; text-align: center; border: 1px solid #2ecc71;">
                Profil mis à jour avec succès !
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div style="margin-bottom: 20px;">
                <label style="display: block; color: #777; margin-bottom: 8px; font-size: 0.9em; text-transform: uppercase;">Ton Humeur (Mood)</label>
                <input type="text" name="mood" value="<?php echo htmlspecialchars($user['mood']); ?>" 
                       maxlength="100" placeholder="Ex: En train de peindre des Gobelins..."
                       style="width: 100%; background: #000; border: 1px solid #333; color: white; padding: 12px; border-radius: 5px; outline: none; transition: 0.3s;"
                       onfocus="this.style.borderColor='var(--or-africain)'"
                       onblur="this.style.borderColor='#333'">
                <small style="color: #555;">Max 100 caractères.</small>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" style="flex: 2; background: var(--or-africain); color: black; border: none; padding: 12px; font-weight: bold; border-radius: 5px; cursor: pointer;">
                    SAUVEGARDER
                </button>
                <a href="profil.php" style="flex: 1; text-align: center; text-decoration: none; background: #333; color: white; padding: 12px; border-radius: 5px; font-size: 0.9em;">
                    RETOUR
                </a>
            </div>
        </form>
    </div>
</div>

</body></html>