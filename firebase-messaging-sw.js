// Service worker du site. Il a deux rôles :
//  1. recevoir les notifications push Firebase (restaurants), même onglet fermé ;
//  2. faire de Saveur Kaolack une application installable (PWA) : sans internet,
//     l'application montre la page « Pas de connexion » au lieu d'une erreur.
//
// Il garde ce nom : les téléphones des restaurants l'ont déjà enregistré pour les
// notifications ; un autre nom les obligerait à tout réactiver.
//
// Les pages du site (menus, panier, commandes) ne sont JAMAIS gardées sur le
// téléphone : elles changent tout le temps et dépendent du compte connecté.

// À changer (v2, v3…) quand hors-ligne.html est modifiée, pour que les
// téléphones reprennent la nouvelle version.
const VERSION = 'v1';
const CACHE = 'saveur-kaolack-' + VERSION;
const PAGE_HORS_LIGNE = new URL('hors-ligne.html', self.registration.scope).href;

// Firebase est chargé sans filet : s'il ne se charge pas, l'installation de cette
// version échoue et le téléphone garde l'ancienne, qui reçoit encore les notifications.
importScripts('https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.12.2/firebase-messaging-compat.js');

firebase.initializeApp({
    apiKey: "AIzaSyDLqzMX9yozv9EqTc56oYsSxE0BliF6_L4",
    authDomain: "saveur-kaolack.firebaseapp.com",
    projectId: "saveur-kaolack",
    storageBucket: "saveur-kaolack.firebasestorage.app",
    messagingSenderId: "693637387656",
    appId: "1:693637387656:web:d9e9d9a886c9b08654d63d"
});

firebase.messaging();

// ─── Application installable (PWA) ──────────────────────────────────────────

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE)
            .then((cache) => cache.add(new Request(PAGE_HORS_LIGNE, { cache: 'reload' })))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        // Effacer les anciennes versions de la page hors ligne
        const noms = await caches.keys();
        await Promise.all(noms
            .filter((nom) => nom.startsWith('saveur-kaolack-') && nom !== CACHE)
            .map((nom) => caches.delete(nom)));
        // Pages un peu plus rapides : le téléphone commence à charger la page
        // pendant que ce service worker démarre
        if (self.registration.navigationPreload) {
            await self.registration.navigationPreload.enable();
        }
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    // Seulement l'ouverture d'une page du site : tout le reste (images, CSS,
    // formulaires envoyés, photos, paiement Wave…) passe normalement, sans être touché.
    if (event.request.mode !== 'navigate' || event.request.method !== 'GET') return;

    event.respondWith((async () => {
        try {
            const prechargee = await event.preloadResponse;
            if (prechargee) return prechargee;
            return await fetch(event.request);
        } catch (erreur) {
            // Pas d'internet : page « Pas de connexion »
            const pageHorsLigne = await caches.match(PAGE_HORS_LIGNE);
            return pageHorsLigne || Response.error();
        }
    })());
});
