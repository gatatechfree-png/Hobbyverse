<?php
require_once 'config/db.php';
include 'views/header.php';

// Sécurité : Il faut être connecté pour postuler
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$message = "";
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = htmlspecialchars($_POST['name']);
    $description = htmlspecialchars($_POST['description']);
    $city = htmlspecialchars($_POST['city']);
    $country = htmlspecialchars($_POST['country']);
    $link = htmlspecialchars($_POST['link']);
    
    try {
        // On vérifie si l'utilisateur n'a pas déjà une boutique
        $check = $pdo->prepare("SELECT id FROM merchants WHERE user_id = ?");
        $check->execute([$user_id]);
        
        if ($check->rowCount() > 0) {
            $message = "already_exists";
        } else {
            // Insertion avec logo par défaut et balance à 0
            $stmt = $pdo->prepare("INSERT INTO merchants (user_id, name, description, city, country, link, logo_path, accepts_hp, is_partner, balance) VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, 0)");
            if ($stmt->execute([$user_id, $name, $description, $city, $country, $link, 'default_shop.jpg'])) {
                $message = "success";
            } else {
                $message = "error";
            }
        }
    } catch (PDOException $e) {
        $message = "error";
    }
}
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="container" style="max-width: 600px; margin: 50px auto; padding-bottom: 50px;">
    <div style="background: #0d0d0d; padding: 40px; border-radius: 20px; border: 1px solid var(--or-africain); box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
        
        <h2 style="font-family: 'Cinzel'; color: var(--or-africain); text-align: center; margin-bottom: 10px;">REJOINDRE LA CARAVANE</h2>
        <p style="color: #666; text-align: center; font-size: 0.9em; margin-bottom: 30px;">Devenez un marchand officiel de Hobbyverse et commencez à accepter les HP.</p>

        <?php if ($message === "success"): ?>
            <script>
                Swal.fire({
                    title: 'Candidature reçue !',
                    text: 'Les Grands Sages examinent vos parchemins. Réponse sous 24h.',
                    icon: 'success',
                    background: '#0d0d0d',
                    color: '#fff',
                    confirmButtonColor: '#d4af37',
                    confirmButtonText: 'Parfait'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'profil.php';
                    }
                });
            </script>
        <?php elseif ($message === "already_exists"): ?>
            <div style="color: #e67e22; background: rgba(230, 126, 34, 0.1); padding: 15px; border-radius: 5px; text-align: center; font-size: 0.8em; border: 1px solid #e67e22; margin-bottom: 20px;">
                ⚠️ Vous avez déjà une candidature en cours d'examen.
            </div>
        <?php elseif ($message === "error"): ?>
            <div style="color: #e74c3c; background: rgba(231, 76, 60, 0.1); padding: 15px; border-radius: 5px; text-align: center; font-size: 0.8em; border: 1px solid #e74c3c; margin-bottom: 20px;">
                ❌ Une erreur est survenue lors de l'envoi. Veuillez réessayer.
            </div>
        <?php endif; ?>

        <form action="" method="POST" style="display: flex; flex-direction: column; gap: 20px;">
            <div>
                <label style="display: block; color: #aaa; font-size: 0.75em; margin-bottom: 8px; letter-spacing: 1px;">NOM DE L'ENSEIGNE</label>
                <input type="text" name="name" placeholder="Ex: Konoha Store" required style="width: 100%; background: #1a1a1a; border: 1px solid #333; color: white; padding: 12px; border-radius: 5px; outline: none; transition: 0.3s;" onfocus="this.style.borderColor='var(--or-africain)'" onblur="this.style.borderColor='#333'">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div>
                    <label style="display: block; color: #aaa; font-size: 0.75em; margin-bottom: 8px;">VILLE</label>
                    <input type="text" name="city" placeholder="Ex: Dakar" required style="width: 100%; background: #1a1a1a; border: 1px solid #333; color: white; padding: 12px; border-radius: 5px; outline: none;">
                </div>
                <div>
                    <label style="display: block; color: #aaa; font-size: 0.75em; margin-bottom: 8px;">PAYS</label>
                    <input type="text" name="country" placeholder="Ex: Sénégal" required style="width: 100%; background: #1a1a1a; border: 1px solid #333; color: white; padding: 12px; border-radius: 5px; outline: none;">
                </div>
            </div>

            <div>
                <label style="display: block; color: #aaa; font-size: 0.75em; margin-bottom: 8px;">LIEN VITRINE (Instagram, Facebook, Site)</label>
                <input type="url" name="link" placeholder="https://instagram.com/ma-boutique" required style="width: 100%; background: #1a1a1a; border: 1px solid #333; color: white; padding: 12px; border-radius: 5px; outline: none;">
            </div>

            <div>
                <label style="display: block; color: #aaa; font-size: 0.75em; margin-bottom: 8px;">VOTRE INVENTAIRE (En quelques mots)</label>
                <textarea name="description" rows="3" placeholder="Figurines, Mangas, Goodies personnalisés..." required style="width: 100%; background: #1a1a1a; border: 1px solid #333; color: white; padding: 12px; border-radius: 5px; outline: none; resize: none;"></textarea>
            </div>

            <div style="background: rgba(212, 175, 55, 0.05); padding: 15px; border-radius: 8px; border-left: 3px solid var(--or-africain);">
                <p style="color: #888; font-size: 0.75em; margin: 0; line-height: 1.4;">
                    ℹ️ En postulant, vous acceptez que Hobbyverse prélève une commission sur les transactions en HP pour garantir la sécurité du système de séquestre.
                </p>
            </div>

            <button type="submit" style="background: var(--or-africain); color: black; border: none; padding: 15px; border-radius: 5px; font-weight: bold; cursor: pointer; font-family: 'Cinzel'; margin-top: 10px; transition: 0.3s; letter-spacing: 1px;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
                DÉPOSER MA CANDIDATURE
            </button>
        </form>
    </div>
</div>

<?php include 'views/footer.php'; ?>