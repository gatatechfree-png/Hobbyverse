<?php
require_once 'config/db.php';

// On récupère TOUS les pays avec leur nom pour la liste
$queryCountries = $pdo->query("SELECT * FROM countries ORDER BY name ASC");
$countries = $queryCountries->fetchAll();

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Nettoyage des données pour éviter les failles XSS
    $username = htmlspecialchars($_POST['username']);
    $email = htmlspecialchars($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $country_id = $_POST['country_id'];

    try {
        // On vérifie si l'utilisateur existe déjà pour donner un message clair
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $check->execute([$email, $username]);
        
        if ($check->rowCount() > 0) {
            $message = "<p style='color: #9e1b1b; text-align:center;'>Erreur : Pseudo ou email déjà utilisé.</p>";
        } else {
            // Insertion millimétrée : on initialise XP et MONEY à 0
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, country_id, xp, money, role) VALUES (?, ?, ?, ?, 0, 0, 'user')");
            $stmt->execute([$username, $email, $password, $country_id]);
            
            $message = "<p style='color: #c5a059; text-align:center;'>Inscription réussie ! <a href='login.php' style='color:white;'>Connecte-toi ici</a>.</p>";
        }
    } catch (PDOException $e) {
        $message = "<p style='color: #9e1b1b; text-align:center;'>Une erreur technique est survenue.</p>";
    }
}

// On récupère les infos du boss pour le header
$queryAdmin = $pdo->query("SELECT username FROM users WHERE role = 'super_admin' LIMIT 1");
$admin = $queryAdmin->fetch();

include 'views/header.php';
?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<div style="max-width: 500px; margin: 40px auto; background: #1a1a1a; padding: 30px; border-radius: 10px; border: 1px solid var(--or-africain); box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
    <h2 style="font-family: 'Cinzel'; color: var(--or-africain); text-align: center; font-size: 1.8em;">Rejoindre l'Aventure</h2>
    
    <?php echo $message; ?>

    <form method="POST" style="display: flex; flex-direction: column; gap: 15px; margin-top: 20px;">
        <input type="text" name="username" placeholder="Pseudo (ex: Luffy99)" required style="padding: 12px; background: #222; border: 1px solid #444; color: white; border-radius: 5px;">
        
        <input type="email" name="email" placeholder="Ton adresse email" required style="padding: 12px; background: #222; border: 1px solid #444; color: white; border-radius: 5px;">
        
        <input type="password" name="password" placeholder="Mot de passe sécurisé" required style="padding: 12px; background: #222; border: 1px solid #444; color: white; border-radius: 5px;">
        
        <div style="display: flex; flex-direction: column; gap: 8px;">
            <label for="country_id" style="color: #888; font-size: 0.9em;">📍 Ton Pays (pour adapter la monnaie) :</label>
            <select name="country_id" id="country_select" required style="width: 100%;">
                <option value="" disabled selected>-- Cherche ton pays --</option>
                <?php foreach ($countries as $country): ?>
                    <option value="<?php echo $country['id']; ?>">
                        <?php echo htmlspecialchars($country['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" style="background: var(--or-africain); color: black; padding: 15px; font-weight: bold; border: none; cursor: pointer; border-radius: 5px; margin-top: 10px; font-family: 'Cinzel'; transition: 0.3s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
            S'INSCRIRE SUR HOBBYVERSE
        </button>
    </form>
    
    <p style="text-align: center; margin-top: 20px;">
        <a href="login.php" style="color: var(--beige-washi); text-decoration: none; font-size: 0.9em;">Déjà membre ? Se connecter</a>
    </p>
</div>

<script>
$(document).ready(function() {
    // Initialisation du champ de recherche dans la liste des pays
    $('#country_select').select2();
});
</script>

<style>
/* Petit correctif visuel pour Select2 dans ton thème sombre */
.select2-container--default .select2-selection--single {
    background-color: #222;
    border: 1px solid #444;
    height: 45px;
    display: flex;
    align-items: center;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    color: white;
}
.select2-dropdown {
    background-color: #222;
    color: white;
    border: 1px solid #444;
}
.select2-search__field {
    background-color: #333 !important;
    color: white !important;
}
</style>

</body>
</html>