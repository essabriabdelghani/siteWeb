<?php
// ============================================================
//  api/logout.php — Déconnexion (révocation du token)
//  POST — Header: Authorization: Bearer <token>
// ============================================================
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../config/database.php';

Security::setSecureHeaders();

$headers    = getallheaders();
$authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
$token      = '';

if (preg_match('/^Bearer\s+(.+)$/i', $authHeader, $m)) {
    $token = $m[1];
}

if ($token) {
    $pdo  = Database::getInstance();
    $stmt = $pdo->prepare("SELECT user_id FROM sessions WHERE token = ?");
    $stmt->execute([$token]);
    $row = $stmt->fetch();

    // Supprimer le token (révocation)
    $pdo->prepare("DELETE FROM sessions WHERE token = ?")->execute([$token]);

    if ($row) {
        Security::log('logout', $row['user_id']);
    }
}

echo json_encode(['success' => true, 'message' => 'Déconnexion réussie.']);
