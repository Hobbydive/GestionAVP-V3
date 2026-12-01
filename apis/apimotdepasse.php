<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    define('APP_ACCESS', true);
}
require_once __DIR__ . '/../admin/config.php';

$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax'
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/../admin/bdd.php';
require_once __DIR__ . '/../includes/mail.php';

function retourJSON(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        retourJSON(['success' => false, 'message' => 'Méthode non autorisée'], 405);
    }

    $datas = json_decode(file_get_contents('php://input'), true);
    if (!is_array($datas)) {
        retourJSON(['success' => false, 'message' => 'Données invalides'], 400);
    }

    $action = (string)($_GET['action'] ?? '');

    // Demande de récupération
    if ($action === 'REQUEST') {
        $csrf = (string)($datas['csrf_token'] ?? '');
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
            retourJSON(['success' => false, 'message' => 'Session expirée. Rechargez la page.'], 403);
        }

        $email = trim((string)($datas['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            retourJSON(['success' => false, 'message' => 'Adresse e-mail invalide'], 400);
        }

        $stmt = $bdd->prepare('SELECT id, email FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Réponse volontairement identique, que le compte existe ou non.
        $resultat = ['success' => true, 'message' => 'Si cette adresse existe, un email de récupération vient de lui être envoyé.'];

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $stmt = $bdd->prepare('UPDATE users SET password_recovery_token = :token, password_recovery_asked_date = NOW() WHERE id = :id');
            $stmt->execute(['token' => $tokenHash, 'id' => $user['id']]);

            $resetUrl = rtrim(APP_URL, '/') . '/admin/nouveau-motdepasse.php?token=' . urlencode($token);
            $sujet = 'Réinitialisation de votre mot de passe - Gestion AVP';
            $messageHtml = '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"></head><body>' .
                '<h2>Réinitialisation de votre mot de passe</h2>' .
                '<p>Vous avez demandé à réinitialiser votre mot de passe pour accéder à Gestion AVP.</p>' .
                '<p>Cliquez sur le lien suivant pour choisir un nouveau mot de passe :</p>' .
                '<p><a href="' . htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . '">Réinitialiser mon mot de passe</a></p>' .
                '<p>Si vous n\'êtes pas à l\'origine de cette demande, ignorez simplement cet email.</p>' .
                '<p>Ce lien est valable pendant une heure.</p><p>L\'équipe Gestion AVP</p></body></html>';
            $messageTexte = "Vous avez demandé à réinitialiser votre mot de passe.\n\nOuvrez ce lien pour choisir un nouveau mot de passe :\n" . $resetUrl . "\n\nCe lien est valable pendant une heure.";

            $envoiOK = envoyerMail($user['email'], $sujet, $messageHtml, $messageTexte);
            if (!$envoiOK) {
                error_log('Échec envoi email de récupération pour user ID : ' . $user['id']);
                $stmt = $bdd->prepare("UPDATE users SET password_recovery_token = NULL, password_recovery_asked_date = '1970-01-01 00:00:00' WHERE id = :id");
                $stmt->execute(['id' => $user['id']]);
            }
        }
        retourJSON($resultat);
    }

    // Validation du nouveau mot de passe
    if ($action === 'RESET') {
        // CSRF pour la page de réinitialisation ouverte via le lien email
        $csrf = (string)($datas['csrf_token'] ?? '');
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
            retourJSON(['success' => false, 'message' => 'Session expirée. Rechargez la page.'], 403);
        }

        $token = (string)($datas['token'] ?? '');
        $password = (string)($datas['password'] ?? '');

        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            retourJSON(['success' => false, 'message' => 'Lien de récupération invalide'], 400);
        }
        if (strlen($password) < 12) {
            retourJSON(['success' => false, 'message' => 'Le mot de passe doit contenir au moins 12 caractères'], 400);
        }

        $tokenHash = hash('sha256', $token);
        $stmt = $bdd->prepare('SELECT id FROM users WHERE password_recovery_token = :token AND password_recovery_asked_date >= DATE_SUB(NOW(), INTERVAL 1 HOUR) LIMIT 1');
        $stmt->execute(['token' => $tokenHash]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            retourJSON(['success' => false, 'message' => 'Lien invalide ou expiré'], 400);
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if ($passwordHash === false) {
            retourJSON(['success' => false, 'message' => 'Impossible de sécuriser le mot de passe'], 500);
        }

        $stmt = $bdd->prepare("UPDATE users SET password = :password, password_recovery_token = NULL, password_recovery_asked_date = '1970-01-01 00:00:00' WHERE id = :id");
        $stmt->execute(['password' => $passwordHash, 'id' => $user['id']]);

        retourJSON(['success' => true, 'message' => 'Mot de passe modifié avec succès']);
    }

    retourJSON(['success' => false, 'message' => 'Action inconnue'], 400);
} catch (Throwable $e) {
    error_log('API mot de passe : ' . $e->getMessage());
    retourJSON(['success' => false, 'message' => 'Une erreur technique est survenue'], 500);
}
