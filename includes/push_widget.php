<?php
/**
 * Encart « Notifications de commande » — à inclure sur les pages restaurant
 * (dashboard_resto.php, commandes.php). Nécessite BASE_URL (config.php) et $restaurant.
 *
 * Un seul appareil par restaurant reçoit les notifications : le dernier activé. L'encart dit
 * toujours lequel (celui-ci, un autre, aucun), pour qu'on voie tout de suite quand le téléphone
 * du restaurant a été remplacé par un autre, et qu'on puisse le remettre.
 *
 * États (attribut data-push) : verification (en cours), ici, ailleurs, aucun, bloque,
 * inconnu (vérification impossible ou trop longue : seulement le bouton).
 */
$pushAppareilEnregistre = !empty($restaurant['fcm_token']);
?>
<!-- iPhone : sans l'application installée, Safari ne reçoit pas les notifications (voir installer_app.php) -->
<button type="button" data-installer-app-iphone
        class="hidden mb-4 w-full rounded-xl border border-[hsl(14_72%_46%)] px-4 py-3 text-left text-sm text-[hsl(20_30%_14%)] hover:bg-[hsl(14_72%_46%)]/5 transition-colors">
    📱 <strong>Sur iPhone :</strong> installez d'abord l'application Saveur Kaolack (touchez ici), puis ouvrez-la depuis son icône pour activer les notifications de commande.
</button>

<!-- Tout est caché au départ : le script montre l'état qui correspond à cet appareil -->
<div id="etat-push" class="mb-4 text-sm" aria-live="polite">
    <p data-push="verification" class="hidden rounded-xl border border-[hsl(30_25%_86%)] px-4 py-3 text-[hsl(25_15%_42%)]">
        ⏳ Vérification des notifications de cet appareil…
    </p>
    <p data-push="ici" class="hidden rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-green-800">
        ✅ <strong>Cet appareil reçoit les notifications de commande.</strong>
    </p>
    <p data-push="ailleurs" class="hidden rounded-t-xl border border-b-0 border-amber-200 bg-amber-50 px-4 py-3 text-amber-800">
        ⚠️ <strong>Les notifications de commande vont sur un autre appareil</strong>, pas sur celui-ci. Si vous activez celui-ci, l'autre ne les recevra plus.
    </p>
    <p data-push="aucun" class="hidden rounded-t-xl border border-b-0 border-amber-200 bg-amber-50 px-4 py-3 text-amber-800">
        ⚠️ <strong>Aucun appareil ne reçoit les notifications de commande.</strong> Activez-les sur le téléphone du restaurant.
    </p>
    <p data-push="bloque" class="hidden rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700">
        🚫 <strong>Les notifications sont bloquées sur cet appareil.</strong> Pour les autoriser : touchez le petit symbole à gauche de l'adresse du site, puis «&nbsp;Autorisations&nbsp;», «&nbsp;Notifications&nbsp;», «&nbsp;Autoriser&nbsp;». Rechargez ensuite la page.
    </p>
    <button id="activer-push" type="button"
            class="hidden w-full flex items-center justify-center gap-2 rounded-xl bg-[hsl(14_72%_46%)] px-4 py-3 font-semibold text-white hover:bg-[hsl(14_72%_40%)] transition-colors">
        🔔 Recevoir les commandes sur cet appareil
    </button>
    <p id="erreur-push" class="hidden mt-2 text-center text-red-600">L'activation n'a pas marché. Vérifiez votre connexion internet, réessayez, et touchez «&nbsp;Autoriser&nbsp;» si le téléphone le demande.</p>
</div>

<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-messaging-compat.js"></script>
<script>
(function () {
    const encart = document.getElementById('etat-push');
    const bouton = document.getElementById('activer-push');
    const erreur = document.getElementById('erreur-push');
    if (!encart || !bouton) return;
    if (!('Notification' in window) || !('serviceWorker' in navigator)) return;

    const unAppareilEstEnregistre = <?php echo json_encode($pushAppareilEnregistre); ?>;

    const texteBouton = bouton.textContent;
    let activationDemandee = false;

    function montrer(etat) {
        encart.querySelectorAll('[data-push]').forEach(function (el) {
            el.classList.toggle('hidden', el.dataset.push !== etat);
        });
        bouton.classList.toggle('hidden', ['ici', 'bloque', 'verification'].includes(etat));
        // Le bouton prolonge le message jaune au-dessus de lui, quand il y en a un
        bouton.classList.toggle('rounded-t-none', etat === 'ailleurs' || etat === 'aucun');
        erreur.classList.add('hidden');
    }

    // Jeton de cet appareil (demande l'autorisation au navigateur si elle n'a pas encore été donnée)
    async function jetonAppareil() {
        if (!firebase.apps.length) {
            firebase.initializeApp({
                apiKey: "AIzaSyDLqzMX9yozv9EqTc56oYsSxE0BliF6_L4",
                authDomain: "saveur-kaolack.firebaseapp.com",
                projectId: "saveur-kaolack",
                storageBucket: "saveur-kaolack.firebasestorage.app",
                messagingSenderId: "693637387656",
                appId: "1:693637387656:web:d9e9d9a886c9b08654d63d"
            });
        }
        await navigator.serviceWorker.register('<?php echo BASE_URL; ?>firebase-messaging-sw.js');
        const token = await firebase.messaging().getToken({
            vapidKey: 'BPSj0BKrUsja3KkW8E0gI-kq8rwSnBpvQSuINtWztt5OM5uIZOePk9GPIMeOgHLGzcoM506ndobVPuzTmvKqcIQ',
            serviceWorkerRegistration: await navigator.serviceWorker.ready,
        });
        if (!token) throw new Error('Pas de jeton');
        return token;
    }

    // action « enregistrer » (cet appareil remplace l'ancien) ou « verifier » (ne change rien)
    async function demander(action) {
        const reponse = await fetch('<?php echo BASE_URL; ?>ajax/save_fcm_token.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: action, token: await jetonAppareil() }),
        });
        const resultat = await reponse.json();
        if (!resultat.ok) throw new Error(resultat.erreur || 'refus');
        return resultat.etat;
    }

    if (Notification.permission === 'denied') {
        montrer('bloque');
    } else if (Notification.permission === 'default') {
        montrer(unAppareilEstEnregistre ? 'ailleurs' : 'aucun'); // jamais autorisé ici : ce n'est pas cet appareil
    } else {
        // Connexion lente : au bout de 8 s on montre quand même le bouton, sans attendre la réponse
        montrer('verification');
        const tropLong = setTimeout(function () { montrer('inconnu'); }, 8000);
        demander('verifier').catch(function (err) {
            console.error('Vérification des notifications échouée :', err);
            return 'inconnu';
        }).then(function (etat) {
            clearTimeout(tropLong);
            if (!activationDemandee) montrer(etat);
        });
    }

    bouton.addEventListener('click', function () {
        activationDemandee = true;
        bouton.disabled = true;
        bouton.textContent = '⏳ Activation en cours…';
        erreur.classList.add('hidden');
        demander('enregistrer').then(montrer).catch(function (err) {
            console.error('Activation des notifications échouée :', err);
            if (Notification.permission === 'denied') {
                montrer('bloque');
            } else {
                erreur.classList.remove('hidden');
            }
        }).finally(function () {
            bouton.disabled = false;
            bouton.textContent = texteBouton;
        });
    });
})();
</script>
