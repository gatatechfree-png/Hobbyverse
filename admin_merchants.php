<?php
require_once 'config/db.php';
include 'views/header.php';

// Sécurité : On vérifie si l'utilisateur est admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: index.php");
    exit;
}

$message = "";

// 1. Logique d'ajout d'un marchand
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_merchant'])) {
    $name = htmlspecialchars($_POST['name']);
    $country = htmlspecialchars($_POST['country']);
    $city = htmlspecialchars($_POST['city']);
    $desc = htmlspecialchars($_POST['description']);
    $link = htmlspecialchars($_POST['link']);
    $is_partner = isset($_POST['is_partner']) ? 1 : 0;
    $accepts_hp = isset($_POST['accepts_hp']) ? 1 : 0;
    
    $logo = 'default_shop.png';
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === 0) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        $logo = time() . '_' . uniqid() . '.' . $ext;
        if (!is_dir('uploads/merchants/')) { mkdir('uploads/merchants/', 0777, true); }
        move_uploaded_file($_FILES['logo']['tmp_name'], 'uploads/merchants/' . $logo);
    }

    $ins = $pdo->prepare("INSERT INTO merchants (name, country, city, description, logo_path, link, is_partner, accepts_hp, balance) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)");
    if ($ins->execute([$name, $country, $city, $desc, $logo, $link, $is_partner, $accepts_hp])) {
        $message = "<p style='color: #2ecc71; background: rgba(46, 204, 113, 0.1); padding: 15px; border-radius: 5px; border: 1px solid #2ecc71; font-weight: bold; text-align: center;'>✅ Nouveau comptoir établi avec succès !</p>";
    }
}

// 2. Logique de mise à jour du statut de livraison
if (isset($_GET['update_delivery']) && isset($_GET['t_id'])) {
    $t_id = (int)$_GET['t_id'];
    $new_status = htmlspecialchars($_GET['update_delivery']);
    $pdo->prepare("UPDATE transactions SET delivery_status = ? WHERE id = ?")->execute([$new_status, $t_id]);
    echo "<script>window.location.href='admin_merchants.php';</script>";
    exit;
}

// 3. Logique de suppression
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM merchants WHERE id = ?")->execute([$id]);
    echo "<script>window.location.href='admin_merchants.php';</script>";
    exit;
}

// 4. RÉCUPÉRATION DES DONNÉES
$all_merchants = $pdo->query("SELECT * FROM merchants ORDER BY id DESC")->fetchAll();

$stmtTrans = $pdo->query("
    SELECT t.*, u.username, m.name as shop_name 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    JOIN merchants m ON t.merchant_id = m.id 
    ORDER BY t.created_at DESC LIMIT 15
");
$recent_payments = $stmtTrans->fetchAll();
?>

<div class="container" style="margin-top: 50px; margin-bottom: 80px;">
    <div style="max-width: 1250px; margin: 0 auto;">
        
        <header style="margin-bottom: 40px; border-left: 4px solid var(--or-africain); padding-left: 20px;">
            <h1 style="font-family: 'Cinzel'; color: #fff; margin: 0; letter-spacing: 2px; font-size: 1.8em;">⚒️ CONSOLE D'ADMINISTRATION</h1>
            <p style="color: var(--or-africain); font-size: 0.8em; font-weight: bold; text-transform: uppercase; letter-spacing: 3px; margin-top: 5px;">Gestion des Marchands & Flux Financiers</p>
        </header>
        
        <?= $message ?>

        <div style="display: grid; grid-template-columns: 1fr 380px; gap: 40px; align-items: start;">
            
            <section>
                <form method="POST" enctype="multipart/form-data" style="background: #0d0d0d; padding: 30px; border-radius: 12px; border: 1px solid #1a1a1a; display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
                    <div style="grid-column: span 2;">
                        <h3 style="color: var(--or-africain); font-size: 1.1em; font-family: 'Cinzel'; margin: 0 0 15px 0;">📜 Enregistrer un Nouveau Partenaire</h3>
                    </div>
                    
                    <div style="grid-column: span 2;">
                        <label style="color: #555; font-size: 0.7em; text-transform: uppercase; font-weight: 800;">Nom de l'enseigne</label>
                        <input type="text" name="name" required style="width: 100%; background: #000; border: 1px solid #222; color: #fff; padding: 12px; border-radius: 5px; margin-top: 5px; outline: none; transition: 0.3s;" onfocus="this.style.borderColor='var(--or-africain)'">
                    </div>

                    <div>
                        <label style="color: #555; font-size: 0.7em; text-transform: uppercase; font-weight: 800;">Pays</label>
                        <input type="text" name="country" required style="width: 100%; background: #000; border: 1px solid #222; color: #fff; padding: 12px; border-radius: 5px; margin-top: 5px; outline: none;">
                    </div>

                    <div>
                        <label style="color: #555; font-size: 0.7em; text-transform: uppercase; font-weight: 800;">Ville</label>
                        <input type="text" name="city" style="width: 100%; background: #000; border: 1px solid #222; color: #fff; padding: 12px; border-radius: 5px; margin-top: 5px; outline: none;">
                    </div>

                    <div style="grid-column: span 2;">
                        <label style="color: #555; font-size: 0.7em; text-transform: uppercase; font-weight: 800;">Lien Contact (WhatsApp/Insta)</label>
                        <input type="url" name="link" placeholder="https://..." style="width: 100%; background: #000; border: 1px solid #222; color: #fff; padding: 12px; border-radius: 5px; margin-top: 5px; outline: none;">
                    </div>

                    <div style="grid-column: span 2;">
                        <label style="color: #555; font-size: 0.7em; text-transform: uppercase; font-weight: 800;">Description du Commerce</label>
                        <textarea name="description" rows="2" style="width: 100%; background: #000; border: 1px solid #222; color: #fff; padding: 12px; border-radius: 5px; margin-top: 5px; resize: none; outline: none;"></textarea>
                    </div>

                    <div style="display: flex; align-items: center; gap: 20px;">
                        <label style="display: flex; align-items: center; gap: 8px; color: var(--or-africain); cursor: pointer; font-size: 0.8em; font-weight: bold;">
                            <input type="checkbox" name="is_partner" checked> PARTENAIRE
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; color: #3498db; cursor: pointer; font-size: 0.8em; font-weight: bold;">
                            <input type="checkbox" name="accepts_hp" checked> ACCEPTE HP
                        </label>
                    </div>

                    <div style="text-align: right;">
                        <input type="file" name="logo" style="font-size: 0.7em; color: #444;">
                    </div>

                    <button type="submit" name="add_merchant" style="grid-column: span 2; background: var(--or-africain); color: black; border: none; padding: 16px; font-weight: 900; border-radius: 5px; cursor: pointer; margin-top: 10px; font-family: 'Cinzel'; transition: 0.4s; letter-spacing: 1px;" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 5px 15px rgba(197, 160, 89, 0.3)'" onmouseout="this.style.transform='translateY(0)'">
                        OUVRIR LE COMPTOIR
                    </button>
                </form>

                <div style="background: #0d0d0d; border: 1px solid #1a1a1a; border-radius: 12px; overflow: hidden;">
                    <div style="padding: 20px; border-bottom: 1px solid #1a1a1a; font-family: 'Cinzel'; font-size: 0.9em; color: #fff; display: flex; justify-content: space-between; align-items: center; background: #111;">
                        <span>📦 RÉPERTOIRE DES MARCHANDS</span>
                        <span style="background: var(--or-africain); color: #000; padding: 2px 10px; border-radius: 20px; font-size: 0.7em; font-weight: 900; font-family: 'Montserrat';"><?= count($all_merchants) ?> ACTIFS</span>
                    </div>
                    
                    <div style="max-height: 600px; overflow-y: auto;">
                        <?php foreach ($all_merchants as $m): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 20px; border-bottom: 1px solid #161616; transition: 0.3s;" onmouseover="this.style.background='#111'" onmouseout="this.style.background='transparent'">
                                <div style="display: flex; align-items: center; gap: 18px;">
                                    <div style="position: relative;">
                                        <img src="uploads/merchants/<?= $m['logo_path'] ?>" style="width: 50px; height: 50px; border-radius: 10px; border: 1px solid #222; object-fit: cover;">
                                        <?php if($m['is_partner']): ?><span title="Partenaire Officiel" style="position: absolute; top: -5px; right: -5px; font-size: 10px;">⭐</span><?php endif; ?>
                                    </div>
                                    <div>
                                        <span style="display: block; color: #fff; font-size: 1em; font-weight: bold; letter-spacing: 0.5px;"><?= htmlspecialchars($m['name']) ?></span>
                                        <div style="display: flex; align-items: center; gap: 10px; margin-top: 3px;">
                                            <span style="color: #2ecc71; font-weight: bold; font-family: 'monospace'; font-size: 0.9em;"><?= number_format($m['balance']) ?> HP</span>
                                            <span style="color: #444; font-size: 0.8em;">•</span>
                                            <span style="color: #666; font-size: 0.7em; text-transform: uppercase;"><?= htmlspecialchars($m['city']) ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 15px;">
                                    <a href="<?= htmlspecialchars($m['link']) ?>" target="_blank" style="color: #555; text-decoration: none; font-size: 1.1em;" title="Voir le lien">🔗</a>
                                    <a href="?delete=<?= $m['id'] ?>" onclick="return confirm('Dissoudre définitivement ce comptoir ?')" style="color: #e74c3c; text-decoration: none; font-size: 0.65em; font-weight: 800; border: 1px solid rgba(231, 76, 60, 0.3); padding: 6px 12px; border-radius: 4px; transition: 0.3s;" onmouseover="this.style.background='#e74c3c'; this.style.color='#fff';">SUPPRIMER</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <aside>
                <div style="background: #0d0d0d; border: 1px solid #1a1a1a; border-radius: 12px; position: sticky; top: 100px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                    <div style="padding: 18px; border-bottom: 1px solid #1a1a1a; font-family: 'Cinzel'; font-size: 0.85em; color: var(--or-africain); letter-spacing: 1px; display: flex; align-items: center; gap: 10px; background: #111; border-radius: 12px 12px 0 0;">
                        <span>📊</span> DERNIERS FLUX HP
                    </div>
                    
                    <div style="max-height: 80vh; overflow-y: auto;">
                        <?php if ($recent_payments): ?>
                            <?php foreach ($recent_payments as $t): ?>
                                <div style="padding: 20px; border-bottom: 1px solid #161616;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                        <span style="color: #fff; font-weight: bold; font-size: 0.85em;"><?= htmlspecialchars($t['username']) ?></span>
                                        <span style="color: var(--or-africain); font-weight: 900; font-size: 1em;"><?= number_format($t['amount_hp']) ?> HP</span>
                                    </div>
                                    <div style="color: #555; font-size: 0.75em; margin-bottom: 15px;">
                                        <span style="color: #333;">Vers</span> <?= htmlspecialchars($t['shop_name']) ?>
                                    </div>
                                    
                                    <div style="display: flex; gap: 4px; background: #000; padding: 3px; border-radius: 6px; border: 1px solid #111;">
                                        <?php 
                                            $stats = [
                                                'pending' => ['#e67e22', '⏳'], 
                                                'shipped' => ['#3498db', '🚀'], 
                                                'delivered' => ['#27ae60', '✅']
                                            ];
                                            foreach($stats as $st => $info): 
                                                $active = ($t['delivery_status'] == $st);
                                        ?>
                                            <a href="?update_delivery=<?= $st ?>&t_id=<?= $t['id'] ?>" 
                                               title="<?= strtoupper($st) ?>"
                                               style="flex: 1; text-align: center; font-size: 0.65em; padding: 6px 0; border-radius: 4px; text-decoration: none; font-weight: bold; transition: 0.2s;
                                                      background: <?= $active ? $info[0] : 'transparent' ?>; 
                                                      color: <?= $active ? '#fff' : '#444' ?>;">
                                                <?= $info[1] ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                    <div style="text-align: center; margin-top: 8px;">
                                        <small style="font-size: 0.6em; color: #333; text-transform: uppercase;"><?= date('d/m/Y • H:i', strtotime($t['created_at'])) ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="text-align: center; padding: 50px 20px;">
                                <span style="font-size: 2em; display: block; margin-bottom: 10px;">🍃</span>
                                <p style="color: #444; font-size: 0.8em; margin: 0;">Aucun mouvement financier enregistré pour le moment.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div style="padding: 15px; background: #111; border-radius: 0 0 12px 12px; text-align: center;">
                        <a href="merchant_verify.php" style="color: var(--or-africain); text-decoration: none; font-size: 0.7em; font-weight: bold; letter-spacing: 1px;">⚙️ ACCÉDER AU MODULE D'ENCAISSEMENT</a>
                    </div>
                </div>
            </aside>

        </div>
    </div>
</div>

<?php include 'views/footer.php'; ?>