<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
}

define('APP_ACCESS', true);
// define('ROOT', __DIR__);

// Configuration des sessions
$isHttps = !empty($_SERVER['HTTPS'])
    && $_SERVER['HTTPS'] !== 'off';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax'
]);

// echo password_hash(
//     'Pla!927691',
//     PASSWORD_DEFAULT
// );
// exit;

session_start();

// En-têtes de sécurité
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store, no-cache, must-revalidate');

// Connexion BDD
require_once __DIR__ . '/admin/config.php';
require_once __DIR__ . '/admin/bdd.php';

// Si déjà connecté
if (!empty($_SESSION['user_id'])) {
    header('Location: /includes/index.php');
    exit;
}

// Jeton CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(64));
}

$message = '';
$identifiant = '';

// Limitation basique des tentatives par session
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}

if (!isset($_SESSION['login_last_attempt'])) {
    $_SESSION['login_last_attempt'] = 0;
}

$maxAttempts = 15;
$lockDuration = 300; // 5 minutes

$locked = (
    $_SESSION['login_attempts'] >= $maxAttempts
    && (time() - $_SESSION['login_last_attempt']) < $lockDuration
);

if (
    $_SESSION['login_attempts'] >= $maxAttempts
    && !$locked
) {
    $_SESSION['login_attempts'] = 0;
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $identifiant = trim((string)($_POST['identifiant'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $csrf = (string)($_POST['csrf_token'] ?? '');

    if ($locked) {

        $message = 'Trop de tentatives. Réessayez dans 5 minutes.';
    } elseif (
        !hash_equals($_SESSION['csrf_token'], $csrf)
    ) {

        $message = 'Session expirée. Rechargez la page.';
    } elseif (
        // !preg_match('/^[a-zA-Z0-9._-]{3,}$/', $identifiant)
        $identifiant === ''
        ||
        $password === ''
    ) {

        $message = 'Identifiant ou mot de passe incorrect.';
    } else {

        try {

            //$pdo = getPDO();

            /*
             * Table users :
             * id, identifiant, password_hash, actif
             */

            $sql = "
    SELECT id, username, password, role
    FROM users
    WHERE username = :identifiant
    LIMIT 1
";

            $stmt = $bdd->prepare($sql);

            $stmt->execute([
                'identifiant' => $identifiant
            ]);

            $user = $stmt->fetch();

            $motDePasseValide = false;

            if ($user && isset($user['password'])) {
                $hashEnregistre = (string)$user['password'];
                $infosHash = password_get_info($hashEnregistre);

                // Compatibilité avec password_hash() et les anciens SHA-256
                if (!empty($infosHash['algo'])) {
                    $motDePasseValide = password_verify($password, $hashEnregistre);
                } else {
                    $motDePasseValide = hash_equals($hashEnregistre, hash('sha256', $password));

                    // Migration automatique des anciens hashes lors d'une connexion valide
                    if ($motDePasseValide) {
                        $nouveauHash = password_hash($password, PASSWORD_DEFAULT);
                        $majHash = $bdd->prepare('UPDATE users SET password = :password WHERE id = :id');
                        $majHash->execute([':password' => $nouveauHash, ':id' => (int)$user['id']]);
                    }
                }

                // Rehash si le hash PHP doit être actualisé
                if ($motDePasseValide && !empty($infosHash['algo']) && password_needs_rehash($hashEnregistre, PASSWORD_DEFAULT)) {
                    $nouveauHash = password_hash($password, PASSWORD_DEFAULT);
                    $majHash = $bdd->prepare('UPDATE users SET password = :password WHERE id = :id');
                    $majHash->execute([':password' => $nouveauHash, ':id' => (int)$user['id']]);
                }
            }

            if ($motDePasseValide) {

                // Protection contre fixation de session
                session_regenerate_id(true);

                // Identité utilisateur
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['user_identifiant'] = $user['username'];

                // Attribution du rôle (3 profils fixes)
                $rolesAutorises = ['ADMIN', 'GESTION', 'USER'];

                $_SESSION['user_role'] = in_array(
                    $user['role'] ?? '',
                    $rolesAutorises,
                    true
                ) ? $user['role'] : 'USER';
                $_SESSION['login_attempts'] = 0;
                $_SESSION['login_last_attempt'] = 0;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(64));
                header('Location: ' . PAGE_PAR_DEFAUT);
                exit;
            } else {
                $_SESSION['login_attempts']++;
                $_SESSION['login_last_attempt'] = time();
                $message = 'Identifiants incorrects';
            }
        } catch (Throwable $e) {

            error_log('Login error : ' . $e->getMessage());

            $message = 'Une erreur technique est survenue.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1">

    <meta name="robots" content="noindex,nofollow">

    <link href="/css/login.css" rel="stylesheet" type="text/css" />
    <title>Connexion - <?= NOM_APPLICATION ?></title>


</head>

<body>

    <div class="login-page">

        <div class="login-card">

            <div class="login-logo">
                <div class="logo-icon"><img src="<?= IMAGE_LOGO ?>" alt=""></div>
            </div>

            <div class="login-header">

                <h1>Bienvenue</h1>

                <p class="log-box-input">
                    Connectez-vous à votre espace personnel
                </p>

            </div>

            <?php if ($message !== ''): ?>

                <div class="log-errorMessage" role="alert">
                    <?= htmlspecialchars(
                        $message,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>

            <?php endif; ?>

            <form method="POST"
                action="login.php"
                autocomplete="on">

                <input type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                                $_SESSION['csrf_token'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>">

                <div class="form-group">

                    <label for="identifiant">
                        Adresse e-mail
                    </label>

                    <div class="input-wrapper">

                        <input
                            type="text"
                            id="identifiant"
                            name="identifiant"
                            placeholder="Votre identifiant"
                            value="<?= htmlspecialchars(
                                        $identifiant,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                            autocomplete="username"
                            maxlength="254"
                            required
                            autofocus>

                    </div>

                </div>

                <div class="form-group">

                    <label for="password">
                        Mot de passe
                    </label>

                    <div class="input-wrapper">

                        <span class="input-icon">🔒</span>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Votre mot de passe"
                            autocomplete="current-password"
                            maxlength="4096"
                            required>

                        <button
                            type="button"
                            class="toggle-password"
                            onclick="togglePassword()"
                            aria-label="Afficher le mot de passe">
                            ◉
                        </button>

                    </div>

                </div>

                <button
                    type="submit"
                    class="btn-login">

                    Se connecter

                    <span class="btn-arrow">→</span>

                </button>

            </form>

            <p style="text-align:center; margin-top:15px;">
                <a href="/admin/motdepasse-oublie.php">
                    Mot de passe oublié ?
                </a>
            </p>

            <div class="login-footer">

                <span class="footer-lock">🔐</span>

                Connexion sécurisée

            </div>

        </div>

        <div class="copyright">
            © <?= date('Y') ?> — Mon espace personnel
        </div>

    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');

            input.type = input.type === 'password' ?
                'text' :
                'password';
        }
    </script>

</body>

</html>