<?php
/**
 * AJAX — Appareil qui reçoit les notifications push du restaurant connecté (un seul par restaurant).
 * - action « enregistrer » (par défaut) : cet appareil remplace l'ancien ;
 * - action « verifier » : ne change rien, dit seulement si c'est cet appareil.
 * Réponse : { ok, etat: 'ici' | 'ailleurs' | 'aucun' } — voir includes/push_widget.php.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['id']) || ($_SESSION['role'] ?? '') !== 'restaurant') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'erreur' => 'non_connecte']);
    exit();
}

require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/notifications.php';

$data  = json_decode(file_get_contents('php://input'), true);
$token = trim($data['token'] ?? '');

if (empty($token)) {
    echo json_encode(['ok' => false, 'erreur' => 'token_manquant']);
    exit();
}

try {
    $pdo = getDB();
    assurerSchemaPush($pdo);

    if (($data['action'] ?? 'enregistrer') === 'verifier') {
        $stmt = $pdo->prepare("SELECT fcm_token FROM restaurants WHERE utilisateur_id = ? LIMIT 1");
        $stmt->execute([$_SESSION['id']]);
        $enregistre = (string) $stmt->fetchColumn();
        $etat = $enregistre === '' ? 'aucun' : (hash_equals($enregistre, $token) ? 'ici' : 'ailleurs');
    } else {
        $stmt = $pdo->prepare("UPDATE restaurants SET fcm_token = ? WHERE utilisateur_id = ?");
        $stmt->execute([$token, $_SESSION['id']]);
        $etat = 'ici';
    }

    echo json_encode(['ok' => true, 'etat' => $etat]);
} catch (PDOException $e) {
    echo json_encode(['ok' => false, 'erreur' => 'db']);
}
