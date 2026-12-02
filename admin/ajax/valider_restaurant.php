<?php
/**
 * VALIDER_RESTAURANT.PHP - Endpoint AJAX pour validation des restaurants
 * Saveur Kaolack
 * 
 * POST : restaurant_id, action (valider|rejeter)
 * Retourne : JSON {success: bool, message: string}
 */

// Démarrer la session en premier
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../includes/config.php';
require_once '../../includes/db.php';
require_once '../../includes/fonctions.php';
require_once '../../includes/notifications.php';

// Vérifier que l'utilisateur est admin
if (empty($_SESSION['id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

// Vérifier le token CSRF
if (!verifierTokenCSRF($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Erreur de sécurité. Rechargez la page.']);
    exit();
}

// Récupérer les paramètres
$restaurant_id = isset($_POST['restaurant_id']) ? intval($_POST['restaurant_id']) : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

// Validation des paramètres
if ($restaurant_id <= 0 || !in_array($action, ['valider', 'rejeter'])) {
    echo json_encode(['success' => false, 'message' => 'Paramètres invalides']);
    exit();
}

try {
    $pdo = getDB();
    
    // Vérifier que le restaurant existe et est en attente
    $stmt = $pdo->prepare("SELECT id, nom, statut, email, telephone FROM restaurants WHERE id = ?");
    $stmt->execute([$restaurant_id]);
    $restaurant = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$restaurant) {
        echo json_encode(['success' => false, 'message' => 'Restaurant non trouvé']);
        exit();
    }
    
    if ($restaurant['statut'] !== 'en_attente') {
        echo json_encode(['success' => false, 'message' => 'Ce restaurant n\'est pas en attente']);
        exit();
    }
    
    // Déterminer le nouveau statut
    $nouveau_statut = ($action === 'valider') ? 'actif' : 'refuse';
    
    // Si validation, créer le compte de connexion du restaurant et lui envoyer ses identifiants
    $compte_info = '';
    if ($action === 'valider') {
        $compte = creerCompteRestaurant($pdo, $restaurant);
        if (!$compte['ok']) {
            echo json_encode(['success' => false, 'message' => $compte['message']]);
            exit();
        }
        $compte_info = $compte['message'];
    }
    
    // Mettre à jour le statut
    $stmt = $pdo->prepare("UPDATE restaurants SET statut = ? WHERE id = ?");
    $stmt->execute([$nouveau_statut, $restaurant_id]);
    
    // Compter les restaurants restants en attente
    $nb_restos_attente = $pdo->query("SELECT COUNT(*) FROM restaurants WHERE statut = 'en_attente'")->fetchColumn();
    
    // Demande refusée : prévenir le restaurant, sinon il attend une réponse qui ne vient jamais
    $info_refus = '';
    if ($action === 'rejeter') {
        $info_refus = envoyerEmailDecisionRestaurant($restaurant['nom'], (string) $restaurant['email'], 'refuse')
            ? " Le restaurant a été prévenu par email."
            : " ⚠️ Email non envoyé : prévenez le restaurant vous-même.";
    }

    // Message de succès
    $message = ($action === 'valider')
        ? "Restaurant '{$restaurant['nom']}' validé avec succès !{$compte_info}"
        : "Restaurant '{$restaurant['nom']}' rejeté.{$info_refus}";
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'nb_restos_attente' => $nb_restos_attente,
        'action' => $action,
        'restaurant_id' => $restaurant_id
    ]);
    
} catch (PDOException $e) {
    error_log('Erreur valider_restaurant: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Une erreur technique est survenue.']);
}
