<?php
if (session_id() === "") { session_start(); }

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
    <link href="../css/statistiques.css" rel="stylesheet" />
    <?php require_once  ROOT . "/php/fnstatistiques.php" ?>

    <title>Document</title>
</head>
<body>
    <div class="sta-Cadre">
        <label class="sta-titre">Statistiques diverses</label>

        <fieldset class="sta-legend_statistiques">
            <legend>Sélection de la période</legend>
        <input type="radio" name="sta-N" id="sta-N-2" class="sta-N-2">
        <label for="sta-N-2" class="sta-lbN-2" id="sta-lbN-2">N-2</label>
        <input type="radio" name="sta-N" id="sta-N-1" class="sta-N-1">
        <label for="sta-N-1" class="sta-lbN-1" id="sta-lbN-1">N-1</label>
        <input type="radio" name="sta-N" id="sta-N" class="sta-N">
        <label for="sta-N" class="sta-lbN" id="sta-lbN">N</label>
        
        </fieldset>

        <table>
            <tbody id='sta-monTablo'>
                
            </tbody>
        </table>
        <button id="sta-close" class="sta-close">Fermer</button>

    </div>

<script>

sta_init_controls();
sta_init_events();

</script> 

</body>
</html>