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
    <link href="../css/listevoiles.css" rel="stylesheet" />
    <link href="../css/commonstyle.css" rel="stylesheet" />
    <?php //require_once  ROOT . "/admin/config.php" ?>
    <?php require_once  ROOT . "/php/fnlistevoiles.php" ?>
    
    <title>Document</title>
</head>

<body id='body_fiche'>

    <div class="lvo-fic-cadre">

        <label class="lvo-titre">Liste des voiles biplaces</label>

        <fieldset class="lvo-legend_addvoile">
            <legend>Ajouter une voile</legend>
            <label class="lvo-nom">Modèle</label>
            <input type="text" id="lvo-addvoile" class="lvo-addvoile">
            <label class="lvo-pos">Position</label>
            <input type="text" id="lvo-posvoile" class="lvo-posvoile">
            <button class="lvo-btnaddvoile" id="lvo-btnaddvoile">Ajouter</button>
        </fieldset>

        <table>
            <tbody id='lvo-monTablo'>

            </tbody>
        </table>
    </div>

    <button id='lvo-btnclose' class="lvo-btnclose button">Fermer</button>

    <script defer>
        lvo_init_voiles();
        lvo_init_events();
    </script>

</body>

</html>