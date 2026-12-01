<?php
if (session_id() === "") {
    session_start();
}

if (!defined('APP_ACCESS')) {
    header('Location: /includes/logout.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="../css/listesites.css" rel="stylesheet" />
    <link href="../css/commonstyle.css" rel="stylesheet" />
    <?php require_once  ROOT . "/php/fnlistesites.php" ?>
    <title>Document</title>
</head>

<body id='body_fiche'>

    <div class="lsi-fic-cadre">

        <label class="lsi-titre">Liste des sites</label>

        <fieldset class="lsi-legend_addsite">
            <legend>Ajouter un site</legend>
            <label class="lsi-nom">Nom</label>
            <input type="text" id="lsi-addsite" class="lsi-addsite">
            <label class="lsi-pos">Position</label>
            <input type="text" id="lsi-possite" class="lsi-possite">
            <button class="lsi-btnaddsite" id="lsi-btnaddsite">Ajouter</button>
        </fieldset>

        <table>
            <tbody id='lsi-monTablo'>

            </tbody>
        </table>
    </div>

    <button id='lsi-btnclose' class="lsi-btnclose button">Fermer</button>

    <script defer>
        lsi_init_sites();
        lsi_init_events();
    </script>

</body>

</html>