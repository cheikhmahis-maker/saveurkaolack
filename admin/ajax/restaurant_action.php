<?php
/**
 * ACTIONS RESTAURANT - Activer, Suspendre, Supprimer
 */

session_start();
require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/fonctions.php';
require_once '../../includes/notifications.php';

header('Content-Type: application/json');

// Vérifier que c'est un admin
if (empty($_SESSION['id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

// Vérifier le token CSRF
if (!verifierTokenCSRF($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Erreur de sécurité. Rechargez la page.']);
    exit();
}

$action = $_POST['action'] ?? '';
$restaurant_id = intval($_POST['id'] ?? 0);

if (!$restaurant_id) {
    echo json_encode(['success' => false, 'message' => 'ID restaurant manquant']);
    exit();
}

try {
    $pdo = getDB();
    
    switch ($action) {
        case 'activer':
            $stmt = $pdo->prepare("SELECT id, nom, email, telephone, statut, utilisateur_id FROM restaurants WHERE id = ?");
            $stmt->execute([$restaurant_id]);
            $resto = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$resto) {
                echo json_encode(['success' => false, 'message' => 'Restaurant introuvable']);
                break;
            }

            // Un restaurant activé sans compte de connexion (ex. demande refusée puis
            // réactivée) reçoit son compte ici, sinon son gérant ne pourrait jamais se connecter.
            $compte_info = '';
            if (empty($resto['utilisateur_id'])) {
                $compte = creerCompteRestaurant($pdo, $resto);
                if (!$compte['ok']) {
                    echo json_encode(['success' => false, 'message' => $compte['message']]);
                    break;
                }
                $compte_info = $compte['message'];
            }

            $stmt = $pdo->prepare("UPDATE restaurants SET statut = 'actif' WHERE id = ?");
            $stmt->execute([$restaurant_id]);

            // Restaurant qui avait déjà son compte (ex. suspendu) : le prévenir qu'il est de
            // nouveau en ligne. Sans compte, l'email d'identifiants ci-dessus le prévient déjà.
            $info_email = '';
            if (!empty($resto['utilisateur_id']) && $resto['statut'] !== 'actif') {
                $info_email = envoyerEmailDecisionRestaurant($resto['nom'], (string) $resto['email'], 'reactive')
                    ? ' Le restaurant a été prévenu par email.'
                    : ' ⚠️ Email non envoyé : prévenez le restaurant vous-même.';
            }
            echo json_encode(['success' => true, 'message' => 'Restaurant activé avec succès.' . $compte_info . $info_email]);
            break;
            
        case 'suspendre':
            $stmt = $pdo->prepare("SELECT nom, email, statut FROM restaurants WHERE id = ?");
            $stmt->execute([$restaurant_id]);
            $resto = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$resto) {
                echo json_encode(['success' => false, 'message' => 'Restaurant introuvable']);
                break;
            }
            $stmt = $pdo->prepare("UPDATE restaurants SET statut = 'inactif' WHERE id = ?");
            $stmt->execute([$restaurant_id]);

            // Prévenir le restaurant (une seule fois : pas s'il était déjà suspendu)
            $info_email = '';
            if ($resto['statut'] !== 'inactif') {
                $info_email = envoyerEmailDecisionRestaurant($resto['nom'], (string) $resto['email'], 'suspendu')
                    ? ' Le restaurant a été prévenu par email.'
                    : ' ⚠️ Email non envoyé : prévenez le restaurant vous-même.';
            }
            echo json_encode(['success' => true, 'message' => 'Restaurant suspendu avec succès.' . $info_email]);
            break;

        case 'prolonger_abonnement':
            assurerSchemaEssai($pdo);
            $jours = intval($_POST['jours'] ?? 0);
            if ($jours < 1 || $jours > 365) {
                echo json_encode(['success' => false, 'message' => 'Nombre de jours invalide (1 à 365).']);
                break;
            }
            // Repart de la date de fin actuelle si elle est encore dans le futur, sinon d'aujourd'hui
            $stmt = $pdo->prepare("
                UPDATE restaurants
                SET abonnement_jusquau = DATE_ADD(GREATEST(CURDATE(), COALESCE(abonnement_jusquau, CURDATE())), INTERVAL ? DAY)
                WHERE id = ?
            ");
            $stmt->execute([$jours, $restaurant_id]);
            $stmt = $pdo->prepare("SELECT abonnement_jusquau FROM restaurants WHERE id = ?");
            $stmt->execute([$restaurant_id]);
            $nouvelleDate = $stmt->fetchColumn();
            echo json_encode(['success' => true, 'message' => "Abonnement actif jusqu'au " . date('d/m/Y', strtotime($nouvelleDate))]);
            break;
            
        case 'supprimer':
            // Noter ce qu'il faudra nettoyer après la suppression (compte, images)
            $stmt = $pdo->prepare("SELECT nom, email, statut, utilisateur_id, photo_banniere, logo, photo_resto FROM restaurants WHERE id = ?");
            $stmt->execute([$restaurant_id]);
            $resto = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$resto) {
                echo json_encode(['success' => false, 'message' => 'Restaurant introuvable']);
                break;
            }
            $stmt = $pdo->prepare("SELECT photo FROM plats WHERE restaurant_id = ?");
            $stmt->execute([$restaurant_id]);
            $photos_plats = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $pdo->beginTransaction();
            try {
                // L'ordre compte : les lignes de commande pointent vers les commandes ET vers
                // les plats, elles doivent partir en premier, sinon la base refuse de
                // supprimer les plats (c'est ce qui faisait échouer le bouton « Suppr. »).
                $stmt = $pdo->prepare("DELETE FROM commande_details WHERE commande_id IN (SELECT id FROM commandes WHERE restaurant_id = ?)");
                $stmt->execute([$restaurant_id]);

                // Cas anormal : une commande d'un autre restaurant contenant un de ces plats.
                // On garde cette commande et on retire seulement le lien vers le plat.
                $stmt = $pdo->prepare("UPDATE commande_details SET plat_id = NULL WHERE plat_id IN (SELECT id FROM plats WHERE restaurant_id = ?)");
                $stmt->execute([$restaurant_id]);

                $stmt = $pdo->prepare("DELETE FROM avis WHERE restaurant_id = ?");
                $stmt->execute([$restaurant_id]);

                $stmt = $pdo->prepare("DELETE FROM commandes WHERE restaurant_id = ?");
                $stmt->execute([$restaurant_id]);

                $stmt = $pdo->prepare("DELETE FROM plats WHERE restaurant_id = ?");
                $stmt->execute([$restaurant_id]);

                $stmt = $pdo->prepare("DELETE FROM restaurants WHERE id = ?");
                $stmt->execute([$restaurant_id]);

                // Supprimer le compte de connexion du restaurant
                if ($resto['utilisateur_id']) {
                    $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ? AND role = 'restaurant'");
                    $stmt->execute([$resto['utilisateur_id']]);
                }

                $pdo->commit();
            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log('Erreur suppression restaurant: ' . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression. Aucune donnée modifiée.']);
                break;
            }

            // Une fois tout supprimé en base : effacer les images qui ne servent plus
            foreach ($photos_plats as $photo) {
                supprimerImageSiInutilisee($pdo, PLATS_PATH, $photo, 'plats', 'photo');
            }
            supprimerImageSiInutilisee($pdo, BANNIERES_PATH, $resto['photo_banniere'], 'restaurants', 'photo_banniere');
            supprimerImageSiInutilisee($pdo, LOGOS_PATH, $resto['logo'], 'restaurants', 'logo');
            supprimerImageSiInutilisee($pdo, RESTOS_PATH, $resto['photo_resto'], 'restaurants', 'photo_resto');

            // Prévenir le restaurant. Une demande jamais traitée reçoit la réponse « refusée » ;
            // une demande déjà refusée a déjà été prévenue : rien de plus.
            $type_email = match ($resto['statut']) {
                'en_attente' => 'refuse',
                'refuse'     => null,
                default      => 'supprime',
            };
            $info_email = '';
            if ($type_email !== null) {
                $info_email = envoyerEmailDecisionRestaurant($resto['nom'], (string) $resto['email'], $type_email)
                    ? ' Le restaurant a été prévenu par email.'
                    : ' ⚠️ Email non envoyé : prévenez le restaurant vous-même.';
            }

            echo json_encode(['success' => true, 'message' => 'Restaurant supprimé définitivement.' . $info_email]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
    }
    
} catch (PDOException $e) {
    error_log('Erreur restaurant_action: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Une erreur technique est survenue.']);
}
?>
