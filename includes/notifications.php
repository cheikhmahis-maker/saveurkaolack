<?php
/**
 * NOTIFICATIONS.PHP — Notifications restaurant : email + Telegram
 */

if (!defined('BASE_URL')) {
    die('Erreur : config.php doit être inclus avant notifications.php');
}

/**
 * Ajoute les colonnes Telegram à la table restaurants si absentes
 */
function assurerSchemaTelegram(PDO $pdo): void {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM restaurants LIKE 'telegram_bot_token'")->fetchAll();
        if (empty($cols)) {
            $pdo->exec("ALTER TABLE restaurants ADD COLUMN telegram_bot_token VARCHAR(200) DEFAULT NULL AFTER wave_api_key");
        }
        $cols2 = $pdo->query("SHOW COLUMNS FROM restaurants LIKE 'telegram_chat_id'")->fetchAll();
        if (empty($cols2)) {
            $pdo->exec("ALTER TABLE restaurants ADD COLUMN telegram_chat_id VARCHAR(100) DEFAULT NULL AFTER telegram_bot_token");
        }
    } catch (PDOException) {
        // Non bloquant — colonnes peut-être déjà présentes
    }
}

/**
 * Envoie un email de notification de nouvelle commande au restaurant
 */
function envoyerEmailRestaurant(
    array  $restaurant,
    string $prenom,
    string $telephone,
    string $adresse,
    string $quartier,
    string $notes,
    float  $total,
    string $mode_paiement,
    string $numero_tracking,
    array  $items,
    string $lien_carte = ''
): bool {
    $email_resto = $restaurant['email'] ?? '';
    if (empty($email_resto) || !filter_var($email_resto, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $nom_resto = $restaurant['nom'] ?? 'Restaurant';

    $lignes_plats = '';
    foreach ($items as $item) {
        $sous_total    = number_format(($item['prix'] ?? 0) * ($item['quantite'] ?? 1), 0, ',', ' ');
        $nom_plat      = htmlspecialchars($item['nom'] ?? '');
        $lignes_plats .= "<tr>
            <td style='padding:7px 12px;border-bottom:1px solid #f0e8df;'>{$nom_plat}</td>
            <td style='padding:7px 12px;border-bottom:1px solid #f0e8df;text-align:center;'>" . intval($item['quantite'] ?? 1) . "</td>
            <td style='padding:7px 12px;border-bottom:1px solid #f0e8df;text-align:right;'>{$sous_total} F</td>
        </tr>";
    }

    $total_fmt      = number_format($total, 0, ',', ' ');
    $paiement_label = ($mode_paiement === 'wave') ? 'Wave (paiement en ligne)' : 'Espèces à la livraison';
    $quartier_txt   = $quartier ? " — " . htmlspecialchars($quartier) : '';
    $notes_html     = $notes
        ? "<p style='background:#fff8e1;padding:8px 12px;border-left:3px solid #f59e0b;border-radius:4px;margin:12px 0 0;'>💬 <strong>Note client :</strong> " . htmlspecialchars($notes) . "</p>"
        : '';
    $carte_html     = $lien_carte
        ? "<p style='margin:10px 0 0;'><a href='" . htmlspecialchars($lien_carte) . "' style='display:inline-block;background:#16a34a;color:#fff;padding:9px 18px;border-radius:8px;text-decoration:none;font-weight:bold;'>🗺️ Voir le point de livraison sur la carte</a></p>"
        : '';
    $url_dashboard  = BASE_URL . 'commandes';
    $sujet          = "🔔 Nouvelle commande #{$numero_tracking} — " . htmlspecialchars($nom_resto);
    $telLien        = formatTelLien($telephone);

    $html = <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family:Arial,sans-serif;line-height:1.6;color:#333;margin:0;padding:0;background:#f9f5f0;">
<div style="max-width:600px;margin:24px auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e8d5c4;">

    <div style="background:#c0392b;padding:20px 24px;">
        <h2 style="margin:0;color:#fff;font-size:22px;">🔔 Nouvelle commande !</h2>
        <p style="margin:4px 0 0;color:#fff;opacity:.85;font-size:14px;">#{$numero_tracking} — {$nom_resto}</p>
    </div>

    <div style="padding:24px;">
        <h3 style="margin:0 0 10px;font-size:16px;color:#7f1d0b;border-bottom:1px solid #f0e8df;padding-bottom:8px;">👤 Client</h3>
        <p style="margin:6px 0;font-size:18px;font-weight:bold;">{$prenom}</p>
        <p style="margin:6px 0;">
            <a href="tel:{$telLien}" style="color:#c0392b;text-decoration:none;font-size:22px;font-weight:bold;letter-spacing:1px;">
                📞 {$telephone}
            </a>
        </p>
        <p style="margin:6px 0;color:#555;">📍 {$adresse}{$quartier_txt}</p>
        {$carte_html}
        {$notes_html}

        <h3 style="margin:24px 0 10px;font-size:16px;color:#7f1d0b;border-bottom:1px solid #f0e8df;padding-bottom:8px;">🛒 Commande</h3>
        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <thead>
                <tr style="background:#f9f5f0;">
                    <th style="padding:8px 12px;text-align:left;color:#7f1d0b;font-weight:600;">Plat</th>
                    <th style="padding:8px 12px;text-align:center;color:#7f1d0b;font-weight:600;">Qté</th>
                    <th style="padding:8px 12px;text-align:right;color:#7f1d0b;font-weight:600;">Sous-total</th>
                </tr>
            </thead>
            <tbody>{$lignes_plats}</tbody>
        </table>

        <div style="text-align:right;margin-top:12px;padding:14px 16px;background:#fff8f5;border-radius:8px;border:1px solid #f0d0c0;">
            <div style="font-size:22px;font-weight:bold;color:#c0392b;">{$total_fmt} FCFA</div>
            <div style="font-size:13px;color:#888;margin-top:2px;">💳 Paiement : {$paiement_label}</div>
        </div>

        <div style="text-align:center;margin:28px 0 0;">
            <a href="{$url_dashboard}" style="background:#c0392b;color:#fff;padding:14px 36px;text-decoration:none;border-radius:8px;font-size:15px;font-weight:bold;display:inline-block;">
                Gérer la commande →
            </a>
        </div>
    </div>

    <div style="padding:12px 24px;background:#f9f5f0;border-top:1px solid #f0e8df;text-align:center;font-size:12px;color:#aaa;">
        Saveur Kaolack — Notification automatique
    </div>
</div>
</body>
</html>
HTML;

    try {
        $mail = creerMailer(); // réglages d'envoi communs (fonctions.php)
        if ($mail) {
            $mail->addAddress($email_resto, $nom_resto);
            $mail->Subject = $sujet;
            $mail->Body    = $html;
            return $mail->send();
        }
    } catch (Exception $e) {
        error_log("Email restaurant erreur: " . $e->getMessage());
    }

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8\r\n";
    $headers .= "From: Saveur Kaolack <noreply@saveurkaolack.sn>\r\n";
    return mail($email_resto, $sujet, $html, $headers);
}

/**
 * Envoie un email de confirmation de demande de partenariat au restaurant
 */
function envoyerEmailConfirmationPartenaire(
    string $nom_resto,
    string $proprietaire,
    string $email_resto
): bool {
    if (empty($email_resto) || !filter_var($email_resto, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $nom_safe   = htmlspecialchars($nom_resto);
    $prop_safe  = htmlspecialchars($proprietaire);

    $html = <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family:Arial,sans-serif;line-height:1.6;color:#333;margin:0;padding:0;background:#f9f5f0;">
<div style="max-width:600px;margin:24px auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e8d5c4;">

    <div style="background:#c0392b;padding:20px 24px;">
        <h2 style="margin:0;color:#fff;font-size:22px;">Saveur Kaolack</h2>
        <p style="margin:4px 0 0;color:#fff;opacity:.85;font-size:14px;">Demande de partenariat reçue</p>
    </div>

    <div style="padding:24px;">
        <p style="font-size:16px;">Bonjour <strong>{$prop_safe}</strong>,</p>
        <p>Nous avons bien reçu votre demande de partenariat pour <strong>{$nom_safe}</strong>.</p>

        <div style="background:#fff8f5;border-left:4px solid #c0392b;padding:14px 18px;border-radius:0 8px 8px 0;margin:20px 0;">
            <p style="margin:0;font-size:15px;font-weight:bold;color:#c0392b;">Et maintenant ?</p>
            <p style="margin:8px 0 0;color:#555;">Notre équipe va examiner votre dossier. Vous recevrez vos identifiants de connexion par email dès que votre restaurant sera validé, généralement sous 24h.</p>
        </div>

        <p style="color:#555;">Si vous avez des questions, n'hésitez pas à nous contacter.</p>
        <p style="color:#555;margin-bottom:0;">L'équipe <strong>Saveur Kaolack</strong></p>
    </div>

    <div style="padding:12px 24px;background:#f9f5f0;border-top:1px solid #f0e8df;text-align:center;font-size:12px;color:#aaa;">
        Saveur Kaolack — Notification automatique
    </div>
</div>
</body>
</html>
HTML;

    $sujet = "Votre demande a bien été reçue — Saveur Kaolack";

    try {
        $mail = creerMailer(); // réglages d'envoi communs (fonctions.php)
        if ($mail) {
            $mail->addAddress($email_resto, $nom_resto);
            $mail->Subject = $sujet;
            $mail->Body    = $html;
            return $mail->send();
        }
    } catch (Exception $e) {
        error_log("Email confirmation partenaire erreur: " . $e->getMessage());
    }

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8\r\n";
    $headers .= "From: Saveur Kaolack <noreply@saveurkaolack.sn>\r\n";
    return mail($email_resto, $sujet, $html, $headers);
}

/**
 * Envoie les identifiants de connexion à un restaurant venant d'être validé
 */
function envoyerEmailIdentifiantsRestaurant(
    string $nom_resto,
    string $email_resto,
    string $mot_de_passe
): bool {
    if (empty($email_resto) || !filter_var($email_resto, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $nom_safe = htmlspecialchars($nom_resto);
    $url_connexion = BASE_URL . 'connexion';
    $phrase_essai = ABONNEMENT_OBLIGATOIRE
        ? 'Vous avez ' . DUREE_ESSAI_JOURS . " jours d'essai gratuit à partir de votre première connexion. "
        : '';

    $html = <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family:Arial,sans-serif;line-height:1.6;color:#333;margin:0;padding:0;background:#f9f5f0;">
<div style="max-width:600px;margin:24px auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e8d5c4;">

    <div style="background:#c0392b;padding:20px 24px;">
        <h2 style="margin:0;color:#fff;font-size:22px;">🎉 Bienvenue sur Saveur Kaolack !</h2>
        <p style="margin:4px 0 0;color:#fff;opacity:.85;font-size:14px;">Votre restaurant a été validé</p>
    </div>

    <div style="padding:24px;">
        <p style="font-size:16px;">Bonjour,</p>
        <p>Votre restaurant <strong>{$nom_safe}</strong> est maintenant en ligne. Voici vos identifiants pour gérer votre menu et vos commandes :</p>

        <div style="background:#fff8f5;border:1px solid #e8d5c4;border-radius:8px;padding:16px 18px;margin:20px 0;">
            <p style="margin:0 0 8px;"><strong>Email :</strong> {$email_resto}</p>
            <p style="margin:0;"><strong>Mot de passe :</strong> <span style="font-family:monospace;background:#f0e8df;padding:2px 8px;border-radius:4px;">{$mot_de_passe}</span></p>
        </div>

        <p style="text-align:center;margin:24px 0;">
            <a href="{$url_connexion}" style="display:inline-block;background:#c0392b;color:#fff;text-decoration:none;padding:12px 28px;border-radius:8px;font-weight:bold;">Me connecter</a>
        </p>

        <p style="color:#555;font-size:14px;">{$phrase_essai}Pensez à changer votre mot de passe dès cette première connexion.</p>
        <p style="color:#555;margin-bottom:0;">L'équipe <strong>Saveur Kaolack</strong></p>
    </div>

    <div style="padding:12px 24px;background:#f9f5f0;border-top:1px solid #f0e8df;text-align:center;font-size:12px;color:#aaa;">
        Saveur Kaolack — Notification automatique
    </div>
</div>
</body>
</html>
HTML;

    $sujet = "🎉 Votre restaurant est validé — vos identifiants Saveur Kaolack";

    try {
        $mail = creerMailer(); // réglages d'envoi communs (fonctions.php)
        if ($mail) {
            $mail->addAddress($email_resto, $nom_resto);
            $mail->Subject = $sujet;
            $mail->Body    = $html;
            return $mail->send();
        }
    } catch (Exception $e) {
        error_log("Email identifiants restaurant erreur: " . $e->getMessage());
    }

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8\r\n";
    $headers .= "From: Saveur Kaolack <noreply@saveurkaolack.sn>\r\n";
    return mail($email_resto, $sujet, $html, $headers);
}

/**
 * Prévient un restaurant par email quand l'admin refuse sa demande, le suspend, le
 * supprime ou le remet en ligne : sans ce message, il découvrait seul ce qui avait changé.
 *
 * @param string $type 'refuse' | 'suspendu' | 'supprime' | 'reactive'
 * @return bool true si l'email est parti
 */
function envoyerEmailDecisionRestaurant(string $nom_resto, string $email_resto, string $type): bool {
    if (!filter_var($email_resto, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $nom   = htmlspecialchars($nom_resto, ENT_QUOTES, 'UTF-8');
    $tel   = htmlspecialchars(SITE_TEL, ENT_QUOTES, 'UTF-8');
    $email = htmlspecialchars(SITE_EMAIL, ENT_QUOTES, 'UTF-8');

    switch ($type) {
        case 'refuse':
            $sujet  = "Votre demande d'inscription sur Saveur Kaolack";
            $titre  = "Réponse à votre demande";
            $corps  = "<p>Nous avons bien étudié la demande d'inscription de <strong>{$nom}</strong> sur Saveur Kaolack.</p>"
                    . "<p>Malheureusement, elle n'a pas pu être retenue pour le moment.</p>"
                    . "<p>Pour en connaître la raison ou faire une nouvelle demande, n'hésitez pas à nous contacter.</p>";
            break;
        case 'suspendu':
            $sujet  = "Votre restaurant est suspendu sur Saveur Kaolack";
            $titre  = "Restaurant suspendu";
            $corps  = "<p>Votre restaurant <strong>{$nom}</strong> est <strong>temporairement suspendu</strong> sur Saveur Kaolack.</p>"
                    . "<p>Il n'apparaît plus sur le site et ne reçoit plus de commandes pour le moment. Votre menu et votre historique sont conservés.</p>"
                    . "<p>Pour en connaître la raison ou le remettre en ligne, contactez-nous.</p>";
            break;
        case 'supprime':
            $sujet  = "Votre restaurant a été retiré de Saveur Kaolack";
            $titre  = "Restaurant retiré du site";
            $corps  = "<p>Votre restaurant <strong>{$nom}</strong> a été retiré de Saveur Kaolack, ainsi que votre compte de connexion.</p>"
                    . "<p>Si vous pensez qu'il s'agit d'une erreur, ou si vous souhaitez revenir sur le site, contactez-nous.</p>";
            break;
        case 'reactive':
            $lien   = htmlspecialchars(BASE_URL . 'connexion', ENT_QUOTES, 'UTF-8');
            $sujet  = "Votre restaurant est de nouveau en ligne sur Saveur Kaolack";
            $titre  = "🎉 De nouveau en ligne !";
            $corps  = "<p>Bonne nouvelle : votre restaurant <strong>{$nom}</strong> est <strong>de nouveau en ligne</strong> sur Saveur Kaolack.</p>"
                    . "<p>Les clients peuvent à nouveau le voir et commander. Vérifiez que votre menu et vos horaires sont à jour.</p>"
                    . "<p style='text-align:center;margin:24px 0;'><a href='{$lien}' style='display:inline-block;background:#c0392b;color:#fff;text-decoration:none;padding:12px 28px;border-radius:8px;font-weight:bold;'>Me connecter</a></p>"
                    . "<p>Une question ? Contactez-nous.</p>";
            break;
        default:
            return false;
    }

    $html = <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family:Arial,sans-serif;line-height:1.6;color:#333;margin:0;padding:0;background:#f9f5f0;">
<div style="max-width:600px;margin:24px auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e8d5c4;">
    <div style="background:#c0392b;padding:20px 24px;">
        <h2 style="margin:0;color:#fff;font-size:20px;">{$titre}</h2>
        <p style="margin:4px 0 0;color:#fff;opacity:.85;font-size:14px;">{$nom} — Saveur Kaolack</p>
    </div>
    <div style="padding:24px;">
        <p style="font-size:16px;margin-top:0;">Bonjour,</p>
        {$corps}
        <div style="background:#fff8f5;border:1px solid #e8d5c4;border-radius:8px;padding:14px 18px;margin:20px 0;">
            <p style="margin:0 0 6px;">📞 <strong>{$tel}</strong> (appel ou WhatsApp)</p>
            <p style="margin:0;">✉️ {$email}</p>
        </div>
        <p style="color:#555;margin-bottom:0;">L'équipe <strong>Saveur Kaolack</strong></p>
    </div>
    <div style="padding:12px 24px;background:#f9f5f0;border-top:1px solid #f0e8df;text-align:center;font-size:12px;color:#aaa;">
        Saveur Kaolack — Notification automatique
    </div>
</div>
</body>
</html>
HTML;

    try {
        $mail = creerMailer(); // réglages d'envoi communs (fonctions.php)
        if ($mail) {
            $mail->addAddress($email_resto, $nom_resto);
            $mail->Subject = $sujet;
            $mail->Body    = $html;
            return $mail->send();
        }
    } catch (Exception $e) {
        error_log("Email décision restaurant ($type) erreur: " . $e->getMessage());
    }
    return false;
}

/**
 * Crée le compte de connexion d'un restaurant qui n'en a pas encore, le lie au
 * restaurant et lui envoie ses identifiants par email.
 * C'est le seul endroit où un compte restaurant est créé (validation d'une demande
 * ou activation par l'admin) : l'inscription publique ne crée que des comptes clients.
 *
 * @param array $restaurant Ligne de la table restaurants (id, nom, email, telephone)
 * @return array ['ok' => bool, 'message' => string] — message à afficher à l'admin
 */
function creerCompteRestaurant(PDO $pdo, array $restaurant): array {
    $email = $restaurant['email'] ?? '';

    // Un compte avec un email invalide ne pourrait jamais se connecter
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => "L'email de ce restaurant n'est pas valide. Corrigez-le avec le bouton ✉️ Email, puis réessayez."];
    }

    $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return ['ok' => false, 'message' => 'Un compte existe déjà avec cet email.'];
    }

    $mot_de_passe = bin2hex(random_bytes(4)); // 8 caractères aléatoires
    $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, telephone, password, role, statut) VALUES (?, ?, ?, ?, ?, 'restaurant', 'actif')");
    $stmt->execute([$restaurant['nom'], 'Gérant', $email, $restaurant['telephone'] ?? null, password_hash($mot_de_passe, PASSWORD_DEFAULT)]);

    $stmt = $pdo->prepare("UPDATE restaurants SET utilisateur_id = ? WHERE id = ?");
    $stmt->execute([$pdo->lastInsertId(), $restaurant['id']]);

    $email_envoye = envoyerEmailIdentifiantsRestaurant($restaurant['nom'], $email, $mot_de_passe);

    return ['ok' => true, 'message' => $email_envoye
        ? " | Identifiants envoyés par email à $email"
        : " | ⚠️ Email non envoyé — transmettez-les manuellement : Login: $email | Mot de passe: $mot_de_passe"];
}

/**
 * =====================================================
 * PRÉVENIR LE CLIENT QUAND SA COMMANDE AVANCE
 * =====================================================
 * À chaque changement de statut fait par le restaurant (acceptée, en route, livrée,
 * refusée), le client reçoit un email automatique, et le restaurant se voit proposer un
 * message WhatsApp déjà écrit qu'il envoie en un clic depuis son propre WhatsApp.
 * (L'envoi WhatsApp entièrement automatique est payant et demande un compte Meta validé.)
 */

/**
 * Prépare les messages d'une étape, sans rien envoyer.
 *
 * @param array  $commande      Ligne commandes (numero_tracking, client_info, raison_annulation, mode_paiement)
 *                              avec, si le client a un compte, 'email_compte'
 * @param string $statut        Nouveau statut (en_preparation, en_route, livree, annulee)
 * @param string $restaurantNom Nom du restaurant
 * @return array|null ['etape', 'email', 'sujet', 'html', 'texte', 'whatsapp'] ; null si ce statut
 *                    ne prévient pas le client
 */
function preparerNotificationStatut(array $commande, string $statut, string $restaurantNom): ?array {
    $numero = (string) ($commande['numero_tracking'] ?? '');
    $resto  = trim($restaurantNom) !== '' ? trim($restaurantNom) : 'Le restaurant';
    $info   = json_decode($commande['client_info'] ?? '{}', true) ?: [];

    switch ($statut) {
        case 'en_preparation':
            $etape  = 'acceptée';
            $sujet  = "✅ Votre commande $numero est acceptée";
            $phrase = "Bonne nouvelle ! $resto a accepté votre commande $numero. Elle est en préparation.";
            $bouton = 'Suivre ma commande';
            break;
        case 'en_route':
            $etape  = 'en route';
            $sujet  = "🛵 Votre commande $numero est en route";
            $phrase = "Votre commande $numero de $resto est en route. Gardez votre téléphone près de vous : le livreur peut vous appeler.";
            $bouton = 'Suivre ma commande';
            break;
        case 'livree':
            $etape  = 'livrée';
            $sujet  = "🎉 Votre commande $numero est livrée";
            $phrase = "Votre commande $numero de $resto a été livrée. Bon appétit ! Vous pouvez donner votre avis sur le restaurant depuis la page de suivi.";
            $bouton = 'Donner mon avis';
            break;
        case 'annulee':
            $etape  = 'annulée';
            $sujet  = "❌ Votre commande $numero a été annulée";
            $phrase = "Nous sommes désolés : $resto n'a pas pu honorer votre commande $numero.";
            $raison = trim((string) ($commande['raison_annulation'] ?? ''));
            if ($raison !== '') {
                $phrase .= " Raison : $raison.";
            }
            if (($commande['mode_paiement'] ?? '') === 'wave') {
                $phrase .= " Vous avez payé par Wave : appelez-nous au " . SITE_TEL . " pour être remboursé.";
            }
            $bouton = 'Voir ma commande';
            break;
        default:
            return null; // en_attente, confirmee… : rien à annoncer au client
    }

    $prenom     = trim((string) ($info['prenom'] ?? ''));
    $salutation = $prenom !== '' ? "Bonjour $prenom," : 'Bonjour,';
    $lienSuivi  = BASE_URL . 'suivi?token=' . urlencode($numero);

    // Email : celui donné à la commande, sinon celui du compte client
    $email = '';
    foreach ([$info['email'] ?? '', $commande['email_compte'] ?? ''] as $candidat) {
        if (filter_var($candidat, FILTER_VALIDATE_EMAIL)) {
            $email = $candidat;
            break;
        }
    }

    // Message WhatsApp (envoyé par le restaurant depuis son téléphone) et version texte de l'email
    $texte = "$salutation\n$phrase\n\nSuivre la commande : $lienSuivi\n\n$resto — Saveur Kaolack";
    $telephone = trim((string) ($info['telephone'] ?? ''));
    $whatsapp  = telephoneValide($telephone) ? lienWhatsAppVers($telephone, $texte) : null;

    $h = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $html = '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family:Arial,sans-serif;line-height:1.6;color:#333;margin:0;padding:0;background:#f9f5f0;">
<div style="max-width:600px;margin:24px auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e8d5c4;">
    <div style="background:#c0392b;padding:20px 24px;">
        <h2 style="margin:0;color:#fff;font-size:20px;">' . $h($sujet) . '</h2>
        <p style="margin:4px 0 0;color:#fff;opacity:.85;font-size:14px;">' . $h($resto) . ' — Saveur Kaolack</p>
    </div>
    <div style="padding:24px;">
        <p style="font-size:16px;margin-top:0;">' . $h($salutation) . '</p>
        <p>' . $h($phrase) . '</p>
        <p style="text-align:center;margin:28px 0;">
            <a href="' . $h($lienSuivi) . '" style="background:#c0392b;color:#fff;padding:12px 28px;text-decoration:none;border-radius:8px;font-weight:bold;display:inline-block;">' . $h($bouton) . '</a>
        </p>
        <p style="color:#888;font-size:13px;margin-bottom:0;">Une question ? Appelez-nous au ' . $h(SITE_TEL) . ' ou écrivez-nous sur WhatsApp.</p>
    </div>
    <div style="padding:12px 24px;background:#f9f5f0;border-top:1px solid #f0e8df;text-align:center;font-size:12px;color:#aaa;">
        Saveur Kaolack — Notification automatique
    </div>
</div>
</body>
</html>';

    return [
        'etape'    => $etape,
        'email'    => $email,
        'sujet'    => $sujet,
        'html'     => $html,
        'texte'    => $texte,
        'whatsapp' => $whatsapp,
    ];
}

/**
 * Prévient le client après un changement de statut : envoie l'email automatique (si le
 * client a un email) et renvoie de quoi afficher au restaurant le bouton WhatsApp.
 * Ne bloque jamais : une erreur d'envoi est seulement notée dans les logs.
 *
 * @return array|null ['numero', 'etape', 'a_un_email', 'email_envoye', 'whatsapp'] ; null si rien à annoncer
 */
function notifierClientStatut(PDO $pdo, int $commandeId, string $statut, string $restaurantNom): ?array {
    $stmt = $pdo->prepare("
        SELECT c.numero_tracking, c.client_info, c.raison_annulation, c.mode_paiement, u.email AS email_compte
        FROM commandes c
        LEFT JOIN utilisateurs u ON u.id = c.client_id
        WHERE c.id = ?
        LIMIT 1
    ");
    $stmt->execute([$commandeId]);
    $commande = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$commande) {
        return null;
    }

    $notif = preparerNotificationStatut($commande, $statut, $restaurantNom);
    if (!$notif) {
        return null;
    }

    $emailEnvoye = false;
    if ($notif['email'] !== '') {
        try {
            $mail = creerMailer(); // réglages d'envoi communs (fonctions.php)
            if ($mail) {
                $mail->addAddress($notif['email']);
                $mail->Subject = $notif['sujet'];
                $mail->Body    = $notif['html'];
                $mail->AltBody = $notif['texte'];
                $emailEnvoye   = $mail->send();
            }
        } catch (Exception $e) {
            error_log("Email statut commande {$commande['numero_tracking']} : " . $e->getMessage());
        }
    }

    return [
        'numero'       => $commande['numero_tracking'],
        'etape'        => $notif['etape'],
        'a_un_email'   => $notif['email'] !== '',
        'email_envoye' => $emailEnvoye,
        'whatsapp'     => $notif['whatsapp'],
    ];
}

/** Raison enregistrée quand le client annule lui-même sa commande (page de suivi). */
const RAISON_ANNULATION_CLIENT = 'Annulée par le client';

/**
 * Prévient le restaurant qu'un client vient d'annuler sa commande, pour qu'il ne la prépare
 * pas : email, notification téléphone et Telegram (selon ce que le restaurant a activé).
 * Ne bloque jamais : une erreur d'envoi est seulement notée dans les logs.
 */
function notifierRestaurantAnnulationClient(PDO $pdo, string $numeroTracking): void {
    try {
        $stmt = $pdo->prepare("SELECT id, numero_tracking, total, client_info, restaurant_id FROM commandes WHERE numero_tracking = ? LIMIT 1");
        $stmt->execute([$numeroTracking]);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$commande) {
            return;
        }
        $stmt = $pdo->prepare("SELECT * FROM restaurants WHERE id = ? LIMIT 1");
        $stmt->execute([$commande['restaurant_id']]);
        $restaurant = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$restaurant) {
            return;
        }
        $stmt = $pdo->prepare("
            SELECT cd.quantite, COALESCE(p.nom, 'Plat retiré du menu') AS nom
            FROM commande_details cd
            LEFT JOIN plats p ON p.id = cd.plat_id
            WHERE cd.commande_id = ?
            ORDER BY cd.id
        ");
        $stmt->execute([$commande['id']]);
        $plats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Alerte annulation client {$numeroTracking} : " . $e->getMessage());
        return;
    }

    $h      = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $numero = (string) $commande['numero_tracking'];
    $info   = json_decode($commande['client_info'] ?? '{}', true) ?: [];
    $client = trim((string) ($info['prenom'] ?? '')) ?: 'Le client';
    $total  = number_format((float) $commande['total'], 0, ',', ' ');
    $resto  = (string) ($restaurant['nom'] ?? 'Restaurant');

    $lignes_html  = '';
    $lignes_texte = '';
    foreach ($plats as $plat) {
        $lignes_html  .= '<li>' . (int) $plat['quantite'] . ' × ' . $h($plat['nom']) . '</li>';
        $lignes_texte .= '- ' . (int) $plat['quantite'] . ' x ' . $plat['nom'] . "\n";
    }

    // Email au restaurant
    $email = (string) ($restaurant['email'] ?? '');
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $sujet = "❌ Commande #{$numero} annulée par le client — ne la préparez pas";
        $html  = '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family:Arial,sans-serif;line-height:1.6;color:#333;margin:0;padding:0;background:#f9f5f0;">
<div style="max-width:600px;margin:24px auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e8d5c4;">
    <div style="background:#c0392b;padding:20px 24px;">
        <h2 style="margin:0;color:#fff;font-size:22px;">❌ Commande annulée par le client</h2>
        <p style="margin:4px 0 0;color:#fff;opacity:.85;font-size:14px;">#' . $h($numero) . ' — ' . $h($resto) . '</p>
    </div>
    <div style="padding:24px;">
        <p style="font-size:16px;margin-top:0;"><strong>' . $h($client) . '</strong> a annulé sa commande avant que vous la validiez. <strong>Ne la préparez pas.</strong></p>
        <ul style="margin:0 0 12px;padding-left:20px;">' . $lignes_html . '</ul>
        <p style="margin:0;color:#555;">Total : ' . $h($total) . ' FCFA</p>
        <div style="text-align:center;margin:28px 0 0;">
            <a href="' . $h(BASE_URL . 'commandes') . '" style="background:#c0392b;color:#fff;padding:12px 28px;text-decoration:none;border-radius:8px;font-weight:bold;display:inline-block;">Voir mes commandes</a>
        </div>
    </div>
    <div style="padding:12px 24px;background:#f9f5f0;border-top:1px solid #f0e8df;text-align:center;font-size:12px;color:#aaa;">
        Saveur Kaolack — Notification automatique
    </div>
</div>
</body>
</html>';
        try {
            $mail = creerMailer(); // réglages d'envoi communs (fonctions.php)
            if ($mail) {
                $mail->addAddress($email, $resto);
                $mail->Subject = $sujet;
                $mail->Body    = $html;
                $mail->AltBody = "$client a annulé sa commande #$numero avant que vous la validiez. Ne la préparez pas.\n\n{$lignes_texte}Total : $total FCFA\n\n" . BASE_URL . 'commandes';
                $mail->send();
            }
        } catch (Exception $e) {
            error_log("Email annulation client {$numero} : " . $e->getMessage());
        }
    }

    // Sonnerie (une seule fois, pas en continu) + notification sur le téléphone du restaurant (s'il les a activées)
    envoyerSonnerie($restaurant, 'Commande annulée', "#{$numero} — annulée par le client, ne la préparez pas", 4, 'x');
    // Même étiquette que la commande : remplace sa notification « en attente » sur le téléphone
    envoyerNotificationPush($restaurant, '❌ Commande annulée', "#{$numero} — annulée par le client, ne la préparez pas", 'commande-' . $numero);

    // Telegram (si le restaurant l'a configuré)
    if (!empty($restaurant['telegram_chat_id'])) {
        envoyerNotificationTelegram('', (string) $restaurant['telegram_chat_id'],
            "❌ <b>Commande #" . $h($numero) . " annulée par le client</b>\n" . $h($client) . " — " . $h($total) . " FCFA\nNe la préparez pas.");
    }
}

/**
 * Ajoute la colonne fcm_token à la table restaurants si absente
 * (jeton d'appareil pour les notifications push navigateur/mobile)
 */
function assurerSchemaPush(PDO $pdo): void {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM restaurants LIKE 'fcm_token'")->fetchAll();
        if (empty($cols)) {
            $pdo->exec("ALTER TABLE restaurants ADD COLUMN fcm_token VARCHAR(255) DEFAULT NULL AFTER telegram_chat_id");
        }
    } catch (PDOException) {
        // Non bloquant — colonne peut-être déjà présente
    }
}

/**
 * Échange la clé de compte de service Firebase contre un jeton d'accès OAuth2
 * (protocole JWT Bearer — https://developers.google.com/identity/protocols/oauth2/service-account)
 */
function _obtenirJetonAccesFirebase(): ?string {
    if (!defined('FIREBASE_CLIENT_EMAIL') || !defined('FIREBASE_PRIVATE_KEY')) {
        return null;
    }

    // Le jeton vaut 1 heure : on le garde pour les envois suivants du même script
    // (les rappels toutes les 3 secondes de cron/relance_push.php en envoient beaucoup)
    static $jetonEnCache = null;
    static $expireA = 0;
    $maintenant = time();
    if ($jetonEnCache !== null && $maintenant < $expireA) {
        return $jetonEnCache;
    }

    $header  = ['alg' => 'RS256', 'typ' => 'JWT'];
    $charges = [
        'iss'   => FIREBASE_CLIENT_EMAIL,
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud'   => 'https://oauth2.googleapis.com/token',
        'iat'   => $maintenant,
        'exp'   => $maintenant + 3600,
    ];

    $base64url = fn($data) => rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    $segments  = $base64url(json_encode($header)) . '.' . $base64url(json_encode($charges));

    $signature = '';
    $ok = openssl_sign($segments, $signature, FIREBASE_PRIVATE_KEY, 'sha256WithRSAEncryption');
    if (!$ok) {
        error_log('Push Firebase: échec de signature du JWT');
        return null;
    }
    $jwt = $segments . '.' . $base64url($signature);

    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt,
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $reponse  = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($httpCode !== 200 || !$reponse) {
        error_log('Push Firebase: échec récupération jeton OAuth2 (HTTP ' . $httpCode . ')');
        return null;
    }

    $data = json_decode($reponse, true);
    if (empty($data['access_token'])) {
        return null;
    }
    $jetonEnCache = $data['access_token'];
    $expireA      = $maintenant + max(60, (int) ($data['expires_in'] ?? 3600) - 300); // marge de 5 min
    return $jetonEnCache;
}

/**
 * Envoie une notification push au restaurant (nécessite qu'il ait activé
 * les notifications depuis son tableau de bord — voir ajax/save_fcm_token.php)
 *
 * $etiquette : une notification avec la même étiquette REMPLACE la précédente sur le téléphone
 * et re-sonne (au lieu d'en empiler une nouvelle) — une étiquette par commande.
 * $dureeVieSecondes : si le téléphone est injoignable plus longtemps, la notification est
 * abandonnée (évite qu'une rafale de vieux rappels arrive d'un coup au retour du réseau).
 */
function envoyerNotificationPush(array $restaurant, string $titre, string $corps, string $etiquette = '', ?int $dureeVieSecondes = null): bool {
    $token = $restaurant['fcm_token'] ?? '';
    if (empty($token) || !defined('FIREBASE_PROJECT_ID')) {
        return false;
    }

    $accessToken = _obtenirJetonAccesFirebase();
    if (!$accessToken) {
        return false;
    }

    $message = construireMessagePush($token, $titre, $corps, $etiquette, $dureeVieSecondes);

    $ch = curl_init('https://fcm.googleapis.com/v1/projects/' . FIREBASE_PROJECT_ID . '/messages:send');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($message),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
        ],
    ]);
    $reponse  = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($httpCode !== 200) {
        error_log('Push Firebase: envoi échoué pour restaurant #' . ($restaurant['id'] ?? '?') . ' (HTTP ' . $httpCode . ') ' . $reponse);
        return false;
    }
    return true;
}

/** Message Firebase (API HTTP v1) d'une notification push — voir envoyerNotificationPush(). */
function construireMessagePush(string $token, string $titre, string $corps, string $etiquette = '', ?int $dureeVieSecondes = null): array {
    $webpush = [
        'headers'     => ['Urgency' => 'high'],
        'fcm_options' => ['link' => BASE_URL . 'commandes'],
    ];
    if ($etiquette !== '') {
        $webpush['notification'] = ['tag' => $etiquette, 'renotify' => true, 'requireInteraction' => true];
    }
    if ($dureeVieSecondes !== null) {
        $webpush['headers']['TTL'] = (string) max(0, $dureeVieSecondes);
    }
    return [
        'message' => [
            'token'        => $token,
            'notification' => ['title' => $titre, 'body' => $corps],
            'webpush'      => $webpush,
        ],
    ];
}

/*
 * RAPPELS : tant qu'une commande attend que le restaurant l'accepte, sa notification re-sonne
 * toutes les RELANCE_INTERVALLE_SECONDES sur le téléphone du restaurant (s'il a activé les
 * notifications depuis son tableau de bord). Lancé chaque minute par cron/relance_push.php.
 * « Attend que le restaurant l'accepte » : même règle que l'alerte admin (cron/alerte_commandes.php) —
 * espèces : en_attente ; Wave : confirmee (payée). Arrêt dès qu'elle passe en préparation ou est
 * annulée, ou quand elle attend depuis plus de RELANCE_DUREE_MAX_MINUTES (l'admin a alors son email).
 */
const RELANCE_INTERVALLE_SECONDES = 3;
const RELANCE_DUREE_MAX_MINUTES   = 10;

/**
 * Envoie les rappels pendant $dureeSecondes, un tour toutes les $intervalle secondes.
 * $envoyer : fonction d'envoi, de la forme d'envoyerNotificationPush (remplaçable pour les essais).
 * @return int nombre de rappels envoyés
 */
function relancerCommandesEnAttente(PDO $pdo, callable $envoyer, float $dureeSecondes, int $intervalle = RELANCE_INTERVALLE_SECONDES): int {
    $requete = $pdo->prepare("
        SELECT c.numero_tracking, c.total, r.id, r.fcm_token
        FROM commandes c
        JOIN restaurants r ON r.id = c.restaurant_id
        WHERE ((c.statut = 'en_attente' AND COALESCE(c.mode_paiement, 'especes') <> 'wave') OR c.statut = 'confirmee')
          AND c.updated_at >= NOW() - INTERVAL " . RELANCE_DUREE_MAX_MINUTES . " MINUTE
          AND r.fcm_token IS NOT NULL AND r.fcm_token <> ''
        ORDER BY c.id
    ");

    $fin     = microtime(true) + $dureeSecondes;
    $envois  = 0;
    $enEchec = []; // restaurant dont l'envoi a échoué : on n'insiste plus pendant ce passage (pas de rafale d'erreurs)

    while (true) {
        $debutTour = microtime(true);
        $requete->execute();
        foreach ($requete->fetchAll(PDO::FETCH_ASSOC) as $c) {
            if (isset($enEchec[$c['id']])) {
                continue;
            }
            $total = number_format((float) $c['total'], 0, ',', ' ');
            $ok = $envoyer(
                ['id' => $c['id'], 'fcm_token' => $c['fcm_token']],
                '🔔 Commande en attente',
                "#{$c['numero_tracking']} — {$total} FCFA. Acceptez-la sur le site pour arrêter la sonnerie.",
                'commande-' . $c['numero_tracking'],
                15 // un rappel qui n'arrive pas en 15 s est inutile : le suivant part déjà
            );
            if ($ok) {
                $envois++;
            } else {
                $enEchec[$c['id']] = true;
            }
        }

        $prochainTour = $debutTour + $intervalle;
        if ($prochainTour >= $fin) {
            break;
        }
        usleep((int) max(0, ($prochainTour - microtime(true)) * 1000000));
    }
    return $envois;
}

/*
 * SONNERIE DU TÉLÉPHONE (gratuite) — application Android « ntfy », reliée à un nom secret
 * propre à chaque restaurant (colonne ntfy_topic). Une commande envoie une notification de
 * priorité maximale : si le restaurant a activé « Conserver les notifications avec une priorité
 * maximale » dans ntfy, son téléphone sonne sans arrêt jusqu'à ce qu'il balaie la notification,
 * même site fermé et écran verrouillé (il faut internet sur le téléphone). Page de réglage : sonnerie.php
 *
 * Le serveur ntfy.sh est public : seul le nom secret protège les messages. On n'y envoie donc
 * jamais de données du client (ni nom, ni téléphone, ni adresse) : numéro de commande et montant seulement.
 */
const NTFY_SERVEUR = 'https://ntfy.sh';

function assurerSchemaSonnerie(PDO $pdo): void {
    try {
        if (!$pdo->query("SHOW COLUMNS FROM restaurants LIKE 'ntfy_topic'")->fetch()) {
            $pdo->exec("ALTER TABLE restaurants ADD COLUMN ntfy_topic VARCHAR(64) DEFAULT NULL");
        }
    } catch (PDOException) {
        // Non bloquant — colonne peut-être déjà présente
    }
}

/** Nouveau nom secret (impossible à deviner) pour relier le téléphone d'un restaurant. */
function nouveauSujetSonnerie(): string {
    return 'saveurkaolack_' . bin2hex(random_bytes(12));
}

/** Lien qui ouvre l'application ntfy et l'abonne directement au nom secret du restaurant. */
function lienAbonnementSonnerie(string $sujet): string {
    return 'ntfy://' . parse_url(NTFY_SERVEUR, PHP_URL_HOST) . '/' . rawurlencode($sujet)
         . '?display=' . rawurlencode('Commandes Saveur Kaolack');
}

/**
 * Fait sonner le téléphone du restaurant (s'il a activé la sonnerie). Ne bloque jamais la commande :
 * 5 secondes maximum, une erreur est seulement notée dans les logs.
 * $priorite : 5 = sonne sans arrêt (nouvelle commande), 4 = sonne une fois (annulation).
 */
function envoyerSonnerie(array $restaurant, string $titre, string $message, int $priorite = 5, string $icone = 'bell'): bool {
    $sujet = (string) ($restaurant['ntfy_topic'] ?? '');
    if ($sujet === '' || !function_exists('curl_init')) {
        return false;
    }

    $ch = curl_init(NTFY_SERVEUR . '/');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode([
            'topic'    => $sujet,
            'title'    => $titre,
            'message'  => $message,
            'priority' => $priorite,
            'tags'     => [$icone],
            'click'    => BASE_URL . 'commandes',
        ], JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    ]);
    $reponse  = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $erreur   = curl_error($ch);

    if ($httpCode !== 200) {
        // Jamais le nom secret dans les logs
        error_log('Sonnerie ntfy : envoi échoué pour restaurant #' . ($restaurant['id'] ?? '?') . ' (HTTP ' . $httpCode . ') ' . ($erreur ?: substr((string) $reponse, 0, 200)));
        return false;
    }
    return true;
}

/**
 * Envoie un message Telegram via Bot API
 * Utilise TELEGRAM_BOT_TOKEN de config.php si $bot_token est vide
 */
function envoyerNotificationTelegram(string $bot_token, string $chat_id, string $message): bool {
    // Utiliser le token global (admin) si aucun token spécifique fourni
    if (empty($bot_token) && defined('TELEGRAM_BOT_TOKEN')) {
        $bot_token = TELEGRAM_BOT_TOKEN;
    }

    if (empty($bot_token) || empty($chat_id)) {
        return false;
    }

    $url  = "https://api.telegram.org/bot" . $bot_token . "/sendMessage";
    $data = http_build_query([
        'chat_id'    => $chat_id,
        'text'       => $message,
        'parse_mode' => 'HTML',
    ]);

    $opts = [
        'http' => [
            'method'        => 'POST',
            'header'        => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content'       => $data,
            'timeout'       => 5,
            'ignore_errors' => true,
        ],
    ];

    $ctx    = stream_context_create($opts);
    $result = @file_get_contents($url, false, $ctx);
    if ($result === false) {
        return false;
    }
    $json = json_decode($result, true);
    return !empty($json['ok']);
}

/**
 * Construit le texte Telegram formaté pour une nouvelle commande
 */
function buildMessageTelegram(
    string $resto_nom,
    string $prenom,
    string $telephone,
    string $adresse,
    string $quartier,
    string $notes,
    float  $total,
    string $mode_paiement,
    string $numero_tracking,
    array  $items,
    string $lien_carte = ''
): string {
    $lignes = '';
    foreach ($items as $item) {
        $lignes .= "  • " . htmlspecialchars($item['nom'] ?? '') . " ×" . intval($item['quantite'] ?? 1) . "\n";
    }

    $total_fmt    = number_format($total, 0, ',', ' ');
    $paiement_ico = ($mode_paiement === 'wave') ? '💳 Wave' : '💵 Espèces';
    $quartier_txt = $quartier ? "\n📍 <b>Quartier :</b> " . htmlspecialchars($quartier) : '';
    $notes_txt    = $notes    ? "\n💬 <b>Note :</b> " . htmlspecialchars($notes)    : '';
    $carte_txt    = $lien_carte ? "\n🗺️ <a href=\"" . htmlspecialchars($lien_carte) . "\">Voir le point de livraison sur la carte</a>" : '';

    return "🔔 <b>NOUVELLE COMMANDE</b>\n"
         . "<b>" . htmlspecialchars($resto_nom) . "</b>\n\n"
         . "👤 <b>" . htmlspecialchars($prenom) . "</b>\n"
         . "📞 <b>" . htmlspecialchars($telephone) . "</b>\n"
         . "📍 " . htmlspecialchars($adresse) . $quartier_txt . $carte_txt . $notes_txt . "\n\n"
         . "🛒 <b>Commande :</b>\n" . $lignes . "\n"
         . "💰 <b>Total : {$total_fmt} FCFA</b>\n"
         . $paiement_ico . "\n"
         . "🏷 <code>#{$numero_tracking}</code>";
}
