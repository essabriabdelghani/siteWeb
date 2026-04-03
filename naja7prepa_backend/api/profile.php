<?php
// ============================================================
//  api/profile.php — Profil étudiant connecté
//  GET  — retourne les infos + inscription
//  PUT  — modifie nom, prénom
// ============================================================
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../config/database.php';

Security::setSecureHeaders();
$user = Security::requireAuth();
$pdo  = Database::getInstance();

// ── GET : afficher le profil ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("
        SELECT u.id, u.nom, u.prenom, u.email, u.role, u.filiere, u.created_at,
               i.statut AS inscription_statut, i.paye, i.montant,
               f.nom AS formation_nom
        FROM users u
        LEFT JOIN inscriptions i ON i.user_id = u.id
        LEFT JOIN formations f   ON f.id = i.formation_id
        WHERE u.id = ?
    ");
    $stmt->execute([$user['user_id']]);
    $profile = $stmt->fetch();

    echo json_encode(['success' => true, 'data' => $profile]);
    exit;
}

// ── PUT : modifier le profil ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $body   = json_decode(file_get_contents('php://input'), true);
    $nom    = Security::sanitize($body['nom']    ?? '');
    $prenom = Security::sanitize($body['prenom'] ?? '');

    if (strlen($nom) < 2 || strlen($prenom) < 2) {
        http_response_code(422);
        exit(json_encode(['success' => false, 'message' => 'Nom et prénom requis (min 2 caractères).']));
    }

    $pdo->prepare("UPDATE users SET nom = ?, prenom = ? WHERE id = ?")
        ->execute([$nom, $prenom, $user['user_id']]);

    Security::log('profile_update', $user['user_id']);
    echo json_encode(['success' => true, 'message' => 'Profil mis à jour.']);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);