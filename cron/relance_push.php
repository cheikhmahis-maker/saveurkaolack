<?php
/**
 * RAPPELS « COMMANDE EN ATTENTE » — lancé chaque minute par le serveur (tâche planifiée Hostinger).
 *
 * Pendant environ 58 secondes, re-fait sonner toutes les 3 secondes le téléphone des restaurants
 * qui ont une commande pas encore acceptée (notifications activées depuis leur tableau de bord).
 * La tâche de la minute suivante prend le relais. Règles d'arrêt : relancerCommandesEnAttente()
 * dans includes/notifications.php.
 *
 * Commande de la tâche planifiée : php <dossier du site>/cron/relance_push.php
 */

if (PHP_SAPI !== 'cli') { // jamais depuis un navigateur
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/fonctions.php';
require_once __DIR__ . '/../includes/notifications.php';

const RELANCE_DUREE_PASSAGE = 58; // secondes, depuis le lancement du script

// Un seul passage à la fois : si le précédent n'a pas tout à fait fini, on l'attend (15 s au plus)
$verrou = fopen(sys_get_temp_dir() . '/saveurkaolack_relance_push.lock', 'c');
$essais = 0;
while (!$verrou || !flock($verrou, LOCK_EX | LOCK_NB)) {
    if (!$verrou || ++$essais > 30) {
        exit(0);
    }
    usleep(500000);
}

$reste = $_SERVER['REQUEST_TIME_FLOAT'] + RELANCE_DUREE_PASSAGE - microtime(true);
if ($reste > 1) {
    relancerCommandesEnAttente(getDB(), 'envoyerNotificationPush', $reste);
}

flock($verrou, LOCK_UN);
