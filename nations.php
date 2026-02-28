<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Requête optimisée (Inchangée)
$query = "
    SELECT 
        c.id, 
        c.name, 
        c.prestige,
        c.flag_icon,
        COUNT(u.id) as population, 
        IFNULL(SUM(u.xp), 0) as total_xp
    FROM countries c
    LEFT JOIN users u ON c.id = u.country_id
    GROUP BY c.id
    ORDER BY c.prestige DESC, total_xp DESC
";
$nations = $pdo->query($query)->fetchAll();

$maxPrestige = !empty($nations) ? $nations[0]['prestige'] : 1;

include 'views/header.php'; 
?>

<style>
    :root {
        --gold: #FFD700;
        --silver: #C0C0C0;
        --bronze: #CD7F32;
        --dark-card: #0d0d0d;
    }

    /* Animation d'entrée spectaculaire */
    @keyframes entrance {
        0% { opacity: 0; transform: translateX(-30px); filter: blur(10px); }
        100% { opacity: 1; transform: translateX(0); filter: blur(0); }
    }

    /* Effet de pulsation pour le Top 1 */
    @keyframes pulseGold {
        0% { box-shadow: 0 0 15px rgba(255, 215, 0, 0.1); }
        50% { box-shadow: 0 0 35px rgba(255, 215, 0, 0.3); }
        100% { box-shadow: 0 0 15px rgba(255, 215, 0, 0.1); }
    }

    .nation-card {
        transition: all 0.5s cubic-bezier(0.23, 1, 0.32, 1);
        position: relative;
        border: 1px solid #1a1a1a;
        margin-bottom: 15px;
        background: var(--dark-card) !important;
        animation: entrance 0.6s ease-out forwards;
    }

    .nation-card:hover {
        transform: scale(1.01) translateY(-5px);
        border-color: var(--or-africain);
        background: #111 !important;
        z-index: 10;
    }

    /* Barre de puissance animée */
    .power-bar-fill {
        height: 100%;
        width: 0; /* Commence à 0 pour l'animation JS ou CSS */
        transition: width 2s cubic-bezier(0.65, 0, 0.35, 1);
        position: relative;
        overflow: hidden;
    }

    .power-bar-fill::after {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        animation: shine 2s infinite;
    }

    @keyframes shine {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(100%); }
    }

    .rank-text {
        font-family: 'Cinzel', serif;
        font-weight: 900;
        font-size: 2.5em;
        line-height: 1;
    }

    .stat-label {
        font-size: 0.65em;
        color: #555;
        text-transform: uppercase;
        letter-spacing: 2px;
        font-weight: 800;
    }

    .stat-value {
        color: #eee;
        font-family: 'Montserrat', sans-serif;
        font-weight: 600;
    }
</style>

<div style="max-width: 1100px; margin: 0 auto; padding: 60px 20px;">
    
    <div style="text-align: center; margin-bottom: 80px; position: relative;">
        <h1 style="font-family: 'Cinzel'; color: var(--or-africain); font-size: 3.5em; margin-bottom: 0; letter-spacing: 10px;">
            PANTHÉON
        </h1>
        <p style="color: #444; text-transform: uppercase; letter-spacing: 8px; font-size: 0.8em; margin-top: 10px;">
            Domination Globale des Nations
        </p>
        <div style="width: 150px; height: 1px; background: linear-gradient(90deg, transparent, var(--or-africain), transparent); margin: 20px auto;"></div>
    </div>

    <div style="display: grid; gap: 20px;">
        <?php foreach ($nations as $index => $n): 
            $rank = $index + 1;
            
            // Logique de couleur
            if($rank == 1) { $color = "var(--gold)"; $glow = "animation: pulseGold 3s infinite;"; }
            elseif($rank == 2) { $color = "var(--silver)"; $glow = ""; }
            elseif($rank == 3) { $color = "var(--bronze)"; $glow = ""; }
            else { $color = "#333"; $glow = ""; }

            $powerPercent = ($n['prestige'] / $maxPrestige) * 100;
        ?>
            <div class="nation-card" style="display: flex; align-items: center; padding: 30px; border-radius: 8px; <?php echo $glow; ?> animation-delay: <?php echo $index * 0.1; ?>s;">
                
                <div style="min-width: 100px; text-align: center;">
                    <div class="rank-text" style="color: <?php echo $color; ?>; opacity: 0.8;">
                        <?php 
                            if($rank == 1) echo "01";
                            elseif($rank == 2) echo "02";
                            elseif($rank == 3) echo "03";
                            else echo str_pad($rank, 2, '0', STR_PAD_LEFT);
                        ?>
                    </div>
                </div>

                <div style="font-size: 4em; margin-right: 30px; filter: drop-shadow(0 5px 15px rgba(0,0,0,0.5)); transform: rotate(-5deg);">
                    <?php echo $n['flag_icon'] ?? '🏳️'; ?>
                </div>

                <div style="flex: 1;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 10px;">
                        <div>
                            <h2 style="margin: 0; font-family: 'Cinzel'; color: #fff; letter-spacing: 2px; font-size: 1.8em; text-shadow: 2px 2px 4px rgba(0,0,0,0.5);">
                                <?php echo strtoupper(htmlspecialchars($n['name'])); ?>
                            </h2>
                        </div>
                        <div style="text-align: right;">
                            <span class="stat-label">Prestige Impérial</span>
                            <div style="font-family: 'Cinzel'; font-size: 1.8em; color: <?php echo $color; ?>; font-weight: bold; line-height: 1;">
                                <?php echo number_format($n['prestige'] ?? 0, 0, '.', ' '); ?>
                            </div>
                        </div>
                    </div>

                    <div style="width: 100%; height: 6px; background: #000; border-radius: 10px; overflow: hidden; border: 1px solid #1a1a1a;">
                        <div class="power-bar-fill" style="width: <?php echo $powerPercent; ?>%; background: <?php echo $color; ?>; box-shadow: 0 0 20px <?php echo $color; ?>;"></div>
                    </div>

                    <div style="display: flex; gap: 30px; margin-top: 15px;">
                        <div>
                            <span class="stat-label">Citoyens:</span>
                            <span class="stat-value"><?php echo number_format($n['population'], 0, '.', ' '); ?></span>
                        </div>
                        <div>
                            <span class="stat-label">XP accumulée:</span>
                            <span class="stat-value"><?php echo number_format($n['total_xp'], 0, '.', ' '); ?></span>
                        </div>
                    </div>
                </div>

            </div>
        <?php endforeach; ?>
    </div>

    <div style="margin-top: 100px; text-align: center; border-top: 1px solid #1a1a1a; padding-top: 40px;">
        <div style="display: inline-block; padding: 20px 40px; background: rgba(255,255,255,0.02); border-radius: 4px;">
             <p style="color: var(--or-africain); font-family: 'Cinzel'; font-size: 0.9em; letter-spacing: 2px; font-style: italic; margin: 0;">
                "Les empires tombent, les nations restent, la gloire est éternelle."
            </p>
        </div>
    </div>
</div>

<?php echo "</div>"; ?>
</body>
</html>