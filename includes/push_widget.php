<?php
/**
 * Bouton "Activer les notifications" — à inclure sur les pages restaurant
 * (dashboard_resto.php, commandes.php). Nécessite BASE_URL (config.php).
 */
?>
<!-- iPhone : sans l'application installée, Safari ne reçoit pas les notifications (voir installer_app.php) -->
<button type="button" data-installer-app-iphone
        class="hidden mb-4 w-full rounded-xl border border-[hsl(14_72%_46%)] px-4 py-3 text-left text-sm text-[hsl(20_30%_14%)] hover:bg-[hsl(14_72%_46%)]/5 transition-colors">
    📱 <strong>Sur iPhone :</strong> installez d'abord l'application Saveur Kaolack (touchez ici), puis ouvrez-la depuis son icône pour activer les notifications de commande.
</button>

<!-- Caché par la classe « hidden » (l'attribut hidden ne suffit pas : « flex » le remplace) -->
<button id="activer-push" type="button"
        class="hidden mb-4 w-full flex items-center justify-center gap-2 rounded-xl border border-[hsl(14_72%_46%)] px-4 py-3 text-sm font-semibold text-[hsl(14_72%_46%)] hover:bg-[hsl(14_72%_46%)]/5 transition-colors">
    🔔 Activer les notifications de commande sur cet appareil
</button>

<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-messaging-compat.js"></script>
<script>
(function () {
    const bouton = document.getElementById('activer-push');
    if (!bouton) return;
    if (!('Notification' in window) || !('serviceWorker' in navigator)) return;
    if (Notification.permission === 'granted') return;
    if (Notification.permission === 'denied') return;

    bouton.classList.remove('hidden');

    bouton.addEventListener('click', function () {
        bouton.disabled = true;

        firebase.initializeApp({
            apiKey: "AIzaSyDLqzMX9yozv9EqTc56oYsSxE0BliF6_L4",
            authDomain: "saveur-kaolack.firebaseapp.com",
            projectId: "saveur-kaolack",
            storageBucket: "saveur-kaolack.firebasestorage.app",
            messagingSenderId: "693637387656",
            appId: "1:693637387656:web:d9e9d9a886c9b08654d63d"
        });

        navigator.serviceWorker.register('<?php echo BASE_URL; ?>firebase-messaging-sw.js')
            .then(function (registration) {
                return firebase.messaging().getToken({
                    vapidKey: 'BPSj0BKrUsja3KkW8E0gI-kq8rwSnBpvQSuINtWztt5OM5uIZOePk9GPIMeOgHLGzcoM506ndobVPuzTmvKqcIQ',
                    serviceWorkerRegistration: registration,
                });
            })
            .then(function (token) {
                if (!token) throw new Error('Pas de jeton');
                return fetch('<?php echo BASE_URL; ?>ajax/save_fcm_token.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ token: token }),
                });
            })
            .then(function () {
                bouton.textContent = '✅ Notifications activées';
            })
            .catch(function (err) {
                console.error('Activation notifications échouée :', err);
                bouton.textContent = '⚠️ Échec de l\'activation — réessayez';
                bouton.disabled = false;
            });
    });
})();
</script>
