<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="../css/licence.css" rel="stylesheet" />
<link href="../css/commonstyle.css" rel="stylesheet" />
<?php 
// require_once __DIR__ . "/../admin/config.php";
require_once  __DIR__ . "/../php/fnlicence.php" 
?>



    <title>Document</title>
</head>

<body>

<input type='hidden' id='lic-ffpvalue'>
<input type='hidden' id='lic-clubvalue'>
<input type="hidden" id='lic-anneemembre'>
<input type="hidden" id='lic-typelicence'>

<!-- <div class="form-container"> -->
    
<div class="form-container" id='lic-tablolicence'>
    <!-- onload='type_lic_change($annee);' -->
<h1 id='lic-titrenom' class='titrenom'></h1>

<label class='lb1'>Numéro de licence</label>
<input class='input1' type='text' id='lic-numerodelicence' >

<label class='lb2'>Date</label>
<input class='input2' id='lic-licencedate' type='date'  >

<label class='lb3'>Montant FFP</label>
<input class='input3' id='lic-ffp' type='text'>
<!-- onkeyup='calcule();' -->

<label class='lb4'>Montant club</label>
<input class='input4' id='lic-club' type='text'>
 <!-- onkeyup='calcule();' -->

<label class='lb5'>Contribution <br>volontaire</label>
<input class='input5' id='lic-cv' type='text'>
 <!-- onkeyup='calcule();' -->

<!-- $total = intval($FFP) + intval($club); -->

<label class='lb6'>TOTAL</label>
<input class='input6' type='text' id='lic-total' >

<div class='rdannuelle' id='lic-rdannuelle'>
    <!-- onchange='type_lic_change(" . $annee . ");' -->
<input id='lic-rdannuel' type='radio' name = 'houf'  value = 'annuelle' ><label for='annuelle'>Licence annuelle</label><br>
<input id='lic-rdclub' type='radio' name = 'houf' value = 'club'><label for='club'>Cotisation club seule</label><br>
<input id='lic-rdloisir' type='radio' name = 'houf' value = 'loisir'><label for='loisir'>Licence loisir</label>
</div>

<div class='rdreglement'>
<input id='lic-rdespeces' class='m40' type='radio' name = 'tpe'  value = 'Espèces' checked><label for='annuelle'>Espèces</label>
<input id='lic-rdcheque'  class='m40' type='radio' name = 'tpe' value = 'Chèque' ><label for='club'>Chèque</label>
<input id='lic-rdvirement'  class='m40' type='radio' name = 'tpe' value = 'virement' ><label for='loisir'>Virement</label>
</div>

<button class='btn1' id='lic-btnvalider'>Valider</button>
<!-- onclick='valider();' -->
<button class='btn2' id='lic-closeBtn' >Annuler</button>
 <!-- onclick='closeLicence()' -->

</div>

<script defer>
lic_init_datasmembre();
</script>


</body>
</html>