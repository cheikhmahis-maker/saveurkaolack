<?php
/**
 * ALERTE DE SECOURS — lancé tout seul par le serveur toutes les 2 minutes (tâche planifiée Hostinger).
 *
 * Si une commande attend depuis ALERTE_DELAI_MINUTES que le restaurant la valide, chaque
 * administrateur reçoit un email (une seule fois par commande) pour pouvoir appeler le restaurant.
 *
 * « Attend que le restaurant la valide » =
 *   - paiement à la livraison : statut en_attente (le restaurant a été prévenu dès la commande) ;
 *   - Wave : statut confirmee (payée). Une commande Wave en_attente n'est PAS encore payée :
 *     le restaurant n'a pas été prévenu, donc pas d'alerte.
 * Seules les commandes des ALERTE_FENETRE_HEURES dernières heures sont regardées
 * (pas de pluie d'alertes sur de vieilles commandes oubliées).
 *
 * Commande de la tâche planifiée : php <dossier du site>/cron/alerte_commandes.php
 */

if (PHP_SAPI !== 'cli') { // jamais depuis un navigateur
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/fonctions.php';

const ALERTE_DELAI_MINUTES  = 5;
const ALERTE_FENETRE_HEURES = 12;

$pdo = getDB();

// Colonne qui retient qu'une alerte est déjà partie (créée automatiquement la première fois)
try {
    if (!$pdo->query("SHOW COLUMNS FROM commandes LIKE 'alerte_admin_at'")->fetch()) {
        $pdo->exec("ALTER TABLE commandes ADD COLUMN alerte_admin_at DATETIME DEFAULT NULL");
    }
} catch (PDOException $e) {
    error_log('Alerte commandes : colonne alerte_admin_at impossible à créer : ' . $e->getMessage());
    exit(1);
}

$commandes = $pdo->query("
    SELECT c.id, c.numero_tracking, c.statut, c.mode_paiement, c.total, c.client_info,
           TIMESTAMPDIFF(MINUTE, c.updated_at, NOW()) AS attente,
           r.nom AS resto_nom, r.telephone AS resto_tel
    FROM commandes c
    LEFT JOIN restaurants r ON r.id = c.restaurant_id
    WHERE c.alerte_admin_at IS NULL
      AND ((c.statut = 'en_attente' AND COALESCE(c.mode_paiement, 'especes') <> 'wave') OR c.statut = 'confirmee')
      AND c.updated_at <= NOW() - INTERVAL " . ALERTE_DELAI_MINUTES . " MINUTE
      AND c.created_at >= NOW() - INTERVAL " . ALERTE_FENETRE_HEURES . " HOUR
    ORDER BY c.id
")->fetchAll(PDO::FETCH_ASSOC);

if (!$commandes) {
    exit(0); // rien en retard : cas normal
}

$admins = array_values(array_filter(
    $pdo->query("SELECT email FROM utilisateurs WHERE role = 'admin' AND COALESCE(statut, 'actif') = 'actif'")->fetchAll(PDO::FETCH_COLUMN),
    fn($email) => filter_var($email, FILTER_VALIDATE_EMAIL)
));
if (!$admins) {
    error_log('Alerte commandes : aucun administrateur avec un email valide, ' . count($commandes) . ' commande(s) en retard non signalée(s)');
    exit(1);
}

foreach ($commandes as $c) {
    // On « réserve » l'alerte avant d'envoyer : deux passages en même temps n'enverront pas deux emails.
    // updated_at = updated_at : ne pas changer l'heure de dernière modification de la commande.
    $reserve = $pdo->prepare("UPDATE commandes SET alerte_admin_at = NOW(), updated_at = updated_at WHERE id = ? AND alerte_admin_at IS NULL");
    $reserve->execute([$c['id']]);
    if ($reserve->rowCount() === 0) {
        continue;
    }

    if (!envoyerAlerteCommande($c, $admins)) {
        // Échec d'envoi : on réessaiera au prochain passage
        $pdo->prepare("UPDATE commandes SET alerte_admin_at = NULL, updated_at = updated_at WHERE id = ?")->execute([$c['id']]);
        error_log("Alerte commandes : email non envoyé pour la commande {$c['numero_tracking']}, nouvel essai au prochain passage");
    }
}

/**
 * Email d'alerte aux administrateurs pour une commande que le restaurant n'a pas encore validée.
 */
function envoyerAlerteCommande(array $c, array $admins): bool {
    $client     = json_decode($c['client_info'] ?? '', true) ?: [];
    $clientNom  = trim((string) ($client['prenom'] ?? '')) ?: 'Client';
    $clientTel  = trim((string) ($client['telephone'] ?? ''));
    $quartier   = trim((string) ($client['quartier'] ?? ''));
    $restoNom   = $c['resto_nom'] ?: 'Restaurant inconnu';
    $restoTel   = trim((string) ($c['resto_tel'] ?? ''));
    $numero     = (string) $c['numero_tracking'];
    $attente    = max(ALERTE_DELAI_MINUTES, (int) $c['attente']);
    $total      = number_format((float) $c['total'], 0, ',', ' ');
    $paiement   = $c['statut'] === 'confirmee' ? 'Wave — déjà payée' : 'Espèces à la livraison';

    $lienTel = static function (string $tel): string {
        return $tel === ''
            ? '<span style="color:#888;">numéro non renseigné</span>'
            : '<a href="tel:' . e(formatTelLien($tel)) . '" style="color:#c0392b;text-decoration:none;font-size:22px;font-weight:bold;">📞 ' . e($tel) . '</a>';
    };

    $sujet = "⚠️ Commande {$numero} en attente depuis {$attente} min — {$restoNom}";
    $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head>'
        . '<body style="font-family:Arial,sans-serif;line-height:1.6;color:#333;margin:0;padding:0;background:#f9f5f0;">'
        . '<div style="max-width:600px;margin:24px auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e8d5c4;">'
        . '<div style="background:#b45309;padding:18px 24px;">'
        . '<h2 style="margin:0;color:#fff;font-size:20px;">⚠️ Le restaurant n\'a pas encore validé cette commande</h2>'
        . '<p style="margin:4px 0 0;color:#fff;opacity:.9;font-size:14px;">Commande ' . e($numero) . ' — en attente depuis ' . $attente . ' minutes</p>'
        . '</div><div style="padding:22px 24px;">'
        . '<p style="margin:0 0 6px;font-size:14px;color:#7f1d0b;font-weight:bold;">🍽️ Restaurant à appeler</p>'
        . '<p style="margin:0;font-size:18px;font-weight:bold;">' . e($restoNom) . '</p>'
        . '<p style="margin:4px 0 18px;">' . $lienTel($restoTel) . '</p>'
        . '<p style="margin:0 0 6px;font-size:14px;color:#7f1d0b;font-weight:bold;">👤 Client</p>'
        . '<p style="margin:0;font-size:16px;">' . e($clientNom) . ($quartier !== '' ? ' — ' . e($quartier) : '') . '</p>'
        . '<p style="margin:4px 0 18px;">' . $lienTel($clientTel) . '</p>'
        . '<p style="margin:0;font-size:16px;"><strong>' . $total . ' FCFA</strong> — ' . e($paiement) . '</p>'
        . '<p style="margin:22px 0 0;text-align:center;"><a href="' . e(BASE_URL . 'admin/commandes') . '" style="background:#c0392b;color:#fff;padding:12px 28px;text-decoration:none;border-radius:8px;font-weight:bold;display:inline-block;">Voir les commandes →</a></p>'
        . '</div><div style="padding:10px 24px;background:#f9f5f0;border-top:1px solid #f0e8df;text-align:center;font-size:12px;color:#999;">'
        . 'Saveur Kaolack — alerte automatique (une seule fois par commande)</div></div></body></html>';
    $texte = "Commande {$numero} en attente depuis {$attente} min.\n"
        . "Restaurant : {$restoNom} — {$restoTel}\n"
        . "Client : {$clientNom} — {$clientTel}\n"
        . "{$total} FCFA — {$paiement}\n"
        . BASE_URL . "admin/commandes\n";

    try {
        $mail = creerMailer();
        if (!$mail) {
            return false;
        }
        foreach ($admins as $email) {
            $mail->addAddress($email);
        }
        $mail->Subject = $sujet;
        $mail->Body    = $html;
        $mail->AltBody = $texte;
        return $mail->send();
    } catch (Throwable $e) {
        error_log('Alerte commandes : ' . $e->getMessage());
        return false;
    }
}
