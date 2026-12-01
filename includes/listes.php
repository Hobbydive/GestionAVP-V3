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
    <link href="../css/listes.css" rel="stylesheet" />
    <link href="../css/commonstyle.css" rel="stylesheet" />
    <?php require_once  ROOT . "/php/fnlistes.php" ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
  
    <title>Document</title>
</head>
<body id='body_fiche'>

    <form class="lis-fic-cadre">
        <fieldset class="lis-legend_licences">
            <legend>Type de licences</legend>
        <input type="radio" name="lis-rdLicences" id="lis-rdtous" class="lis-rdtous">
        <label for="lis-rdtous" class="lis-label_tous">Tous</label>
        <input type="radio" name="lis-rdLicences" id="lis-rdloisir" class="lis-rdloisir">
        <label for="lis-rdloisir" class="lis-label_loisir">Loisirs</label>
        <input type="radio" name="lis-rdLicences" id="lis-rdclub" class="lis-rdclub">
        <label for="lis-rdclub" class="lis-label_club">Club</label>
        <input type="radio" name="lis-rdLicences" id="lis-rdannuelle" class="lis-rdannuelle">
        <label for="lis-rdannuelle" class="lis-label_annuelle">Annuelles</label>
        <input type="radio" name="lis-rdLicences" id="lis-rdan_club" class="lis-rdan_club">
        <label for="lis-rdan_club" class="lis-label_an_club">Annuelles et club</label>
        </fieldset>

        <fieldset class="lis-legend_annees">
            <legend>Années</legend>
        <input type="radio" name="lis-rdAnnees" id="lis-rdtoutes" class="lis-rdtoutes">
        <label for="lis-rdtoutes" class="lis-label_toutes">Toutes</label>
        <input type="radio" name="lis-rdAnnees" id="lis-rdannee" class="lis-rdannee">
        <label for="lis-rdannee" class="lis-label_annee" id='lis-label_annee'>AN</label>
        <input type="radio" name="lis-rdAnnees" id="lis-rdannee-1" class="lis-rdannee-1">
        <label for="lis-rdannee-1" class="lis-label_annee-1" id='lis-label_annee-1'>N-1</label>
        </fieldset>

        <label class="lis-nbdefiches" id="lis-nbdefiches"></label>

        <div class="lis-Tablolistes">
        <table>
            <thead id="lis-entetes">
                <!-- <tr> -->
                    <!-- <th class='Entllnom' scope='col'>Nom</th>
                    <th class='Entllannee' scope='col'>Année licence</th>
                    <th class='Entlldate' scope='col'>Date</th>
                    <th class='EntllLicence' scope='col'>Licence</th> -->
                <!-- </tr> -->
            </thead>
            <tbody id='lis-monTablo'>
                
            </tbody>
        </table>
    </div>
    </form>

    <div id="menuclicdroit">
         <!-- class="lis-tabloclic"> -->
                   
    </div>

    <button id='lis-btnclose' class="lic-btnclose button">Fermer</button>
    
   <script defer>

lis_init_controls();
lis_init_events();

</script>

</body>
</html>