<?php
/**
 * MENTIONS_LEGALES.PHP - Identification de l'éditeur et de l'hébergeur du site
 * Les informations de l'entreprise se règlent dans includes/config.php (constantes LEGAL_*).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/fonctions.php';

$pageTitle       = 'Mentions légales';
$pageDescription = 'Mentions légales de Saveur Kaolack : éditeur du site, hébergeur et contact.';
$dateMaj         = '28 novembre 2026';

require_once 'includes/header.php';
?>

<section class="bg-[hsl(36_78%_92%)]/40">
    <div class="container mx-auto px-4 max-w-3xl py-12 md:py-16">
        <div class="text-xs font-semibold uppercase tracking-widest text-[hsl(14_72%_46%)]">Informations légales</div>
        <h1 class="mt-2 font-display text-4xl font-bold text-[hsl(20_30%_14%)] md:text-5xl">Mentions légales</h1>
        <p class="mt-3 text-sm text-[hsl(25_15%_42%)]">Dernière mise à jour : <?php echo e($dateMaj); ?></p>
    </div>
</section>

<section class="container mx-auto px-4 max-w-3xl py-10">
    <div class="texte-legal rounded-3xl bg-[hsl(36_50%_98%)] p-6 shadow-warm md:p-10">

        <h2>Éditeur du site</h2>
        <p>Le site Saveur Kaolack est édité par :</p>
        <ul>
            <li><strong>Nom :</strong> <?php echo infoLegale(LEGAL_EDITEUR); ?></li>
            <li><strong>Forme juridique :</strong> <?php echo infoLegale(LEGAL_FORME_JURIDIQUE); ?></li>
            <li><strong>Adresse :</strong> <?php echo infoLegale(LEGAL_ADRESSE); ?></li>
            <li><strong>NINEA :</strong> <?php echo infoLegale(LEGAL_NINEA); ?></li>
            <li><strong>RCCM :</strong> <?php echo infoLegale(LEGAL_RCCM); ?></li>
            <li><strong>Téléphone :</strong> <a href="tel:<?php echo e(formatTelLien(SITE_TEL)); ?>"><?php echo e(SITE_TEL); ?></a></li>
            <li><strong>Email :</strong> <a href="mailto:<?php echo e(SITE_EMAIL); ?>"><?php echo e(SITE_EMAIL); ?></a></li>
            <li><strong>Responsable de la publication :</strong> <?php echo infoLegale(LEGAL_RESPONSABLE); ?></li>
        </ul>

        <h2>Hébergement</h2>
        <p>Le site est hébergé par : <?php echo infoLegale(LEGAL_HEBERGEUR); ?></p>

        <h2>Rôle de Saveur Kaolack</h2>
        <p>
            Saveur Kaolack est une plateforme qui met en relation des clients et des restaurants partenaires de Kaolack.
            Les plats sont préparés, vendus et livrés par les restaurants, qui sont des entreprises indépendantes.
            Le fonctionnement du service est détaillé dans nos <a href="<?php echo BASE_URL; ?>conditions_utilisation.php">conditions d'utilisation</a>.
        </p>

        <h2>Propriété intellectuelle</h2>
        <p>
            Le nom Saveur Kaolack, son logo et le contenu du site (textes, présentation) appartiennent à leur éditeur.
            Toute reproduction sans autorisation écrite est interdite.
        </p>
        <p>
            Les photos, descriptions et prix des plats sont fournis par les restaurants partenaires, qui en sont responsables.
            Les cartes utilisent les données © des contributeurs OpenStreetMap.
        </p>

        <h2>Données personnelles</h2>
        <p>
            Pour savoir quelles informations nous collectons et comment exercer vos droits,
            consultez notre <a href="<?php echo BASE_URL; ?>confidentialite.php">politique de confidentialité</a>.
        </p>

        <h2>Contact</h2>
        <p>
            Pour toute question, appelez le <a href="tel:<?php echo e(formatTelLien(SITE_TEL)); ?>"><?php echo e(SITE_TEL); ?></a>
            ou écrivez à <a href="mailto:<?php echo e(SITE_EMAIL); ?>"><?php echo e(SITE_EMAIL); ?></a>.
        </p>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
