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

    <link href="../css/find.css" rel="stylesheet" />
     <?php require_once  ROOT . "/php/fnfind.php" ?>


    <title>Recherche de membre</title>
</head>

<body class="listmembers_body">

    <div class="cadre">
        <form action="">
            <div class="cadre-intérieur">
                <div>
                    <label class="titre">Prénom</label>
                </div>
                <div>
                    <input class='textbox' id='fin-inputPrenom' tabindex='-1' type='text' name='prenom'>
                </div>
            </div>
            </br>
            <div class="cadre-intérieur">
                <div>
                    <label class="titre">Nom</label>
                </div>
                <div>
                    <input class='textbox' id='fin-inputNom' tabindex='-1' type='text' name='nom'>
                </div>
            </div>
            </br>
            <div class="cadre-intérieur">
                <div>
                    <label class="titre">Téléphone</label>
                </div>
                <div>
                    <input class='textbox' id='fin-inputTelephone' tabindex='-1' type='text' name='telephone' placeholder='01 23 45 67 89'>
                </div>
            </div>
            </br>
            <div class="cadre-intérieur">
                <div>
                    <label class="titre">Numéro de licence</label>
                </div>
                <div>
                    <input class='textbox' id='fin-inputLicence' tabindex='-1' type='text' name='licence'>
                </div>

                </br>
                <thead>
                    <!-- <tr> -->

                    <span class="Entprenom" scope="col">Nom</span>
                    <span class="Entnom" scope="col"></span>

                    <!-- </tr> -->
                </thead>

                <div id="fin-monTablo" class="TabloSearch">

                </div>

                <!-- bouton fermer -->
                <button class="Fipos1bt button" name="fdfermer" id="fin-fdfermer">Fermer</button>

        </form>
    </div>

    <script>
        fin_init_events();
    </script>
</body>