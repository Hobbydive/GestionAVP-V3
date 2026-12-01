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



    <?php require_once  ROOT . "/admin/bdd.php"; ?>
    <?php require_once  ROOT . "/php/fnbiplace.php" ?>

    <link href="../css/biplace.css" rel="stylesheet" />

    <title>Biplaces</title>
</head>

<body>

    <div class="cadrebiplace newcolor">
        <div>
           
            <!-- // passager -->
            <label class='labelpassager'>Passager</label>

            <input class='tbpassager' id='bip-inputPassager' type='text' name='passager'>

                <div>
                    <table>
                        <tbody class='TabloPassagers' id='bip-TabloPassagers'>

                            <!-- <tr > -->
                                <!-- liste des passagers   id='bip-passagerafter'  -->
                            <!-- </tr> -->

                        </tbody>
                    </table>
                </div>

                <!-- // licence -->
                <label class='labellicence'>Licence</label>
                <input class='tblicence' id='bip-inputLicence' type='text' name='passager'>

                <!-- // pilote -->

                <label class='labelpilote'>Pilote</label>
                <select class='cbopilote' name='pilote' id='bip-pilote'>

                </select>

                <!-- // voile -->
                <label class='labelvoile'>Voile</label>
                <select class='cbovoile' name='voile' id='bip-voile'>

                </select>

                <!-- // météo -->
                <label class='labelmeteo'>Météo</label>
                <select class='cbometeo' name='meteo' id='bip-meteo'>
        
                </select>

                <!-- // date du vol -->
                <label class='labeldatebi'>Date</label>
                <input class='tbdate' id='bip-inputDate' type='date' name=datevol>

                <!-- // lieux -->
                <label class='labellieux'>Lieux</label>
                <select class='cbolieux' name='lieux' id='bip-lieux'>
                    
                </select>

                <!-- // type de biplace -->


                <label class='labeltype'>Type de biplace</label>
                <input class='rddecouverte' name='rdbi' type='radio' id='bip-decouverte' value='Découverte'>
                <label class='rddecouverte leftlbdec' for='decouverte'>Découverte</label><br>
                <input class='rdpeda' name='rdbi' type='radio' id='bip-pedagogique' value='Pédagogique'>
                <label class='rdpeda leftlbpeda' for='pedagogique'>Pédagogique</label><br>
                <input class='rdqbi' name='rdbi' type='radio' id='bip-qbi' value='Q BI'>
                <label class='rdqbi leftlbqbi' for='qbi'>Q Bi</label><br>

                <!-- //montant payé -->
                <label class='labelmontant'>Montant payé</label>
                <input class='tbmontant' id='bip-inputMontant' type='text'>

                <!-- //durée de vol -->
                <label class='labelduree'>Durée du vol (minutes)</label>
                <input class='tbduree' id='bip-inputDuree' type='text'>

                <!-- //boutons -->
                <button class='btnajout button' id='bip-btnajout'>Ajouter</button>
                <!-- onclick='addnewbi();' -->
                <button class='btnmodif button' id='bip-btnmodif'>Modifier</button>
                <!-- onclick='updtbi();' -->
                <button class='btndelete button' id='bip-btndelete'>Supprimer</button>
                <!-- onclick='deletebi(" .$id .");' -->
                <button class='btnclose button' id='bip-btnclose'>Fermer</button>


        </div>


    </div>
    </div>

<script>

bip_init_controls();
bip_init_events();

</script>

</body>

</html>