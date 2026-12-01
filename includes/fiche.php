<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!defined('APP_ACCESS')) {
    header('Location: /includes/logout.php');
    exit;
}

// Chargement des configurations et fonctions
require_once __DIR__ . '/../admin/config.php';
require_once __DIR__ . '/../admin/bdd.php';
require_once __DIR__ . '/../php/fngestion-photos.php';

// ----------------------------------------------------
// TRAITEMENT SECURISE DE L'UPLOAD PHOTO
// ----------------------------------------------------

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_FILES['myfile']) &&
    $_FILES['myfile']['error'] !== UPLOAD_ERR_NO_FILE
) {

    // Diagnostic explicite des erreurs de réception PHP
    $upload = $_FILES['myfile'];
    $uploadError = (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($uploadError !== UPLOAD_ERR_OK) {
        $messagesUpload = [
            UPLOAD_ERR_INI_SIZE   => 'Fichier trop volumineux (limite PHP upload_max_filesize).',
            UPLOAD_ERR_FORM_SIZE  => 'Fichier trop volumineux (limite du formulaire).',
            UPLOAD_ERR_PARTIAL    => 'La réception du fichier est incomplète.',
            UPLOAD_ERR_NO_FILE    => 'Aucun fichier reçu.',
            UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire PHP manquant.',
            UPLOAD_ERR_CANT_WRITE => 'PHP ne peut pas écrire le fichier temporaire.',
            UPLOAD_ERR_EXTENSION  => 'Une extension PHP a interrompu le transfert.',
        ];

        $messageUpload = $messagesUpload[$uploadError] ?? 'Erreur inconnue de réception du fichier.';
        error_log('UPLOAD PHOTO - Erreur PHP ' . $uploadError . ' - ' . $messageUpload);
        exit('Erreur lors de la réception de la photo : ' . $messageUpload);
    }

    // Log diagnostic non sensible pour distinguer réception et traitement FTP
    error_log(
        'UPLOAD PHOTO - Réception OK - taille : ' . (int)($upload['size'] ?? 0) .
        ' - type déclaré : ' . (string)($upload['type'] ?? '')
    );

    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    // Vérification de l'identifiant
    if ($id <= 0) {
        exit("Identifiant membre invalide.");
    }

    try {

        // Récupération de l'ancienne photo
        $requete = $bdd->prepare(
            "SELECT fiphoto FROM fiches WHERE fiid = :id"
        );

        $requete->execute(['id' => $id]);
        $anciennePhoto = $requete->fetchColumn();

        if ($anciennePhoto === false) {
            exit("Membre introuvable.");
        }

        // Envoi sécurisé de la nouvelle photo sur FTP
        $nouvellePhoto = enregistrerPhotoFTP($upload);

        if ($nouvellePhoto === false) {
            error_log(
                'UPLOAD PHOTO - enregistrerPhotoFTP a renvoyé false - ID : ' . $id .
                ' - taille : ' . (int)($upload['size'] ?? 0) .
                ' - MIME déclaré : ' . (string)($upload['type'] ?? '')
            );
            exit("Erreur : photo invalide ou transfert FTP impossible. La réception PHP était correcte ; voir le journal PHP pour le détail.");
        }

        // Mise à jour de la base de données
        $requete = $bdd->prepare(
            "UPDATE fiches SET fiphoto = :photo WHERE fiid = :id"
        );

        $requete->execute([
    'photo' => $nouvellePhoto,
    'id' => $id
]);

$nbModifications = $requete->rowCount();

// Vérification immédiate de la valeur en base
$verif = $bdd->prepare(
    "SELECT fiphoto FROM fiches WHERE fiid = :id"
);

$verif->execute(['id' => $id]);

$photoEnBase = $verif->fetchColumn();

error_log(
    "UPLOAD PHOTO VERIFICATION - ID : " . $id .
    " - ATTENDU : " . $nouvellePhoto .
    " - EN BASE : " . $photoEnBase .
    " - ROWCOUNT : " . $nbModifications
);

error_log(
    "UPLOAD PHOTO - ID : " . $id .
    " - NOM : " . $nouvellePhoto .
    " - ROWCOUNT : " . $nbModifications
);

        // Suppression de l'ancienne photo après mise à jour
        if (
            $anciennePhoto !== '' &&
            $anciennePhoto !== false &&
            $anciennePhoto !== $nouvellePhoto
        ) {
            supprimerPhotoFTP($anciennePhoto);
        }

        // Retour à la fiche
        $menu = isset($_GET['menu']) ? (int)$_GET['menu'] : 1;

        $urlRetour = '/includes/index.php?menu=' . $menu .
    '&id=' . $id .
    '&upload=ok&file=' . rawurlencode($nouvellePhoto);

echo '<script>';
echo 'window.location.href = ' . json_encode(
    $urlRetour,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) . ';';
echo '</script>';

exit;

    } catch (Throwable $e) {

        error_log("Erreur upload photo : " . $e->getMessage());

        exit("Erreur lors de l'enregistrement de la photo.");
    }
}



?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="../css/fiche.css" rel="stylesheet" />
    <link href="../css/ficheeleve.css" rel="stylesheet" />
    <link href="../css/adresses.css" rel="stylesheet" />
    <link href="../css/commonstyle.css" rel="stylesheet" />
    <?php 
    require_once  ROOT. "/php/fnfiche.php";
    require_once  ROOT . "/admin/bdd.php";
    require_once  ROOT . "/php/fngestion-photos.php";
    ?>
    

    <title></title>
</head>

<body id='body_fiche'>

<?php

?>

<!-- Type de licence -->
    <form class="fic-cadre" method='POST' enctype='multipart/form-data' id='fic-form_file' name='fic-mon_formulaire'>
        <div>
            <label class="fic-titre" style='left:-5px'>Type de licence</label>

            <select class='fic-selectlicence' name='typeLicence' id='fic-typeLce'>
                <option value='annuelle'>Annuelle</option>
                <option value='loisir'>Loisir</option>
                <option value='club'>Club seul</option>
            </select>
        </div>

<!-- Photo du membre -->
                <button type="button" class="fic-btndelphoto" id="btndelphoto" >❌</button>
                <!-- onclick="supprimephoto();" -->

                <!-- <input style='display:none' type='file'  name='myfile' id='myfile' accept='image/*'> -->
                 
                <input style='display:none' class='impfilename' type='file' onchange='valide_fichier();' name='myfile' id='myfile' accept='image/*'>

                <input style='display:none' class='bouton' type='submit' value='Valider' id='bouton_submit'>
            
                <img id="fic-photo_membre" class="fic-photo" style = 'object-fit: cover'>
                <label id='fic-labelfilephoto'></label>

</form>
<!-- Nom, Prénom et Genre -->

         <div class="fic-cadre-intérieur">
            <div>
                <label class="fic-titre fic-top75" id='fic-lbprenom'>Prénom</label>
            </div>
            <div>
                <input class='fic-textbox fic-top75' id='fic-inputPrenom' type='text' name='prenom' onfocusout='upper(this);'>
            </div>
        </div>
        <br>
        <div class="fic-cadre-intérieur">
            <div>
                <label class="fic-titre fic-top105" id='lbnom'>Nom</label>
            </div>
            <div>
                <input class='fic-textbox fic-top105' id='fic-inputNom' type='text' name='nom' onfocusout='upper(this);'>
            </div>
        </div>
       
        <div class="fic-cadre-intérieur">
            <label class="fic-titre fic-top135" id='fic-lbgenre'>Genre</label>
            <div class="fic-enligne">
                <div class="fic-posradio1 fic-top135">
                    <input id='fic-inputLicenceM' type='radio' name='houf'><label for='masculin'>masculin</label>
                    <input id='fic-inputLicenceF' type='radio' name='houf'><label for='feminin'>féminin</label>
                </div>
            </div>
        </div>

<!-- Adresse -->

        <?php include  ROOT . "/includes/myadress.php"; ?>

        <div class="fic-cadre-intérieur">
            <div class="fic-enligne">
                <label class="fic-titre fic-top240" id='fic-lbadresse'>Adresse</label>
                <div>
                    <input class='fic-textboxCP' id='fic-inputCP' type='text' name='cp' >
                    <input class='fic-textboxVille' id='fic-inputVille' type='text' name='ville'>
                </div>
            </div>

            <div class="fic-enligne">
                <input class='fic-textboxNo' id='fic-inputNo' type='text' name='no'>
                <input class='fic-textboxRue' id='fic-inputRue' type='text' name='rue'>
            </div>

            <div class="fic-enligne">
                <input class='fic-textboxCommune' id='fic-inputCommune' type='text' name='commune'>
            </div>
        </div>

<!-- Téléphone -->

        <div class="fic-cadre-intérieur">
            <div>
                <label class="fic-titreTél">Téléphone</label>
            </div>
            <div>

                <?php

                echo "<select class='fic-indicatif' name='indicatif' id='fic-indicatif'>";
                echo "<option value='+33' >FR +33</option>";
                echo "<option value='+41' >CH +41</option>";
                echo "<option value='+32' >BE +32</option>";
                echo "</select>";

                echo "<input class='fic-textboxTel1' id='fic-inputTel1' type='text' placeholder='0123456789' name = 'Tel1' >";
                echo "<input class='fic-textboxTel2' id='fic-inputTel2' type='text' name = 'Tel2' >";
                ?>
            </div>
        </div>

<!-- Courriel -->

        <div>
            <label class="fic-titreEmail">Courriel</label>
        </div>
        <div>
            <input class='fic-textboxEmail' id='fic-inputEmail' type='text' name='email'>
        </div>

        <!-- Date de naissance -->

        <div>
            <label class="fic-titreNaissance" id='fic-lbnaissance'>Date de naissance</label>
        </div>
        <div>
            <input class='fic-textboxNaissance' placeholder='jjmmaaaa' id='fic-inputNaissance' type='text' name='naissance'>
        </div>

<!-- Licence -->

        <div>
            <label class="fic-titreNoLicence">Numéro de licence</label>
            <input class='fic-textboxNoLicence' id='fic-inputLicence' type='text' name='nolicence'>
            <button id='fic-btnlicence' z-index=30 class='fic-btnLicence'>Nouvelle licence</button>

<!-- Ecole -->

            <label class="fic-inscritEcole">Inscription en école</label>
            <input class='fic-chkEcole' id='fic-chkEcole' type='checkbox' name='chkecole'>
    <button class='fic-btnEcole button' id='fic-btnEcole' name="fic-btnEcole">Fiche élève</button>

<!-- Niveau -->
            <label class="fic-titreNiveauActu">Qualification</label>

            <span id='fic-selNiveau'>
            <select class="fic-cboNiveau" id="fic-cboNiveau">

            </select>
            </span>

<!-- Date d'inscription -->

            <label class="fic-inscription" id='fic-lbdebut'>Date d'inscription</label>
            <input class='fic-dateInscrit' id='fic-dtInscrit' type='date' name='dtinscription'>
        
<!-- Boutons bas de page -->

        <input type="button" class='fic-btnRecUpt' id='fic-btnRecUpt' value="Modifier">
        <input type="button" class="fic-btnClose" name="fic-fermer" id="fic-fifermer" value="Fermer">
        <div id="contenu"></div>
              

<?php

    $id = isset($_GET['id']) ? $_GET['id'] : 0;
    if ($id == 0) { 
        echo "<label style='display:none' id = 'myadid'></label>";
        echo "<label style='display:none' id = 'myid'>" . $id . "</label>";
    }
 
?>
<script>

    const id = <?php echo $id; ?>;
    fic_init_selectniveaux();
    fic_init_events(id);

</script>

</body>

</html>