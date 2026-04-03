<?php
// ============================================================
//  api/login.php — Connexion utilisateur
//  POST { email, password }
//  Retourne un token Bearer de session
// ============================================================
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../config/database.php';

Security::setSecureHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Méthode non autorisée.']));
}

$body = json_decode(file_get_contents('php://input'), true);
$ip   = Security::getClientIp();

// ── Rate limiting anti-brute force : 5 essais / 5 min ───────
if (!Security::checkRateLimit($ip, 'login_fail', 5, 300)) {
    http_response_code(429);
    Security::log('login_blocked', null, "IP: $ip");
    exit(json_encode([
        'success' => false,
        'message' => 'Trop de tentatives échouées. Compte temporairement bloqué (5 min).'
    ]));
}

$email    = strtolower(trim($body['email']    ?? ''));
$password = $body['password'] ?? '';

if (!Security::isValidEmail($email) || !$password) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Email ou mot de passe manquant.']));
}

$pdo = Database::getInstance();

// ── Chercher l'utilisateur ───────────────────────────────────
$stmt = $pdo->prepare("
    SELECT id, nom, prenom, email, password_hash, role, filiere, actif
    FROM users
    WHERE email = ?
    LIMIT 1
");
$stmt->execute([$email]);
$user = $stmt->fetch();

// ── Vérifier mot de passe (timing-safe) ─────────────────────
// On hash toujours même si user inexistant (anti timing attack)
$dummyHash = '$2y$12$invaliddummyhashtopreventtimingattacksXXXXXXXXXXXX';
$hashToCheck = $user ? $user['password_hash'] : $dummyHash;
$valid = Security::verifyPassword($password, $hashToCheck);

if (!$user || !$valid) {
    Security::log('login_fail', $user['id'] ?? null, "Email: $email");
    http_response_code(401);
    exit(json_encode(['success' => false, 'message' => 'Email ou mot de passe incorrect.']));
}

if (!$user['actif']) {
    http_response_code(403);
    exit(json_encode(['success' => false, 'message' => 'Votre compte a été désactivé. Contactez l\'administration.']));
}

// ── Supprimer les anciennes sessions expirées de cet user ───
$pdo->prepare("DELETE FROM sessions WHERE user_id = ? AND expire_at < NOW()")
    ->execute([$user['id']]);

// ── Créer la session ─────────────────────────────────────────
$token     = Security::generateToken(32);
$expireAt  = date('Y-m-d H:i:s', time() + SESSION_DURATION);
$userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);

$stmt = $pdo->prepare("
    INSERT INTO sessions (user_id, token, ip, user_agent, expire_at)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->execute([$user['id'], $token, $ip, $userAgent, $expireAt]);

Security::log('login_success', $user['id'], $email);

// ── Réponse ──────────────────────────────────────────────────
echo json_encode([
    'success' => true,
    'token'   => $token,
    'user'    => [
        'id'      => $user['id'],
        'nom'     => $user['nom'],
        'prenom'  => $user['prenom'],
        'email'   => $user['email'],
        'role'    => $user['role'],
        'filiere' => $user['filiere'],
    ],
    'expires_at' => $expireAt,
    'message' => 'Connexion réussie.'
]);