<?php
declare(strict_types=1);

// =====================================================
// API CHANGEMENT DE MOT DE PASSE
// =====================================================

require_once __DIR__ . '/../admin/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../admin/bdd.php';

header('Content-Type: application/json; charset=utf-8');

function retourJSON(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Session obligatoire
if (empty($_SESSION['user_id'])) {
    retourJSON(['success' => false, 'message' => 'Vous devez être connecté.'], 401);
}

// POST uniquement
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    retourJSON(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

// JSON
$donnees = json_decode(file_get_contents('php://input'), true);
if (!is_array($donnees)) {
    retourJSON(['success' => false, 'message' => 'Données invalides.'], 400);
}

if (($donnees['action'] ?? '') !== 'VERIFY') {
    retourJSON(['success' => false, 'message' => 'Action inconnue.'], 400);
}

// CSRF
$csrf = $donnees['csrf_token'] ?? '';
if (
    empty($_SESSION['csrf_token']) ||
    !is_string($csrf) ||
    !hash_equals((string)$_SESSION['csrf_token'], $csrf)
) {
    retourJSON(['success' => false, 'message' => 'Jeton de sécurité invalide. Rechargez la page.'], 403);
}

// Données
$username = trim((string)($donnees['username'] ?? ''));
$email = trim((string)($donnees['email'] ?? ''));
$oldPassword = (string)($donnees['expwd'] ?? '');
$newPassword = (string)($donnees['new_password'] ?? '');
$passwordConfirm = (string)($donnees['password_confirm'] ?? '');

if ($username === '' || $email === '' || $oldPassword === '' || $newPassword === '' || $passwordConfirm === '') {
    retourJSON(['success' => false, 'message' => 'Tous les champs sont obligatoires.'], 400);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
    retourJSON(['success' => false, 'message' => 'Adresse email invalide.'], 400);
}
if (mb_strlen($username) > 100 || strlen($newPassword) > 4096) {
    retourJSON(['success' => false, 'message' => 'Données trop longues.'], 400);
}
if ($newPassword !== $passwordConfirm) {
    retourJSON(['success' => false, 'message' => 'Les nouveaux mots de passe ne correspondent pas.'], 400);
}
if (strlen($newPassword) < 12) {
    retourJSON(['success' => false, 'message' => 'Le nouveau mot de passe doit comporter au moins 12 caractères.'], 400);
}

try {
    // Le compte ciblé est celui de la session, pas une valeur choisie par le client.
    $stmt = $bdd->prepare('SELECT id, username, email, password FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        retourJSON(['success' => false, 'message' => 'Compte utilisateur introuvable.'], 404);
    }

    if (!hash_equals((string)$user['username'], $username) ||
        !hash_equals(mb_strtolower((string)$user['email']), mb_strtolower($email))) {
        retourJSON(['success' => false, 'message' => 'Les informations du compte ne correspondent pas.'], 403);
    }

    $storedPassword = (string)$user['password'];
    $isModernHash = password_verify($oldPassword, $storedPassword);
    $isLegacyHash = hash_equals($storedPassword, hash('sha256', $oldPassword));

    if (!$isModernHash && !$isLegacyHash) {
        retourJSON(['success' => false, 'message' => 'Ancien mot de passe incorrect.'], 400);
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    if ($newHash === false) {
        throw new RuntimeException('Impossible de générer le hash du mot de passe.');
    }

    $update = $bdd->prepare('UPDATE users SET password = :password WHERE id = :id');
    $update->execute([':password' => $newHash, ':id' => $user['id']]);

    // Rotation du jeton CSRF après l'opération
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    retourJSON(['success' => true, 'message' => 'Mot de passe mis à jour avec succès.']);
} catch (PDOException $e) {
    error_log('API changement de mot de passe PDO : ' . $e->getMessage());
    retourJSON(['success' => false, 'message' => 'Une erreur est survenue lors du changement de mot de passe.'], 500);
} catch (Throwable $e) {
    error_log('API changement de mot de passe : ' . $e->getMessage());
    retourJSON(['success' => false, 'message' => 'Une erreur inattendue est survenue.'], 500);
}
