<?php
require_once 'config/db.php';
include 'views/header.php';

// Filtre par pays
$country_filter = isset($_GET['country']) ? htmlspecialchars($_GET['country']) : '';

// On sélectionne les marchands
$query = "SELECT * FROM merchants";
if ($country_filter) {
    $query .= " WHERE country = :country";
}
$query .= " ORDER BY is_partner DESC, accepts_hp DESC, name ASC";

$stmt = $pdo->prepare($query);
if ($country_filter) { $stmt->bindValue(':country', $country_filter); }
$stmt->execute();
$shops = $stmt->fetchAll();

// Liste des pays pour le filtre
$countries = $pdo->query("SELECT DISTINCT country FROM merchants WHERE country IS NOT NULL AND country != ''")->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="container" style="margin-top: 40px; margin-bottom: 80px;">
    
    <div style="text-align: center; margin-bottom: 50px;">
        <h1 style="font-family: 'Cinzel'; color: var(--or-africain); letter-spacing: 3px; font-size: 2.5em; margin-bottom: 10px;">⛩️ LE COMPTOIR DES NATIONS</h1>
        <div style="width: 100px; height: 2px; background: var(--or-africain); margin: 0 auto 20px;"></div>
        <p style="color: #888; max-width: 600px; margin: 0 auto;">
            Échange tes HP contre des produits exclusifs. 
            <span style="color: #2ecc71; display: block; margin-top: 5px; font-size: 0.9em;">🛡️ Paiements sécurisés par séquestre Hobbyverse.</span>
        </p>
    </div>

    <div style="display: flex; justify-content: center; gap: 10px; margin-bottom: 40px; flex-wrap: wrap;">
        <a href="merchants.php" style="padding: 10px 25px; border-radius: 5px; background: <?= !$country_filter ? 'var(--or-africain)' : '#111' ?>; color: <?= !$country_filter ? 'black' : '#666' ?>; text-decoration: none; font-weight: bold; font-size: 0.8em; border: 1px solid #333; transition: 0.3s;">
            TOUS LES PAYS
        </a>
        <?php foreach ($countries as $c): ?>
            <a href="merchants.php?country=<?= urlencode($c) ?>" style="padding: 10px 25px; border-radius: 5px; background: <?= $country_filter == $c ? 'var(--or-africain)' : '#111' ?>; color: <?= $country_filter == $c ? 'black' : '#666' ?>; text-decoration: none; font-weight: bold; font-size: 0.8em; border: 1px solid #333; transition: 0.3s;">
                <?= strtoupper($c) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 30px;">
        <?php if ($shops): ?>
            <?php foreach ($shops as $s): ?>
                <div style="background: #0d0d0d; border: 1px solid <?= $s['is_partner'] ? 'var(--or-africain)' : '#1a1a1a' ?>; border-radius: 15px; padding: 25px; position: relative; transition: 0.3s; display: flex; flex-direction: column; justify-content: space-between;" onmouseover="this.style.borderColor='var(--or-africain)'; this.style.transform='translateY(-5px)'" onmouseout="this.style.borderColor='<?= $s['is_partner'] ? 'var(--or-africain)' : '#1a1a1a' ?>'; this.style.transform='translateY(0)'">
                    
                    <div>
                        <?php if ($s['is_partner']): ?>
                            <span style="position: absolute; top: -10px; right: 20px; background: var(--or-africain); color: black; padding: 3px 12px; border-radius: 4px; font-size: 0.65em; font-weight: 900; letter-spacing: 1px; box-shadow: 0 4px 10px rgba(0,0,0,0.5);">PARTENAIRE</span>
                        <?php endif; ?>

                        <div style="display: flex; gap: 15px; align-items: center; margin-bottom: 20px;">
                            <div style="position: relative;">
                                <img src="uploads/merchants/<?= $s['logo_path'] ?>" style="width: 80px; height: 80px; border-radius: 10px; object-fit: cover; border: 2px solid #222;" onerror="this.src='https://via.placeholder.com/80?text=Shop'">
                                <?php if (isset($s['accepts_hp']) && $s['accepts_hp']): ?>
                                    <div title="Accepte les HP" style="position: absolute; bottom: -5px; right: -5px; background: #3498db; border-radius: 50%; width: 25px; height: 25px; display: flex; align-items: center; justify-content: center; border: 2px solid #0d0d0d; font-size: 0.7em;">🪙</div>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h3 style="margin: 0; color: #fff; font-family: 'Cinzel'; font-size: 1.2em;"><?= htmlspecialchars($s['name']) ?></h3>
                                <div style="display: flex; align-items: center; gap: 5px; margin-top: 5px;">
                                    <span style="font-size: 0.8em;">📍</span>
                                    <small style="color: var(--or-africain); font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">
                                        <?= htmlspecialchars($s['city'] ?? 'Ville') ?>, <?= htmlspecialchars($s['country'] ?? 'Pays') ?>
                                    </small>
                                </div>
                            </div>
                        </div>

                        <p style="color: #999; font-size: 0.9em; margin-bottom: 20px; line-height: 1.6; height: 60px; overflow: hidden;">
                            <?= htmlspecialchars($s['description']) ?>
                        </p>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <?php if (isset($s['accepts_hp']) && $s['accepts_hp']): ?>
                            <a href="pay.php?merchant_id=<?= $s['id'] ?>" style="display: block; text-align: center; background: rgba(46, 204, 113, 0.1); border: 1px solid #2ecc71; color: #2ecc71; padding: 12px; border-radius: 5px; text-decoration: none; font-size: 0.85em; font-weight: bold; transition: 0.3s;" onmouseover="this.style.background='#2ecc71'; this.style.color='black';">
                                🛡️ ACHETER EN HP (SÉCURISÉ)
                            </a>
                        <?php endif; ?>

                        <a href="<?= htmlspecialchars($s['link'] ?? '#') ?>" target="_blank" style="display: block; text-align: center; background: <?= $s['is_partner'] ? 'var(--or-africain)' : '#1a1a1a' ?>; color: <?= $s['is_partner'] ? 'black' : '#fff' ?>; text-decoration: none; padding: 12px; border-radius: 5px; font-weight: bold; font-size: 0.85em; transition: 0.3s; border: 1px solid <?= $s['is_partner'] ? 'var(--or-africain)' : '#333' ?>;">
                            VOIR LES PRODUITS
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 50px; background: #0d0d0d; border-radius: 15px; border: 1px dashed #333;">
                <p style="color: #666; font-style: italic; font-size: 1.1em;">La caravane des marchands n'est pas encore arrivée dans cette contrée...</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'views/footer.php'; ?>