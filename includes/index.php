<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Vérification authentification
if (empty($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

// Initialisation du jeton CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Configuration
if (!defined('ROOT')) {
    require_once __DIR__ . '/../admin/config.php';
}

require_once ROOT . '/php/fnglobales.php';

$anneeControle = (int)annee_en_cours();

$verifierAnnee = (
    (int)($_SESSION['annee_verifiee'] ?? 0) !== $anneeControle
);
?>


<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="/css/commonstyle.css" rel="stylesheet" />
    <link href="/css/index.css" rel="stylesheet" />
    <link rel="stylesheet" href="../css/menu.css">
    <?php require_once __DIR__ . '/../admin/config.php'; ?>

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <title><?= NOM_APPLICATION ?> - Accueil</title>

    <?php if ($verifierAnnee): ?>

        <script>
            fetch('/apis/apimajannee.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                        'X-CSRF-Token': <?= json_encode($_SESSION['csrf_token']) ?>
                    },
                    body: new URLSearchParams({ action: 'CHECK' })
                })
                .then(response => response.json())
                .then(data => {
                    console.log('Vérification année :', data);
                })
                .catch(error => {
                    console.error('Erreur fetch :', error);
                });
        </script>

    <?php endif; ?>

</head>

<script>
    // document.addEventListener("visibilitychange", event => {
    //     if (document.visibilityState === "visible") {
    //         console.log("tab is active")
    //         document.location.reload(true);
    //     }
    // })
</script>

<body>

    <script>
    // Détection automatique : localhost ou serveur
    const SiteWeb = <?= json_encode(SiteWeb) ?>;
    const BASE_URL = SiteWeb;
    window.API_KEY = <?= json_encode(API_KEY) ?>;
    window.CSRF_TOKEN = <?= json_encode($_SESSION['csrf_token']) ?>;
</script>

    <?php
    if (APP_AVEC_MENU) {
        include $_SERVER['DOCUMENT_ROOT'] . '/includes/menu.php';

        $menu = isset($_GET['menu']) ? $_GET['menu'] : '0';
        $id = isset($_GET['id']) ? $_GET['id'] : '0';

        define('APP_ACCESS', true);

        switch ($menu) {
            case '1':
                include   ROOT . "/includes/fiche.php";
                break;
            case '2':
                include  ROOT . "/includes/find.php";
                break;
            case '3':
                include  ROOT . "/includes/listes.php";
                break;
            case '5':
                include  ROOT . "/includes/seance.php";
                break;
            case '7':
                include  ROOT . "/includes/listeseances.php";
                break;
            case '8':
                include  ROOT . "/includes/listeeleves.php";
                break;
            case '9':
                include  ROOT . "/includes/biplace.php";
                break;
            case '10':
                include  ROOT . "/includes/listebiplaces.php";
                break;
            case '11':
                include  ROOT . "/includes/statistiques.php";
                break;
            case '12':
                include  ROOT . "/includes/courriels.php";
                break;
            case '13':
                include  ROOT . "/includes/listevoiles.php";
                break;
            case '14':
                include  ROOT . "/includes/listemeteos.php";
                break;
            case '15':
                include  ROOT . "/includes/listesites.php";
                break;
            case '16':
                include  ROOT . "/includes/outilscatages.php";
                break;
            case '17':
                include  ROOT . "/includes/outilstarifs.php";
                break;
            case '18':
                include  ROOT . "/includes/listebrevets.php";
                break;
            case '19':
                include  ROOT . "/admin/changement-motdepasse.php";
                break;
            case '20':
                include ROOT . "/admin/utilisateurs.php";
                break;
            case '21':
                include  ROOT . "/includes/listeniveaux.php";
                break;
            case '22':
                include  ROOT . "/includes/profil.php";
                break;
        }
    }
    ?>

    <script src="/js/menu.js"></script>
    <?php include ROOT . '/includes/popup-global.php'; ?>

    <link rel="stylesheet" href="/css/popup.css">
    <script src="/js/popup.js"></script>

</body>

</html>

<?php
function annee_en_cours()
{
    $now = date("Y");
    $mois = date("m");
    if ($mois == "12") {
        $now++;
    }

    return $now;
}
?>