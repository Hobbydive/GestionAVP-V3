<?php
if (session_id() === "") { session_start(); }

if (!defined('APP_ACCESS')) {
    header('Location: /includes/logout.php');
    exit;
}
?>
 
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
   
    <?php require_once  ROOT . "/php/fnoutilstarifs.php" ?>

    <link href="../css/outilstarifs.css" rel="stylesheet" />

    <title>Outils</title>

</head>
<body>
<div class="cadreOutilsTarifs newcolor">

<label class="ota-lbtitre">Tarifs licences et club</label>

<div class='ota-ligne1'>
<label class='ota-pos1'>Licence Minime / Cadet</label>
<input type='text' id='ota-lmc'  class='ota-pos4' >
<label class='ota-pos5'>€</label>
</div>

<div class='ota-ligne2'>
<label class='ota-pos1'>Licence Junior</label>
<input type='text' id='ota-lj'  class='ota-pos4' >
<label class='ota-pos5'>€</label>
</div>

<div class='ota-ligne3'>
<label class='ota-pos1' >Licence Sénior / Vétéran</label>
<input type='text' id='ota-lsv'  class='ota-pos4' >
<label class='ota-pos5' >€</label>
</div>

<div class='ota-ligne4'>
<label class='ota-pos1'>Licence initiation</label>
<input type='text' id='ota-li'  class='ota-pos4'>
<label class='ota-pos5'>€</label>
</div>

<div class='ota-ligne5'>
<label class='ota-pos1'>Licence tandem</label>
<input type='text' id='oti-lt'  class='ota-pos4'>
<label class='ota-pos5'>€</label>
</div>


<div class='ota-ligne6'>
<label class='ota-pos1'>Adhésion club minime / cadet</label>
<input type='text' id='oti-acmc'  class='ota-pos4' >
<label class='ota-pos5'>€</label>
</div>

<div class='ota-ligne7'>
<label class='ota-pos1'>Adhésion club autres</label>
<input type='text' id='oti-aca'  class='ota-pos4'>
<label class='ota-pos5'>€</label>
</div>

<button class='button ota-Fipos1' id='ota-btnmodifier'>Modifier les tarifs</button>
<button class="ota-btnclose button" id="ota-btnclose">Fermer</button>
</div>

<script defer>

ota_init_tarifs();
ota_init_events();

</script>

</body>
