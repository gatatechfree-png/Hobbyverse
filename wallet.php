<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT u.money, u.username, c.currency_code FROM users u JOIN countries c ON u.country_id = c.id WHERE u.id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$user_currency = $user['currency_code'] ?? 'XOF';

include 'views/header.php';
?>

<div class="container" style="max-width: 800px; margin: 40px auto;">
    <div style="background: linear-gradient(135deg, #1a1a1a 0%, #000 100%); padding: 40px; border-radius: 20px; border: 1px solid #333; text-align: center; margin-bottom: 40px;">
        <h3 style="font-family: 'Cinzel'; color: #666; margin: 0; font-size: 0.9em;">SOLDE ACTUEL</h3>
        <div style="font-size: 3.5em; color: var(--or-africain); font-family: 'Cinzel'; font-weight: bold; margin: 10px 0;">
            <?= number_format($user['money'], 0, '.', ' ') ?> <span style="font-size: 0.4em; color: #3498db;">HP</span>
        </div>
    </div>

    <h2 style="font-family: 'Cinzel'; color: #fff; text-align: center; margin-bottom: 30px;">🏦 RECHARGER MON COMPTE</h2>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px;">
        <?php if (isset($packs_definition)): foreach ($packs_definition as $pack): ?>
            <div style="background: #0d0d0d; padding: 25px; border-radius: 15px; border: 1px solid #222; text-align: center;">
                <div style="font-size: 2em; margin-bottom: 10px;"><?= $pack['icon'] ?></div>
                <h4 style="color: #fff; margin: 0; font-family: 'Cinzel';"><?= $pack['label'] ?></h4>
                <div style="font-size: 1.5em; color: var(--or-africain); margin: 15px 0; font-weight: bold;"><?= number_format($pack['hp'], 0, '.', ' ') ?> HP</div>
                
                <a href="checkout.php?pack=<?= $pack['hp'] ?>" style="display: block; background: #1a1a1a; color: #fff; text-decoration: none; padding: 12px; border-radius: 5px; font-weight: bold; border: 1px solid #333;">
                    <?= number_format($pack['price_xof'], 0, '.', ' ') ?> <?= $user_currency ?>
                </a>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>
<?php include 'views/footer.php'; ?>