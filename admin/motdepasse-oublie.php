<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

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

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(64));
}

$csrf = $_SESSION['csrf_token'];
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="../css/login.css" rel="stylesheet">
    <link href="../css/commonstyle.css" rel="stylesheet">

    <style>
        .log-box {
            width: 450px;
            max-width: 95%;
            min-height: 520px;
            margin: 15px auto;
            box-sizing: border-box;
        }

        .log-box>div {
            padding: 35px 40px !important;
        }

        #formReset .log-box-input {
            width: 100%;
            box-sizing: border-box;
            margin-bottom: 20px;
        }

        #formReset .log-box-button {
            width: 100%;
            margin-top: 15px;
        }

        p{
            margin-bottom: 20px;
            margin-top: 10px;
        }
    </style>

    <title>Mot de passe oublié</title>
</head>

<body>
    <div class="login-page">

        <form class="login-card" id="formRecovery">

            <h1 class="login-header">Mot de passe oublié</h1>

            <p>
                Saisissez votre adresse e-mail pour recevoir
                un lien de récupération.
            </p>

            <p class="input-wrapper">
                <span class="input-icon">✉</span>
                <input
                    type="email"

                    id="email"
                    placeholder="Votre adresse e-mail"
                    autocomplete="email"
                    required>
            </p>

            <input
                type="hidden"
                id="csrf_token"
                value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

            <button type="submit" class="btn-login">
                Envoyer
            </button>

            <p id="message" class="alert"></p>

            <div id="lienRecovery" hidden></div>

            <p>
                <a href="/login.php">Retour à la connexion</a>
            </p>

        </form>
    </div>

    <script>
        document.getElementById('formRecovery').addEventListener('submit', async function(e) {

            e.preventDefault();

            const email = document.getElementById('email').value.trim();
            const csrf = document.getElementById('csrf_token').value;

            const message = document.getElementById('message');
            const lien = document.getElementById('lienRecovery');

            message.textContent = 'Traitement en cours...';
            lien.hidden = true;
            lien.replaceChildren();

            try {

                const response = await fetch('/apis/apimotdepasse.php?action=REQUEST', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        email: email,
                        csrf_token: csrf
                    })
                });

                const texte = await response.text();

                console.log("HTTP :", response.status);
                console.log("Réponse brute API :", texte);

                let data;

                try {
                    data = JSON.parse(texte);
                } catch (error) {
                    throw new Error("Réponse PHP invalide : regarde la console");
                }

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Une erreur est survenue');
                }

                message.textContent = data.message;

                // Affichage uniquement en localhost
                if (data.reset_url) {

                    const titre = document.createElement('p');
                    titre.textContent = 'Lien de récupération (test local) :';

                    const url = document.createElement('a');
                    url.href = data.reset_url;
                    url.textContent = 'Créer un nouveau mot de passe';

                    lien.append(titre, url);
                    lien.hidden = false;
                }

            } catch (error) {

                message.textContent = error.message;
                console.error('Erreur récupération :', error);

            }

        });
    </script>

</body>

</html>