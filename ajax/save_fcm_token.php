<?php
/**
 * AJAX — Enregistre le jeton d'appareil (FCM) du restaurant connecté
 * pour lui permettre de recevoir des notifications push.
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

    $stmt = $pdo->prepare("UPDATE restaurants SET fcm_token = ? WHERE utilisateur_id = ?");
    $stmt->execute([$token, $_SESSION['id']]);

    echo json_encode(['ok' => true]);
} catch (PDOException $e) {
    echo json_encode(['ok' => false, 'erreur' => 'db']);
}
