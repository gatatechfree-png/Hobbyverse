<?php
require_once 'config/db.php';
@include_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// 1. AJOUT D'UN ÉVÉNEMENT (Réservé au Super Admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin') {
    // On récupère les données brutes
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $date = $_POST['event_date'];
    $loc = trim($_POST['location']);
    
    $stmt = $pdo->prepare("INSERT INTO events (title, description, event_date, location, created_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$title, $desc, $date, $loc, $_SESSION['user_id']]);
    
    header("Location: events.php"); 
    exit();
}

// 2. RÉCUPÉRATION DES ÉVÉNEMENTS FUTURS
$query = $pdo->query("SELECT * FROM events WHERE event_date >= NOW() ORDER BY event_date ASC");
$events = $query->fetchAll();

include 'views/header.php';
?>

<div class="container">
    <h2 style="font-family: 'Cinzel'; color: var(--or-africain); border-bottom: 2px solid var(--or-africain); padding-bottom: 10px; margin-top: 20px;">
        📅 Calendrier de l'Empire
    </h2>

    <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin'): ?>
        <div class="card" style="border: 1px dashed var(--or-africain); background: #111; padding: 25px; margin-top: 20px; border-radius: 8px;">
            <h3 style="color: var(--or-africain); margin-top: 0; font-family: 'Cinzel'; font-size: 1em;">📢 Annoncer un événement</h3>
            <form method="POST" style="display: grid; gap: 12px;">
                <input type="text" name="title" placeholder="Titre (ex: Sortie Scan One Piece)" required 
                       style="padding: 12px; background: #080808; border: 1px solid #333; color: white; border-radius: 4px;">
                
                <textarea name="description" placeholder="Description et détails..." rows="3"
                          style="padding: 12px; background: #080808; border: 1px solid #333; color: white; border-radius: 4px; resize: none;"></textarea>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <input type="datetime-local" name="event_date" required 
                           style="padding: 12px; background: #080808; border: 1px solid #333; color: white; border-radius: 4px;">
                    <input type="text" name="location" placeholder="Lieu (ex: Discord, Online, Paris)" 
                           style="padding: 12px; background: #080808; border: 1px solid #333; color: white; border-radius: 4px;">
                </div>
                
                <button type="submit" style="background: var(--or-africain); color: black; font-weight: 900; padding: 12px; border: none; cursor: pointer; border-radius: 4px; font-family: 'Cinzel'; letter-spacing: 1px;">
                    PUBLIER L'ÉVÉNEMENT
                </button>
            </form>
        </div>
    <?php endif; ?>

    <div style="margin-top: 30px; display: flex; flex-direction: column; gap: 15px;">
        <?php if(empty($events)): ?>
            <div style="text-align: center; padding: 40px; color: #555;">
                <p style="font-family: 'Cinzel';">Aucun événement n'est prévu dans les astres pour le moment.</p>
            </div>
        <?php else: ?>
            <?php foreach ($events as $event): ?>
                <div class="card" style="display: flex; gap: 20px; align-items: center; background: #111; border: 1px solid #222; transition: 0.3s;" onmouseover="this.style.borderColor='var(--or-africain)'" onmouseout="this.style.borderColor='#222'">
                    <div style="background: var(--rouge-torii); color: white; padding: 15px; border-radius: 6px; text-align: center; min-width: 70px; box-shadow: 0 4px 10px rgba(0,0,0,0.3);">
                        <span style="font-size: 1.5em; font-weight: 900; display: block; line-height: 1;"><?php echo date('d', strtotime($event['event_date'])); ?></span>
                        <span style="font-size: 0.75em; text-transform: uppercase; font-weight: bold; letter-spacing: 1px;"><?php echo date('M', strtotime($event['event_date'])); ?></span>
                    </div>

                    <div style="flex: 1;">
                        <h3 style="margin: 0; color: var(--or-africain); font-family: 'Cinzel'; font-size: 1.1em;">
                            <?php echo htmlspecialchars($event['title']); ?>
                        </h3>
                        <div style="margin: 8px 0; font-size: 0.92em; color: #ccc; line-height: 1.4;">
                            <?php echo display_text($event['description']); ?>
                        </div>
                        <div style="display: flex; gap: 15px; font-size: 0.8em; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">
                            <span style="color: var(--rouge-torii);">📍 <?php echo htmlspecialchars($event['location'] ?: 'Non spécifié'); ?></span>
                            <span style="color: #666;">⏰ <?php echo date('H:i', strtotime($event['event_date'])); ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include 'views/footer.php'; ?>