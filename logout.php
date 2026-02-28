<?php
session_start();
session_destroy();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Sceau Final | Hobbyverse</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --or-africain: #c5a059;
            --noir-encre: #050505;
        }

        body, html {
            margin: 0; padding: 0;
            background-color: var(--noir-encre);
            overflow: hidden;
            height: 100vh;
            font-family: 'Cinzel', serif;
            cursor: crosshair;
        }

        /* --- LE CANVAS (Fond de jeu) --- */
        #gameCanvas {
            position: fixed;
            top: 0; left: 0;
            z-index: 1; /* Derrière tout le reste */
            filter: blur(0.5px);
        }

        /* --- LE PORTAIL --- */
        .portal-gate {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            display: flex;
            z-index: 10; /* Au dessus du canvas */
            pointer-events: none; /* TRÈS IMPORTANT : permet de cliquer à travers sur le canvas */
        }

        .leaf {
            width: 50%; height: 100%;
            background: #0a0a0a;
            position: relative;
            transition: transform 1.2s cubic-bezier(0.7, 0, 0.3, 1);
            border-right: 2px solid var(--or-africain);
            box-shadow: 0 0 50px rgba(197, 160, 89, 0.2);
        }
        .leaf-right { border-right: none; border-left: 2px solid var(--or-africain); }

        /* Animations des battants */
        .gate-closed .leaf-left { transform: translateX(0); }
        .gate-closed .leaf-right { transform: translateX(0); }
        .gate-open .leaf-left { transform: translateX(-105%); } /* Un peu plus loin pour être sûr */
        .gate-open .leaf-right { transform: translateX(105%); }

        /* --- UI OVERLAY --- */
        .ui-overlay {
            position: fixed;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            z-index: 5; /* Entre le portail et le canvas */
            pointer-events: none;
            width: 100%;
        }

        .farewell-text {
            color: var(--or-africain);
            font-size: 1.5rem;
            letter-spacing: 8px;
            text-shadow: 0 0 20px rgba(197, 160, 89, 0.8);
            margin-bottom: 30px;
            opacity: 0;
            transition: 2s ease-in-out;
        }

        .btn-exit {
            pointer-events: auto; /* Permet de cliquer sur le bouton */
            background: rgba(0,0,0,0.6);
            border: 1px solid var(--or-africain);
            color: var(--or-africain);
            padding: 15px 40px;
            font-family: 'Cinzel';
            cursor: pointer;
            transition: 0.5s;
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 2px;
            margin-top: 20px;
        }

        .btn-exit:hover {
            background: var(--or-africain);
            color: black;
            box-shadow: 0 0 30px var(--or-africain);
        }
    </style>
</head>
<body class="gate-closed"> <canvas id="gameCanvas"></canvas>

    <div class="ui-overlay">
        <div id="status-text" class="farewell-text">CONNEXION ROMPUE</div>
        <button class="btn-exit" onclick="window.location.href='login.php'">Réintégrer le Verse</button>
    </div>

    <div class="portal-gate" id="gate">
        <div class="leaf leaf-left"></div>
        <div class="leaf leaf-right"></div>
    </div>

    <script>
        // --- ANIMATION D'ENTRÉE ---
        window.onload = () => {
            setTimeout(() => {
                document.body.classList.remove('gate-closed');
                document.body.classList.add('gate-open');
                document.getElementById('status-text').style.opacity = "1";
            }, 800);
        };

        const canvas = document.getElementById('gameCanvas');
        const ctx = canvas.getContext('2d');
        let particles = [];
        
        // On initialise la souris hors écran pour éviter le spawn au centre direct
        const mouse = { x: -100, y: -100 };

        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;

        window.addEventListener('mousemove', (e) => {
            mouse.x = e.x;
            mouse.y = e.y;
            // Spawn de particules au mouvement
            for(let i=0; i<3; i++) particles.push(new Particle(e.x, e.y, true));
        });

        class Particle {
            constructor(x, y, isMouse = false) {
                this.x = x;
                this.y = y;
                // Si c'est automatique, on spawn partout, si c'est la souris, sur le curseur
                this.size = isMouse ? Math.random() * 4 + 1 : Math.random() * 2 + 0.5;
                this.speedX = Math.random() * 2 - 1;
                this.speedY = Math.random() * 2 - 1;
                this.alpha = 1;
                this.decay = Math.random() * 0.01 + 0.005;
            }
            update() {
                this.x += this.speedX;
                this.y += this.speedY;
                this.alpha -= this.decay;
            }
            draw() {
                ctx.fillStyle = `rgba(197, 160, 89, ${this.alpha})`;
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                ctx.fill();
            }
        }

        function createAmbientParticles() {
            // Ajoute des particules aléatoires pour l'effet "poussière d'or"
            if (particles.length < 150) {
                particles.push(new Particle(Math.random() * canvas.width, Math.random() * canvas.height, false));
            }
        }

        function animate() {
            // Fond noir avec traînée
            ctx.fillStyle = 'rgba(5, 5, 5, 0.15)'; 
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            
            createAmbientParticles();

            for (let i = 0; i < particles.length; i++) {
                particles[i].update();
                particles[i].draw();
                if (particles[i].alpha <= 0) {
                    particles.splice(i, 1);
                    i--;
                }
            }
            requestAnimationFrame(animate);
        }

        animate();

        window.addEventListener('resize', () => {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        });
    </script>
</body>
</html>