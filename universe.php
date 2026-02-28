<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'views/header.php';
?>

<style>
    :root {
        --gold: #c5a059;
        --dark-card: #0d0d0d;
        --border: #1a1a1a;
        --safe-green: #2ecc71;
    }

    .universe-body {
        background: #050505;
        color: #eee;
        font-family: 'Montserrat', sans-serif;
        line-height: 1.6;
    }

    .hero-section {
        background: linear-gradient(rgba(0,0,0,0.8), rgba(0,0,0,0.8)), url('assets/img/verse-bg.jpg'); 
        background-size: cover;
        background-position: center;
        padding: 120px 20px;
        text-align: center;
        border-bottom: 2px solid var(--gold);
    }

    .hero-title {
        font-family: 'Cinzel', serif;
        font-size: clamp(2.5em, 8vw, 4em);
        letter-spacing: 12px;
        color: var(--gold);
        text-shadow: 0 0 30px rgba(197, 160, 89, 0.3);
        margin-bottom: 10px;
        text-transform: uppercase;
    }

    .section-card {
        background: var(--dark-card);
        border: 1px solid var(--border);
        border-radius: 15px;
        padding: 40px;
        margin-bottom: 25px;
        position: relative;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        display: flex;
        flex-direction: column;
    }

    .section-card:hover {
        border-color: var(--gold);
        transform: translateY(-8px);
        box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    }

    .section-card h2 {
        font-family: 'Cinzel', serif;
        color: var(--gold);
        font-size: 1.3em;
        margin-top: 0;
        display: flex;
        align-items: center;
        gap: 15px;
        letter-spacing: 2px;
    }

    .absolu-banner {
        background: linear-gradient(90deg, #000, #1a150a, #000);
        border: 2px solid var(--gold);
        padding: 50px 40px;
        text-align: center;
        border-radius: 12px;
        margin-bottom: 60px;
        box-shadow: 0 0 50px rgba(197, 160, 89, 0.15);
    }

    .badge-xp {
        display: inline-block;
        background: var(--gold);
        color: black;
        padding: 2px 10px;
        border-radius: 4px;
        font-weight: 900;
        font-size: 0.8em;
    }

    .grid-verse {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 30px;
    }

    .highlight { color: var(--gold); font-weight: bold; }
    
    .btn-join {
        display: inline-block; 
        background: var(--gold); 
        color: black; 
        padding: 18px 50px; 
        text-decoration: none; 
        font-family: 'Cinzel'; 
        font-weight: 900; 
        border-radius: 5px; 
        margin-top: 25px;
        transition: 0.3s;
        letter-spacing: 2px;
    }
    
    .btn-join:hover {
        background: #fff;
        transform: scale(1.05);
    }

    .gata-advice {
        margin-top: 40px;
        padding: 30px;
        background: rgba(197, 160, 89, 0.05);
        border-left: 4px solid var(--gold);
        border-radius: 0 15px 15px 0;
        display: flex;
        align-items: center;
        gap: 25px;
    }

    .trust-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-top: 50px;
    }
    .trust-item {
        background: rgba(255,255,255,0.02);
        border: 1px solid #222;
        padding: 20px;
        border-radius: 10px;
        text-align: center;
    }
    .trust-icon { color: var(--gold); font-size: 1.5rem; margin-bottom: 10px; }
    .trust-text { font-size: 0.85em; color: #888; }
</style>

<div class="universe-body">
    <div class="hero-section">
        <h1 class="hero-title">Hobbyverse</h1>
        <p style="font-family: 'Cinzel'; letter-spacing: 5px; color: var(--gold); opacity: 0.8;">L'Écosystème des Légendes</p>
    </div>

    <div class="container" style="max-width: 1200px; margin-top: -60px; padding-bottom: 100px;">
        
        <div class="absolu-banner">
            <h2 style="font-family: 'Cinzel'; color: var(--gold); margin: 0; letter-spacing: 8px; font-size: 2.2em;">👑 L'ABSOLU : GATA</h2>
            <div style="width: 100px; height: 2px; background: var(--gold); margin: 20px auto; box-shadow: 0 0 15px var(--gold);"></div>
            <p style="font-style: italic; color: #ccc; max-width: 850px; margin: 20px auto; font-size: 1.2em; font-family: 'Montserrat'; letter-spacing: 0.5px;">
                "Au sommet de la pyramide se tient <span class="highlight" style="font-size: 1.1em; text-transform: uppercase;">Gata</span>, le Fondateur. Architecte du code et gardien des lois, il insuffle la vie au Verse. Sa vision est la structure, sa volonté est le destin."
            </p>
        </div>

        <div class="grid-verse">
            <div class="section-card">
                <h2>🛡️ GAZETTE & LOI DES 77H</h2>
                <p>Chaque citoyen sert une bannière. La <span class="highlight">Gazette</span> est votre QG secret. Ici, le temps est une ressource finie : toute transmission s'autodétruit après <span class="highlight">77 heures</span>.</p>
                <p style="font-size: 0.85em; color: #666; margin-top: auto;">Dans l'ombre de la Nation, vivez l'instant avant que l'information ne brûle.</p>
            </div>

            <div class="section-card">
                <h2>🌍 LES CHRONIQUES (INDEX)</h2>
                <p>L'Index est la place publique du Verse. Contrairement à la Gazette, les transmissions ici sont <span class="highlight">permanentes</span>. C'est l'endroit idéal pour marquer l'histoire et afficher vos exploits au monde entier.</p>
            </div>

            <div class="section-card" style="border: 1px solid rgba(197, 160, 89, 0.4);">
                <h2>📜 LE SCELLAGE DES RELIQUES</h2>
                <p>Le système de <span class="highlight">Publication</span> vous permet d'immortaliser des oeuvres. Que ce soit des <span class="highlight">Mangas, Comics ou Romans</span>, chaque chapitre publié devient une relique scellée dans les archives.</p>
                <p style="font-size: 0.85em; color: var(--gold); margin-top: auto;">Gagnez <span class="badge-xp">+50 XP</span> pour chaque relique inscrite dans la légende.</p>
            </div>

            <div class="section-card">
                <h2>🤝 FRÈRES D'ARMES</h2>
                <p>Le système d'<span class="highlight">Alliance</span> lie votre destin. En devenant alliés, vous accédez à un flux filtré pour ne jamais perdre de vue vos partenaires d'élite.</p>
            </div>

            <div class="section-card">
                <h2>📡 RÉSEAU DE L'OMBRE</h2>
                <p>Le <span class="highlight">Chat Privé</span> est votre ligne directe. Échangez des transmissions cryptées en temps réel pour négocier des prix ou sceller des pactes secrets.</p>
            </div>

            <div class="section-card">
                <h2>🏛️ LA BIBLIOTHÈQUE SUPRÊME</h2>
                <p>Le sanctuaire de l'immortalité. Elle classe automatiquement vos <span class="highlight">Scans et Webnovels</span> par catégorie. C'est ici que l'on bâtit l'héritage culturel et la mémoire du Verse.</p>
            </div>

            <div class="section-card">
                <h2>📈 XP & ASCENSION</h2>
                <p>Chaque action génère de l'<span class="badge-xp">XP</span>. Évoluez de <span class="highlight">Novice</span> à <span class="highlight">Légende Vivante</span> pour que votre voix pèse sur le Prestige mondial.</p>
            </div>

            <div class="section-card">
                <h2>💰 ÉCHOPPES DU VERSE</h2>
                <p>Ouvrez votre <span class="highlight">Boutique</span> pour proposer vos raretés. Un espace dédié au commerce pour les bâtisseurs d'empire financier.</p>
            </div>

            <div class="section-card">
                <h2>📦 L'INVENTAIRE</h2>
                <p>Votre <span class="highlight">Inventaire</span> stocke vos possessions, trophées et badges. C'est le reflet matériel de votre parcours sous l'œil de Gata.</p>
            </div>
        </div>

        <div class="trust-container">
            <div class="trust-item">
                <div class="trust-icon">🔒</div>
                <div style="font-family: 'Cinzel'; color: var(--gold); font-size: 0.9em; margin-bottom: 5px;">BUNKER NUMÉRIQUE</div>
                <div class="trust-text">Le code source et vos configurations sont protégés par un bouclier anti-intrusion de niveau 10.</div>
            </div>
            <div class="trust-item">
                <div class="trust-icon">👁️</div>
                <div style="font-family: 'Cinzel'; color: var(--gold); font-size: 0.9em; margin-bottom: 5px;">CONFIDENTIALITÉ ABSOLUE</div>
                <div class="trust-text">Vos échanges privés sont protégés par un filigrane d'identité unique et indélébile.</div>
            </div>
            <div class="trust-item">
                <div class="trust-icon">🛡️</div>
                <div style="font-family: 'Cinzel'; color: var(--gold); font-size: 0.9em; margin-bottom: 5px;">FILTRE DE PURETÉ</div>
                <div class="trust-text">Chaque fichier envoyé est passé au crible pour garantir un environnement sans menace.</div>
            </div>
        </div>

        <div class="gata-advice">
            <div style="font-size: 2.5rem;">🖥️</div>
            <div>
                <h4 style="margin: 0; color: var(--gold); font-family: 'Cinzel'; letter-spacing: 1px;">NOTE DU FONDATEUR</h4>
                <p style="margin: 5px 0 0 0; font-size: 0.9em; color: #aaa;">
                    Le Hobbyverse a été forgé pour la grandeur. Bien que le réseau soit accessible via smartphone, <span class="highlight">l'expérience optimale se vit sur Ordinateur (PC)</span>. C'est sur grand écran que la structure de l'écosystème révèle sa véritable puissance et que l'immersion est totale.
                </p>
            </div>
        </div>

        <div class="section-card" style="text-align: center; margin-top: 50px; border: 2px solid var(--gold); background: linear-gradient(to bottom, #0d0d0d, #1a150a);">
            <h2 style="justify-content: center; font-size: 1.8em;">⚔️ GRAVEZ VOTRE NOM</h2>
            <p style="max-width: 600px; margin: 10px auto;">Le Verse n'attend que vous. Choisissez une nation, accomplissez vos quêtes et commencez votre ascension.</p>
            <a href="register.php" class="btn-join">REJOINDRE LE MOUVEMENT</a>
        </div>

    </div>
</div>

<?php include 'views/footer.php'; ?>