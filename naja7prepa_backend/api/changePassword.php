<?php
// ============================================================
//  api/change_password.php
//  POST { current_password, new_password }
//  Header: Authorization: Bearer <token>
// ============================================================
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../config/database.php';

Security::setSecureHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Méthode non autorisée.']));
}

$user = Security::requireAuth();
$body = json_decode(file_get_contents('php://input'), true);
$ip   = Security::getClientIp();

if (!Security::checkRateLimit($ip, 'change_password', 3, 600)) {
    http_response_code(429);
    exit(json_encode(['success' => false, 'message' => 'Trop de tentatives.']));
}

$currentPassword = $body['current_password'] ?? '';
$newPassword     = $body['new_password']     ?? '';

if (!$currentPassword || !$newPassword) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Champs requis manquants.']));
}

if (!Security::isStrongPassword($newPassword)) {
    http_response_code(422);
    exit(json_encode(['success' => false,
        'message' => 'Nouveau mot de passe trop faible. Min 8 chars, majuscule, chiffre, caractère spécial.']));
}

$pdo  = Database::getInstance();
$stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
$stmt->execute([$user['user_id']]);
$row = $stmt->fetch();

if (!$row || !Security::verifyPassword($currentPassword, $row['password_hash'])) {
    Security::log('change_password_fail', $user['user_id']);
    http_response_code(401);
    exit(json_encode(['success' => false, 'message' => 'Mot de passe actuel incorrect.']));
}

$newHash = Security::hashPassword($newPassword);
$pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
    ->execute([$newHash, $user['user_id']]);

// Révoquer toutes les autres sessions (sécurité)
$pdo->prepare("DELETE FROM sessions WHERE user_id = ? AND token != ?")
    ->execute([$user['user_id'], /* current token */ $_SERVER['HTTP_AUTHORIZATION'] ?? '']);

Security::log('change_password_success', $user['user_id']);
echo json_encode(['success' => true, 'message' => 'Mot de passe modifié avec succès.']);