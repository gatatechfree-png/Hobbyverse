<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    die("Accès réservé aux Gardiens du Hobbyverse.");
}

// Action : Supprimer le post signalé
if (isset($_GET['delete_post'])) {
    $p_id = (int)$_GET['delete_post'];
    $pdo->prepare("DELETE FROM posts WHERE id = ?")->execute([$p_id]);
    $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE post_id = ?")->execute([$p_id]);
    header("Location: admin_reports.php?msg=deleted"); exit();
}

// Action : Ignorer le signalement
if (isset($_GET['ignore_report'])) {
    $r_id = (int)$_GET['ignore_report'];
    $pdo->prepare("UPDATE reports SET status = 'ignored' WHERE id = ?")->execute([$r_id]);
    header("Location: admin_reports.php?msg=ignored"); exit();
}

$reports = $pdo->query("
    SELECT reports.*, users.username as reporter_name, posts.content as post_content 
    FROM reports 
    JOIN users ON reports.reporter_id = users.id 
    JOIN posts ON reports.post_id = posts.id 
    WHERE reports.status = 'pending'
    ORDER BY reports.created_at DESC
")->fetchAll();

include 'views/header.php';
?>

<h1 style="font-family: 'Cinzel'; color: var(--or-africain);">🛡️ Centre de Modération</h1>

<table style="width: 100%; border-collapse: collapse; background: #1a1a1a; color: white; margin-top: 20px;">
    <thead>
        <tr style="border-bottom: 2px solid var(--or-africain); text-align: left;">
            <th style="padding: 15px;">Signaleur</th>
            <th>Contenu Incriminé</th>
            <th>Raison</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($reports as $r): ?>
        <tr style="border-bottom: 1px solid #333;">
            <td style="padding: 15px;"><?php echo htmlspecialchars($r['reporter_name']); ?></td>
            <td style="max-width: 300px; font-style: italic; color: #aaa;">"<?php echo htmlspecialchars(substr($r['post_content'], 0, 50)); ?>..."</td>
            <td><span style="background: var(--rouge-torii); padding: 2px 8px; border-radius: 10px; font-size: 0.8em;"><?php echo $r['reason']; ?></span></td>
            <td>
                <a href="admin_reports.php?delete_post=<?php echo $r['post_id']; ?>" style="color: #e74c3c; text-decoration: none; font-weight: bold;">❌ Supprimer Post</a> | 
                <a href="admin_reports.php?ignore_report=<?php echo $r['id']; ?>" style="color: #777; text-decoration: none;">🔘 Ignorer</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if (empty($reports)): ?>
    <p style="text-align: center; margin-top: 50px; color: #555;">Aucun signalement en attente. La paix règne.</p>
<?php endif; ?>