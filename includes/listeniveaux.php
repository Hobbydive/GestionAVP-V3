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
    <link href="../css/listeniveaux.css" rel="stylesheet" />
    <link href="../css/commonstyle.css" rel="stylesheet" />
    <?php require_once  ROOT . "/php/fnlisteniveaux.php" ?>
    <title>Document</title>
</head>

<body id='body_fiche'>

    <div class="lni-fic-cadre">

        <label class="lni-titre">Liste des niveaux</label>

        <fieldset class="lni-legend_addniveaux">
            <legend>Ajouter un niveau</legend>
            <label class="lni-nom">Nom</label>
            <input type="text" id="lni-addniveaux" class="lni-addniveaux">
            <label class="lni-pos">Position</label>
            <input type="text" id="lni-posniveaux" class="lni-posniveaux">
            <label class="lni-bip">Biplaceur</label>
            <input type="checkbox" id="lni-chkbip" class="lni-chkbip">
            <label class="lni-ens">Enseignant</label>
            <input type="checkbox" id="lni-chkens" class="lni-chkens">
            <button class="lni-btnaddniveaux" id="lni-btnaddniveaux">Ajouter</button>
        </fieldset>

        <label class="lni-biplaceur">Biplaceur</label>
        <label class="lni-enseignant">Enseignant</label>

        <table>
            <tbody id='lni-monTablo'>

            </tbody>
        </table>
    </div>

    <button id='lni-btnclose' class="lni-btnclose button">Fermer</button>

    <script defer>
        lni_init_niveauxs();
        lni_init_events();
    </script>

</body>

</html>