<?php
// ============================================================
//  includes/Security.php — Fonctions de sécurité
// ============================================================
require_once __DIR__ . '/../config/database.php';

class Security {

    // ── Headers de sécurité ──────────────────────────────────
    public static function setSecureHeaders(): void {
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        // CORS — autorise localhost dev
        $origin = $_SERVER['HTTP_ORIGIN'] ?? 'http://localhost';
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Methods: POST, GET, OPTIONS, PUT, DELETE');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 86400');
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    // ── Générer un token sécurisé ────────────────────────────
    public static function generateToken(int $length = 32): string {
        return bin2hex(random_bytes($length));
    }

    // ── Hasher un mot de passe ───────────────────────────────
    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    // ── Vérifier un mot de passe ─────────────────────────────
    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }

    // ── Valider la force du mot de passe ─────────────────────
    public static function isStrongPassword(string $password): bool {
        // Min 8 chars, 1 majuscule, 1 minuscule, 1 chiffre, 1 spécial
        return preg_match(
            '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&\-_#])[A-Za-z\d@$!%*?&\-_#]{8,}$/',
            $password
        ) === 1;
    }

    // ── Sanitiser une entrée texte ───────────────────────────
    public static function sanitize(string $input): string {
        return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
    }

    // ── Valider un email ─────────────────────────────────────
    public static function isValidEmail(string $email): bool {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && strlen($email) <= 191;
    }

    // ── Rate limiting (anti brute-force) ─────────────────────
    public static function checkRateLimit(string $ip, string $action, int $maxAttempts = 5, int $window = 300): bool {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM security_logs
            WHERE ip = ? AND action = ?
              AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
        ");
        $stmt->execute([$ip, $action, $window]);
        $count = (int)$stmt->fetchColumn();
        return $count < $maxAttempts;
    }

    // ── Logger un événement de sécurité ─────────────────────
    public static function log(string $action, ?int $userId = null, ?string $detail = null): void {
        $pdo = Database::getInstance();
        $ip  = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $stmt = $pdo->prepare("
            INSERT INTO security_logs (user_id, action, ip, detail)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $action, $ip, $detail]);
    }

    // ── Vérifier le token de session ────────────────────────
    public static function verifySessionToken(string $token): ?array {
        $pdo  = Database::getInstance();
        $stmt = $pdo->prepare("
            SELECT s.user_id, s.expire_at, u.role, u.nom, u.prenom, u.email
            FROM sessions s
            JOIN users u ON u.id = s.user_id
            WHERE s.token = ? AND s.expire_at > NOW() AND u.actif = 1
        ");
        $stmt->execute([$token]);
        return $stmt->fetch() ?: null;
    }

    // ── Middleware : requiert authentification ───────────────
    public static function requireAuth(): array {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        $token = '';
        if (preg_match('/^Bearer\s+(.+)$/i', $authHeader, $m)) {
            $token = $m[1];
        }
        if (!$token) {
            http_response_code(401);
            die(json_encode(['success' => false, 'message' => 'Non authentifié.']));
        }
        $user = self::verifySessionToken($token);
        if (!$user) {
            http_response_code(401);
            die(json_encode(['success' => false, 'message' => 'Session expirée ou invalide.']));
        }
        return $user;
    }

    // ── Middleware : requiert rôle admin ─────────────────────
    public static function requireAdmin(): array {
        $user = self::requireAuth();
        if ($user['role'] !== 'admin') {
            http_response_code(403);
            die(json_encode(['success' => false, 'message' => 'Accès refusé.']));
        }
        return $user;
    }

    // ── IP du client ─────────────────────────────────────────
    public static function getClientIp(): string {
        foreach (['HTTP_CLIENT_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'] as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = explode(',', $_SERVER[$key])[0];
                if (filter_var(trim($ip), FILTER_VALIDATE_IP)) {
                    return trim($ip);
                }
            }
        }
        return '0.0.0.0';
    }
}