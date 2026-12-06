/*
 * Accueil : grains de sel qui tombent sur le burger de la grande photo (canvas « hero-sel »).
 * Le zoom lent est fait en CSS (index.php). Rien ne tourne si la personne a demandé
 * « moins d'animations » sur son téléphone, ni quand la photo n'est pas à l'écran.
 */
(function () {
    'use strict';

    var canvas = document.getElementById('hero-sel');
    if (!canvas || !canvas.getContext || !window.requestAnimationFrame) { return; }
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }

    var ctx = canvas.getContext('2d');
    var L = 0, H = 0, ech = 1;
    var grains = [];
    var aEmettre = 0;
    var visible = true;
    var dernier = 0;
    var enCours = false;

    // Positions en fraction de la photo (800 x 600) : le filet de sel tombe au-dessus du burger de gauche
    var X_CENTRE = 0.455, X_ECART = 0.035;
    var Y_BUN_MIN = 0.40, Y_BUN_MAX = 0.47;   // haut du pain : là où le sel « atterrit »
    var PAR_SECONDE = 45, MAX_GRAINS = 140;

    function dimensionner() {
        var r = canvas.getBoundingClientRect();
        var dpr = Math.min(window.devicePixelRatio || 1, 2);
        L = Math.max(1, Math.round(r.width * dpr));
        H = Math.max(1, Math.round(r.height * dpr));
        canvas.width = L;
        canvas.height = H;
        ech = L / 800; // les tailles sont pensées pour une photo de 800 px de large
    }

    function nouveauGrain() {
        var gros = Math.random() < 0.12;
        return {
            x: (X_CENTRE + (Math.random() - 0.5) * 2 * X_ECART * 0.6) * L,
            y: -Math.random() * 0.05 * H,
            vx: (Math.random() - 0.5) * 0.06 * L,          // léger écartement en cône
            vy: (0.10 + Math.random() * 0.20) * H,
            r: (gros ? 1.4 + Math.random() * 0.8 : 0.5 + Math.random() * 0.7) * ech,
            a: 0.55 + Math.random() * 0.4,
            fin: (Y_BUN_MIN + Math.random() * (Y_BUN_MAX - Y_BUN_MIN)) * H
        };
    }

    function image(t) {
        if (!visible) { enCours = false; return; }
        var dt = dernier ? Math.min((t - dernier) / 1000, 0.05) : 0;
        dernier = t;

        aEmettre += PAR_SECONDE * dt;
        while (aEmettre >= 1) {
            aEmettre -= 1;
            if (grains.length < MAX_GRAINS) { grains.push(nouveauGrain()); }
        }

        ctx.clearRect(0, 0, L, H);
        var g = 0.45 * H; // pesanteur
        for (var i = grains.length - 1; i >= 0; i--) {
            var p = grains[i];
            p.vy += g * dt;
            p.x += p.vx * dt;
            p.y += p.vy * dt;
            if (p.y >= p.fin) { grains.splice(i, 1); continue; }
            // s'efface juste avant d'atteindre le pain
            var reste = (p.fin - p.y) / (0.06 * H);
            var alpha = p.a * Math.min(1, reste) * Math.min(1, (p.y + 0.05 * H) / (0.08 * H));
            if (alpha <= 0) { continue; }
            // petite traînée verticale, comme sur la photo (effet de vitesse)
            var trainee = Math.min(p.vy * 0.018, 10 * ech);
            ctx.strokeStyle = 'rgba(255, 252, 245,' + alpha.toFixed(3) + ')';
            ctx.lineWidth = p.r * 2;
            ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.moveTo(p.x, p.y - trainee);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
        }
        requestAnimationFrame(image);
    }

    function demarrer() {
        if (enCours) { return; }
        enCours = true;
        dernier = 0;
        requestAnimationFrame(image);
    }

    dimensionner();
    window.addEventListener('resize', dimensionner);

    // N'anime que lorsque la photo est visible à l'écran (économise la batterie)
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (entrees) {
            visible = entrees[0].isIntersecting;
            if (visible) { demarrer(); }
        }).observe(canvas);
    } else {
        demarrer();
    }
})();
