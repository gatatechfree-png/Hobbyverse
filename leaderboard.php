<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// 1. Récupération du Top 10
$queryTop = $pdo->query("
    SELECT username, xp, id, (
        SELECT name FROM countries WHERE id = users.country_id
    ) as country_name 
    FROM users 
    ORDER BY xp DESC 
    LIMIT 10
");
$leaders = $queryTop->fetchAll();

include 'views/header.php';
?>

<style>
    /* Styles spécifiques au podium */
    tbody tr:nth-child(1) { font-size: 1.2em; background: rgba(255, 215, 0, 0.08) !important; } /* Or */
    tbody tr:nth-child(2) { background: rgba(192, 192, 192, 0.05) !important; } /* Argent */
    tbody tr:nth-child(3) { background: rgba(205, 127, 50, 0.05) !important; } /* Bronze */
    
    /* Effet au survol des lignes */
    tr:hover { background: #222 !important; transition: 0.3s; }
    
    /* Correction pour l'affichage mobile et table */
    table { width: 100%; border-collapse: collapse; text-align: left; }
</style>

<div style="text-align: center; margin-bottom: 40px;">
    <h1 style="font-family: 'Cinzel'; color: var(--or-africain); font-size: 2.5rem; margin-bottom: 10px;">🏆 LE PANTHÉON</h1>
    <p style="color: #777;">Les 10 citoyens les plus influents du Hobbyverse</p>
</div>

<div class="card" style="max-width: 800px; margin: 0 auto; padding: 0; overflow: hidden; border: 1px solid var(--or-africain);">
    <table>
        <thead style="background: var(--or-africain); color: black;">
            <tr>
                <th style="padding: 15px;">Rang</th>
                <th style="padding: 15px;">Citoyen</th>
                <th style="padding: 15px;">Nation</th>
                <th style="padding: 15px;">Grade</th>
                <th style="padding: 15px; text-align: right;">XP</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($leaders as $index => $leader): 
                $rank = $index + 1;
                $grade = getRankFromXp($leader['xp']);
                $isMe = (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $leader['id']);
            ?>
                <tr style="border-bottom: 1px solid #222; background: <?php echo $isMe ? 'rgba(197, 160, 89, 0.1)' : 'transparent'; ?>;">
                    <td style="padding: 15px; font-weight: bold; color: <?php echo $rank <= 3 ? 'var(--or-africain)' : '#555'; ?>;">
                        <?php 
                            if($rank == 1) echo "🥇 #1";
                            elseif($rank == 2) echo "🥈 #2";
                            elseif($rank == 3) echo "🥉 #3";
                            else echo "#" . $rank;
                        ?>
                    </td>
                    <td style="padding: 15px;">
                        <a href="profil.php?id=<?php echo $leader['id']; ?>" style="text-decoration: none; color: white; font-weight: bold;">
                            <?php echo htmlspecialchars($leader['username']); ?>
                        </a>
                    </td>
                    <td style="padding: 15px; font-size: 0.85em; color: #888;">
                        🌍 <?php echo htmlspecialchars($leader['country_name'] ?? 'Vagabond'); ?>
                    </td>
                    <td style="padding: 15px;">
                        <span style="font-size: 0.75em; padding: 3px 8px; border-radius: 10px; border: 1px solid var(--or-africain); color: var(--or-africain);">
                            <?php echo $grade; ?>
                        </span>
                    </td>
                    <td style="padding: 15px; text-align: right; font-weight: bold; color: var(--or-africain);">
                        <?php echo number_format($leader['xp'], 0, '.', ' '); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div style="text-align: center; margin-top: 30px;">
    <a href="index.php" style="color: #777; text-decoration: none; font-size: 0.9em;">← Retour au fil d'actualité</a>
</div>

<?php include 'views/footer.php'; ?>