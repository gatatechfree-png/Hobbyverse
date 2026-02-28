<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Récupération de toutes les œuvres
$query = $pdo->query("SELECT * FROM works ORDER BY title ASC");
$works = $query->fetchAll();

include 'views/header.php';
?>

<h2 style="font-family: 'Cinzel'; color: var(--or-africain); border-bottom: 2px solid var(--or-africain); padding-bottom: 10px;">
    Bibliothèque Hobbyverse
</h2>

<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 25px; margin-top: 30px;">
    <?php foreach ($works as $work): ?>
        <?php
            // Calcul de la moyenne des notes pour cette œuvre
            $stmtAvg = $pdo->prepare("SELECT AVG(rating) as average, COUNT(id) as total FROM ratings WHERE work_id = ?");
            $stmtAvg->execute([$work['id']]);
            $stats = $stmtAvg->fetch();
            $average = $stats['average'] ? round($stats['average'], 1) : "0";
            $totalVotes = $stats['total'];
        ?>
        <div class="card-work" style="background: #1a1a1a; border-radius: 10px; overflow: hidden; border: 1px solid #333; transition: transform 0.3s; position: relative;">
            
            <div style="position: absolute; top: 10px; left: 10px; z-index: 2;">
                <span style="font-size: 0.65em; background: var(--rouge-torii); color: white; padding: 3px 8px; border-radius: 3px; text-transform: uppercase; font-weight: bold; box-shadow: 0 2px 5px rgba(0,0,0,0.5);">
                    <?php echo $work['type']; ?>
                </span>
            </div>
            
            <div style="height: 300px; background: #252525; display: flex; align-items: center; justify-content: center; color: #555; overflow: hidden;">
                <?php if(!empty($work['cover_image'])): ?>
                    <img src="assets/covers/<?php echo $work['cover_image']; ?>" alt="Cover" style="width: 100%; height: 100%; object-fit: cover;">
                <?php else: ?>
                    <div style="text-align: center;">
                        <span style="font-size: 3rem;">📖</span><br>
                        <small>Image manquante</small>
                    </div>
                <?php endif; ?>
            </div>
            
            <div style="padding: 15px;">
                <h3 style="margin: 0 0 5px 0; color: var(--or-africain); font-size: 1.1em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?php echo htmlspecialchars($work['title']); ?>">
                    <?php echo htmlspecialchars($work['title']); ?>
                </h3>

                <div style="margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                    <span style="color: #ffcc00; font-weight: bold; font-size: 0.9em;">⭐ <?php echo $average; ?></span>
                    <small style="color: #555; font-size: 0.75em;">(<?php echo $totalVotes; ?> avis)</small>
                </div>

                <p style="font-size: 0.8em; color: #aaa; height: 3.2em; overflow: hidden; margin-bottom: 15px; line-height: 1.6;">
                    <?php echo htmlspecialchars(mb_strimwidth($work['description'], 0, 80, "...")); ?>
                </p>

                <?php if(isset($_SESSION['user_id'])): ?>
                    <form action="rate_work.php" method="POST" style="display: flex; gap: 5px; margin-bottom: 15px;">
                        <input type="hidden" name="work_id" value="<?php echo $work['id']; ?>">
                        <select name="rating" style="flex: 1; background: #222; color: white; border: 1px solid #444; border-radius: 3px; font-size: 0.8em; padding: 4px; outline: none;">
                            <option value="5">5 ⭐</option>
                            <option value="4">4 ⭐</option>
                            <option value="3">3 ⭐</option>
                            <option value="2">2 ⭐</option>
                            <option value="1">1 ⭐</option>
                        </select>
                        <button type="submit" style="background: var(--or-africain); color: black; border: none; padding: 2px 12px; border-radius: 3px; font-weight: bold; cursor: pointer; font-size: 0.75em; transition: 0.2s;" onmouseover="this.style.filter='brightness(1.2)'" onmouseout="this.style.filter='none'">
                            NOTER
                        </button>
                    </form>
                <?php endif; ?>

                <a href="fiche.php?id=<?php echo $work['id']; ?>" style="display: block; text-align: center; background: transparent; border: 1px solid var(--or-africain); color: var(--or-africain); padding: 8px; text-decoration: none; border-radius: 5px; font-size: 0.9em; font-weight: bold; transition: 0.3s;" onmouseover="this.style.background='var(--or-africain)'; this.style.color='black';" onmouseout="this.style.background='transparent'; this.style.color='var(--or-africain)';">
                    Consulter la fiche
                </a>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<style>
    .card-work:hover {
        transform: translateY(-10px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.5);
    }
</style>

</div> </body>
</html>