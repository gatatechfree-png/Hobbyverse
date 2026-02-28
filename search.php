<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$query = isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '';

$results_users = [];
$results_works = [];

if (!empty($query)) {
    // 1. Chercher des membres
    $stmtUsers = $pdo->prepare("SELECT id, username, xp FROM users WHERE username LIKE ? LIMIT 10");
    $stmtUsers->execute(["%$query%"]);
    $results_users = $stmtUsers->fetchAll();

    // 2. Chercher des œuvres (Mangas, Animes...)
    $stmtWorks = $pdo->prepare("SELECT id, title, type FROM works WHERE title LIKE ? OR description LIKE ? LIMIT 10");
    $stmtWorks->execute(["%$query%", "%$query%"]);
    $results_works = $stmtWorks->fetchAll();
}

include 'views/header.php';
?>

<h2 style="font-family: 'Cinzel'; color: var(--or-africain);">Résultats pour : "<?php echo $query; ?>"</h2>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px;">
    
    <section>
        <h3 style="border-bottom: 2px solid #333; padding-bottom: 10px;">👥 Membres</h3>
        <?php if (empty($results_users)): ?>
            <p style="color: #666;">Aucun membre trouvé.</p>
        <?php else: ?>
            <?php foreach ($results_users as $u): ?>
                <a href="profil.php?id=<?php echo $u['id']; ?>" style="text-decoration: none;">
                    <div class="card" style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px; transition: 0.3s;">
                        <div style="width: 40px; height: 40px; background: #333; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--or-africain); font-weight: bold;">
                            <?php echo strtoupper(substr($u['username'], 0, 1)); ?>
                        </div>
                        <div>
                            <strong style="color: white;"><?php echo htmlspecialchars($u['username']); ?></strong><br>
                            <small style="color: var(--or-africain);"><?php echo $u['xp']; ?> XP</small>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section>
        <h3 style="border-bottom: 2px solid #333; padding-bottom: 10px;">📚 Œuvres</h3>
        <?php if (empty($results_works)): ?>
            <p style="color: #666;">Aucune œuvre trouvée.</p>
        <?php else: ?>
            <?php foreach ($results_works as $w): ?>
                <div class="card" style="margin-bottom: 10px;">
                    <span style="font-size: 0.7em; background: var(--rouge-torii); padding: 2px 6px; border-radius: 3px; color: white; float: right;">
                        <?php echo $w['type']; ?>
                    </span>
                    <strong style="color: var(--or-africain);"><?php echo htmlspecialchars($w['title']); ?></strong>
                    <br>
                    <a href="work_details.php?id=<?php echo $w['id']; ?>" style="color: #777; font-size: 0.8em; text-decoration: none;">Voir la fiche →</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

</div>

</div></body></html>