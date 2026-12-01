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
    <link href="../css/listeseances.css" rel="stylesheet" />
    <link href="../css/commonstyle.css" rel="stylesheet" />
    <?php require_once  ROOT . "/php/fnlisteseances.php" ?>
    <title></title>
</head>
<body id='body_fiche'>
    <form class="lse-fic-cadre">
               
        <fieldset class="lse-legend_licences">
            <legend>Sélection de la période</legend>
        <input type="date" name="lse-datedu" id="lse-datedu" class="lse-datedu">
        <label for="lse-datedu" class="lse-label_datedu">Séances du </label>
        <input type="date" name="lse-dateau" id="lse-dateau" class="lse-dateau">
        <label for="lse-dateau" class="lse-label_dateau">au</label>
        </fieldset>

        <div class="lse-Tablolistes">
        <table>
            <thead id="lse-entetes">
                <!-- <tr> -->
                    <!-- <th class='Entllnom' scope='col'>Nom</th>
                    <th class='Entllannee' scope='col'>Année licence</th>
                    <th class='Entlldate' scope='col'>Date</th>
                    <th class='EntllLicence' scope='col'>Licence</th> -->
                <!-- </tr> -->
            </thead>
            <tbody id='lse-monTablo'>
                
            </tbody>
        </table>
    </div>
    </form> 

    <button id='lse-btnclose' class="lse-btnclose button">Fermer</button>

<script defer>

lse_init_controls();
lse_init_events();

</script>   

</body>
</html>

