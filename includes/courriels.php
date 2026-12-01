<?php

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
    <link href="../css/courriels.css" rel="stylesheet" />
    <?php require_once  ROOT . "/php/fncourriels.php" ?>

    <title>Document</title>
</head>
<body>
    <div class="cou-Cadre">
        <label class="cou-titre">Copies de courriels</label>

        <fieldset class="cou-legend_emails">
            <legend>Sélection</legend>
        <input type="checkbox" name="cou-tous" id="cou-tous" class="cou-tous">
        <label for="cou-tous" class="cou-label_tous">Tous &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</label>
        <input type="checkbox" name="cou-annuel" id="cou-annuel" class="cou-annuel">
        <label for="cou-annuel" class="cou-label_annuel">Licences annuelles &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</label>
        <input type="checkbox" name="cou-club" id="cou-club" class="cou-club">
        <label for="cou-club" class="cou-label_club">Club seul &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</label>
        <label class="cou-nb-courriels" id="cou-nb-courriels">Nb courriels</label>
        </fieldset>

        <label for="cou-separateur" class="cou-label_separateur">Séparateur entre courriels</label>
        <input type="text" name="cou-separateur" id="cou-separateur" class="cou-separateur" maxlength="1">

        <label for="cou-paquets" class="cou-label-paquets">courriels maxi par paquet</label>
        <input type="number" name="cou-paquets" id="cou-paquets" class="cou-paquets">
        <input type="checkbox" name="cou-unpaquet" id="cou-unpaquet" class="cou-unpaquet">
        <label for="cou-unpaquet" class="cou-label-unpaquet">Totalité des courriels en une fois</label>

        <button id="cou-btncopie" class="cou-btncopie button"></button>
        <button id="cou-btnclose" class="cou-btnclose button">Fermer</button>

    </div>

<script defer>

cou_init_controls();
cou_init_events();

</script> 

</body>
</html>