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
    <link href="../css/listemeteos.css" rel="stylesheet" />
    <link href="../css/commonstyle.css" rel="stylesheet" />
    <?php require_once  ROOT . "/php/fnlistemeteos.php" ?>
    <title>Document</title>
</head>

<body id='body_fiche'>

    <div class="lme-fic-cadre">

        <label class="lme-titre">Liste des types météos</label>

        <fieldset class="lme-legend_addmeteo">
            <legend>Ajouter une météo</legend>
            <label class="lme-nom">Désignation</label>
            <input type="text" id="lme-addmeteo" class="lme-addmeteo">
            <label class="lme-pos">Position</label>
            <input type="text" id="lme-posmeteo" class="lme-posmeteo">
            <button class="lme-btnaddmeteo" id="lme-btnaddmeteo">Ajouter</button>
        </fieldset>

        <table>
            <tbody id='lme-monTablo'>

            </tbody>
        </table>
    </div>

    <button id='lme-btnclose' class="lme-btnclose button">Fermer</button>

    <script defer>
        lme_init_meteo();
        lme_init_events();
    </script>

</body>

</html>