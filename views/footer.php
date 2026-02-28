</div> <div class="verse-dock">
        <a href="add_work.php" class="dock-item">
            <span class="icon">⚒️</span>
            <span class="label">Forger</span>
        </a>
        <a href="events.php" class="dock-item">
            <span class="icon">☄️</span>
            <span class="label">Events</span>
        </a>
        <a href="objectifs.php" class="dock-item">
            <span class="icon">📜</span>
            <span class="label">Missions</span>
        </a>
        <a href="leaderboard.php" class="dock-item">
            <span class="icon">🔱</span>
            <span class="label">Panthéon</span>
        </a>
        <a href="messages.php" class="dock-item">
            <span class="icon">✉️</span>
            <span class="label">Messages</span>
        </a>
    </div>

    <footer style="text-align: center; padding: 60px 0 120px 0; color: #333; font-size: 0.7rem; border-top: 1px solid #111; margin-top: 50px; text-transform: uppercase; letter-spacing: 2px;">
        <p>&copy; <?php echo date('Y'); ?> <span style="color: var(--or-africain);">Hobbyverse</span> - L'Empire de la Culture</p>
    </footer>

    <style>
        /* Style du Dock pour qu'il soit parfait en bas de l'écran */
        .verse-dock {
            position: fixed;
            bottom: 25px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(10, 10, 10, 0.9);
            border: 1px solid rgba(197, 160, 89, 0.3);
            padding: 10px 35px;
            border-radius: 40px;
            display: flex;
            gap: 30px;
            backdrop-filter: blur(15px);
            z-index: 9999;
            box-shadow: 0 15px 50px rgba(0,0,0,0.9);
        }

        .dock-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            transition: 0.3s;
            opacity: 0.6;
        }

        .dock-item:hover {
            opacity: 1;
            transform: translateY(-5px);
        }

        .dock-item .icon {
            font-size: 1.4rem;
        }

        .dock-item .label {
            font-size: 0.5rem;
            color: var(--or-africain);
            font-family: 'Cinzel', serif;
            margin-top: 4px;
            text-transform: uppercase;
            font-weight: bold;
        }

        /* Ajustement pour mobile */
        @media (max-width: 600px) {
            .verse-dock {
                width: 90%;
                gap: 15px;
                padding: 10px;
            }
            .dock-item .label { font-size: 0.4rem; }
        }
    </style>

    <script>
        // Ton script de protection (clic droit, etc.) peut aussi être placé ici s'il n'est pas dans le header
    </script>
</body>
</html>