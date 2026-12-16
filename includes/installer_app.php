<?php
/**
 * Proposer d'installer Saveur Kaolack comme une application (PWA) — inclus par footer.php.
 *
 * Tout est caché au départ ; le script plus bas montre les boutons seulement si le
 * téléphone peut installer l'application, et jamais quand elle est déjà installée :
 *  - Android / ordinateur : le navigateur prévient quand c'est possible, on lance sa fenêtre ;
 *  - iPhone : Apple ne permet pas de la lancer nous-mêmes, on montre les gestes à faire.
 *
 * Où se trouvent les boutons :
 *  - data-installer-app : menu mobile (header.php) et pied de page (footer.php) ;
 *  - data-installer-app-iphone : seulement sur iPhone (tableau de bord restaurant, push_widget.php :
 *    sans l'application installée, l'iPhone ne reçoit pas les notifications de commande) ;
 *  - la bulle en bas d'écran : pages de découverte et après la commande, jamais pendant le
 *    panier ou le paiement, ni devant le bouton « Envoyer ma commande sur WhatsApp » ($masquerBulles) ;
 *    « Ne plus proposer » la cache 30 jours.
 */
$pagesBulleInstaller = ['index.php', 'restaurants.php', 'plats.php', 'restaurant.php', 'suivi.php', 'confirmation.php'];
?>
<?php if (empty($isDashboardPage) && empty($masquerBulles) && in_array(fichierPageActuelle(), $pagesBulleInstaller, true)): ?>
<div data-installer-bulle class="hidden fixed bottom-4 left-4 right-20 z-40 sm:right-auto sm:w-72">
    <div class="flex items-center rounded-2xl border border-[hsl(30_25%_86%)] bg-white shadow-lg">
        <button type="button" data-installer-ouvrir class="flex min-w-0 flex-1 items-center gap-3 p-2.5 text-left">
            <img src="<?php echo BASE_URL; ?>icons/icon-192.png" alt="" width="40" height="40" class="h-10 w-10 shrink-0 rounded-xl">
            <span class="min-w-0 leading-tight">
                <span class="block text-sm font-semibold text-[hsl(20_30%_14%)]">Installer l'application</span>
                <span class="mt-0.5 block text-xs text-[hsl(25_15%_42%)]">Gratuit, en 1 minute</span>
            </span>
        </button>
        <button type="button" data-installer-fermer-bulle aria-label="Ne plus proposer" title="Ne plus proposer"
                class="flex h-11 w-11 shrink-0 items-center justify-center text-[hsl(25_15%_42%)] hover:text-[hsl(20_30%_14%)]">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
</div>
<?php endif; ?>

<div id="installer-app" role="dialog" aria-modal="true" aria-labelledby="installer-app-titre"
     class="hidden fixed inset-0 z-[60] items-end justify-center bg-black/40 p-4 sm:items-center">
    <div class="w-full max-w-sm rounded-2xl bg-[hsl(38_44%_96%)] p-6 shadow-xl">
        <div class="flex items-center gap-3">
            <img src="<?php echo BASE_URL; ?>icons/icon-192.png" alt="" width="48" height="48" class="h-12 w-12 rounded-xl">
            <div>
                <div id="installer-app-titre" class="font-display text-lg font-bold text-[hsl(20_30%_14%)]">Installer Saveur Kaolack</div>
                <div class="text-sm text-[hsl(25_15%_42%)]">Gratuit, sans passer par un store</div>
            </div>
        </div>
        <ol class="mt-5 list-decimal space-y-2 pl-5 text-sm text-[hsl(20_30%_14%)]" data-etapes-iphone>
            <li>Si vous êtes dans WhatsApp, Facebook ou Instagram, ouvrez d'abord cette page dans <strong>Safari</strong>.</li>
            <li>Touchez le bouton <strong>Partager</strong> (le carré avec une flèche vers le haut), en bas de l'écran ou dans le menu <strong>···</strong>.</li>
            <li>Choisissez <strong>« Sur l'écran d'accueil »</strong>, puis <strong>« Ajouter »</strong>.</li>
        </ol>
        <ol class="hidden mt-5 list-decimal space-y-2 pl-5 text-sm text-[hsl(20_30%_14%)]" data-etapes-autre>
            <li>Ouvrez le menu du navigateur (<strong>⋮</strong> en haut à droite).</li>
            <li>Touchez <strong>« Installer l'application »</strong> ou <strong>« Ajouter à l'écran d'accueil »</strong>.</li>
        </ol>
        <button type="button" data-fermer-installer
                class="mt-6 w-full rounded-xl bg-[hsl(14_72%_46%)] px-4 py-3 text-sm font-semibold text-[hsl(38_60%_97%)] hover:bg-[hsl(14_72%_40%)] transition-colors">
            J'ai compris
        </button>
    </div>
</div>

<script>
(function () {
    var fenetre = document.getElementById('installer-app');
    if (!fenetre) return;

    // Déjà ouvert depuis l'application installée : rien à proposer
    var dansApplication = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    if (dansApplication) return;

    var estIphone = /iPhone|iPad|iPod/.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1); // iPad récent
    var invitation = null; // proposition d'installation du navigateur (Android, ordinateur)
    var bulle = document.querySelector('[data-installer-bulle]');
    var CLE_BULLE = 'sk_installer_bulle_masquee';
    var TRENTE_JOURS = 30 * 24 * 60 * 60 * 1000;

    function elements(selecteur) {
        return Array.prototype.slice.call(document.querySelectorAll(selecteur));
    }
    function montrer(selecteur) {
        elements(selecteur).forEach(function (el) { el.classList.remove('hidden'); });
    }
    function cacher(selecteur) {
        elements(selecteur).forEach(function (el) { el.classList.add('hidden'); });
    }

    function bulleMasqueeRecemment() {
        try { return Date.now() - Number(localStorage.getItem(CLE_BULLE) || 0) < TRENTE_JOURS; } catch (e) { return false; }
    }

    // Le téléphone peut installer l'application : on montre les boutons (et la bulle)
    function proposer() {
        montrer('[data-installer-app]');
        if (bulle && !bulleMasqueeRecemment()) bulle.classList.remove('hidden');
    }

    function ouvrirExplications() {
        fenetre.querySelector('[data-etapes-iphone]').classList.toggle('hidden', !estIphone);
        fenetre.querySelector('[data-etapes-autre]').classList.toggle('hidden', estIphone);
        fenetre.classList.remove('hidden');
        fenetre.classList.add('flex');
        fenetre.querySelector('[data-fermer-installer]').focus();
    }
    function fermerExplications() {
        fenetre.classList.add('hidden');
        fenetre.classList.remove('flex');
    }

    function installer() {
        if (!invitation) { ouvrirExplications(); return; }
        var proposition = invitation;
        invitation = null; // une proposition ne sert qu'une fois
        var resultat;
        try {
            resultat = proposition.prompt();
        } catch (e) {
            ouvrirExplications(); // refusée par le navigateur : on explique à la main
            return;
        }
        if (resultat && typeof resultat.catch === 'function') resultat.catch(ouvrirExplications);
    }

    // Android / ordinateur : le navigateur prévient quand l'application peut être installée.
    // On garde sa proposition pour nos boutons (au lieu de son petit bandeau à lui).
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        invitation = e;
        proposer();
    });
    window.addEventListener('appinstalled', function () {
        invitation = null;
        cacher('[data-installer-app]');
        cacher('[data-installer-app-iphone]');
        if (bulle) bulle.classList.add('hidden');
    });

    // iPhone : aucune proposition automatique, on montre les boutons tout de suite
    if (estIphone) {
        proposer();
        montrer('[data-installer-app-iphone]');
    }

    elements('[data-installer-app], [data-installer-app-iphone], [data-installer-ouvrir]').forEach(function (el) {
        el.addEventListener('click', installer);
    });
    elements('[data-installer-fermer-bulle]').forEach(function (el) {
        el.addEventListener('click', function () {
            if (bulle) bulle.classList.add('hidden');
            try { localStorage.setItem(CLE_BULLE, String(Date.now())); } catch (e) {}
        });
    });
    fenetre.querySelector('[data-fermer-installer]').addEventListener('click', fermerExplications);
    fenetre.addEventListener('click', function (e) { if (e.target === fenetre) fermerExplications(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fermerExplications(); });
})();
</script>
