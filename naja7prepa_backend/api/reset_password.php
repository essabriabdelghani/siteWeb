<?php
// ============================================================
//  api/reset_password.php
//  Étape 1 — POST { email }              → envoie email reset
//  Étape 2 — POST { token, password }    → nouveau mot de passe
// ============================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/database.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
// Remplacez les lignes actuelles par celles-ci :
require_once __DIR__ . '/../libs/PHPMailer/PHPMailer-master/src/Exception.php';
require_once __DIR__ . '/../libs/PHPMailer/PHPMailer-master/src/PHPMailer.php';
require_once __DIR__ . '/../libs/PHPMailer/PHPMailer-master/src/SMTP.php';

Security::setSecureHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['success' => false, 'message' => 'Méthode non autorisée.']));
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$ip   = Security::getClientIp();
$pdo  = Database::getInstance();

// ══ ÉTAPE 1 — Demande reset ═══════════════════════════════
if (isset($body['email']) && !isset($body['token'])) {

    if (!Security::checkRateLimit($ip, 'reset_request', 3, 600)) {
        http_response_code(429);
        exit(json_encode(['success' => false, 'message' => 'Trop de tentatives. Réessayez dans 10 min.']));
    }

    $email = strtolower(trim($body['email'] ?? ''));

    if (!Security::isValidEmail($email)) {
        http_response_code(400);
        exit(json_encode(['success' => false, 'message' => 'Email invalide.']));
    }

    $stmt = $pdo->prepare("SELECT id, nom, prenom FROM users WHERE email = ? AND actif = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $token  = Security::generateToken(32);
        $expire = date('Y-m-d H:i:s', time() + 3600);

        $pdo->prepare("UPDATE users SET token_reset = ?, token_expire = ? WHERE id = ?")
            ->execute([$token, $expire, $user['id']]);

        $resetLink = "http://localhost/naja7prepa/reset.html?token=" . $token;
        $prenom    = htmlspecialchars($user['prenom']);
        $nom       = htmlspecialchars($user['nom']);

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_FROM;
            $mail->Password   = MAIL_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom(MAIL_FROM, 'Naja7 Prépa');
            $mail->addAddress($email, "$prenom $nom");

            $mail->isHTML(true);
            $mail->Subject = 'Réinitialisation de votre mot de passe — Naja7 Prépa';
            $mail->Body    = "
<div style='font-family:Arial,sans-serif;max-width:580px;margin:0 auto;padding:20px;background:#F8FAFC;'>
  <div style='background:#2563EB;padding:28px 24px;border-radius:14px 14px 0 0;text-align:center;'>
    <h1 style='color:#fff;margin:0;font-size:22px;letter-spacing:.5px;'>🎓 Naja7 Prépa</h1>
    <p style='color:#BFDBFE;margin:6px 0 0;font-size:13px;'>Excellence Académique</p>
  </div>
  <div style='background:#fff;border:1px solid #E2E8F0;padding:36px 32px;border-radius:0 0 14px 14px;'>
    <h2 style='color:#0F172A;margin:0 0 12px;font-size:20px;'>Bonjour $prenom 👋</h2>
    <p style='color:#475569;font-size:15px;line-height:1.75;margin:0 0 24px;'>
      Vous avez demandé la réinitialisation de votre mot de passe.<br>
      Cliquez sur le bouton ci-dessous — le lien est valable <strong>1 heure</strong>.
    </p>
    <div style='text-align:center;margin:28px 0;'>
      <a href='$resetLink'
         style='background:#2563EB;color:#fff;padding:14px 36px;border-radius:10px;
                text-decoration:none;font-weight:700;font-size:15px;display:inline-block;'>
        Réinitialiser mon mot de passe
      </a>
    </div>
    <p style='color:#94A3B8;font-size:13px;margin:0;line-height:1.6;'>
      Si vous n'avez pas fait cette demande, ignorez cet email.<br>
      Votre mot de passe reste inchangé.
    </p>
    <hr style='border:none;border-top:1px solid #E2E8F0;margin:24px 0;'>
    <p style='color:#CBD5E1;font-size:11px;text-align:center;margin:0;'>
      Naja7 Prépa — $resetLink
    </p>
  </div>
</div>";
            $mail->AltBody = "Bonjour $prenom,\n\nRéinitialisez votre mot de passe :\n$resetLink\n\nLien valable 1 heure.";
            $mail->send();
            Security::log('reset_email_sent', $user['id'], $email);

        } catch (Exception $e) {
            Security::log('reset_email_error', $user['id'], $e->getMessage());
            http_response_code(500);
            exit(json_encode(['success' => false, 'message' => 'Erreur envoi email : ' . $mail->ErrorInfo]));
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Si cet email existe, un lien de réinitialisation vous a été envoyé. Vérifiez votre boîte mail (et les spams).'
    ]);
    exit;
}

// ══ ÉTAPE 2 — Nouveau mot de passe avec token ══════════════
if (isset($body['token'], $body['password'])) {

    $token    = Security::sanitize($body['token']);
    $password = $body['password'];

    if (!Security::isStrongPassword($password)) {
        http_response_code(422);
        exit(json_encode(['success' => false,
            'message' => 'Mot de passe faible. Min 8 caractères, 1 majuscule, 1 chiffre, 1 spécial (@$!%*?&-_#).']));
    }

    $stmt = $pdo->prepare("
        SELECT id, email FROM users
        WHERE token_reset = ? AND token_expire > NOW() AND actif = 1
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(400);
        exit(json_encode(['success' => false, 'message' => 'Lien invalide ou expiré. Refaites une demande.']));
    }

    $hash = Security::hashPassword($password);
    $pdo->prepare("UPDATE users SET password_hash = ?, token_reset = NULL, token_expire = NULL WHERE id = ?")
        ->execute([$hash, $user['id']]);

    $pdo->prepare("DELETE FROM sessions WHERE user_id = ?")->execute([$user['id']]);

    Security::log('reset_success', $user['id'], $user['email']);
    echo json_encode(['success' => true, 'message' => 'Mot de passe changé avec succès. Vous pouvez vous connecter.']);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Paramètres manquants.']);