<?php
declare(strict_types=1);

// =====================================================
// CHANGEMENT DE MDP
// =====================================================

require_once __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../php/fnglobales.php';
?>

<!-- <!DOCTYPE html> -->
<!-- <html lang="fr"> -->

<!-- <head> -->
    <!-- <meta charset="UTF-8"> -->
    <!-- <meta name="viewport" content="width=device-width, initial-scale=1.0"> -->

    <title>Changement de mot de passe - Gestion AVP</title>

    <style>
        * {
            box-sizing: border-box;
        }

        /* body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #f3f5f8;
            color: #263445;
        } */

        .utilisateurs-container {
            /* width: 100%; */
            max-width: 650px;
            margin: 15px auto;
            padding: 30px;
            background-color: #549ac9;
            border-radius: 12px;
            border: 1px #027dcf solid;
            box-shadow: 0 4px 15px rgba(0,0,0,0.4);
        }

        .utilisateurs-titre {
            margin: 0 0 10px;
            font-size: 25px;
            color: #263f59;
        }

        .utilisateurs-description {
            margin-bottom: 25px;
            color: #4a4e54;
            line-height: 1.5;
        }

        .form-groupe {
            margin-bottom: 20px;
        }

        .form-groupe label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .form-groupe input {
            width: 100%;
            height: 30px;
            padding: 10px 12px;
            border: 1px solid #ccd4dd;
            border-radius: 6px;
            font-size: 16px;
        }

        .form-groupe input:focus {
            outline: none;
            border-color: #3578b8;
            box-shadow: 0 0 0 3px rgba(53, 120, 184, 0.12);
        }

        .boutons {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-creer {
            flex: 1;
            color: white;
            background: #286da8;
        }

        .btn-creer:hover {
            background: #205783;
        }

        .btn-retour {
            color: white;
            background: #286da8;
        }

        .btn-retour:hover {
            background: #205783;
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        #message {
            display: none;
            margin-top: 20px;
            padding: 13px;
            border-radius: 6px;
            line-height: 1.5;
        }

        #message.succes {
            display: block;
            color: #17613b;
            background: #e5f5eb;
            border: 1px solid #b9e3c8;
        }

        #message.erreur {
            display: block;
            color: #922d2d;
            background: #fbeaea;
            border: 1px solid #efc1c1;
        }

        @media (max-width: 600px) {
            body {
                padding: 12px;
            }

            .utilisateurs-container {
                margin: 15px auto;
                padding: 20px;
            }

            .boutons {
                flex-direction: column;
            }
        }
    </style>
<!-- </head> -->

<!-- <body> -->

    <main class="utilisateurs-container">

        <h1 class="utilisateurs-titre">
            <i class="fa-solid fa-user-plus"></i>
            Changement de mot de passe
        </h1>

        <p class="utilisateurs-description">
            Modifiez votre mot de passe actuel.
            Assurez-vous de choisir un mot de passe sécurisé.
        </p>

        <form id="formUtilisateur">

            <div class="form-groupe">
                <label for="username">Nom d'utilisateur</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    maxlength="100"
                    required
                    autocomplete="off"
                    placeholder="Nom d'utilisateur">
            </div>

            <div class="form-groupe">
                <label for="email">Adresse email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="100"
                    required
                    autocomplete="email"
                    placeholder="adresse@exemple.fr">
            </div>

            <div class="form-groupe">
                <label for="expwd">Mot de passe actuel</label>
                <input
                    type="password"
                    id="expwd"
                    name="expwd"
                    maxlength="100"
                    required
                    autocomplete="current-password"
                    placeholder="mot de passe actuel">
            </div>

            <div class="form-groupe">
                <label for="password">Nouveau mot de passe</label>
                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    maxlength="100"
                    required
                    autocomplete="new-password"
                    placeholder="nouveau mot de passe">
            </div>

            <div class="form-groupe">
                <label for="confirm">Confirmer le mot de passe</label>
                <input
                    type="password"
                    id="password_confirm"
                    name="password_confirm"
                    maxlength="100"
                    required
                    autocomplete="new-password"
                    placeholder="confirmer mot de passe">
            </div>

            <div class="boutons">

                <button
                    type="submit"
                    class="btn btn-creer"
                    id="btnCreer">
                    Changer le mot de passe
                </button>

                <button
                    type="button"
                    class="btn btn-retour"
                    onclick="location.href='../includes/index.php?menu=0'">
                    Fermer
                </button>

            </div>

            <div id="message" role="status" aria-live="polite"></div>

        </form>

    </main>

    <script>
        const formUtilisateur = document.getElementById('formUtilisateur');
        const message = document.getElementById('message');
        const btnCreer = document.getElementById('btnCreer');

        formUtilisateur.addEventListener('submit', async function(e) {

            e.preventDefault();

            message.className = '';
            message.style.display = 'none';

            const username = document.getElementById('username').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('new_password').value.trim();
            const passwordConfirm = document.getElementById('password_confirm').value.trim();
            const expwd = document.getElementById('expwd').value.trim();

            if (!username || !email || !password || !passwordConfirm) {
                afficherMessage('Veuillez renseigner les champs utilisateur, email et mot de passe', false);
                return;
            }

            if (!expwd) {
                afficherMessage('Veuillez renseigner l\'ancien mot de passe', false);
                return;
            }

            if(password !== passwordConfirm) {
                afficherMessage('Les mots de passe ne correspondent pas', false);
                return;
            }

            btnCreer.disabled = true;
            btnCreer.textContent = 'Changement en cours...';

            try {

                const reponse = await fetch('../apis/apichgtmotdepasse.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'VERIFY',
                        username: username,
                        email: email,
                        new_password: password,
                        password_confirm: passwordConfirm,
                        expwd: expwd,
                        csrf_token: window.glo_csrfToken
                    })
                });

                const resultat = await reponse.json();

                if (!reponse.ok || !resultat.success) {
                    throw new Error(resultat.message || 'Erreur lors de la création.');
                }

                afficherMessage(resultat.message, true);

                formUtilisateur.reset();

            } catch (erreur) {

                afficherMessage(erreur.message, false);

            } finally {

                btnCreer.disabled = false;
                btnCreer.textContent = 'Changer le mot de passe';

            }

        });

        function afficherMessage(texte, succes) {

            message.textContent = texte;
            message.className = succes ? 'succes' : 'erreur';
            message.style.display = 'block';

        }
    </script>

<!-- </body> -->
<!-- </html> -->
