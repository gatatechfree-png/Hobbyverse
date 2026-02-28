<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

/**
 * LOGIQUE DE SECURITÉ POUR flag_icon
 * On vérifie si la colonne existe pour éviter le plantage
 */
$checkColumn = $pdo->query("SHOW COLUMNS FROM countries LIKE 'flag_icon'");
$hasFlagColumn = $checkColumn->fetch();

$flagField = $hasFlagColumn ? "c.flag_icon" : "'🏳️' as flag_icon";

// Requête mise à jour avec le champ dynamique
$query = "
    SELECT 
        c.name, 
        $flagField, 
        SUM(IFNULL(u.xp, 0)) as total_xp, 
        COUNT(u.id) as citizens_count 
    FROM countries c
    LEFT JOIN users u ON c.id = u.country_id
    GROUP BY c.id
    ORDER BY total_xp DESC
";
$ranking = $pdo->query($query)->fetchAll();

include 'views/header.php';
?>

<div style="text-align: center; margin-bottom: 40px;">
    <h1 style="font-family: 'Cinzel'; color: var(--or-africain); font-size: 2.5rem; margin-bottom: 10px;">Le Panthéon des Nations</h1>
    <p style="color: #777;">L'influence d'un pays dépend de l'activité de ses citoyens.</p>
</div>

<div class="card" style="padding: 0; overflow: hidden; border: 1px solid #333;">
    <table style="width: 100%; border-collapse: collapse; background: #1a1a1a;">
        <thead>
            <tr style="background: #222; color: var(--or-africain); text-align: left; border-bottom: 2px solid var(--or-africain);">
                <th style="padding: 20px;">Rang</th>
                <th>Nation</th>
                <th>Puissance (XP Total)</th>
                <th>Population</th>
                <th>Influence</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $rank = 1;
            foreach ($ranking as $country): 
                $xp = $country['total_xp'] ?? 0;
                // Calcul de l'influence basé sur le premier du classement
                $max_xp = (isset($ranking[0]['total_xp']) && $ranking[0]['total_xp'] > 0) ? $ranking[0]['total_xp'] : 1;
                $influence = ($xp / $max_xp) * 100;
            ?>
            <tr style="border-bottom: 1px solid #222; transition: 0.3s;" onmouseover="this.style.background='#222'" onmouseout="this.style.background='transparent'">
                <td style="padding: 20px; font-weight: bold; font-family: 'Cinzel'; font-size: 1.2em;">
                    <?php 
                        if($rank == 1) echo "🥇";
                        elseif($rank == 2) echo "🥈";
                        elseif($rank == 3) echo "🥉";
                        else echo "#".$rank;
                    ?>
                </td>
                <td style="font-weight: bold; color: var(--beige-washi);">
                    <span style="font-size: 1.5em; margin-right: 10px;"><?php echo $country['flag_icon']; ?></span>
                    <?php echo htmlspecialchars($country['name']); ?>
                </td>
                <td style="color: var(--or-africain); font-weight: bold;"><?php echo number_format($xp, 0, '.', ' '); ?> XP</td>
                <td><?php echo $country['citizens_count']; ?> membres</td>
                <td style="width: 200px; padding-right: 20px;">
                    <div style="width: 100%; background: #000; height: 8px; border-radius: 4px; overflow: hidden;">
                        <div style="width: <?php echo $influence; ?>%; background: var(--or-africain); height: 100%;"></div>
                    </div>
                </td>
            </tr>
            <?php 
                $rank++; 
            endforeach; 
            ?>
        </tbody>
    </table>
</div>

<?php if(count($ranking) === 0): ?>
    <div style="text-align: center; margin-top: 30px; color: #555;">
        <p>Aucun pays n'est encore enregistré dans la base de données.</p>
    </div>
<?php endif; ?>

</div></body></html>