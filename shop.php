<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$user_id = $_SESSION['user_id'];
$error = null;
$success = null;

// --- DÉTECTION DYNAMIQUE DES COLONNES ---
$titleCol = $pdo->query("SHOW COLUMNS FROM shop_titles LIKE 'id'")->fetch() ? "id" : "title_id";
$couponCol = $pdo->query("SHOW COLUMNS FROM shop_coupons LIKE 'id'")->fetch() ? "id" : "coupon_id";
// --- FIN DE LA DÉTECTION ---

if (isset($_GET['success'])) {
    $success = "Action réussie ! Ta légende s'agrandit.";
}

// 1. Infos utilisateur
$stmtUser = $pdo->prepare("SELECT xp, money FROM users WHERE id = ?");
$stmtUser->execute([$user_id]);
$userData = $stmtUser->fetch();
$currentUserXp = $userData['xp'] ?? 0;
$currentUserMoney = $userData['money'] ?? 0;

// 2. Achat des TITRES
if (isset($_GET['buy_title'])) {
    $title_id = (int)$_GET['buy_title'];
    $stmtT = $pdo->prepare("SELECT * FROM shop_titles WHERE $titleCol = ?");
    $stmtT->execute([$title_id]);
    $title = $stmtT->fetch();

    if ($title) {
        $check = $pdo->prepare("SELECT * FROM user_titles WHERE user_id = ? AND title_id = ?");
        $check->execute([$user_id, $title_id]);
        
        if ($check->fetch()) {
            $error = "Tu possèdes déjà ce titre.";
        } elseif ($currentUserXp < $title['price_xp']) {
            $error = "XP insuffisant.";
        } else {
            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE users SET xp = xp - ? WHERE id = ?")->execute([$title['price_xp'], $user_id]);
                $pdo->prepare("INSERT INTO user_titles (user_id, title_id) VALUES (?, ?)")->execute([$user_id, $title_id]);
                $pdo->commit();
                header("Location: shop.php?success=1"); exit();
            } catch (Exception $e) { $pdo->rollBack(); $error = "Erreur technique."; }
        }
    }
}

// 3. Achat des COUPONS
if (isset($_GET['buy_coupon'])) {
    $coupon_id = (int)$_GET['buy_coupon'];
    $stmtC = $pdo->prepare("SELECT * FROM shop_coupons WHERE $couponCol = ? AND stock > 0");
    $stmtC->execute([$coupon_id]);
    $coupon = $stmtC->fetch();

    if ($coupon) {
        if ($currentUserMoney < $coupon['hp_cost']) {
            $error = "Hobby-Pièces insuffisantes.";
        } else {
            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE users SET money = money - ? WHERE id = ?")->execute([$coupon['hp_cost'], $user_id]);
                $pdo->prepare("UPDATE shop_coupons SET stock = stock - 1 WHERE $couponCol = ?")->execute([$coupon_id]);
                
                $notifMsg = "🎟️ Coupon : " . $coupon['title'] . ". Code : " . $coupon['promo_code'];
                $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)")->execute([$user_id, $notifMsg]);

                $pdo->commit();
                header("Location: shop.php?success=1"); exit();
            } catch (Exception $e) { $pdo->rollBack(); $error = "Erreur de transaction."; }
        }
    }
}

// 4. Données pour l'affichage (On récupère aussi le logo du marchand)
$allTitles = $pdo->query("SELECT * FROM shop_titles ORDER BY price_xp ASC")->fetchAll();
$allCoupons = $pdo->query("
    SELECT sc.*, m.name as shop_name, m.logo as shop_logo 
    FROM shop_coupons sc 
    LEFT JOIN merchants m ON sc.merchant_id = m.id 
    WHERE sc.stock > 0
")->fetchAll();

include 'views/header.php';
?>

<div class="container" style="max-width: 1100px; margin: 40px auto; color: white; padding: 0 20px;">
    
    <div style="display: flex; gap: 20px; margin-bottom: 40px;">
        <div style="flex:1; background:#111; padding:20px; border-radius:12px; border-bottom:4px solid gold; text-align:center; box-shadow: 0 4px 15px rgba(0,0,0,0.3);">
            <small style="color:#888; text-transform:uppercase;">Expérience</small>
            <div style="font-size:1.5em; font-weight:bold; color:gold;"><?= number_format($currentUserXp) ?> XP</div>
        </div>
        <div style="flex:1; background:#111; padding:20px; border-radius:12px; border-bottom:4px solid #3498db; text-align:center; box-shadow: 0 4px 15px rgba(0,0,0,0.3);">
            <small style="color:#888; text-transform:uppercase;">Hobby-Pièces</small>
            <div style="font-size:1.5em; font-weight:bold; color:#3498db;"><?= number_format($currentUserMoney) ?> HP</div>
        </div>
    </div>

    <?php if ($success): ?> <div style="background:rgba(46,204,113,0.2); color:#2ecc71; padding:15px; border-radius:8px; text-align:center; margin-bottom:20px; border:1px solid #2ecc71;"><?= $success ?></div> <?php endif; ?>
    <?php if ($error): ?> <div style="background:rgba(231,76,60,0.2); color:#e74c3c; padding:15px; border-radius:8px; text-align:center; margin-bottom:20px; border:1px solid #e74c3c;"><?= $error ?></div> <?php endif; ?>

    <h2 style="border-left: 5px solid gold; padding-left: 15px; margin-bottom: 25px;">🏛️ TITRES DE NOBLESSE</h2>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; margin-bottom: 50px;">
        <?php foreach ($allTitles as $t): ?>
            <div style="background:#0d0d0d; padding:25px; border-radius:15px; border:1px solid #222; text-align:center; transition: 0.3s;">
                <h3 style="color:<?= $t['color_hex'] ?>; margin-top:0;"><?= htmlspecialchars($t['title_name']) ?></h3>
                <p style="font-size:0.9em; color:#888;"><?= number_format($t['price_xp']) ?> XP</p>
                <a href="shop.php?buy_title=<?= $t[$titleCol] ?>" style="display:inline-block; margin-top:10px; color:<?= $t['color_hex'] ?>; border:1px solid <?= $t['color_hex'] ?>; padding:8px 15px; text-decoration:none; border-radius:5px; font-weight:bold; font-size:0.8em; transition:0.3s;" onmouseover="this.style.background='<?= $t['color_hex'] ?>'; this.style.color='#000';" onmouseout="this.style.background='transparent'; this.style.color='<?= $t['color_hex'] ?>';">ACQUÉRIR</a>
            </div>
        <?php endforeach; ?>
    </div>

    <h2 style="border-left: 5px solid #3498db; padding-left: 15px; margin-bottom: 25px;">🌍 OFFRES DES MARCHANDS</h2>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 25px;">
        <?php foreach ($allCoupons as $c): ?>
            <div style="background:#0d0d0d; border-radius:15px; border:1px solid #222; overflow:hidden; display:flex; flex-direction:column;">
                <div style="padding:20px; display:flex; align-items:center; gap:15px; background:#161616;">
                    <img src="assets/img/merchants/<?= htmlspecialchars($c['shop_logo'] ?? 'default_shop.png') ?>" style="width:60px; height:60px; border-radius:10px; object-fit:cover; border:1px solid #333;">
                    <div>
                        <div style="font-weight:bold; font-size:1.1em; color:#fff;"><?= htmlspecialchars($c['title']) ?></div>
                        <small style="color:#3498db; font-weight:bold; text-transform:uppercase;"><?= htmlspecialchars($c['shop_name'] ?? 'Partenaire') ?></small>
                    </div>
                </div>
                <div style="padding:20px; flex-grow:1;">
                    <p style="color:#bbb; font-size:0.85em; line-height:1.5; margin-bottom:20px;">
                        <?= nl2br(htmlspecialchars($c['description'])) ?>
                    </p>
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-size:1.2em; font-weight:bold; color:#3498db;"><?= number_format($c['hp_cost']) ?> <small>HP</small></span>
                        <a href="shop.php?buy_coupon=<?= $c[$couponCol] ?>" onclick="return confirm('Confirmer l\'échange de HP contre ce coupon ?')" style="background:#3498db; color:white; padding:10px 20px; border-radius:8px; text-decoration:none; font-weight:bold; font-size:0.9em;">ÉCHANGER</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include 'views/footer.php'; ?>