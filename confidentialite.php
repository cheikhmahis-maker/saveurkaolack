<?php
/**
 * CONFIDENTIALITE.PHP - Politique de confidentialité (protection des données personnelles)
 * Décrit les données réellement collectées par le site : à mettre à jour si le site
 * collecte une nouvelle information ou utilise un nouveau service extérieur.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/fonctions.php';

$pageTitle       = 'Politique de confidentialité';
$pageDescription = 'Comment Saveur Kaolack utilise et protège vos données personnelles, et comment exercer vos droits.';
$dateMaj         = '1er décembre 2026';
$telLien         = e(formatTelLien(SITE_TEL));
$tel             = e(SITE_TEL);
$email           = e(SITE_EMAIL);

require_once 'includes/header.php';
?>

<section class="bg-[hsl(36_78%_92%)]/40">
    <div class="container mx-auto px-4 max-w-3xl py-12 md:py-16">
        <div class="text-xs font-semibold uppercase tracking-widest text-[hsl(14_72%_46%)]">Informations légales</div>
        <h1 class="mt-2 font-display text-4xl font-bold text-[hsl(20_30%_14%)] md:text-5xl">Politique de confidentialité</h1>
        <p class="mt-3 text-sm text-[hsl(25_15%_42%)]">Dernière mise à jour : <?php echo e($dateMaj); ?></p>
    </div>
</section>

<section class="container mx-auto px-4 max-w-3xl py-10">
    <div class="texte-legal rounded-3xl bg-[hsl(36_50%_98%)] p-6 shadow-warm md:p-10">

        <h2>1. Qui est responsable de vos données</h2>
        <p>
            Vos données sont gérées par <?php echo infoLegale(LEGAL_EDITEUR); ?>, éditeur de Saveur Kaolack
            (coordonnées complètes dans les <a href="<?php echo BASE_URL; ?>mentions_legales">mentions légales</a>),
            dans le respect de la loi n° 2008-12 du 25 janvier 2008 sur la protection des données à caractère personnel.
        </p>
        <p>Déclaration auprès de la Commission de Protection des Données Personnelles (CDP) : <?php echo infoLegale(LEGAL_RECEPISSE_CDP); ?></p>

        <h2>2. Les informations que nous collectons</h2>
        <ul>
            <li><strong>Quand vous commandez :</strong> prénom, téléphone, adresse et quartier de livraison, email (obligatoire si vous n'avez pas de compte), note pour le restaurant, plats commandés et mode de paiement.</li>
            <li><strong>Quand vous créez un compte :</strong> nom, prénom, email, téléphone (facultatif) et mot de passe. Le mot de passe est enregistré sous une forme chiffrée : personne ne peut le lire, pas même nous. Votre téléphone et votre adresse sont gardés dans votre profil pour vos prochaines commandes.</li>
            <li><strong>Si vous utilisez le bouton « Ma position » :</strong> votre position sert uniquement à trouver votre adresse. Elle n'est pas enregistrée.</li>
            <li><strong>Si vous laissez un avis :</strong> votre note et votre commentaire, publiés avec votre prénom.</li>
            <li><strong>Si vous utilisez le chat :</strong> les messages que vous y écrivez.</li>
            <li><strong>Informations techniques :</strong> votre adresse IP, pour bloquer les tentatives de piratage et limiter les abus.</li>
            <li><strong>Statistiques de visite, anonymes :</strong> les pages vues, les restaurants consultés, les plats ajoutés au panier, les recherches, le site d'où vous venez (WhatsApp, Facebook, Google…) et le type d'appareil. Sans cookie : votre adresse IP n'est jamais enregistrée, elle sert seulement, le jour même, à calculer un code anonyme qui change chaque jour, pour compter les visiteurs sans savoir qui ils sont.</li>
            <li><strong>Pour les restaurants partenaires :</strong> les informations du restaurant et de son gérant (nom, téléphone, email, adresse, menu, photos) et leurs réglages de notification et de paiement.</li>
        </ul>

        <h2>3. Pourquoi nous les utilisons</h2>
        <ul>
            <li>Transmettre votre commande au restaurant et lui permettre de vous livrer.</li>
            <li>Vous envoyer la confirmation et vous permettre de suivre votre commande.</li>
            <li>Gérer votre compte et l'historique de vos commandes.</li>
            <li>Répondre à vos questions (chat, téléphone, email).</li>
            <li>Protéger le site contre la fraude et les abus.</li>
            <li>Comprendre comment le site est utilisé (statistiques anonymes) pour l'améliorer.</li>
        </ul>
        <p>Nous ne vendons pas vos données et ne les utilisons pas pour de la publicité.</p>

        <h2>4. Qui peut les voir</h2>
        <ul>
            <li><strong>Le restaurant qui prépare votre commande :</strong> votre prénom, votre téléphone, votre adresse, votre note et le contenu de la commande.</li>
            <li><strong>L'équipe Saveur Kaolack,</strong> pour gérer le service.</li>
            <li><strong>Nos prestataires techniques,</strong> uniquement pour faire fonctionner le site :
                <ul>
                    <li>notre hébergeur (voir les <a href="<?php echo BASE_URL; ?>mentions_legales">mentions légales</a>) ;</li>
                    <li>Google : Gmail pour l'envoi des emails, Firebase pour les notifications envoyées aux restaurants, et l'affichage des polices d'écriture du site ;</li>
                    <li>Telegram, pour prévenir les restaurants qui l'utilisent : le message contient votre prénom, votre téléphone, votre adresse et votre commande ;</li>
                    <li>Wave, si vous payez par Wave : il reçoit le montant et le numéro de commande, et vous saisissez vos informations de paiement directement chez lui ;</li>
                    <li>OpenStreetMap, pour les cartes des restaurants et pour trouver votre adresse si vous utilisez « Ma position » ;</li>
                    <li>Anthropic (Claude), qui écrit les réponses du chat à partir des messages que vous y tapez.</li>
                </ul>
            </li>
        </ul>
        <p>Certains de ces prestataires sont situés hors du Sénégal : vos données peuvent donc être traitées à l'étranger.</p>
        <p>Si vous nous écrivez, ou si vous écrivez au restaurant, avec un bouton WhatsApp, votre numéro WhatsApp est visible par la personne qui reçoit le message. La conversation se passe dans l'application WhatsApp et suit ses propres règles de confidentialité.</p>

        <h2>5. Combien de temps nous les gardons</h2>
        <ul>
            <li><strong>Commandes :</strong> le temps nécessaire au suivi, au service client et à nos obligations légales.</li>
            <li><strong>Compte :</strong> tant que votre compte existe. Vous pouvez le supprimer vous-même à tout moment depuis votre profil. Vos commandes passées sont alors gardées pour la comptabilité des restaurants, mais sans votre nom, votre téléphone ni votre adresse, et vos avis restent publiés sans votre prénom.</li>
            <li><strong>Conversation avec le chat :</strong> seulement pendant votre visite. Elle n'est pas enregistrée dans notre base de données.</li>
            <li><strong>Adresse IP des tentatives de connexion :</strong> effacée au bout de 15 minutes.</li>
            <li><strong>Statistiques de visite (anonymes) :</strong> effacées au bout de 13 mois.</li>
        </ul>

        <h2>6. Cookies</h2>
        <p>Le site utilise uniquement des cookies nécessaires à son fonctionnement :</p>
        <ul>
            <li><strong>cookie de session :</strong> vous garder connecté, retenir votre panier et la conversation du chat pendant votre visite ;</li>
            <li><strong>« saveur_cart » :</strong> retenir votre panier (24 heures) ;</li>
            <li><strong>« dernier_code_suivi » et « confirmation_tracking » :</strong> retrouver votre dernière commande (7 jours).</li>
        </ul>
        <p>Aucun cookie de publicité ni de mesure d'audience n'est utilisé : nos statistiques de visite fonctionnent sans cookie.</p>

        <h2>7. Vos droits</h2>
        <ul>
            <li>Vous pouvez demander à consulter vos données, à les corriger, à vous opposer à leur utilisation ou à les faire supprimer.</li>
            <li>Pour cela, écrivez à <a href="mailto:<?php echo $email; ?>"><?php echo $email; ?></a> ou appelez le <a href="tel:<?php echo $telLien; ?>"><?php echo $tel; ?></a>.</li>
            <li>Depuis votre profil, vous pouvez aussi modifier vous-même vos informations (nom, téléphone, adresse, email, mot de passe) et supprimer votre compte.</li>
            <li>Si vous estimez que vos droits ne sont pas respectés, vous pouvez vous adresser à la CDP (Commission de Protection des Données Personnelles) : <a href="https://www.cdp.sn" target="_blank" rel="noopener">www.cdp.sn</a>.</li>
        </ul>

        <h2>8. Sécurité</h2>
        <ul>
            <li>Le site utilise une connexion sécurisée (HTTPS), les mots de passe sont chiffrés et l'accès aux données est réservé aux personnes qui en ont besoin.</li>
            <li>Saveur Kaolack ne vous demandera jamais votre mot de passe ni vos codes de paiement.</li>
        </ul>

        <h2>9. Modifications</h2>
        <p>
            Cette politique peut évoluer, par exemple si le site propose un nouveau service.
            La date de la dernière mise à jour est indiquée en haut de cette page.
        </p>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
