/*
 * Allège les photos choisies dans les formulaires (plats, couverture, logo) AVANT l'envoi.
 * Une photo de téléphone pèse souvent 3 à 8 Mo : on la ramène à 1600 px de côté en JPEG
 * (quelques centaines de Ko), ce qui rend l'envoi rapide même avec une connexion faible.
 * Si quelque chose échoue ici, la photo d'origine part telle quelle et le serveur
 * affiche un message clair s'il la refuse.
 */
(function () {
    'use strict';

    var COTE_MAX = 1600;               // largeur/hauteur maximale en pixels
    var QUALITE = 0.85;                // qualité JPEG
    var SEUIL = 1024 * 1024;           // en dessous de 1 Mo (format accepté), on n'y touche pas
    var FORMATS_OK = ['image/jpeg', 'image/png', 'image/webp'];

    if (!window.DataTransfer || !window.URL || !window.Promise || !window.File ||
        !HTMLCanvasElement.prototype.toBlob) {
        return; // très vieux navigateur : envoi normal
    }

    function chargerImage(fichier) {
        return new Promise(function (ok, ko) {
            var url = URL.createObjectURL(fichier);
            var img = new Image();
            img.onload = function () { URL.revokeObjectURL(url); ok(img); };
            img.onerror = function () { URL.revokeObjectURL(url); ko(new Error('photo illisible')); };
            img.src = url;
        });
    }

    function alleger(fichier) {
        return chargerImage(fichier).then(function (img) {
            var largeur = img.naturalWidth, hauteur = img.naturalHeight;
            if (!largeur || !hauteur) { throw new Error('photo vide'); }
            var r = Math.min(1, COTE_MAX / Math.max(largeur, hauteur));
            var canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(largeur * r));
            canvas.height = Math.max(1, Math.round(hauteur * r));
            var ctx = canvas.getContext('2d');
            ctx.fillStyle = '#ffffff'; // fond blanc (une image transparente deviendrait noire en JPEG)
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            // Le navigateur applique déjà l'orientation du téléphone : la photo arrive droite
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
            return new Promise(function (ok, ko) {
                canvas.toBlob(function (blob) {
                    if (blob) { ok(blob); } else { ko(new Error('compression impossible')); }
                }, 'image/jpeg', QUALITE);
            });
        }).then(function (blob) {
            var nom = (fichier.name || 'photo').replace(/\.[^.]*$/, '') || 'photo';
            return new File([blob], nom + '.jpg', { type: 'image/jpeg', lastModified: Date.now() });
        });
    }

    function boutonsEnvoi(form) {
        return form ? form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]') : [];
    }

    function message(champ, texte) {
        if (!champ._messagePhoto) {
            champ._messagePhoto = document.createElement('p');
            champ._messagePhoto.className = 'text-xs mt-1 text-[hsl(25_15%_42%)]';
            champ._messagePhoto.setAttribute('aria-live', 'polite');
            champ.insertAdjacentElement('afterend', champ._messagePhoto);
        }
        champ._messagePhoto.textContent = texte;
    }

    document.addEventListener('change', function (e) {
        var champ = e.target;
        if (!champ || champ.tagName !== 'INPUT' || champ.type !== 'file' || !champ.files || champ.files.length !== 1) {
            return;
        }
        var fichier = champ.files[0];
        var estImage = /^image\//.test(fichier.type) || /\.(jpe?g|jfif|png|webp|heic|heif)$/i.test(fichier.name || '');
        if (!estImage) { return; }
        if (fichier.size <= SEUIL && FORMATS_OK.indexOf(fichier.type) !== -1) {
            message(champ, '');
            return; // déjà légère : rien à faire
        }

        var form = champ.form;
        var jeton = (champ._jetonPhoto || 0) + 1;
        champ._jetonPhoto = jeton;
        if (form) {
            if (!form._photosEnCours) {
                // On ne bloque (puis débloque) que les boutons actifs, pas ceux déjà désactivés par la page
                form._boutonsBloques = Array.prototype.filter.call(boutonsEnvoi(form), function (b) { return !b.disabled; });
                form._boutonsBloques.forEach(function (b) { b.disabled = true; });
            }
            form._photosEnCours = (form._photosEnCours || 0) + 1;
        }
        message(champ, 'Préparation de la photo…');

        alleger(fichier).then(function (allegee) {
            if (champ._jetonPhoto !== jeton) { return; } // une autre photo a été choisie entre-temps
            if (allegee.size >= fichier.size && FORMATS_OK.indexOf(fichier.type) !== -1) {
                message(champ, '');
                return; // pas plus léger : on garde l'original
            }
            var dt = new DataTransfer();
            dt.items.add(allegee);
            champ.files = dt.files;
            message(champ, 'Photo prête ✓');
        }).catch(function () {
            if (champ._jetonPhoto === jeton) { message(champ, ''); }
        }).then(function () {
            if (!form) { return; }
            form._photosEnCours = Math.max(0, (form._photosEnCours || 1) - 1);
            if (!form._photosEnCours) {
                (form._boutonsBloques || []).forEach(function (b) { b.disabled = false; });
                form._boutonsBloques = [];
            }
        });
    }, true);

    // Sécurité : pas d'envoi tant qu'une photo est en préparation (ex. touche Entrée)
    document.addEventListener('submit', function (e) {
        if (e.target && e.target._photosEnCours) { e.preventDefault(); }
    }, true);
})();
