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
    <link href="../css/listebiplaces.css" rel="stylesheet" />
    <link href="../css/commonstyle.css" rel="stylesheet" />
    <?php require_once  ROOT . "/php/fnlistebiplaces.php" ?>
    <title></title>
</head>
<body id='body_fiche'>
    <form class="lbi-fic-cadre">
               
        <fieldset class="lbi-legend_licences">
            <legend>Sélection de la période</legend>
        <input type="date" name="lbi-datedu" id="lbi-datedu" class="lbi-datedu">
        <label for="lbi-datedu" class="lbi-label_datedu">Séances du </label>
        <input type="date" name="lbi-dateau" id="lbi-dateau" class="lbi-dateau">
        <label for="lbi-dateau" class="lbi-label_dateau">au</label>
        </fieldset>

        <div class="lbi-Tablolistes">
        <table>
            <thead id="lbi-entetes">
                <!-- <tr> -->
                    <!-- <th class='Entllnom' scope='col'>Nom</th>
                    <th class='Entllannee' scope='col'>Année licence</th>
                    <th class='Entlldate' scope='col'>Date</th>
                    <th class='EntllLicence' scope='col'>Licence</th> -->
                <!-- </tr> -->
            </thead>
            <tbody id='lbi-monTablo'>
                
            </tbody>
        </table>
    </div>
    </form> 

    <button id='lbi-btnclose' class="lbi-btnclose button">Fermer</button>

<script defer>

lbi_init_controls();
lbi_init_events();

</script>    

</body>
</html>

