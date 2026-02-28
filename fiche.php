<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_GET['id'])) { header("Location: oeuvres.php"); exit(); }

$work_id = (int)$_GET['id'];

// Récupérer les détails de l'œuvre
$stmt = $pdo->prepare("SELECT * FROM works WHERE id = ?");
$stmt->execute([$work_id]);
$work = $stmt->fetch();

if (!$work) { die("Œuvre introuvable."); }

include 'views/header.php';
?>

<div style="display: flex; gap: 40px; flex-wrap: wrap; margin-top: 20px;">
    <div style="flex: 1; min-width: 300px;">
        <div style="border: 2px solid var(--or-africain); border-radius: 10px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
            <?php if($work['cover_image']): ?>
                <img src="assets/covers/<?php echo $work['cover_image']; ?>" style="width: 100%; display: block;">
            <?php else: ?>
                <div style="height: 450px; background: #222; display: flex; align-items: center; justify-content: center; color: #555;">Image manquante</div>
            <?php endif; ?>
        </div>
    </div>

    <div style="flex: 2; min-width: 350px;">
        <span style="color: var(--rouge-torii); font-weight: bold; letter-spacing: 2px;"><?php echo strtoupper($work['type']); ?></span>
        <h1 style="font-family: 'Cinzel'; color: var(--or-africain); font-size: 2.5em; margin: 10px 0;"><?php echo htmlspecialchars($work['title']); ?></h1>
        
        <div class="card" style="background: #111; border-left: 4px solid var(--or-africain); padding: 20px; margin: 20px 0;">
            <h3 style="color: var(--or-africain); margin-top: 0;">Synopsis</h3>
            <p style="line-height: 1.8; color: var(--beige-washi); font-size: 1.1em;">
                <?php echo nl2br(htmlspecialchars($work['description'])); ?>
            </p>
        </div>

        <div style="display: flex; gap: 20px;">
            <a href="oeuvres.php" style="color: #777; text-decoration: none; font-weight: bold;">← Retour à la bibliothèque</a>
        </div>
    </div>
</div>

</div></body></html>