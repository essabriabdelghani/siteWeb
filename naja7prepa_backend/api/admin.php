<?php
// ============================================================
//  api/admin.php — Tableau de bord administrateur
//  GET /admin.php?action=stats          → statistiques
//  GET /admin.php?action=users          → liste étudiants
//  GET /admin.php?action=inscriptions   → toutes inscriptions
//  POST /admin.php?action=validate      → valider inscription
//  POST /admin.php?action=toggle_user   → activer/désactiver
//  ⚠️  ADMIN SEULEMENT
// ============================================================
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../config/database.php';

Security::setSecureHeaders();
$admin = Security::requireAdmin();   // bloque si non-admin
$pdo   = Database::getInstance();
$action = $_GET['action'] ?? '';

// ── Statistiques générales ───────────────────────────────────
if ($action === 'stats' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $stats = [];

    // Total étudiants actifs
    $stats['total_etudiants'] = (int)$pdo->query(
        "SELECT COUNT(*) FROM users WHERE role='etudiant' AND actif=1"
    )->fetchColumn();

    // Total inscriptions
    $stats['total_inscriptions'] = (int)$pdo->query(
        "SELECT COUNT(*) FROM inscriptions"
    )->fetchColumn();

    // Inscriptions validées
    $stats['inscriptions_validees'] = (int)$pdo->query(
        "SELECT COUNT(*) FROM inscriptions WHERE statut='validee'"
    )->fetchColumn();

    // Inscriptions en attente
    $stats['inscriptions_attente'] = (int)$pdo->query(
        "SELECT COUNT(*) FROM inscriptions WHERE statut='en_attente'"
    )->fetchColumn();

    // Chiffre d'affaires (inscriptions payées)
    $stats['ca_total'] = (float)$pdo->query(
        "SELECT COALESCE(SUM(montant),0) FROM inscriptions WHERE paye=1"
    )->fetchColumn();

    // Répartition par filière
    $stmt = $pdo->query("
        SELECT f.nom AS filiere, COUNT(i.id) AS nb
        FROM formations f
        LEFT JOIN inscriptions i ON i.formation_id = f.id
        GROUP BY f.id, f.nom
    ");
    $stats['par_filiere'] = $stmt->fetchAll();

    echo json_encode(['success' => true, 'data' => $stats]);
    exit;
}

// ── Liste des étudiants ──────────────────────────────────────
if ($action === 'users' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $page  = max(1, (int)($_GET['page'] ?? 1));
    $limit = 20;
    $offset = ($page - 1) * $limit;
    $search = '%' . Security::sanitize($_GET['q'] ?? '') . '%';

    $stmt = $pdo->prepare("
        SELECT u.id, u.nom, u.prenom, u.email, u.filiere, u.actif, u.created_at,
               i.statut AS inscription_statut, i.paye
        FROM users u
        LEFT JOIN inscriptions i ON i.user_id = u.id
        WHERE u.role = 'etudiant'
          AND (u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)
        ORDER BY u.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$search, $search, $search, $limit, $offset]);
    $users = $stmt->fetchAll();

    $total = (int)$pdo->prepare("
        SELECT COUNT(*) FROM users WHERE role='etudiant'
          AND (nom LIKE ? OR prenom LIKE ? OR email LIKE ?)
    ")->execute([$search,$search,$search]) ? $pdo->query("SELECT FOUND_ROWS()")->fetchColumn() : 0;

    echo json_encode([
        'success' => true,
        'data'    => $users,
        'total'   => count($users),
        'page'    => $page
    ]);
    exit;
}

// ── Valider une inscription ──────────────────────────────────
if ($action === 'validate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    $inscriptionId = (int)($body['inscription_id'] ?? 0);
    $paye          = isset($body['paye']) ? (int)(bool)$body['paye'] : null;
    $statut        = in_array($body['statut'] ?? '', ['en_attente','validee','annulee'])
                     ? $body['statut'] : null;

    if (!$inscriptionId) {
        http_response_code(400);
        exit(json_encode(['success' => false, 'message' => 'ID inscription manquant.']));
    }

    $sets = [];
    $params = [];
    if ($statut !== null)  { $sets[] = 'statut = ?'; $params[] = $statut; }
    if ($paye !== null)    { $sets[] = 'paye = ?';   $params[] = $paye;   }

    if (empty($sets)) {
        http_response_code(400);
        exit(json_encode(['success' => false, 'message' => 'Aucune modification.']));
    }

    $params[] = $inscriptionId;
    $pdo->prepare("UPDATE inscriptions SET " . implode(', ', $sets) . " WHERE id = ?")
        ->execute($params);

    Security::log('admin_validate_inscription', $admin['user_id'], "inscription_id=$inscriptionId");
    echo json_encode(['success' => true, 'message' => 'Inscription mise à jour.']);
    exit;
}

// ── Activer / Désactiver un étudiant ────────────────────────
if ($action === 'toggle_user' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $body   = json_decode(file_get_contents('php://input'), true);
    $userId = (int)($body['user_id'] ?? 0);

    if (!$userId) {
        http_response_code(400);
        exit(json_encode(['success' => false, 'message' => 'user_id manquant.']));
    }
    // Empêcher de se désactiver soi-même
    if ($userId === (int)$admin['user_id']) {
        http_response_code(400);
        exit(json_encode(['success' => false, 'message' => 'Vous ne pouvez pas désactiver votre propre compte.']));
    }

    $pdo->prepare("UPDATE users SET actif = NOT actif WHERE id = ? AND role = 'etudiant'")
        ->execute([$userId]);

    Security::log('admin_toggle_user', $admin['user_id'], "target_user=$userId");
    echo json_encode(['success' => true, 'message' => 'Statut utilisateur modifié.']);
    exit;
}

// ── Logs de sécurité ────────────────────────────────────────
if ($action === 'logs' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $limit  = max(1, min(200, (int)($_GET['limit'] ?? 100)));
    $stmt   = $pdo->query("
        SELECT l.id, l.action, l.ip, l.detail, l.created_at,
               u.nom, u.prenom, l.user_id
        FROM security_logs l
        LEFT JOIN users u ON u.id = l.user_id
        ORDER BY l.id DESC
        LIMIT $limit
    ");
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    exit;
}

http_response_code(404);
echo json_encode(['success' => false, 'message' => 'Action introuvable.']);