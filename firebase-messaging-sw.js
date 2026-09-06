// Service worker Firebase Cloud Messaging — reçoit les notifications push
// même quand l'onglet du site est fermé.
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
