<?php
/**
 * =====================================================
 * INCLUDES/CONFIG.PHP — Configuration globale
 * Saveur Kaolack
 * =====================================================
 */

// ─── Environnement — détecté automatiquement ─────────────────────────────────
// localhost = développement, tout autre domaine = production
// Important : on ne se fie PAS au header Host envoyé par le visiteur (falsifiable),
// on se base sur le système d'exploitation du serveur (XAMPP = Windows en dev,
// hébergeur = Linux en production).
$_host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_is_local = PHP_OS_FAMILY === 'Windows';

if (!defined('ENVIRONMENT')) {
    define('ENVIRONMENT', $_is_local ? 'development' : 'production');
}

define('DEBUG', ENVIRONMENT === 'development');

// ─── Erreurs PHP ──────────────────────────────────────────────────────────────
if (ENVIRONMENT === 'production') {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', dirname(__DIR__) . '/logs/php_errors.log');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
}

// ─── URL de base — détectée automatiquement ───────────────────────────────────
// En local  → http://localhost/saveur-php/
// En ligne  → https://www.votredomaine.sn/  (racine du domaine)
// ⚠️ À REMPLIR dès que le nom de domaine est acheté, sans « https:// » ni « / »
// (ex : 'www.monsite.com'). Sert à fabriquer les liens des emails (suivi, mot de passe
// oublié) : on ne se fie pas au nom de site envoyé par le visiteur, qui peut être falsifié.
define('SITE_DOMAINE', 'saveurkaolack.com');

if (!defined('BASE_URL')) {
    if ($_is_local) {
        define('BASE_URL', 'http://localhost/saveur-php/');
    } else {
        // En ligne, le site fonctionne uniquement en HTTPS (redirection dans .htaccess,
        // cookies sécurisés). On ne devine pas le protocole depuis la requête : derrière
        // un proxy de l'hébergeur, PHP peut se croire en HTTP et les styles ne chargeraient plus.
        define('BASE_URL', 'https://' . (SITE_DOMAINE !== '' ? SITE_DOMAINE : $_host) . '/');
    }
}

// ─── URLs publiques ───────────────────────────────────────────────────────────
define('UPLOADS_URL',   BASE_URL . 'uploads/');
define('PLATS_URL',     UPLOADS_URL . 'plats/');
define('RESTOS_URL',    UPLOADS_URL . 'restaurants/');
define('BANNIERES_URL', UPLOADS_URL . 'restaurants/bannieres/');
define('LOGOS_URL',     UPLOADS_URL . 'restaurants/logos/');
define('DEFAUT_URL',    UPLOADS_URL . 'defaut/');
define('ASSETS_URL',    BASE_URL . 'assets/');
define('CSS_URL',       ASSETS_URL . 'css/');
define('JS_URL',        ASSETS_URL . 'js/');
define('IMAGES_URL',    ASSETS_URL . 'images/');

// ─── Chemins physiques — détectés automatiquement ─────────────────────────────
// dirname(__DIR__) remonte d'un niveau depuis includes/ → racine du projet
// Fonctionne sur Windows (XAMPP) ET Linux (hébergeur)
define('ROOT_PATH',      dirname(__DIR__) . DIRECTORY_SEPARATOR);
define('UPLOADS_PATH',   ROOT_PATH . 'uploads' . DIRECTORY_SEPARATOR);
define('PLATS_PATH',     UPLOADS_PATH . 'plats' . DIRECTORY_SEPARATOR);
define('RESTOS_PATH',    UPLOADS_PATH . 'restaurants' . DIRECTORY_SEPARATOR);
define('BANNIERES_PATH', RESTOS_PATH . 'bannieres' . DIRECTORY_SEPARATOR);
define('LOGOS_PATH',     RESTOS_PATH . 'logos' . DIRECTORY_SEPARATOR);
define('DEFAUT_PATH',    UPLOADS_PATH . 'defaut' . DIRECTORY_SEPARATOR);
define('ASSETS_PATH',    ROOT_PATH . 'assets' . DIRECTORY_SEPARATOR);

// ─── Images par défaut ────────────────────────────────────────────────────────
define('IMG_PLAT_DEFAUT',      DEFAUT_URL  . 'plat_defaut.svg');
define('IMG_PLAT_DEFAUT_FILE', DEFAUT_PATH . 'plat_defaut.svg');
define('IMG_RESTO_DEFAUT',     DEFAUT_URL  . 'resto_defaut.svg');
define('IMG_RESTO_DEFAUT_FILE',DEFAUT_PATH . 'resto_defaut.svg');
define('IMG_BANNIERE_DEFAUT',      DEFAUT_URL  . 'banniere_defaut.svg');
define('IMG_BANNIERE_DEFAUT_FILE', DEFAUT_PATH . 'banniere_defaut.svg');
define('IMG_LOGO_DEFAUT',      DEFAUT_URL  . 'logo_defaut.svg');
define('IMG_LOGO_DEFAUT_FILE', DEFAUT_PATH . 'logo_defaut.svg');

// ─── Informations du site ─────────────────────────────────────────────────────
define('SITE_NOM',     'Saveur Kaolack');
define('SITE_SLOGAN',  'La cuisine kaolackoise authentique à domicile');
define('SITE_EMAIL',   'saveurkaolack1@gmail.com');
define('SITE_TEL',     '+221 78 521 65 68');
define('SITE_WHATSAPP', SITE_TEL); // Numéro du bouton WhatsApp (à changer si WhatsApp est sur un autre numéro)
define('SITE_ADRESSE', 'Kaolack, Sénégal');

// ─── Assistant virtuel (chat) ─────────────────────────────────────────────────
// false = chat caché sur tout le site (bulle, carte « Assistant IA » de l'accueil).
// Remettre à true une fois une clé Anthropic valide placée dans includes/secrets.php
// (ANTHROPIC_API_KEY). Caché le 30/11/2026 : l'ancienne clé est refusée par Anthropic.
define('CHATBOT_ACTIF', false);

// ─── Abonnement des restaurants ───────────────────────────────────────────────
// false = site gratuit et sans limite pour les restaurants (choix du 16/12/2026).
// true  = 45 jours d'essai gratuit, puis abonnement activé par l'admin (voir fonctions.php).
// ⚠️ Avant de remettre true : la date de début d'essai des restaurants continue d'être notée à leur
// première connexion. Ceux qui ont dépassé 45 jours seraient bloqués le jour même : leur donner
// d'abord une nouvelle date (restaurants.essai_debut) ou un abonnement.
define('ABONNEMENT_OBLIGATOIRE', false);

// ─── Informations légales (pages Mentions légales, Conditions, Confidentialité) ─
// ⚠️ À COMPLÉTER avant l'ouverture. Tant qu'une valeur est vide, le site affiche
// « [à compléter] » à sa place : on ne publie jamais une information inventée.
// Entreprise en cours de création (novembre 2026) : remplacer « En cours » par les vrais
// numéros et la forme juridique dès l'immatriculation.
define('LEGAL_EDITEUR',         'Saveur Kaolack'); // Nom de l'entreprise (ou du responsable si entreprise individuelle)
define('LEGAL_FORME_JURIDIQUE', 'En cours de création'); // Ex : Entreprise individuelle, SARL, SUARL, GIE
define('LEGAL_ADRESSE',         'Kaolack, Sénégal'); // Adresse complète (quartier, rue, Kaolack)
define('LEGAL_NINEA',           'En cours d\'attribution'); // Numéro NINEA
define('LEGAL_RCCM',            'En cours d\'attribution'); // Numéro au Registre du commerce (RCCM)
define('LEGAL_RESPONSABLE',     'Mouhamadou Mahi Sy'); // Prénom et nom du responsable de la publication
define('LEGAL_HEBERGEUR',       'Hostinger International Ltd, 61 Lordou Vironos str., 6023 Larnaca, Chypre - www.hostinger.com'); // Nom, adresse et site web de l'hébergeur
define('LEGAL_RECEPISSE_CDP',   ''); // Numéro de récépissé de la déclaration à la CDP, une fois obtenu

// ─── Uploads ─────────────────────────────────────────────────────────────────
define('UPLOAD_MAX_SIZE',   2097152);
define('UPLOAD_MAX_WIDTH',  1920);
define('UPLOAD_MAX_HEIGHT', 1080);
define('UPLOAD_TYPES',      ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
define('UPLOAD_EXTENSIONS', ['jpg', 'jpeg', 'png', 'webp', 'gif']);

// ─── Session ──────────────────────────────────────────────────────────────────
define('SESSION_DUREE', 7200);
define('SESSION_NOM',   'saveur_kaolack_session');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_DUREE,
        'path'     => '/',
        'domain'   => '',
        'secure'   => (ENVIRONMENT === 'production'),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}

// ─── Secrets (clés privées) ───────────────────────────────────────────────────
// Chargé depuis includes/secrets.php — ne jamais mettre les clés ici directement
if (file_exists(__DIR__ . '/secrets.php')) {
    require_once __DIR__ . '/secrets.php';
} else {
    // Fichier absent : le site reste opérationnel mais les emails et Wave sont désactivés.
    // Créer includes/secrets.php avec SMTP_EMAIL, SMTP_PASSWORD, WAVE_API_KEY, DB_USER_PROD, DB_PASS_PROD.
    if (!defined('SMTP_EMAIL'))    define('SMTP_EMAIL',    '');
    if (!defined('SMTP_PASSWORD')) define('SMTP_PASSWORD', '');
    if (!defined('DB_USER_PROD'))  define('DB_USER_PROD',  '');
    if (!defined('DB_PASS_PROD'))  define('DB_PASS_PROD',  '');
    error_log('[Saveur Kaolack] ATTENTION : includes/secrets.php est introuvable. Emails, paiement Wave et BDD production désactivés.');
}

// ─── Base de données ─────────────────────────────────────────────────────────
if ($_is_local) {
    define('DB_HOST',    'localhost');
    define('DB_NAME',    'saveur_kaolack');
    define('DB_USER',    'root');
    define('DB_PASS',    '');
} else {
    // Hostinger : base créée le 02/12/2026 pour saveurkaolack.com (le site et la base sont
    // sur le même serveur, d'où « localhost »). Identifiant et mot de passe : includes/secrets.php.
    define('DB_HOST',    'localhost');
    define('DB_NAME',    'u748091734_saveur');
    define('DB_USER',    DB_USER_PROD);
    define('DB_PASS',    DB_PASS_PROD);
}
define('DB_CHARSET', 'utf8mb4');

// Wave Checkout
define('WAVE_API_URL', 'https://api.wave.com/v1/checkout/sessions');
define('WAVE_API_KEY', '');

// ─── Timezone ─────────────────────────────────────────────────────────────────
date_default_timezone_set('Africa/Dakar');
