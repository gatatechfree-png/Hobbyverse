<?php
require_once 'config/db.php';
@include_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

$user_id = $_SESSION['user_id'] ?? null;

// On récupère l'objectif actuel
$stmt = $pdo->query("SELECT * FROM quests LIMIT 1");
$quest = $stmt->fetch();

$completed = false;
if ($user_id && $quest) {
    $check = $pdo->prepare("SELECT * FROM user_quests WHERE user_id = ? AND quest_id = ? AND completed_at = ?");
    $check->execute([$user_id, $quest['id'], date('Y-m-d')]);
    if ($check->fetch()) { $completed = true; }
}

include 'views/header.php';
?>

<style>
    .verse-dock {
        position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%);
        background: rgba(5, 5, 5, 0.95); border: 1px solid rgba(197, 160, 89, 0.4);
        padding: 10px 30px; border-radius: 35px; display: flex; gap: 30px;
        backdrop-filter: blur(15px); z-index: 9999;
        box-shadow: 0 10px 40px rgba(0,0,0,1);
    }
    .dock-item { display: flex; flex-direction: column; align-items: center; text-decoration: none; transition: 0.3s; }
    .dock-item .icon { font-size: 1.4rem; filter: grayscale(1); opacity: 0.6; transition: 0.3s; }
    .dock-item .label { font-size: 0.55rem; color: var(--or-africain); font-family: 'Cinzel'; margin-top: 4px; opacity: 0; transition: 0.3s; text-transform: uppercase; }
    .dock-item:hover .icon { filter: grayscale(0); opacity: 1; transform: scale(1.2); }
    .dock-item:hover .label { opacity: 1; }
</style>

<div class="container" style="max-width: 600px; margin-top: 50px; text-align: center; padding-bottom: 120px;">
    <h2 style="font-family: 'Cinzel'; color: var(--or-africain); letter-spacing: 3px; margin-bottom: 30px;">
        📜 DÉCRET DU JOUR
    </h2>

    <?php if ($quest): ?>
        <div style="background: #0d0d0d; border: 2px solid <?php echo $completed ? '#28a745' : '#1a1a1a'; ?>; border-radius: 15px; padding: 40px; position: relative;">
            
            <?php if ($completed): ?>
                <div style="position: absolute; top: 15px; right: 15px; background: #28a745; color: white; padding: 5px 15px; border-radius: 20px; font-size: 0.7em; font-weight: bold;">
                    COMPLÉTÉ ✅
                </div>
            <?php endif; ?>

            <h3 style="color: #fff; font-family: 'Cinzel'; margin-bottom: 15px;"><?php echo htmlspecialchars($quest['title']); ?></h3>
            <p style="color: #888; line-height: 1.6; margin-bottom: 25px;">
                "<?php echo htmlspecialchars($quest['description']); ?>"
            </p>

            <div style="display: inline-block; background: rgba(197, 160, 89, 0.1); border: 1px solid var(--or-africain); padding: 10px 20px; border-radius: 8px;">
                <span style="color: var(--or-africain); font-weight: bold;">RÉCOMPENSE : +<?php echo $quest['xp_reward']; ?> XP</span>
            </div>
        </div>
    <?php else: ?>
        <div style="background: #0d0d0d; padding: 30px; border-radius: 12px; color: #555;">
            L'Oracle n'a pas encore rendu son verdict. Revenez plus tard.
        </div>
    <?php endif; ?>
</div>

<div class="verse-dock">
    <a href="index.php" class="dock-item"><span class="icon">🏠</span><span class="label">Home</span></a>
    <a href="add_work.php" class="dock-item"><span class="icon">⚒️</span><span class="label">Forger</span></a>
    <a href="objectifs.php" class="dock-item"><span class="icon">📜</span><span class="label">Objectifs</span></a>
    <a href="leaderboard.php" class="dock-item"><span class="icon">🔱</span><span class="label">Panthéon</span></a>
</div>

</body>
</html>