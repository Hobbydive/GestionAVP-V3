<?php
declare(strict_types=1);

// =====================================================
// API DE CREATION DES UTILISATEURS
// =====================================================

require_once __DIR__ . '/../admin/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../admin/bdd.php';
require_once __DIR__ . '/../includes/mail.php';

header('Content-Type: application/json; charset=utf-8');

function retourJSON(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// Session requise
if (empty($_SESSION['user_id']) || empty($_SESSION['user_identifiant'])) {
    retourJSON(['success' => false, 'message' => 'Vous devez être connecté.'], 401);
}

// ADMIN uniquement
if (!avp_has_role('ADMIN')) {
    retourJSON([
        'success' => false,
        'message' => 'Accès réservé à l’administrateur.'
    ], 403);
}

// POST uniquement
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    retourJSON(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

// JSON valide
$contenu = file_get_contents('php://input');
$donnees = json_decode($contenu ?: '', true);

if (!is_array($donnees) || json_last_error() !== JSON_ERROR_NONE) {
    retourJSON(['success' => false, 'message' => 'Données invalides.'], 400);
}

if (($donnees['action'] ?? '') !== 'CREATE') {
    retourJSON(['success' => false, 'message' => 'Action inconnue.'], 400);
}

// CSRF
$csrf = $donnees['csrf_token'] ?? '';
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    !is_string($csrf) ||
    !hash_equals($_SESSION['csrf_token'], $csrf)
) {
    retourJSON(['success' => false, 'message' => 'Jeton de sécurité invalide. Rechargez la page.'], 403);
}

// Validation des champs
$username = trim((string)($donnees['username'] ?? ''));
$email = trim((string)($donnees['email'] ?? ''));

if ($username === '' || $email === '') {
    retourJSON(['success' => false, 'message' => 'Tous les champs sont obligatoires.'], 400);
}

if (mb_strlen($username, 'UTF-8') > 100) {
    retourJSON(['success' => false, 'message' => 'Le nom d’utilisateur est trop long.'], 400);
}

if (mb_strlen($email, 'UTF-8') > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    retourJSON(['success' => false, 'message' => 'Adresse email invalide.'], 400);
}

try {
    // Vérification préalable des doublons (les contraintes SQL restent nécessaires).
    $stmt = $bdd->prepare('SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1');
    $stmt->execute([':username' => $username, ':email' => $email]);

    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        retourJSON(['success' => false, 'message' => 'Ce nom d’utilisateur ou cette adresse email existe déjà.'], 409);
    }

    // Jeton aléatoire : seul son hash est enregistré en base
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);

    // Mot de passe inutilisable jusqu'à sa définition via le lien sécurisé
    $passwordProvisoire = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
    if ($passwordProvisoire === false) {
        throw new RuntimeException('Échec du hachage du mot de passe provisoire.');
    }

    $createdBy = (string)$_SESSION['user_identifiant'];

    $sql = "INSERT INTO users (
                username, email, password,
                password_recovery_asked_date, password_recovery_token,
                created_at, created_by
            ) VALUES (
                :username, :email, :password,
                NOW(), :token,
                NOW(), :created_by
            )";
    $stmt = $bdd->prepare($sql);
    $stmt->execute([
        ':username' => $username,
        ':email' => $email,
        ':password' => $passwordProvisoire,
        ':token' => $tokenHash,
        ':created_by' => $createdBy,
    ]);

    $userId = (int)$bdd->lastInsertId();

    // Email de bienvenue / définition du mot de passe
    $url = APP_URL . '/admin/nouveau-motdepasse.php?token=' . urlencode($token);
    $usernameHtml = htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $emailHtml = htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $createdByHtml = htmlspecialchars($createdBy, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $urlHtml = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $sujet = 'Création de votre compte Gestion AVP';
    $messageHtml = "
        <p>Bonjour {$usernameHtml},</p>
        <p>Votre compte Gestion AVP vient d'être créé.</p>
        <p>Pour définir votre mot de passe, cliquez sur le lien suivant :</p>
        <p><a href=\"{$urlHtml}\">Définir mon mot de passe</a></p>
        <p>Ce lien est valable pendant une heure.</p>
        <p>L'équipe Gestion AVP</p>
    ";
    $messageTexte = "Bonjour {$username},\n\nVotre compte Gestion AVP vient d'être créé.\n\nPour définir votre mot de passe, utilisez ce lien :\n{$url}\n\nCe lien est valable pendant une heure.\n\nL'équipe Gestion AVP";

    if (!envoyerMail($email, $sujet, $messageHtml, $messageTexte)) {
        $stmt = $bdd->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        retourJSON(['success' => false, 'message' => 'Le compte n’a pas été créé : impossible d’envoyer l’email.'], 500);
    }

    // Notification administrateur (échec non bloquant)
    $sujetAdmin = 'Création d’un nouvel utilisateur - Gestion AVP';
    $messageAdmin = "
        <p>Un nouvel utilisateur vient d'être créé.</p>
        <ul>
            <li>Utilisateur : {$usernameHtml}</li>
            <li>Email : {$emailHtml}</li>
            <li>Créé par : {$createdByHtml}</li>
        </ul>
    ";
    $texteAdmin = "Nouvel utilisateur créé.\n\nUtilisateur : {$username}\nEmail : {$email}\nCréé par : {$createdBy}";

    if (!envoyerMail(MAIL_ADMIN_ADDRESS, $sujetAdmin, $messageAdmin, $texteAdmin)) {
        error_log('Gestion AVP : échec de notification admin pour le compte ' . $userId);
    }

    retourJSON(['success' => true, 'message' => 'Le compte a été créé. Un email a été envoyé au nouvel utilisateur.']);

} catch (PDOException $e) {
    error_log('API utilisateurs PDO : ' . $e->getMessage());
    if ($e->getCode() === '23000') {
        retourJSON(['success' => false, 'message' => 'Ce nom d’utilisateur ou cette adresse email existe déjà.'], 409);
    }
    retourJSON(['success' => false, 'message' => 'Une erreur est survenue lors de la création du compte.'], 500);
} catch (Throwable $e) {
    error_log('API utilisateurs : ' . $e->getMessage());
    retourJSON(['success' => false, 'message' => 'Une erreur inattendue est survenue.'], 500);
}
