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
    <link href="../css/listebrevets.css" rel="stylesheet" />
    <link href="../css/commonstyle.css" rel="stylesheet" />
    <?php require_once  ROOT . "/php/fnlistebrevets.php" ?>
    <title></title>
</head>
<body id='body_fiche'>
    <form class="lbe-fic-cadre">
         <label class="lbe-labeltitre">Liste des brevets obtenus</label>      

        <div class="lbe-Tablolistes">
        <table>
            <thead id="lbe-entetes">
                
            </thead>
            <tbody id='lbe-monTablo'>
                
            </tbody>
        </table>
    </div>
    </form> 

    <button id='lbe-btnclose' class="lbe-btnclose button">Fermer</button>
    
<script defer>

lbe_init_controls();
lbe_init_events();

</script>   

</body>
</html>

