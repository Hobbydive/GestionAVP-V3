<?php
declare(strict_types=1);

// =====================================================
// GESTION DES UTILISATEURS
// =====================================================

require_once __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!defined('APP_ACCESS')) {
    header('Location: /includes/logout.php');
    exit;
}

// Contrôle réservé à l'administrateur
require_once __DIR__ . '/../includes/permissions.php';
avp_require_role('ADMIN');

require_once __DIR__ . '/../php/fnglobales.php';
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestion des utilisateurs - Gestion AVP</title>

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
            width: 100%;
            max-width: 650px;
            margin: 35px auto;
            padding: 30px;
            background-color: #549ac9;
            border-radius: 12px;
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
            height: 45px;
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
</head>

<body>

    <main class="utilisateurs-container">

        <h1 class="utilisateurs-titre">
            <i class="fa-solid fa-user-plus"></i>
            Création d'un utilisateur
        </h1>

        <p class="utilisateurs-description">
            Créez un nouveau compte Gestion AVP.
            Un email sera envoyé à l'utilisateur afin qu'il puisse définir son mot de passe.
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
                    autocomplete="username"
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

            <div class="boutons">

                <button
                    type="submit"
                    class="btn btn-creer"
                    id="btnCreer">
                    Créer le compte
                </button>

                <button
                    type="button"
                    class="btn btn-retour"
                    onclick="location.href='../includes/index.php?menu=0'">
                    Retour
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

            if (!username || !email) {
                afficherMessage('Veuillez renseigner tous les champs.', false);
                return;
            }

            btnCreer.disabled = true;
            btnCreer.textContent = 'Création en cours...';

            try {

                if (typeof window.glo_csrfToken !== 'string' || !window.glo_csrfToken) {
                    throw new Error('Jeton de sécurité absent. Rechargez la page.');
                }

                const reponse = await fetch('/apis/apiutilisateurs.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'CREATE',
                        username: username,
                        email: email,
                        csrf_token: window.glo_csrfToken
                    })
                });

                let resultat;
                try {
                    resultat = await reponse.json();
                } catch (parseErreur) {
                    throw new Error('Réponse serveur invalide. Vérifiez le serveur et réessayez.');
                }

                if (!reponse.ok || !resultat || resultat.success !== true) {
                    throw new Error(resultat?.message || 'Erreur lors de la création.');
                }

                afficherMessage(resultat.message || 'Compte créé avec succès.', true);
                formUtilisateur.reset();

            } catch (erreur) {

                afficherMessage(erreur instanceof Error ? erreur.message : 'Une erreur est survenue.', false);

            } finally {

                btnCreer.disabled = false;
                btnCreer.textContent = 'Créer le compte';

            }

        });

        function afficherMessage(texte, succes) {

            message.textContent = texte;
            message.className = succes ? 'succes' : 'erreur';
            message.style.display = 'block';

        }
    </script>

</body>
</html>
