<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Protection : si pas admin, redirection immédiate
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: index.php");
    exit();
}

// --- STATISTIQUES RAPIDES ---
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalPosts = $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$totalXP = $pdo->query("SELECT SUM(xp) FROM users")->fetchColumn();

// --- RÉCUPÉRATION DES SIGNALEMENTS EN ATTENTE ---
$reports = $pdo->query("
    SELECT reports.*, users.username as reporter_name, posts.content as post_content 
    FROM reports 
    JOIN users ON reports.reporter_id = users.id 
    JOIN posts ON reports.post_id = posts.id 
    WHERE reports.status = 'pending'
    ORDER BY reports.created_at DESC
")->fetchAll();

// --- LISTE DES UTILISATEURS ---
$users = $pdo->query("SELECT users.*, countries.name as country_name FROM users LEFT JOIN countries ON users.country_id = countries.id ORDER BY created_at DESC")->fetchAll();

include 'views/header.php';
?>

<div style="max-width: 1200px; margin: 0 auto;">
    <h2 style="font-family: 'Cinzel'; color: var(--or-africain); border-bottom: 2px solid var(--or-africain); padding-bottom: 10px;">🛡️ Dashboard Administration</h2>

    <div style="display: flex; gap: 20px; margin: 30px 0;">
        <div class="card" style="flex: 1; text-align: center; border-top: 3px solid var(--or-africain);">
            <h3 style="margin: 0; font-size: 2em;"><?php echo $totalUsers; ?></h3>
            <small style="color: #777; text-transform: uppercase;">Citoyens</small>
        </div>
        <div class="card" style="flex: 1; text-align: center; border-top: 3px solid var(--rouge-torii);">
            <h3 style="margin: 0; font-size: 2em;"><?php echo $totalPosts; ?></h3>
            <small style="color: #777; text-transform: uppercase;">Publications</small>
        </div>
        <div class="card" style="flex: 1; text-align: center; border-top: 3px solid #3498db;">
            <h3 style="margin: 0; font-size: 2em;"><?php echo number_format($totalXP); ?></h3>
            <small style="color: #777; text-transform: uppercase;">XP Totale</small>
        </div>
    </div>

    <?php if (!empty($reports)): ?>
        <h3 style="color: var(--rouge-torii); font-family: 'Cinzel'; margin-top: 40px;">🚩 Signalements à traiter</h3>
        <div style="margin-bottom: 30px;">
            <?php foreach ($reports as $r): ?>
                <div class="card" style="border-left: 4px solid var(--rouge-torii); display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; background: #1a1212;">
                    <div style="flex: 1;">
                        <small style="color: #777;">Signalé par <strong><?php echo htmlspecialchars($r['reporter_name']); ?></strong></small>
                        <p style="margin: 5px 0; font-style: italic; color: #ccc;">
                            "<?php echo mb_strimwidth(htmlspecialchars($r['post_content']), 0, 120, "..."); ?>"
                        </p>
                    </div>
                    <div style="display: flex; gap: 10px; margin-left: 20px;">
                        <a href="delete_post.php?id=<?php echo $r['post_id']; ?>" 
                           style="background: var(--rouge-torii); color: white; padding: 8px 12px; text-decoration: none; border-radius: 4px; font-size: 0.8em; font-weight: bold;"
                           onclick="return confirm('Supprimer ce post définitivement ?')">SUPPRIMER POST</a>
                        
                        <a href="admin_action.php?action=resolve_report&id=<?php echo $r['id']; ?>" 
                           style="background: #333; color: #aaa; padding: 8px 12px; text-decoration: none; border-radius: 4px; font-size: 0.8em;">IGNORER</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h3 style="font-family: 'Cinzel'; color: var(--or-africain); margin-top: 40px;">👥 Gestion des Citoyens</h3>
    <div class="card" style="padding: 0; overflow: hidden; border: 1px solid #333;">
        <table style="width: 100%; border-collapse: collapse; background: #1a1a1a; color: #ddd; text-align: left;">
            <thead>
                <tr style="background: #111; color: var(--or-africain);">
                    <th style="padding: 15px;">Utilisateur</th>
                    <th style="padding: 15px;">Nation</th>
                    <th style="padding: 15px;">XP</th>
                    <th style="padding: 15px;">Rôle</th>
                    <th style="padding: 15px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr style="border-bottom: 1px solid #222;">
                        <td style="padding: 15px;">
                            <strong><?php echo htmlspecialchars($u['username']); ?></strong><br>
                            <small style="color: #555;"><?php echo $u['email']; ?></small>
                        </td>
                        <td style="padding: 15px;"><?php echo htmlspecialchars($u['country_name'] ?? 'Vagabond'); ?></td>
                        <td style="padding: 15px; font-weight: bold; color: var(--or-africain);"><?php echo $u['xp']; ?></td>
                        <td style="padding: 15px;">
                            <span style="font-size: 0.8em; padding: 3px 8px; border-radius: 3px; background: <?php echo $u['role'] == 'super_admin' ? 'var(--rouge-torii)' : '#333'; ?>; color: white;">
                                <?php echo strtoupper($u['role']); ?>
                            </span>
                        </td>
                        <td style="padding: 15px;">
                            <?php if ($u['role'] !== 'super_admin'): ?>
                                <a href="admin_action.php?action=ban&id=<?php echo $u['id']; ?>" style="color: #e74c3c; text-decoration: none; font-size: 0.9em; margin-right: 15px; font-weight: bold;" onclick="return confirm('Bannir cet utilisateur ?')">BANNIR</a>
                                <a href="admin_action.php?action=promote&id=<?php echo $u['id']; ?>" style="color: #2ecc71; text-decoration: none; font-size: 0.9em; font-weight: bold;">PROMOUVOIR</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>