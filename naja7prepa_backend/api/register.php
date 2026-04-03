<?php
// ============================================================
//  api/register.php — Inscription d'un nouvel étudiant
//  POST { nom, prenom, email, password, filiere }
// ============================================================
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../config/database.php';

Security::setSecureHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Méthode non autorisée.']));
}

// ── Lire le body JSON ────────────────────────────────────────
$body = json_decode(file_get_contents('php://input'), true);
if (!$body) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Données invalides.']));
}

$ip = Security::getClientIp();

// ── Rate limiting : 5 tentatives / 10 min par IP ─────────────
if (!Security::checkRateLimit($ip, 'register', 5, 600)) {
    http_response_code(429);
    Security::log('register_blocked', null, "IP bloquée: $ip");
    exit(json_encode(['success' => false, 'message' => 'Trop de tentatives. Réessayez dans 10 minutes.']));
}

// ── Validation des champs ────────────────────────────────────
$nom     = Security::sanitize($body['nom']    ?? '');
$prenom  = Security::sanitize($body['prenom'] ?? '');
$email   = strtolower(trim($body['email']     ?? ''));
$password = $body['password'] ?? '';
$filiere  = Security::sanitize($body['filiere'] ?? '');

$errors = [];

if (strlen($nom) < 2 || strlen($nom) > 100)
    $errors[] = 'Le nom doit contenir entre 2 et 100 caractères.';

if (strlen($prenom) < 2 || strlen($prenom) > 100)
    $errors[] = 'Le prénom doit contenir entre 2 et 100 caractères.';

if (!Security::isValidEmail($email))
    $errors[] = 'Adresse email invalide.';

if (!Security::isStrongPassword($password))
    $errors[] = 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.';

$filieres_valides = ['bcg', 'informatique', 'mathematiques', 'physique'];
if (!in_array($filiere, $filieres_valides, true))
    $errors[] = 'Filière invalide.';

if (!empty($errors)) {
    http_response_code(422);
    exit(json_encode(['success' => false, 'errors' => $errors]));
}

// ── Vérifier que l'email n'existe pas déjà ──────────────────
$pdo = Database::getInstance();
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    http_response_code(409);
    Security::log('register_duplicate', null, $email);
    exit(json_encode(['success' => false, 'message' => 'Cette adresse email est déjà utilisée.']));
}

// ── Trouver la formation correspondante ─────────────────────
$stmt = $pdo->prepare("SELECT id FROM formations WHERE slug = ? AND actif = 1");
$stmt->execute([$filiere]);
$formation = $stmt->fetch();
if (!$formation) {
    http_response_code(400);
    exit(json_encode(['success' => false, 'message' => 'Formation introuvable.']));
}

// ── Créer le compte ─────────────────────────────────────────
$hash = Security::hashPassword($password);

$pdo->beginTransaction();
try {
    // Insérer l'utilisateur
    $stmt = $pdo->prepare("
        INSERT INTO users (nom, prenom, email, password_hash, role, filiere)
        VALUES (?, ?, ?, ?, 'etudiant', ?)
    ");
    $stmt->execute([$nom, $prenom, $email, $hash, $filiere]);
    $userId = (int)$pdo->lastInsertId();

    // Créer l'inscription à la formation
    $stmt = $pdo->prepare("
        INSERT INTO inscriptions (user_id, formation_id, statut, montant)
        VALUES (?, ?, 'en_attente', 800.00)
    ");
    $stmt->execute([$userId, $formation['id']]);

    $pdo->commit();
    Security::log('register_success', $userId, $email);

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Compte créé avec succès. Vous pouvez maintenant vous connecter.'
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    Security::log('register_error', null, $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la création du compte.']);
}