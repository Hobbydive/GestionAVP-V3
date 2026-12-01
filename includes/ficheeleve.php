<?php
if (session_id() === "") {
    session_start();
}

if (!defined('APP_ACCESS')) {
    // header('Location: /login.php');
    // exit;
}
?>

<?php
require_once __DIR__ . "/../admin/config.php" ;
require_once  ROOT . "/php/fnficheeleve.php" 
?>
<script>
    window.API_KEY = <?= json_encode(API_KEY) ?>;
    window.CSRF_TOKEN = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;
</script>
<?php 
require_once  ROOT . "/php/fnficheeleve.php" ;
?>
<link href="../css/ficheeleve.css" rel="stylesheet" />

<div class="form-container newcolor" id='cadreEleve'>

    <label id='fel-typedeleve' style='display:none'></label>

    <!-- nom de l'élève -->
    <label class='labelnomeleve' id='fel-nomeleve'></label>

    <!-- numéro de licence  -->
    <label class='labelnolicence'>Numéro de licence</label>
    <input class='inputnolicence' type='text' id='fel-numerodelicence' value=''>

    <!-- date de début de formation -->
    <label class='labeldatedebut'>Date de début de formation</label>
    <input class='inputdatedebut' type='date' id='fel-datedebut' value=''>

    <!-- Qualification  -->
    <label class="labelniveauactuel">Qualification</label>

    <select class='inputniveauactuel' id='fel-niveauactuel' value=''>
    </select>

    <!-- niveau visé  -->
    <label class="labelniveauvise">Niveau visé</label>
    <select class="inputniveauvise" id="fel-niveauvise">
    </select>

    <!-- date obtention -->
    <label for="chkdateobtention" class="labeldateobtention">Date d'obtention</label>
    <input class="chkdateobtention" type="checkbox" id="fel-chkdateobtention" />
    <input class="inputdateobtention" type="date" id="fel-dateobtention">

    <!-- abandon formation -->
    <label for="chkabandon" class="labelabandon">Abandon de la formation</label>
    <input class="chkabandon" type="checkbox" id="fel-chkabandon" />

    <!-- nombre de vols -->
    <label class="labelnbvols" id="fel-labelnbvols">Nombre de vol : </label>

    <span class='Entdatevol' scope="col">Date</span>
    <span class="Entnbvols" scope="col">Nb vols</span>
    <span class="Enttype" scope="col"></span>

    <!-- Tableau des vols -->
    <div class="TabloVolsEleve">
        <table>
            <thead>
                <tr>

                </tr>
            </thead>
            <tbody id='fel-TabloVols'>
                <!-- lignes des vols -->

            </tbody>
        </table>
    </div>
    <!-- boutons de bas de page -->
    <button class="btnValiderEtape button" id="fel-btnValiderEtape">Valider une étape de formation</button>
    <!-- onclick="new_diplome('etape');" -->

    <button class='btnValider button' id='fel-btnValider'>Valider</button>
    <!-- onclick='saveeleve(" .$id .");' -->
    <button class="btnclose button" id="fel-btnClose">Fermer</button>

</div>

<script defer>
    fel_init_controls();
    fel_init_events();
</script>

</div>