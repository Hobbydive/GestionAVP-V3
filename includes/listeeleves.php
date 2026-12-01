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
    <link href="../css/listeeleves.css" rel="stylesheet" />
    <link href="../css/commonstyle.css" rel="stylesheet" />
    <?php require_once  ROOT . "/php/fnlisteeleves.php" ?>
    <title></title>
</head>
<body id='body_fiche'>
    <form class="lel-fic-cadre">
         <label class="lel-labeltitre">Liste des élèves en cours de formation</label>      

        <div class="lel-Tablolistes">
        <table>
            <thead id="lel-entetes">
                
            </thead>
            <tbody id='lel-monTablo'>
                
            </tbody>
        </table>
    </div>
    </form> 

    <button id='lel-btnclose' class="lel-btnclose button">Fermer</button>

<script defer>

lel_init_controls();
lel_init_events();

</script>   

</body>
</html>

