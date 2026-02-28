<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Gestion du filtre par catégorie
$cat_filter = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;

// Requête sécurisée pour les œuvres
$query = "SELECT works.*, categories.name as cat_name 
          FROM works 
          JOIN categories ON works.category_id = categories.id";

if ($cat_filter > 0) {
    $query .= " WHERE category_id = $cat_filter";
}
$query .= " ORDER BY created_at DESC";

$works = $pdo->query($query)->fetchAll();
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

include 'views/header.php';
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 50px; margin-bottom: 40px; flex-wrap: wrap; gap: 20px;">
        <div>
            <h1 style="font-family: 'Cinzel'; color: var(--or-africain); margin: 0; letter-spacing: 2px;">🏛️ LA BIBLIOTHÈQUE</h1>
            <p style="color: #666; margin-top: 5px; font-size: 0.9em;">Explorez les récits et les œuvres sacrées de la communauté.</p>
        </div>
        <a href="add_work.php" style="background: var(--or-africain); color: black; padding: 12px 25px; border-radius: 4px; font-weight: 800; text-decoration: none; font-size: 0.85em; transition: 0.3s; box-shadow: 0 4px 15px rgba(197, 160, 89, 0.3); letter-spacing: 1px;">
            + PROPOSER UNE ŒUVRE
        </a>
    </div>

    <div style="margin-bottom: 50px; display: flex; gap: 12px; flex-wrap: wrap; padding-bottom: 20px; border-bottom: 1px solid #1a1a1a;">
        <a href="library.php" style="padding: 10px 22px; border-radius: 4px; background: <?= $cat_filter == 0 ? 'var(--or-africain)' : '#0a0a0a' ?>; color: <?= $cat_filter == 0 ? 'black' : '#666' ?>; text-decoration: none; font-size: 0.75em; font-weight: bold; border: 1px solid <?= $cat_filter == 0 ? 'var(--or-africain)' : '#222' ?>; transition: 0.3s;">
            TOUT
        </a>
        <?php foreach ($categories as $cat): ?>
            <a href="library.php?cat=<?= $cat['id'] ?>" 
               style="padding: 10px 22px; border-radius: 4px; background: <?= $cat_filter == $cat['id'] ? 'var(--or-africain)' : '#0a0a0a' ?>; color: <?= $cat_filter == $cat['id'] ? 'black' : '#666' ?>; text-decoration: none; font-size: 0.75em; font-weight: bold; border: 1px solid <?= $cat_filter == $cat['id'] ? 'var(--or-africain)' : '#222' ?>; transition: 0.3s;">
                <?= strtoupper(htmlspecialchars($cat['name'])) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 40px; margin-bottom: 80px;">
        <?php if (count($works) > 0): ?>
            <?php foreach ($works as $w): 
                // SECURITÉ IMAGE : Gestion des chemins et placeholders
                $imgName = $w['image_path'] ?? $w['image'] ?? '';
                $imgPath = "uploads/works/" . $imgName;
                
                if (empty($imgName) || !file_exists($imgPath)) {
                    $displayImg = "assets/img/default_work.jpg"; 
                } else {
                    $displayImg = $imgPath;
                }
            ?>
                <div style="position: relative; group">
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin'): ?>
                        <a href="actions/delete_item.php?type=work&id=<?= $w['id'] ?>" 
                           onclick="return confirm('Supprimer définitivement cette œuvre du patrimoine ?')"
                           style="position: absolute; top: 15px; right: 15px; background: var(--rouge-torii); color: white; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border-radius: 50%; text-decoration: none; z-index: 10; font-size: 1rem; border: 2px solid #000; box-shadow: 0 4px 10px rgba(0,0,0,0.5); transition: 0.3s;">
                            🗑️
                        </a>
                    <?php endif; ?>

                    <a href="work_details.php?id=<?= $w['id'] ?>" style="text-decoration: none; color: inherit;">
                        <div style="background: #0d0d0d; border-radius: 12px; overflow: hidden; border: 1px solid #1a1a1a; transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); height: 100%; display: flex; flex-direction: column; box-shadow: 0 10px 30px rgba(0,0,0,0.3);" 
                             onmouseover="this.style.borderColor='var(--or-africain)'; this.style.transform='translateY(-10px)'; this.style.boxShadow='0 15px 45px rgba(197, 160, 89, 0.1)';" 
                             onmouseout="this.style.borderColor='#1a1a1a'; this.style.transform='translateY(0)'; this.style.boxShadow='0 10px 30px rgba(0,0,0,0.3)';">
                            
                            <div style="height: 400px; overflow: hidden; position: relative; background: #000;">
                                <img src="<?= $displayImg ?>" 
                                     alt="<?= htmlspecialchars($w['title']) ?>"
                                     style="width: 100%; height: 100%; object-fit: cover; transition: 0.6s ease;" 
                                     onerror="this.src='https://via.placeholder.com/300x400?text=Indisponible'"
                                     onmouseover="this.style.transform='scale(1.08)'"
                                     onmouseout="this.style.transform='scale(1)'">
                                
                                <span style="position: absolute; bottom: 15px; left: 15px; background: var(--rouge-torii); color: white; padding: 6px 14px; font-size: 0.65em; font-weight: 900; border-radius: 4px; text-transform: uppercase; letter-spacing: 1.5px; box-shadow: 0 4px 10px rgba(0,0,0,0.5);">
                                    <?= htmlspecialchars($w['cat_name']) ?>
                                </span>
                            </div>

                            <div style="padding: 25px; flex-grow: 1; display: flex; flex-direction: column; gap: 12px; background: linear-gradient(to bottom, #0d0d0d, #080808);">
                                <h3 style="margin: 0; font-size: 1.3em; color: #fff; font-family: 'Cinzel'; letter-spacing: 1px; line-height: 1.2;">
                                    <?= htmlspecialchars($w['title']) ?>
                                </h3>
                                <p style="color: #666; font-size: 0.88em; line-height: 1.6; margin: 0; flex-grow: 1;">
                                    <?= mb_strimwidth(strip_tags($w['description']), 0, 110, "...") ?>
                                </p>
                                
                                <div style="margin-top: 10px; padding-top: 15px; border-top: 1px solid #1a1a1a; display: flex; justify-content: space-between; align-items: center;">
                                    <span style="color: var(--or-africain); font-size: 0.75em; font-weight: bold; letter-spacing: 1px;">VOIR LES DÉTAILS</span>
                                    <span style="color: #333; font-size: 1.2em;">→</span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 120px 0; background: #080808; border-radius: 15px; border: 1px dashed #222;">
                <span style="font-size: 4rem; display: block; margin-bottom: 20px; opacity: 0.3;">📜</span>
                <p style="color: #444; font-family: 'Cinzel'; font-size: 1.2em; letter-spacing: 1px;">Les archives sont vides pour cette catégorie.</p>
                <a href="library.php" style="color: var(--or-africain); text-decoration: underline; font-size: 0.9em; margin-top: 10px; display: inline-block;">Retourner à la collection complète</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'views/footer.php'; ?>