<?php
// ============================================================
//  api/formations.php — Liste des formations & modules
//  GET /formations.php           → toutes les formations
//  GET /formations.php?slug=bcg  → détail + modules
// ============================================================
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../config/database.php';

Security::setSecureHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Méthode non autorisée.']));
}

$pdo  = Database::getInstance();
$slug = Security::sanitize($_GET['slug'] ?? '');

// ── Détail d'une formation ───────────────────────────────────
if ($slug) {
    $stmt = $pdo->prepare("SELECT * FROM formations WHERE slug = ? AND actif = 1");
    $stmt->execute([$slug]);
    $formation = $stmt->fetch();
    if (!$formation) {
        http_response_code(404);
        exit(json_encode(['success' => false, 'message' => 'Formation introuvable.']));
    }
    // Modules liés
    $stmt = $pdo->prepare("SELECT * FROM modules WHERE formation_id = ? ORDER BY ordre ASC");
    $stmt->execute([$formation['id']]);
    $formation['modules'] = $stmt->fetchAll();

    echo json_encode(['success' => true, 'data' => $formation]);
    exit;
}

// ── Toutes les formations ────────────────────────────────────
$stmt = $pdo->query("SELECT id, slug, nom, description, prix, icone FROM formations WHERE actif = 1 ORDER BY id ASC");
echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);