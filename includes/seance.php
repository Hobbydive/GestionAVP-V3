<?php
if (session_id() === "") {
    session_start();
}

if (!defined('APP_ACCESS')) {
    header('Location: /includes/logout.php');
    exit;
}
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <?php require_once  ROOT . "/php/fnseance.php" ?>
    <link href="../css/seances.css" rel="stylesheet" />

    <title>Séance école</title>
</head>

<body>

    <input class='btnsaveseance button' type='button' name='saveseance' id='sea-saveseance'>
    <input class='btndeleteseance button' type='button' name='deleteseance' id='sea-deleteseance' value="❌ Supprimer cette séance">

    <div class='cadreseance'>
    <div>

    <label class='labeldate' id='sea-labeldate'></label>
    
    <label id='sea-dateactuelle' style='display:none'></label>
    
    <input type=button class='btnprevious' id='sea-btndimavant' value='dimanche précédent' >

    <label class='labelotherdate'>Autre date</label>
    <input class='autredate' id='sea-autredate' type='date' >


    </div>

    <!-- ------------------------ Nombre de vols --------------------------- -->

    <div id='synthese_vols'>
            <label class='volseleves' id='volE'></label>
            <label class='volspilotes' id='volP'></label>
    </div>

    <!-- ----------------------- Zone lieux ----------------------- -->
    <div>

    <label class='lieux'>Lieu</label>

    <select class='cbollieux' name='Lieux' id='sea-typeLieux' >
       
    <option selected disabled></option>

    </select>
    

    <div class='TabloLieux'>
    <table>
    <tbody id='lxoptafter'>

    </tbody>
    </table>
    </div>
    </div>

    <!-- ----------------------- Zone moniteurs ----------------------- -->

    <div>

    <label class='moniteurs'>Moniteurs</label>

    <select class='cbomoniteurs' name='Moniteurs' id='Moniteurs' >
        
    <option selected disabled></option>

    </select>
    
    <div class='TabloMoniteurs'>
    <table>
    <tbody id='mooptafter'>

    </tbody>
    </table>
    </div>
    </div>

    <!-- ----------------------- Zone météo ----------------------- -->
    <div>

    <label class='meteo'>Météo</label>

    <select class='cbolmeteo' name='Lieux' id='Meteo' >
        
    <option selected disabled></option>

    </select>

    <div class='TabloMeteo'>
    <table>
    <tbody  id='meoptafter'>

    </tbody>
    </table>
    </div>

    </div>

    <!-- ----------------------- Zone programme ----------------------- -->

    <div>
    <label class='programme'>Programme</label>
    <input type='text' id='pgm' class='TabloProgramme' name='programme' value=''>

    </div>

    <!-- ----------------------- Zone élèves / pilotes  ----------------------- -->
    <!-- ----------------------- Zone élèves ----------------------- -->
    <div>
    <label class='eleves'>Élèves</label>

    <select class='cboeleves' name='' id='eleves'>

    <option selected disabled></option>

    </select>

    <label class='labelnbve'>Nb vols</label>
    <input class='nbvoleleve' id='nbvoleleve' type='text'>

    <input class='btnaddeleve' type='button' name='addeleve' id='addeleve' value='Ajouter un élève'>

    <label class='Entnomeleve' scope='col'>Nom élève</label>
    <label class='Entobjeleve' scope='col'>Objectif</label>
    <label class='Entnbvolseleve' scope='col'>Nb</label>
    <label class='Entelevefin' scope='col'></label>

    <div class='TabloEleves'>
    <table>
    <tbody id='eloptafter'>

    </tbody>
    </table>
    </div>
    </div>

    <!-- ----------------------- Zone pilotes ----------------------- -->

    <div>

    <div class='Cbopilote' id='cbopilote'>
         <!-- onclick='addPilote();' -->
    <table>
    <tbody id='piloptafter'>

    </tbody>
    </table>

    </div>

    <label class='pilotes'>Moniteurs / pilotes</label>
    <label id='prenompil' class='labelpp'>Prénom</label>
    <input class='prenompilote' type='text' name='prenompilote' id='prenompilote'>

    <ul id='lista'></ul>

    <input class='btnaddpilote' type='button' name='addpilote' id='sea-addeleve' value='Ajouter un pilote / vol'>

    <label class='labelnbv'>nb vols</label>
    <input class='volspilote' type='text' name='volspilote' id='volspilote' >

    <label class='Entnompilote' scope='col'>Nom pilote</label>
    <label class='Entnbvolspilotes' scope='col'>Nb</label>

    <div>
    <table>
    <tbody id='selpioptafter' class='TabloPilotes'>

    </tbody>
    </table>

    <input type="button" class="sea-btnclose button" value="Fermer" id="sea-btnclose">
    </div>
    </div>

    </div>
    
<?php    

$id = isset ( $_GET['id'] ) ? $_GET['id'] : 0;

if ($id == 0)    {       // nouvelle seance

?>
<script defer>

sea_init_seance('NEW');
sea_init_events('NEW');

</script>
<?php

}
else
{       // membre déjà enregistré

?>
<script>

sea_init_seance('OLD');
sea_init_events('OLD');

</script>
<?php

}


?>
 
</body>

</html>

