<?php
/**
 * MODIFIER EMAIL/TELEPHONE RESTAURANT (admin)
 * Met à jour la table restaurants ET la table utilisateurs liée.
 *
 * Nouveaux identifiants (nouveau mot de passe envoyé par email au restaurant) :
 * - automatiquement si l'email change et que le restaurant ne s'est jamais connecté
 *   (ses premiers identifiants sont partis vers l'ancienne adresse, souvent mal saisie) ;
 * - sur demande de l'admin (case « renvoyer_identifiants »), par exemple mot de passe perdu.
 * Un restaurant qui utilise déjà son compte garde sinon son mot de passe.
 */

session_start();
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/fonctions.php';
require_once '../../includes/notifications.php';

header('Content-Type: application/json');

if (empty($_SESSION['id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

if (!verifierTokenCSRF($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Erreur de sécurité. Rechargez la page.']);
    exit();
}

$restaurant_id = intval($_POST['id'] ?? 0);
$email      = trim($_POST['email'] ?? '');
$telephone  = trim($_POST['telephone'] ?? '');
$renvoi_demande = !empty($_POST['renvoyer_identifiants']);

if (!$restaurant_id) {
    echo json_encode(['success' => false, 'message' => 'ID restaurant manquant']);
    exit();
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Adresse email invalide']);
    exit();
}

if (!empty($telephone) && !telephoneValide($telephone)) {
    echo json_encode(['success' => false, 'message' => 'Numéro de téléphone invalide']);
    exit();
}

$email     = substr($email, 0, 150);
$telephone = substr($telephone, 0, 20);

try {
    $pdo = getDB();
    assurerSchemaEssai($pdo); // colonne essai_debut : vide tant que le restaurant ne s'est jamais connecté

    // Vérifier que le restaurant existe et récupérer l'utilisateur lié
    $stmt = $pdo->prepare("SELECT id, nom, email, utilisateur_id, essai_debut FROM restaurants WHERE id = ?");
    $stmt->execute([$restaurant_id]);
    $restaurant = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$restaurant) {
        echo json_encode(['success' => false, 'message' => 'Restaurant introuvable']);
        exit();
    }

    // Vérifier unicité email dans utilisateurs (hors l'utilisateur lié)
    if ($restaurant['utilisateur_id']) {
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ? AND id != ?");
        $stmt->execute([$email, $restaurant['utilisateur_id']]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Cet email est déjà utilisé par un autre compte']);
            exit();
        }
    }

    $a_un_compte   = !empty($restaurant['utilisateur_id']);
    $email_change  = strcasecmp($email, (string) $restaurant['email']) !== 0;
    $jamais_connecte = empty($restaurant['essai_debut']);
    $envoyer_identifiants = $a_un_compte && ($renvoi_demande || ($email_change && $jamais_connecte));
    $mot_de_passe  = $envoyer_identifiants ? bin2hex(random_bytes(4)) : null; // 8 caractères, comme à la validation

    $pdo->beginTransaction();

    // Mettre à jour la table restaurants
    $stmt = $pdo->prepare("UPDATE restaurants SET email = ?, telephone = ? WHERE id = ?");
    $stmt->execute([$email, $telephone, $restaurant_id]);

    // Mettre à jour la table utilisateurs si un compte est lié
    if ($a_un_compte) {
        $stmt = $pdo->prepare("UPDATE utilisateurs SET email = ? WHERE id = ? AND role = 'restaurant'");
        $stmt->execute([$email, $restaurant['utilisateur_id']]);
    }
    if ($mot_de_passe !== null) {
        $stmt = $pdo->prepare("UPDATE utilisateurs SET password = ? WHERE id = ? AND role = 'restaurant'");
        $stmt->execute([password_hash($mot_de_passe, PASSWORD_DEFAULT), $restaurant['utilisateur_id']]);
    }

    $pdo->commit();

    $message = 'Email et téléphone mis à jour.';
    $alerte  = false; // true : l'admin doit lire le message (identifiants à transmettre)
    if ($mot_de_passe !== null) {
        if (envoyerEmailIdentifiantsRestaurant($restaurant['nom'], $email, $mot_de_passe)) {
            $message .= " Nouveaux identifiants envoyés à $email.";
        } else {
            $message .= " ⚠️ Email non envoyé — transmettez-les manuellement : Login : $email | Mot de passe : $mot_de_passe";
            $alerte = true;
        }
    } elseif ($renvoi_demande && !$a_un_compte) {
        $message .= " Ce restaurant n'a pas encore de compte : ses identifiants partiront quand vous le validerez.";
        $alerte = true;
    } elseif ($email_change && $a_un_compte) {
        $message .= " Le restaurant se connecte désormais avec $email et son mot de passe habituel.";
    }

    echo json_encode(['success' => true, 'message' => $message, 'alerte' => $alerte]);

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erreur modifier_email_restaurant: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur technique. Réessayez.']);
}
?>
