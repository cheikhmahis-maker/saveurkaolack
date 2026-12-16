<?php
/**
 * CONDITIONS_UTILISATION.PHP - Conditions d'utilisation et de commande
 * Décrit le fonctionnement réel du site : à mettre à jour si une règle change
 * (paiement, annulation, essai gratuit des restaurants…).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/fonctions.php';

$pageTitle       = "Conditions d'utilisation";
$pageDescription = "Conditions d'utilisation de Saveur Kaolack : commande, paiement, livraison, annulation et restaurants partenaires.";
$dateMaj         = '1er décembre 2026';
$telLien         = e(formatTelLien(SITE_TEL));
$tel             = e(SITE_TEL);
$email           = e(SITE_EMAIL);

require_once 'includes/header.php';
?>

<section class="bg-[hsl(36_78%_92%)]/40">
    <div class="container mx-auto px-4 max-w-3xl py-12 md:py-16">
        <div class="text-xs font-semibold uppercase tracking-widest text-[hsl(14_72%_46%)]">Informations légales</div>
        <h1 class="mt-2 font-display text-4xl font-bold text-[hsl(20_30%_14%)] md:text-5xl">Conditions d'utilisation</h1>
        <p class="mt-3 text-sm text-[hsl(25_15%_42%)]">Dernière mise à jour : <?php echo e($dateMaj); ?></p>
    </div>
</section>

<section class="container mx-auto px-4 max-w-3xl py-10">
    <div class="texte-legal rounded-3xl bg-[hsl(36_50%_98%)] p-6 shadow-warm md:p-10">

        <h2>1. À quoi servent ces conditions</h2>
        <p>
            Ces conditions expliquent comment fonctionne Saveur Kaolack et les règles à respecter.
            En utilisant le site ou en passant une commande, vous les acceptez.
        </p>

        <h2>2. Le service</h2>
        <ul>
            <li>Saveur Kaolack est une plateforme en ligne qui permet de commander des plats auprès de restaurants partenaires à Kaolack.</li>
            <li>Saveur Kaolack n'est pas un restaurant : chaque plat est préparé, vendu et livré par le restaurant choisi, qui est une entreprise indépendante.</li>
            <li>Une commande concerne un seul restaurant à la fois.</li>
        </ul>

        <h2>3. Passer une commande</h2>
        <ul>
            <li>Vous pouvez commander avec ou sans compte. Sans compte, votre adresse email est demandée pour vous envoyer votre numéro de suivi.</li>
            <li>Donnez un prénom, un numéro de téléphone joignable et une adresse de livraison exacts : le restaurant peut vous appeler pour confirmer.</li>
            <li>Après votre commande, vous recevez un numéro de suivi (qui commence par « SK- ») pour suivre son état sur la page <a href="<?php echo BASE_URL; ?>suivi">Suivre ma commande</a>.</li>
            <li>Le restaurant peut refuser ou annuler une commande (plat épuisé, adresse trop éloignée…). L'état de la commande est alors mis à jour sur la page de suivi.</li>
            <li>À chaque étape (commande acceptée, en route, livrée ou annulée), vous êtes prévenu par email si vous en avez donné un, et le restaurant peut aussi vous écrire sur WhatsApp.</li>
            <li>Certains restaurants demandent un montant minimum de commande, indiqué au moment de commander.</li>
        </ul>

        <h2>4. Prix et frais de livraison</h2>
        <ul>
            <li>Les prix sont affichés en francs CFA (FCFA) et fixés par chaque restaurant.</li>
            <li>Les frais de livraison ne sont pas compris dans le total affiché : ils sont à convenir directement avec le restaurant.</li>
        </ul>

        <h2>5. Paiement</h2>
        <ul>
            <li><strong>En espèces à la livraison.</strong></li>
            <li><strong>Par Wave, en ligne,</strong> chez les restaurants qui le proposent. Le paiement est versé directement au restaurant.</li>
            <li>Saveur Kaolack ne vous demandera jamais vos codes secrets (Wave, Orange Money, carte bancaire) ni votre mot de passe.</li>
        </ul>

        <h2>6. Livraison</h2>
        <ul>
            <li>La livraison est assurée par le restaurant. Le délai affiché est une estimation.</li>
            <li>Restez joignable au numéro indiqué. Si le livreur ne peut ni vous joindre ni vous trouver, le restaurant peut annuler la commande.</li>
        </ul>

        <h2>7. Annuler une commande</h2>
        <ul>
            <li>Vous pouvez annuler vous-même votre commande depuis la page de suivi, tant que le restaurant ne l'a pas encore prise en charge (commande « en attente »).</li>
            <li>Ensuite, contactez directement le restaurant.</li>
            <li>Commande payée par Wave : pour demander un remboursement, appelez le <a href="tel:<?php echo $telLien; ?>"><?php echo $tel; ?></a> en donnant votre numéro de commande.</li>
        </ul>

        <h2>8. Votre compte</h2>
        <ul>
            <li>La création d'un compte client est gratuite. Vous pouvez modifier vos informations ou supprimer votre compte à tout moment depuis votre profil.</li>
            <li>Vous êtes responsable de la confidentialité de votre mot de passe et de l'exactitude des informations que vous donnez.</li>
            <li>Saveur Kaolack peut suspendre un compte en cas d'abus : fausses commandes, fraude, propos insultants.</li>
        </ul>

        <h2>9. Avis</h2>
        <ul>
            <li>Après une livraison, vous pouvez laisser une note et un commentaire sur le restaurant.</li>
            <li>Les avis sont relus avant d'être publiés. Votre prénom est affiché avec votre avis.</li>
            <li>Les avis injurieux, faux ou sans rapport avec la commande ne sont pas publiés.</li>
        </ul>

        <h2>10. Assistant virtuel (chat)</h2>
        <ul>
            <li>Le chat répond automatiquement grâce à une intelligence artificielle. Ses réponses peuvent contenir des erreurs : en cas de doute, ce qui est affiché sur la page du restaurant et sur votre page de suivi fait foi.</li>
            <li>N'écrivez dans le chat ni mot de passe, ni code secret.</li>
        </ul>

        <h2>11. Restaurants partenaires</h2>
        <ul>
            <li>Un restaurant rejoint Saveur Kaolack grâce au formulaire <a href="<?php echo BASE_URL; ?>partenaire">Devenir partenaire</a>. Sa demande est étudiée par Saveur Kaolack, qui peut la refuser.</li>
            <?php if (!ABONNEMENT_OBLIGATOIRE): ?>
            <li>Pour le moment, l'utilisation du site est gratuite pour les restaurants, sans abonnement.</li>
            <?php else: ?>
            <li>Le restaurant bénéficie d'un essai gratuit de <?php echo DUREE_ESSAI_JOURS; ?> jours à partir de sa première connexion à son espace restaurant. Ensuite, un abonnement est nécessaire pour continuer à recevoir des commandes ; son prix et ses conditions sont communiqués directement par Saveur Kaolack.</li>
            <?php endif; ?>
            <li>Le restaurant est seul responsable de ses plats (qualité, hygiène, allergènes), de ses prix et horaires, de la préparation et de la livraison des commandes, et du respect des lois qui s'appliquent à son activité.</li>
            <li>Le restaurant utilise les informations des clients uniquement pour préparer et livrer leurs commandes.</li>
            <li>Saveur Kaolack peut suspendre un restaurant qui ne respecte pas ces conditions ou qui fait l'objet de plaintes répétées.</li>
        </ul>

        <h2>12. Responsabilité de Saveur Kaolack</h2>
        <ul>
            <li>Saveur Kaolack fait de son mieux pour que le site fonctionne en permanence, sans pouvoir le garantir (coupure d'internet, maintenance…).</li>
            <li>Saveur Kaolack transmet les commandes aux restaurants, mais n'est pas responsable de la préparation, de la qualité ou de la livraison des plats. En cas de problème, contactez d'abord le restaurant ; nous pouvons aussi vous aider à trouver une solution.</li>
            <li>Allergies : précisez-les dans la note de votre commande et vérifiez-les auprès du restaurant.</li>
        </ul>

        <h2>13. Données personnelles</h2>
        <p>
            Les informations que vous nous confiez sont traitées comme expliqué dans notre
            <a href="<?php echo BASE_URL; ?>confidentialite">politique de confidentialité</a>.
        </p>

        <h2>14. Modification des conditions</h2>
        <p>
            Ces conditions peuvent évoluer. La version qui s'applique est celle publiée sur cette page, à la date de votre commande.
        </p>

        <h2>15. Loi applicable</h2>
        <p>
            Ces conditions sont soumises au droit sénégalais. En cas de désaccord, nous chercherons d'abord une solution à l'amiable ;
            à défaut, le litige sera porté devant les tribunaux compétents du Sénégal.
        </p>

        <h2>16. Contact</h2>
        <p>
            Une question ? Appelez le <a href="tel:<?php echo $telLien; ?>"><?php echo $tel; ?></a>
            ou écrivez à <a href="mailto:<?php echo $email; ?>"><?php echo $email; ?></a>.
        </p>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
