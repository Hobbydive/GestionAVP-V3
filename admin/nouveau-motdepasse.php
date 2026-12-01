<?php
require_once __DIR__ . '/config.php';

// Configuration de session identique au login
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

// Token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(64));
}

$csrf = $_SESSION['csrf_token'];

// Récupération du jeton
$token = (string)($_GET['token'] ?? '');

$tokenValide = (bool)preg_match('/^[a-f0-9]{64}$/', $token);
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">

    <link href="../css/login.css" rel="stylesheet">
    <link href="../css/commonstyle.css" rel="stylesheet">



    <title>Nouveau mot de passe</title>
</head>

<body>

    <main class="login-page">
        <section class="login-card">
            <div class="login-header">
                <h1>Nouveau mot de passe</h1>
                <p>Choisissez votre nouveau mot de passe.</p>
            </div>

            <?php if ($tokenValide): ?>
                <form id="formReset">
                    <div class="form-group">
                        <label for="password">Nouveau mot de passe</label>
                        <div class="input-wrapper">
                            <input type="password" id="password" placeholder="Nouveau mot de passe"
                                autocomplete="new-password" minlength="12" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password2">Confirmer le mot de passe</label>
                        <div class="input-wrapper">
                            <input type="password" id="password2" placeholder="Confirmer le mot de passe"
                                autocomplete="new-password" minlength="12" required>
                        </div>
                    </div>

                    <input type="hidden" id="token"
                        value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" id="csrf_token"
                        value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

                    <button type="submit" class="btn-login" id="btnReset">
                        Modifier mon mot de passe
                    </button>
                </form>
            <?php else: ?>
                <div class="alert">Le lien de récupération est invalide.</div>
            <?php endif; ?>

            <div id="message" class="alert" style="display:none;"></div>

            <p style="text-align:center;margin-top:20px;">
                <a href="/login.php">Retour à la connexion</a>
            </p>
        </section>
    </main>

    <?php if ($tokenValide): ?>

                <p>
                    Choisissez votre nouveau mot de passe.
                </p>

                <form id="formReset">

                    <input
                        type="password"
                        class="log-box-input"
                        id="password"
                        placeholder="Nouveau mot de passe"
                        autocomplete="new-password"
                        minlength="12"
                        required>

                    <input
                        type="password"
                        class="log-box-input"
                        id="password2"
                        placeholder="Confirmer le mot de passe"
                        autocomplete="new-password"
                        minlength="12"
                        required>

                    <input
                        type="hidden"
                        id="token"
                        value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                    <input
                        type="hidden"
                        id="csrf_token"
                        value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

                    <button type="submit" class="log-box-button">
                        Modifier mon mot de passe
                    </button>

                </form>

            <?php else: ?>

                <p class="log-errorMessage">
                    Le lien de récupération est invalide.
                </p>

            <?php endif; ?>

            <p id="message" class="log-errorMessage"></p>

            <p style="margin-top: 20px;">
                <a href="/login.php">Retour à la connexion</a>
            </p>

        </div>

    </div>

    <?php if ($tokenValide): ?>

        <script>
            document.getElementById('formReset').addEventListener('submit', async function(e) {

                e.preventDefault();

                const password = document.getElementById('password').value;
                const password2 = document.getElementById('password2').value;

                const token = document.getElementById('token').value;
                const csrf = document.getElementById('csrf_token').value;

                const message = document.getElementById('message');
                message.style.display = 'block';

                if (password.length < 12) {
                    message.style.display = 'block';
                    message.textContent = '12 caractères minimum.';
                    return;
                }

                if (password !== password2) {
                    message.style.display = 'block';
                    message.textContent = 'Les deux mots de passe ne correspondent pas.';
                    return;
                }

                const btn = document.querySelector('#formReset button[type=submit]');
                btn.disabled = true;
                btn.textContent = 'Modification en cours...';

                try {

                    const response = await fetch('../apis/apimotdepasse.php?action=RESET', {

                        method: 'POST',

                        credentials: 'same-origin',

                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },

                        body: JSON.stringify({
                            token: token,
                            password: password,
                            csrf_token: csrf
                        })

                    });

                    const texte = await response.text();

                    console.log('Réponse brute API :', texte);

                    const data = JSON.parse(texte);

                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Erreur de modification');
                    }

                    message.className = 'alert';
                    message.textContent = data.message || 'Mot de passe modifié avec succès.';
                    btn.textContent = 'Mot de passe modifié';
                    document.getElementById('formReset').reset();
                    setTimeout(() => window.location.href = '/login.php', 2500);

                } catch (error) {
                    message.className = 'alert';
                    message.style.display = 'block';
                    message.textContent = error.message;
                    console.error('Erreur nouveau mot de passe :', error);
                    btn.disabled = false;
                    btn.textContent = 'Modifier mon mot de passe';
                }

            });
        </script>

    <?php endif; ?>

</body>

</html>