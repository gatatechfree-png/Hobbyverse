<?php
session_start();
require_once 'config/db.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        if ($password === $user['password'] || password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            header("Location: index.php");
            exit();
        } else {
            $error = "Mot de passe incorrect.";
        }
    } else {
        $error = "Utilisateur non trouvé.";
    }
}

include 'views/header.php';
?>

<style>
    /* L'écran qui se déchire */
    .manga-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 9999;
        pointer-events: none;
        display: flex;
    }
    .door-left, .door-right {
        width: 50%;
        height: 100%;
        background: #000;
        transition: transform 1.2s cubic-bezier(0.77, 0, 0.175, 1);
        display: flex;
        align-items: center;
    }
    .door-left { justify-content: flex-end; border-right: 1px solid var(--or-africain); }
    .door-right { justify-content: flex-start; border-left: 1px solid var(--or-africain); }

    /* Lueur dorée centrale lors de l'ouverture */
    .door-left::after, .door-right::after {
        content: '';
        position: absolute;
        width: 4px;
        height: 100%;
        background: var(--or-africain);
        box-shadow: 0 0 20px var(--or-africain);
    }

    /* Animation déclenchée au chargement */
    body.loaded .door-left { transform: translateX(-100%); }
    body.loaded .door-right { transform: translateX(100%); }
    
    /* Animation du formulaire qui apparaît avec un effet de zoom héroïque */
    .heroic-entry {
        animation: heroZoom 1.5s ease-out forwards;
        opacity: 0;
    }

    @keyframes heroZoom {
        0% { transform: scale(0.8) translateY(30px); opacity: 0; filter: blur(10px); }
        50% { opacity: 0.5; }
        100% { transform: scale(1) translateY(0); opacity: 1; filter: blur(0); }
    }

    /* Vibration lors du survol du bouton */
    .btn-spirit:hover {
        animation: spiritShake 0.2s infinite;
        box-shadow: 0 0 20px var(--or-africain);
    }

    @keyframes spiritShake {
        0% { transform: translate(1px, 1px) rotate(0deg); }
        25% { transform: translate(-1px, -2px) rotate(-1deg); }
        50% { transform: translate(-3px, 0px) rotate(1deg); }
        100% { transform: translate(1px, -1px) rotate(0deg); }
    }
</style>

<div class="manga-overlay">
    <div class="door-left"></div>
    <div class="door-right"></div>
</div>

<div class="heroic-entry" style="max-width: 450px; margin: 80px auto; background: #0d0d0d; padding: 40px; border-radius: 15px; border: 1px solid #222; box-shadow: 0 0 50px rgba(0,0,0,1); text-align: center; position: relative; overflow: hidden;">
    
    <div style="position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(197, 160, 89, 0.05) 0%, transparent 70%); z-index: 0;"></div>

    <div style="position: relative; z-index: 1; margin-bottom: 25px;">
        <img src="assets/img/logo_hobbyverse.png" alt="HobbyVerse" style="width: 140px; height: auto; filter: drop-shadow(0 0 15px rgba(197, 160, 89, 0.5));">
        <h2 style="font-family: 'Cinzel', serif; color: var(--or-africain); margin-top: 15px; letter-spacing: 4px; font-size: 1.8em;">BIENVENUE</h2>
        <p style="color: #444; font-size: 0.7em; letter-spacing: 2px; text-transform: uppercase;">Préparez-vous à l'éveil</p>
        <div style="width: 80px; height: 1px; background: linear-gradient(to right, transparent, var(--or-africain), transparent); margin: 15px auto;"></div>
    </div>
    
    <?php if($error): ?>
        <div style="background: rgba(158, 27, 27, 0.2); border: 1px solid var(--rouge-torii); color: #ff9999; padding: 12px; border-radius: 5px; margin-bottom: 20px; font-size: 0.9em; animation: heroZoom 0.3s;">
            🚫 <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" style="display: flex; flex-direction: column; gap: 20px; position: relative; z-index: 1;">
        <div style="text-align: left;">
            <label style="font-size: 0.75em; color: #555; text-transform: uppercase; margin-left: 5px; font-weight: bold;">Sceau d'identité (Email)</label>
            <input type="email" name="email" placeholder="aventurier@hobbyverse.com" required 
                   style="width: 100%; padding: 14px; background: #050505; border: 1px solid #222; color: white; border-radius: 4px; margin-top: 5px; box-sizing: border-box; transition: 0.3s; outline: none;" 
                   onfocus="this.style.borderColor='var(--or-africain)'; this.style.boxShadow='0 0 10px rgba(197, 160, 89, 0.1)'"
                   onblur="this.style.borderColor='#222'">
        </div>

        <div style="text-align: left;">
            <label style="font-size: 0.75em; color: #555; text-transform: uppercase; margin-left: 5px; font-weight: bold;">Clé Secrète</label>
            <input type="password" name="password" placeholder="••••••••" required 
                   style="width: 100%; padding: 14px; background: #050505; border: 1px solid #222; color: white; border-radius: 4px; margin-top: 5px; box-sizing: border-box; transition: 0.3s; outline: none;"
                   onfocus="this.style.borderColor='var(--or-africain)';"
                   onblur="this.style.borderColor='#222'">
        </div>
        
        <button type="submit" class="btn-spirit" style="background: var(--or-africain); color: black; padding: 16px; font-weight: 900; border: none; cursor: pointer; border-radius: 4px; font-family: 'Cinzel'; text-transform: uppercase; letter-spacing: 2px; transition: 0.3s; margin-top: 10px;">
            Invoquer l'Accès
        </button>
    </form>

    <p style="margin-top: 30px; font-size: 0.8em; color: #444; position: relative; z-index: 1;">
        Nouvelle âme dans le Verse ? <a href="register.php" style="color: var(--or-africain); text-decoration: none; font-weight: bold; border-bottom: 1px solid transparent; transition: 0.3s;" onmouseover="this.style.borderColor='var(--or-africain)'">Commencer son épopée</a>
    </p>
</div>

<script>
    // Déclenche l'ouverture des portes au chargement
    window.addEventListener('load', function() {
        setTimeout(() => {
            document.body.classList.add('loaded');
        }, 300); // Petit délai pour laisser le temps au rendu
    });
</script>

</body>
</html>