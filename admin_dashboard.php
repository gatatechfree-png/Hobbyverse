<?php
require_once 'config/db.php';
@include_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Sécurité : Accès strictement réservé au Fondateur (Super Admin)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: index.php"); exit();
}

$user_id = $_SESSION['user_id'] ?? null;

// On récupère l'objectif actuel pour l'affichage admin
$stmtQ = $pdo->query("SELECT * FROM quests LIMIT 1");
$quest = $stmtQ->fetch();

$completed = false;
if ($user_id && $quest) {
    $check = $pdo->prepare("SELECT * FROM user_quests WHERE user_id = ? AND quest_id = ? AND completed_at = ?");
    $check->execute([$user_id, $quest['id'], date('Y-m-d')]);
    if ($check->fetch()) { $completed = true; }
}

// Stats rapides pour le tableau de bord
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalPosts = $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$totalWorks = $pdo->query("SELECT COUNT(*) FROM works")->fetchColumn();

// Liste des 10 derniers membres inscrits
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 10")->fetchAll();

include 'views/header.php';
?>

<h2 style="font-family: 'Cinzel'; color: var(--gold); border-bottom: 2px solid var(--gold); padding-bottom: 10px; margin-top: 20px; letter-spacing: 3px;">
    👑 CENTRE DE CONTRÔLE DU FONDATEUR
</h2>

<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin: 30px 0;">
    <div class="card" style="text-align: center; background: linear-gradient(145deg, #0d0d0d, #151515); padding: 25px; border-radius: 12px; border: 1px solid var(--border); box-shadow: 0 4px 15px rgba(0,0,0,0.5);">
        <h3 style="margin:0; color: var(--gold); font-size: 2.5em; text-shadow: 0 0 10px rgba(197,160,89,0.3);"><?php echo $totalUsers; ?></h3>
        <small style="text-transform: uppercase; letter-spacing: 2px; color: #888; font-weight: 900;">Âmes dans le Verse</small>
    </div>
    <div class="card" style="text-align: center; background: linear-gradient(145deg, #0d0d0d, #151515); padding: 25px; border-radius: 12px; border: 1px solid var(--border); box-shadow: 0 4px 15px rgba(0,0,0,0.5);">
        <h3 style="margin:0; color: #2ecc71; font-size: 2.5em;"><?php echo $totalPosts; ?></h3>
        <small style="text-transform: uppercase; letter-spacing: 2px; color: #888; font-weight: 900;">Transmissions</small>
    </div>
    <div class="card" style="text-align: center; background: linear-gradient(145deg, #0d0d0d, #151515); padding: 25px; border-radius: 12px; border: 1px solid var(--gold); box-shadow: 0 4px 15px rgba(197,160,89,0.1);">
        <h3 style="margin:0; color: var(--gold); font-size: 2.5em;"><?php echo $totalWorks; ?></h3>
        <small style="text-transform: uppercase; letter-spacing: 2px; color: #888; font-weight: 900;">Reliques Scellées</small>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 30px;">
    
    <section>
        <h3 style="color: var(--gold); font-family: 'Cinzel'; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
            👥 Dernières Apparitions
        </h3>
        <div style="background: #0d0d0d; border-radius: 12px; border: 1px solid #222; overflow: hidden;">
            <table style="width: 100%; border-collapse: collapse; font-size: 0.9em; color: #ccc;">
                <thead>
                    <tr style="background: #1a1a1a; text-align: left; color: var(--gold); border-bottom: 1px solid var(--gold);">
                        <th style="padding: 15px;">Pseudo</th>
                        <th>Identité (Email)</th>
                        <th>Rang</th>
                        <th style="text-align: center;">Justice</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($users as $u): ?>
                    <tr style="border-bottom: 1px solid #1a1a1a; transition: 0.3s;" onmouseover="this.style.background='#111'" onmouseout="this.style.background='transparent'">
                        <td style="padding: 15px; font-weight: bold; color: #fff;">
                            <?php echo htmlspecialchars($u['username']); ?>
                        </td>
                        <td><small><?php echo htmlspecialchars($u['email']); ?></small></td>
                        <td>
                            <span style="font-size: 0.7em; padding: 3px 10px; border-radius: 20px; background: <?php echo ($u['role'] == 'super_admin') ? 'var(--gold)' : '#222'; ?>; color: <?php echo ($u['role'] == 'super_admin') ? '#000' : '#888'; ?>; font-weight: bold;">
                                <?php echo strtoupper($u['role']); ?>
                            </span>
                        </td>
                        <td style="text-align: center;">
                            <?php if($u['username'] !== 'Joy Boy' && $u['id'] != $_SESSION['user_id']): ?>
                                <a href="delete_user.php?id=<?php echo $u['id']; ?>" 
                                   style="color: #ff4d4d; text-decoration: none; font-weight: bold; font-size: 0.75em; letter-spacing: 1px;" 
                                   onclick="return confirm('Exiler ce membre de l\'écosystème ?')">BANNIR</a>
                            <?php else: ?>
                                <span style="color: var(--gold); font-size: 0.75em; letter-spacing: 1px;">INTOUCHABLE</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <aside style="display: flex; flex-direction: column; gap: 25px;">
        
        <h3 style="color: var(--gold); font-family: 'Cinzel'; margin-bottom: -10px;">📜 Décret en cours</h3>
        <div style="background: #0d0d0d; border: 1px solid <?php echo $completed ? '#28a745' : '#333'; ?>; border-radius: 12px; padding: 20px; position: relative; box-shadow: 0 4px 15px rgba(0,0,0,0.3);">
            <?php if ($quest): ?>
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
                    <strong style="color: #fff; font-size: 0.9em; font-family: 'Cinzel';"><?php echo htmlspecialchars($quest['title']); ?></strong>
                    <span style="font-size: 0.6em; background: <?php echo $completed ? '#28a745' : '#444'; ?>; color: #fff; padding: 2px 8px; border-radius: 10px;">
                        <?php echo $completed ? 'ACTIF' : 'EN ATTENTE'; ?>
                    </span>
                </div>
                <p style="font-size: 0.8em; color: #777; font-style: italic; margin-bottom: 15px;">"<?php echo htmlspecialchars($quest['description']); ?>"</p>
                <div style="background: rgba(197, 160, 89, 0.05); border: 1px solid rgba(197, 160, 89, 0.2); padding: 5px 10px; border-radius: 4px; text-align: center;">
                    <span style="color: var(--or-africain); font-size: 0.75em; font-weight: bold;">RÉCOMPENSE : +<?php echo $quest['xp_reward']; ?> XP</span>
                </div>
            <?php else: ?>
                <p style="color: #555; font-size: 0.8em; text-align: center; margin: 0;">Aucune mission n'est actuellement déployée.</p>
            <?php endif; ?>
        </div>

        <h3 style="color: var(--gold); font-family: 'Cinzel'; margin-bottom: -10px;">⚔️ Proposer une Quête</h3>
        <div class="card" style="background: #0d0d0d; padding: 20px; border-radius: 12px; border: 1px solid #222; border-left: 4px solid #2ecc71;">
            <form action="create_mission.php" method="POST">
                <label style="font-size: 0.7em; color: #666; text-transform: uppercase;">Objectif de la mission</label>
                <input type="text" name="mission_title" placeholder="Ex: Débusquer le traître..." required 
                       style="width: 100%; margin: 5px 0 12px 0; background: #050505; border: 1px solid #333; color: white; padding: 10px; border-radius: 6px; font-size: 0.85em;">
                
                <label style="font-size: 0.7em; color: #666; text-transform: uppercase;">Récompense (XP)</label>
                <input type="number" name="xp_reward" placeholder="Ex: 150" required 
                       style="width: 100%; margin: 5px 0 12px 0; background: #050505; border: 1px solid #333; color: white; padding: 10px; border-radius: 6px; font-size: 0.85em;">
                
                <button type="submit" style="width: 100%; background: #2ecc71; color: #000; border: none; padding: 12px; font-weight: 900; cursor: pointer; border-radius: 6px; font-family: 'Cinzel'; transition: 0.3s; font-size: 0.8em;">DÉPLOYER LA MISSION</button>
            </form>
        </div>

        <h3 style="color: var(--gold); font-family: 'Cinzel'; margin-bottom: -10px;">📜 Sceller une Relique</h3>
        <div class="card" style="background: linear-gradient(to bottom, #111, #0d0d0d); padding: 20px; border-radius: 12px; border: 1px solid var(--gold);">
            <form action="add_work_master.php" method="POST">
                <input type="text" name="title" placeholder="Nom de la Relique..." required 
                       style="width: 100%; margin-bottom: 12px; background: #000; border: 1px solid #222; color: var(--gold); padding: 10px; border-radius: 6px; font-weight: bold; font-size: 0.85em;">
                
                <div style="display: flex; gap: 10px; margin-bottom: 12px;">
                    <select name="type" style="flex: 1; background: #000; border: 1px solid #222; color: #ccc; padding: 8px; border-radius: 6px; font-size: 0.75em;">
                        <option value="Manga">MANGA</option>
                        <option value="Roman">ROMAN</option>
                        <option value="Comics">COMICS</option>
                        <option value="Secret">DOSSIER SECRET</option>
                    </select>
                    <input type="text" name="status" placeholder="État" style="flex: 1; background: #000; border: 1px solid #222; color: #ccc; padding: 8px; border-radius: 6px; font-size: 0.75em;">
                </div>

                <textarea name="description" placeholder="Légende de l'œuvre..." 
                          style="width: 100%; height: 80px; background: #000; border: 1px solid #222; color: #eee; padding: 10px; margin-bottom: 12px; border-radius: 6px; resize: none; font-style: italic; font-size: 0.85em;"></textarea>
                
                <button type="submit" style="width: 100%; background: var(--gold); border: none; padding: 12px; font-weight: 900; cursor: pointer; color: black; border-radius: 6px; font-family: 'Cinzel'; letter-spacing: 1px; transition: 0.3s; font-size: 0.8em;">GRAVER DANS L'HISTOIRE</button>
            </form>
        </div>
    </aside>
</div>

<?php include 'views/footer.php'; ?>