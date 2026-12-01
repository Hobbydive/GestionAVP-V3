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
    
    <?php require_once  ROOT . "/php/fnoutilscatages.php" ?>

    <link href="../css/outilscatages.css" rel="stylesheet" />

    <title>Outils</title>

</head>
<body>

<div class="cadreOutilsCatages newcolor">

<label class="oca-lbtitre">Catégories d'âges des membres</label>

<div class='oca-ligne1'>
<label class='oca-pos1'>Vétéran</label>
<input type='text' id='oca-veteran1'  class='oca-pos2' >
<label class='oca-pos01'>et avant</label>
</div>

<div class='oca-ligne2'>
<label class='oca-pos1'>Sénior</label>
<input type='text' id='oca-senior1'  class='oca-pos2' >
<label class='oca-pos3'>à</label>
<input type='text' id='oca-senior2'  class='oca-pos4' >
</div>

<div class='oca-ligne3'>
<label class='oca-pos1' >Junior</label>
<input type='text' id='oca-junior1'  class='oca-pos2' >
<label class='oca-pos3' >à</label>
<input type='text' id='oca-junior2'  class='oca-pos4' >
</div>

<div class='oca-ligne4'>
<label class='oca-pos1'>Cadet</label>
<input type='text' id='oca-cadet1'  class='oca-pos2' >
<label class='oca-pos3'>à</label>
<input type='text' id='oca-cadet2'  class='oca-pos4' >
</div>

<div class='oca-ligne5'>
<label class='oca-pos1'>Minime</label>
<input type='text' id='oca-minime1'  class='oca-pos2' >
<label class='oca-pos3'>à</label>
<input type='text' id='oca-minime2'  class='oca-pos4' >
</div>

<button class='button oca-Fipos1' id='oca-btnmodifier'>Modifier les catégories d'âges</button>
<button class="oca-btnclose button" id="oca-btnclose">Fermer</button>

<script defer>

oca_init_tarifs();
oca_init_events();

</script>

</body>
