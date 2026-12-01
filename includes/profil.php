<?php

declare(strict_types=1);

// Si la session n'est pas déjà ouverte par l'application
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// BDD
require_once ROOT . "/admin/bdd.php";

// --------------------------------------------------
// Vérifier l'utilisateur connecté
// --------------------------------------------------

$userId = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;

if (!$userId) {
    die("Utilisateur non connecté.");
}

$userId = (int)$userId;

// --------------------------------------------------
// CSRF
// --------------------------------------------------

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$typeMessage = "";

// --------------------------------------------------
// Récupérer le profil
// --------------------------------------------------

$requete = "SELECT id, username, email
             FROM users
             WHERE id = :id";

$stmt = $bdd->prepare($requete);
$stmt->execute(['id' => $userId]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Utilisateur introuvable.");
}

// --------------------------------------------------
// Traitement formulaire
// --------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {

        $message = "Erreur de sécurité.";
        $typeMessage = "erreur";

    } else {

        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($username === '' || $email === '') {

            $message = "Tous les champs sont obligatoires.";
            $typeMessage = "erreur";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $message = "Adresse mail invalide.";
            $typeMessage = "erreur";

        } else {

            try {

                // Vérifier l'unicité du username
                $requete = "SELECT id
                            FROM users
                            WHERE username = :username
                            AND id <> :id";

                $stmt = $bdd->prepare($requete);
                $stmt->execute([
                    'username' => $username,
                    'id' => $userId
                ]);

                if ($stmt->fetch()) {

                    $message = "Cet identifiant est déjà utilisé.";
                    $typeMessage = "erreur";

                } else {

                    // Vérifier l'unicité de l'adresse mail
                    $requete = "SELECT id
                                FROM users
                                WHERE email = :email
                                AND id <> :id";

                    $stmt = $bdd->prepare($requete);
                    $stmt->execute([
                        'email' => $email,
                        'id' => $userId
                    ]);

                    if ($stmt->fetch()) {

                        $message = "Cette adresse mail est déjà utilisée.";
                        $typeMessage = "erreur";

                    } else {

                        // Mise à jour du profil
                        $requete = "UPDATE users
                                    SET username = :username,
                                        email = :email
                                    WHERE id = :id";

                        $stmt = $bdd->prepare($requete);

                        $stmt->execute([
                            'username' => $username,
                            'email' => $email,
                            'id' => $userId
                        ]);

                        $message = "Profil mis à jour avec succès.";
                        $typeMessage = "succes";

                        // Mise à jour de l'affichage
                        $user['username'] = $username;
                        $user['email'] = $email;
                    }
                }

            } catch (PDOException $e) {

                $message = "Erreur lors de la mise à jour.";
                $typeMessage = "erreur";

                error_log($e->getMessage());
            }
        }
    }
}
?>

<link href="/css/profil.css" rel="stylesheet" />

<div class="profil-container">

    <div class="profil-panel">

        <h2>Mon profil</h2>

        <p class="profil-intro">
            Modifier votre identifiant et votre adresse mail.
        </p>

        <?php if ($message !== ''): ?>

            <div class="profil-message <?= htmlspecialchars($typeMessage) ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <form id="profil-form" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="profil-field">

                <label for="profil-username">
                    Identifiant
                </label>

                <input
                    type="text"
                    id="profil-username"
                    name="username"
                    value="<?= htmlspecialchars($user['username']) ?>"
                    required
                    maxlength="100">

            </div>

            <div class="profil-field">

                <label for="profil-email">
                    Adresse mail
                </label>

                <input
                    type="email"
                    id="profil-email"
                    name="email"
                    value="<?= htmlspecialchars($user['email']) ?>"
                    required
                    maxlength="255">

            </div>

            <div class="profil-buttons">

                <button type="submit" id="profil-btnsave">
                    Enregistrer
                </button>

            </div>

        </form>

    </div>

</div>

<script src="/php/fnprofil.php"></script>
