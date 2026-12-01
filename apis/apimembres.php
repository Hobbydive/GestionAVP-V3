<?php

declare(strict_types=1);

// =====================================================
// API DE CREATION DES UTILISATEURS
// =====================================================

require_once __DIR__ . '/../admin/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../admin/bdd.php';

header('Content-Type: application/json; charset=utf-8');

// -----------------------------------------------------
// REPONSE JSON
// -----------------------------------------------------

function retourJSON(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Validation souple des téléphones et normalisation des dates reçues du formulaire
function telephoneValide(string $telephone): bool
{
    if (trim($telephone) === '') return true;

    // Autorise les formats utilisés dans fnfiche.php : +33/01 23 45 67 89,
    // espaces, parenthèses, points, tirets et slash.
    if (!preg_match('/^[0-9+\/\s().-]+$/u', $telephone)) return false;

    $chiffres = preg_replace('/\D/', '', $telephone);
    return strlen($chiffres) >= 6 && strlen($chiffres) <= 15;
}

function dateFormulaireVersSQL(string $date): ?string
{
    $date = trim($date);
    if ($date === '') return '';

    foreach (['Y-m-d', 'd/m/Y'] as $format) {
        $dt = DateTime::createFromFormat('!' . $format, $date);
        $erreurs = DateTime::getLastErrors();
        if ($dt && ($erreurs === false || ($erreurs['warning_count'] === 0 && $erreurs['error_count'] === 0))
            && $dt->format($format) === $date && $dt <= new DateTime()) {
            return $dt->format('Y-m-d');
        }
    }
    return null;
}

// -----------------------------------------------------
// VERIFICATION DE LA SESSION
// -----------------------------------------------------

if (empty($_SESSION['user_id']) || empty($_SESSION['user_identifiant'])) {
    retourJSON([
        'success' => false,
        'message' => 'Vous devez être connecté.'
    ], 401);
}

// -----------------------------------------------------
// VERIFICATION DE LA METHODE
// -----------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    retourJSON([
        'success' => false,
        'message' => 'Méthode non autorisée.'
    ], 405);
}

// -----------------------------------------------------
// RECUPERATION DES DONNEES
// -----------------------------------------------------

$donnees = json_decode(file_get_contents('php://input'), true);

if (!is_array($donnees)) {
    retourJSON([
        'success' => false,
        'message' => 'Données invalides.'

    ], 400);
}


// ANNEE EN COURS
function annee_en_cours()
{
    $now = date("Y");
    $mois = date("m");
    if ($mois == "12") {
        $now++;
    }

    return $now;
}

$type = isset($_GET['type']) ? $_GET['type'] : 0;


if (!in_array($donnees['action'] ?? '', ['GET', 'SET', 'UPDATE', 'DELETE'], true)) {
    retourJSON([
        'success' => false,
        'message' => 'Action invalide.'
    ], 400);
}

// Modifications membres/photos réservées à ADMIN et GESTION
if (
    in_array($donnees['action'], ['SET', 'UPDATE', 'DELETE'], true)
    && !avp_has_role(['ADMIN', 'GESTION'])
) {
    retourJSON([
        'success' => false,
        'message' => 'Modification réservée à ADMIN et GESTION.'
    ], 403);
} else {
    // -----------------------------------------------------
    // VERIFICATION CSRF POUR LES ACTIONS MODIFICATRICES
    // -----------------------------------------------------

    if (in_array($donnees['action'], ['SET', 'UPDATE', 'DELETE'], true)) {

        $csrf_recu = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $csrf_session = $_SESSION['csrf_token'] ?? '';

        if (
            empty($csrf_session) ||
            empty($csrf_recu) ||
            !hash_equals($csrf_session, $csrf_recu)
        ) {
            retourJSON([
                'success' => false,
                'message' => 'Jeton de sécurité invalide.'
            ], 403);
        }
    }

    switch ($type) {

        // ***************************** Liste des courriels **************************************
        case 'email':

            // Extraction des courriels réservée à GESTION et ADMIN
            if (!avp_has_role(['ADMIN', 'GESTION'])) {
                retourJSON([
                    'success' => false,
                    'message' => 'Accès à la liste des courriels interdit.'
                ], 403);
            }

            if ($donnees['action'] !== 'GET') {
                retourJSON([
                    'success' => false,
                    'message' => 'Action GET attendue pour le type email.'
                ], 400);
            }

            $tous = !empty($donnees['tous']);
            $annuel = $tous || !empty($donnees['annuel']);
            $club = $tous || !empty($donnees['club']);

            // Tous = annuelle + club, jamais loisir.
            $types = [];
            if ($annuel) $types[] = 'annuelle';
            if ($club) $types[] = 'club';
            if (!$types) retourJSON([]);

            $placeholders = implode(',', array_fill(0, count($types), '?'));
            $requete = "SELECT DISTINCT ficourriel
                    FROM fiches
                    WHERE fitypelicence IN ($placeholders)
                      AND ficourriel IS NOT NULL
                      AND TRIM(ficourriel) <> ''
                    ORDER BY ficourriel";
            $stmt = $bdd->prepare($requete);
            $stmt->execute($types);
            retourJSON($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;


        // ***************************** Listes ***************************************************
        case 'listes':

            // Accès aux listes de membres réservé à GESTION et ADMIN
            if (!avp_has_role(['ADMIN', 'GESTION'])) {
                retourJSON([
                    'success' => false,
                    'message' => 'Accès aux listes de membres interdit.'
                ], 403);
            }

            if ($donnees['action'] !== 'GET') {
                retourJSON([
                    'success' => false,
                    'message' => 'Action non autorisée pour ce type.'
                ], 400);
            }

            $an  = $donnees['an'] ?? 0;
            $lic = $donnees['lic'] ?? 0;

            $annee = annee_en_cours();

            // -------------------------------------------------
            // VALIDATION DES PARAMETRES
            // -------------------------------------------------

            $anneesAutorisees = ['tous', 'an', 'anavant'];
            $licencesAutorisees = [
                'tous',
                'loisir',
                'club',
                'annuelle',
                'anetclub'
            ];

            if (
                !in_array((string)$an, $anneesAutorisees, true)
                && !is_numeric($an)
            ) {
                retourJSON([
                    'success' => false,
                    'message' => 'Année invalide.'
                ], 400);
            }

            // if (!in_array((string)$lic, $licencesAutorisees, true)) {
            //     retourJSON([
            //         'success' => false,
            //         'message' => 'Type de licence invalide.'
            //     ], 400);
            // }

            // -------------------------------------------------
            // CONSTRUCTION SECURISEE DE LA REQUETE
            // -------------------------------------------------

            $requete = "
        SELECT fiches.*, licences.*
        FROM fiches
        INNER JOIN licences
            ON fiches.fiid = licences.liid
    ";

            $conditions = [];
            $parametres = [];

            // -------------------------------------------------
            // FILTRE LICENCE
            // -------------------------------------------------

            if ($lic !== 'tous') {

                if ($lic === 'anetclub') {

                    $conditions[] = "
                fitypelicence IN ('annuelle', 'club')
            ";
                } else {

                    $conditions[] = "fitypelicence = :lic";
                    $parametres['lic'] = $lic;
                }
            }

            // -------------------------------------------------
            // FILTRE ANNEE
            // -------------------------------------------------

            if ($an !== 'tous') {

                if ($an === 'an') {

                    $conditions[] = "liannee = :annee";
                    $parametres['annee'] = $annee;
                } elseif ($an === 'anavant') {

                    $conditions[] = "liannee = :annee";
                    $parametres['annee'] = $annee - 1;
                } else {

                    $conditions[] = "liannee = :annee";
                    $parametres['annee'] = (int)$an;
                }
            }

            // -------------------------------------------------
            // AJOUT DES CONDITIONS
            // -------------------------------------------------

            if (!empty($conditions)) {

                $requete .= " WHERE " . implode(" AND ", $conditions);
            }

            $requete .= " ORDER BY finom";

            // -------------------------------------------------
            // EXECUTION
            // -------------------------------------------------

            $stmt = $bdd->prepare($requete);
            $stmt->execute($parametres);

            retourJSON($stmt->fetchAll(PDO::FETCH_ASSOC));

            break;

        // ************************* Fiches membres ***********************************************

        case 'fiche':

            if ($donnees['action'] === 'GET') {

                // Consultation des fiches réservée à GESTION et ADMIN
                if (!avp_has_role(['ADMIN', 'GESTION'])) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Accès aux fiches membres interdit.'
                    ], 403);
                }

                $id = $donnees['id'] ?? 0;

                if (!is_numeric($id) || $id <= 0) {

                    http_response_code(400);

                    echo json_encode([
                        'success' => false,
                        'message' => 'Identifiant invalide'
                    ]);

                    break;
                }

                $requete = "
        SELECT
            f.*,
            a.*,
            l.*
        FROM fiches f

        INNER JOIN adresses a
            ON f.adid = a.adid

        LEFT JOIN licences l
            ON f.fiid = l.liid

        WHERE f.fiid = :id
    ";

                $stmt = $bdd->prepare($requete);

                $stmt->execute([
                    'id' => $id
                ]);

                $data = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($data) {

                    echo json_encode([
                        'success' => true,
                        'data' => $data
                    ]);
                } else {

                    http_response_code(404);

                    echo json_encode([
                        'success' => false,
                        'message' => 'Fiche introuvable'
                    ]);
                }

                break;
            } // if fiche GET

            //------------
            if ($donnees['action'] === 'SET') {

                // Vérification des données de création
                $datas = $donnees['datas'] ?? null;

                if (!is_array($datas)) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Données de création invalides.'
                    ], 400);
                }

                // Vérification du nom et du prénom
                $finom = trim((string)($datas['finom'] ?? ''));
                $fiprenom = trim((string)($datas['fiprenom'] ?? ''));

                if ($finom === '' || $fiprenom === '') {
                    retourJSON([
                        'success' => false,
                        'message' => 'Le nom et le prénom sont obligatoires.'
                    ], 400);
                }

                // Vérification de l'adresse email
                $ficourriel = trim((string)($datas['ficourriel'] ?? ''));

                if ($ficourriel !== '' && !filter_var($ficourriel, FILTER_VALIDATE_EMAIL)) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Adresse email invalide.'
                    ], 400);
                }

                // Vérification des numéros de téléphone
                $fitel1 = trim((string)($datas['fitel1'] ?? ''));
                $fitel2 = trim((string)($datas['fitel2'] ?? ''));

                // foreach ([$fitel1, $fitel2] as $valeur) {
                //     if (!telephoneValide($valeur)) {
                //         retourJSON([
                //             'success' => false,
                //             'message' => 'Numéro de téléphone invalide.'
                //         ], 400);
                //     }
                // }

                // Vérification du checkbox fiecole
                $fiecole = filter_var(
                    $datas['ecole'] ?? $datas['fiecole'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if ($fiecole === false || !in_array($fiecole, [0, 1], true)) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Valeur fiecole invalide.'
                    ], 400);
                }

                // Vérification et normalisation de la date de naissance (fnfiche.php)
                $finaissance = trim((string)($datas['finaissance'] ?? ''));
                $dateSQL = dateFormulaireVersSQL($finaissance);
                // if ($dateSQL === null) {
                //     retourJSON(['success' => false, 'message' => 'Date de naissance invalide.'], 400);
                // }
                $finaissance = $dateSQL;

                // Vérification du genre
                $figenre = trim((string)($datas['figenre'] ?? ''));

                if (!in_array($figenre, ['M', 'F'], true)) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Genre invalide.'
                    ], 400);
                }

                // Vérification du niveau
                $finiveau = trim((string)($datas['finiveau'] ?? ''));

                if (strlen($finiveau) > 50) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Niveau de licence trop long.'
                    ], 400);
                }

                // Vérification du type de licence
                $filicence = trim((string)($datas['filicence'] ?? ''));

                //if ($filicence === '' || 
                if (strlen($filicence) > 50) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Type de licence invalide.'
                    ], 400);
                }

                // Vérification de la date de début
                $fidebut = trim((string)($datas['fidebut'] ?? ''));

                if ($fidebut !== '') {

                    $dateDebut = DateTime::createFromFormat('Y-m-d', $fidebut);

                    if (
                        !$dateDebut ||
                        $dateDebut->format('Y-m-d') !== $fidebut
                    ) {
                        retourJSON([
                            'success' => false,
                            'message' => 'Date de début invalide.'
                        ], 400);
                    }
                }

                // Vérification des champs d'adresse
                $adresse = [
                    'ville'    => ['max' => 100, 'label' => 'Ville'],
                    'cp'       => ['max' => 20,  'label' => 'Code postal'],
                    'no'       => ['max' => 20,  'label' => 'Numéro'],
                    'rue'      => ['max' => 150, 'label' => 'Rue'],
                    'oldcity'  => ['max' => 100, 'label' => 'Quartier']
                ];

                foreach ($adresse as $champ => $regle) {

                    $valeur = trim((string)($datas[$champ] ?? ''));

                    if (strlen($valeur) > $regle['max']) {
                        retourJSON([
                            'success' => false,
                            'message' => $regle['label'] . ' trop long.'
                        ], 400);
                    }
                }

                // Vérification du type de licence
                $fitypelicence = trim((string)($datas['fitypelicence'] ?? ''));

                // if ($fitypelicence === '' || 
                if (strlen($fitypelicence) > 50) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Type de licence invalide.'
                    ], 400);
                }

                if (strlen($ficourriel) > 254) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Adresse email trop longue.'
                    ], 400);
                }

                if (strlen($finom) > 100 || strlen($fiprenom) > 100) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Le nom ou le prénom est trop long.'
                    ], 400);
                }

                try {

                    // -------------------------------------------------
                    // VERIFICATION SI LE MEMBRE EXISTE DEJA
                    // -------------------------------------------------

                    $requete = $bdd->prepare("
            SELECT fiid
            FROM fiches
            WHERE UPPER(finom) = :finom
              AND UPPER(fiprenom) = :fiprenom
            LIMIT 1
        ");

                    $requete->execute([
                        'finom'    => strtoupper($finom),
                        'fiprenom' => strtoupper($fiprenom)
                    ]);

                    if ($requete->fetch(PDO::FETCH_ASSOC)) {

                        retourJSON([
                            'success' => false,
                            'message' => 'Ce membre existe déjà.'
                        ]);
                    }

                    // Nettoyage des données d'adresse
                    $ville    = trim((string)($datas['ville'] ?? ''));
                    $cp       = trim((string)($datas['cp'] ?? ''));
                    $numero    = trim((string)($datas['no'] ?? ''));
                    $rue      = trim((string)($datas['rue'] ?? ''));
                    $quartier = trim((string)($datas['oldcity'] ?? ''));

                    // -------------------------------------------------
                    // TRANSACTION
                    // -------------------------------------------------

                    $bdd->beginTransaction();

                    // -------------------------------------------------
                    // ATTRIBUTION DE L'ADID
                    // ADID N'EST PAS AUTO_INCREMENT
                    // -------------------------------------------------

                    $adid = (int)$bdd->query("
            SELECT COALESCE(MAX(adid), 0)
            FROM adresses
        ")->fetchColumn() + 1;

                    // -------------------------------------------------
                    // CREATION DE L'ADRESSE
                    // -------------------------------------------------

                    $requete = "
            INSERT INTO adresses
                (adid, adville, adcp, adno, adrue, adquartier)
            VALUES
                (:adid, :ville, :cp, :num, :rue, :quartier)
        ";

                    $stmt = $bdd->prepare($requete);

                    $stmt->execute([
                        'adid'      => $adid,
                        'ville'     => $ville,
                        'cp'        => $cp,
                        'num'       => $numero,
                        'rue'       => $rue,
                        'quartier'  => $quartier
                    ]);

                    // -------------------------------------------------
                    // CREATION DE LA FICHE
                    // FIID EST AUTO_INCREMENT
                    // -------------------------------------------------

                    $requete = "
            INSERT INTO fiches (
                finom,
                fiprenom,
                figenre,
                adid,
                fitel1,
                fitel2,
                ficourriel,
                finaissance,
                filicence,
                fidebut,
                fiphoto,
                fimembre,
                finiveau,
                fiecole,
                ficlub,
                fitypelicence
            )
            VALUES (
                :finom,
                :fiprenom,
                :figenre,
                :adid,
                :fitel1,
                :fitel2,
                :ficourriel,
                :finaissance,
                :filicence,
                :fidebut,
                :fiphoto,
                :fimembre,
                :finiveau,
                :fiecole,
                :ficlub,
                :fitypelicence
            )
        ";

                    $stmt = $bdd->prepare($requete);

                    $stmt->execute([
                        'finom'          => $finom,
                        'fiprenom'       => $fiprenom,
                        'figenre'        => $figenre,
                        'adid'           => $adid,
                        'fitel1'          => $fitel1,
                        'fitel2'          => $fitel2,
                        'ficourriel'      => $ficourriel,
                        'finaissance'     => $finaissance,
                        'filicence'       => $filicence,
                        'fidebut'         => $fidebut,
                        'fiphoto'         => '',
                        'fimembre'        => 'true',
                        'finiveau'        => $finiveau,
                        'fiecole'         => $fiecole,
                        'ficlub'          => 'True',
                        'fitypelicence'   => $fitypelicence
                    ]);

                    // Identifiant automatique de la fiche
                    $fiid = $bdd->lastInsertId();

                    // -------------------------------------------------
                    // VALIDATION
                    // -------------------------------------------------

                    $bdd->commit();

                    retourJSON([
                        'success' => true,
                        'message' => 'Fiche ajoutée avec succès.',
                        'id'      => $fiid
                    ]);
                } catch (Throwable $e) {

                    if ($bdd->inTransaction()) {
                        $bdd->rollBack();
                    }

                    error_log('API apimembres SET fiche : ' . $e->getMessage());

                    retourJSON([
                        'success' => false,
                        'message' => 'Erreur lors de la création de la fiche.'
                    ], 500);
                }
            }

            if ($donnees['action'] === 'UPDATE') {

                // Vérification des données et de l'identifiant de la fiche
                // Vérification des données et des champs obligatoires
                $champsObligatoires = [
                    'fiid',
                    'finom',
                    'fiprenom',
                    'figenre',
                    'adid',
                    // 'fitel1',
                    // 'fitel2',
                    // 'ficourriel',
                    'finaissance',
                    // 'filicence',
                    'fidebut',
                    'finiveau',
                    'fitypelicence'
                ];

                if (
                    !isset($donnees['data']) ||
                    !is_array($donnees['data'])
                ) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Données de fiche invalides.'
                    ], 400);
                }

                foreach ($champsObligatoires as $champ) {
                    if (!array_key_exists($champ, $donnees['data'])) {
                        retourJSON([
                            'success' => false,
                            'message' => 'Champ manquant : ' . $champ
                        ], 400);
                    }
                }



                // Vérification du nom et du prénom
                $finom = trim((string)$donnees['data']['finom']);
                $fiprenom = trim((string)$donnees['data']['fiprenom']);

                if (
                    $finom === '' ||
                    $fiprenom === '' ||
                    strlen($finom) > 100 ||
                    strlen($fiprenom) > 100
                ) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Nom ou prénom invalide.'
                    ], 400);
                }

                // Vérification du genre
                $figenre = trim((string)$donnees['data']['figenre']);

                if (!in_array($figenre, ['M', 'F'], true)) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Genre invalide.'
                    ], 400);
                }

                // Vérification et normalisation de la date de naissance (fnfiche.php)
                $finaissance = trim((string)$donnees['data']['finaissance']);
                $dateSQL = dateFormulaireVersSQL($finaissance);
                // if ($dateSQL === null) {
                //     retourJSON(['success' => false, 'message' => 'Date de naissance invalide.'], 400);
                // }
                $finaissance = $dateSQL;

                // Vérification des numéros de téléphone
                $fitel1 = trim((string)$donnees['data']['fitel1']);
                $fitel2 = trim((string)$donnees['data']['fitel2']);

                // foreach ([$fitel1, $fitel2] as $valeur) {
                //     if (!telephoneValide($valeur)) {
                //         retourJSON([
                //             'success' => false,
                //             'message' => 'Numéro de téléphone invalide.'
                //         ], 400);
                //     }
                // }

                // Vérification de l'adresse email
                $ficourriel = trim((string)$donnees['data']['ficourriel']);

                if (
                    ($ficourriel !== '' && !filter_var($ficourriel, FILTER_VALIDATE_EMAIL)) ||
                    strlen($ficourriel) > 254
                ) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Adresse email invalide.'
                    ], 400);
                }

                // Vérification du type de licence
                $fitypelicence = trim((string)$donnees['data']['fitypelicence']);

                // if ($fitypelicence === '' || 
                if (strlen($fitypelicence) > 50) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Type de licence invalide.'
                    ], 400);
                }

                // Vérification de la licence
                $filicence = trim((string)$donnees['data']['filicence']);

                // if ($filicence === '' || 
                if (strlen($filicence) > 50) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Licence invalide.'
                    ], 400);
                }

                // Vérification du niveau
                $finiveau = trim((string)$donnees['data']['finiveau']);

                if (strlen($finiveau) > 50) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Niveau de licence trop long.'
                    ], 400);
                }

                // Vérification de la date de début
                $fidebut = trim((string)$donnees['data']['fidebut']);

                if ($fidebut !== '') {
                    $dateDebut = DateTime::createFromFormat('Y-m-d', $fidebut);

                    if (
                        !$dateDebut ||
                        $dateDebut->format('Y-m-d') !== $fidebut
                    ) {
                        retourJSON([
                            'success' => false,
                            'message' => 'Date de début invalide.'
                        ], 400);
                    }
                }

                // Vérification du checkbox fiecole
                $fiecole = filter_var(
                    $donnees['data']['ecole'] ?? $donnees['data']['fiecole'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if ($fiecole === false || !in_array($fiecole, [0, 1], true)) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Valeur fiecole invalide.'
                    ], 400);
                }


                // Vérification de l'identifiant d'adresse
                $adid = filter_var(
                    $donnees['data']['adid'],
                    FILTER_VALIDATE_INT
                );

                if ($adid === false || $adid === null || $adid <= 0) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Identifiant d’adresse invalide.'
                    ], 400);
                }

                // Vérification de l'existence de l'adresse
                $stmtAd = $bdd->prepare("SELECT COUNT(*) FROM adresses WHERE adid = :adid");
                $stmtAd->execute(['adid' => $adid]);

                if ((int)$stmtAd->fetchColumn() === 0) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Adresse inexistante.'
                    ], 400);
                }

                // Vérification de l'identifiant de fiche
                $fiid = filter_var(
                    $donnees['data']['fiid'],
                    FILTER_VALIDATE_INT
                );

                if ($fiid === false || $fiid === null || $fiid <= 0) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Identifiant de fiche invalide.'
                    ], 400);
                }

                try {

                    // Vérification de l'existence de la fiche
                    $verifFiche = $bdd->prepare("SELECT COUNT(*) FROM fiches WHERE fiid = :fiid");
                    $verifFiche->execute(['fiid' => $fiid]);

                    if ((int)$verifFiche->fetchColumn() === 0) {
                        retourJSON([
                            'success' => false,
                            'message' => 'Fiche inexistante.'
                        ], 404);
                    }

                    $requete = "UPDATE fiches SET
                    finom = :finom,
                    fiprenom = :fiprenom,
                    figenre = :figenre,
                    adid = :adid,
                    fitel1 = :fitel1,
                    fitel2 = :fitel2,
                    ficourriel = :ficourriel,
                    finaissance = :finaissance,
                    filicence = :filicence,
                    fidebut = :fidebut,
                    fimembre = 'true',
                    fiecole = :fiecole,
                    finiveau = :finiveau,
                    ficlub = 'True',
                    fitypelicence = :fitypelicence
                WHERE fiid = :fiid";

                    $stmt = $bdd->prepare($requete);

                    $stmt->execute([
                        'finom' => $finom,
                        'fiprenom' => $fiprenom,
                        'figenre' => $figenre,
                        'adid' => $adid,
                        'fitel1' => $fitel1,
                        'fitel2' => $fitel2,
                        'ficourriel' => $ficourriel,
                        'finaissance' => $finaissance,
                        'filicence' => $filicence,
                        'fidebut' => $fidebut,
                        'fiecole' => $fiecole,
                        'finiveau' => $finiveau,
                        'fitypelicence' => $fitypelicence,
                        'fiid' => $fiid
                    ]);

                    retourJSON([
                        'success' => true,
                        'message' => 'Fiche mise à jour avec succès'
                    ]);
                } catch (Throwable $e) {

                    error_log('API apimembres UPDATE fiche : ' . $e->getMessage());

                    retourJSON([
                        'success' => false,
                        'message' => 'Erreur lors de la mise à jour de la fiche.'
                    ], 500);
                }
            } // if fiche UPDATE

            // ************************* recherche pilotes ************************************************
        case 'pilotes':

            if ($donnees['action'] !== 'GET') {
                http_response_code(400);
                retourJSON([
                    'success' => false,
                    'message' => 'Action non autorisée pour ce type.'
                ]);
                break;
            } else {

                $val = trim((string)($donnees['prenom'] ?? ''));

                if ($val === '' || strlen($val) > 100) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Prénom invalide.'
                    ], 400);
                }

                if (strlen($val) > 0) {
                    $requete = "SELECT fiprenom, finom, fiid, finiveau FROM fiches WHERE (fiprenom LIKE  :val ) AND 
            finiveau NOT IN ('Aucun', 'Brevet A1', 'Brevet A2')
            ORDER BY fiprenom";
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['val' => $val . '%']);
                    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);


                    if ($data) {

                        retourJSON([
                            'success' => true,
                            'data' => $data
                        ]);
                    }
                } else {

                    retourJSON([
                        'success' => false,
                        'message' => 'Pilote introuvable'
                    ]);
                }
                break;
            } // if pilotes GET




            // ******************************** type selon age ********************************************
        case 'typemembre':

            try {

                $annee = filter_var(
                    $donnees['id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if ($annee === false || $annee === null || $annee < 1900 || $annee > (int)date('Y')) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Année de naissance invalide.'
                    ], 400);
                }

                $requete = "SELECT * FROM catages WHERE annee = " . annee_en_cours();
                $cat = "";
                foreach ($bdd->query($requete) as $row) {

                    if ($annee < intval($row[9]) + 1) {
                        $cat = "Minime";
                    }
                    if ($annee < intval($row[7]) + 1) {
                        $cat = "Cadet";
                    }
                    if ($annee < intval($row[5]) + 1) {
                        $cat = "Junior";
                    }
                    if ($annee < intval($row[3]) + 1) {
                        $cat = "Sénior";
                    }
                    if ($annee < intval($row[1]) + 1) {
                        $cat = "Vétéran";
                    }
                }

                retourJSON([
                    'success' => true,
                    'data' => $cat
                ]);
                break;
            } catch (Throwable $e) {

                error_log('API apimembres typemembre : ' . $e->getMessage());

                retourJSON([
                    'success' => false,
                    'message' => 'Erreur lors du calcul de la catégorie.'
                ], 500);
            }
            // -------------------------------------------------------------------------------------------------------------------------------------------------------

        case 'photo':

            // Chargement des fonctions FTP sécurisées
            require_once __DIR__ . '/../php/fngestion-photos.php';

            $action = $donnees['action'] ?? '';

            // -------------------------------------------------
            // GET : récupérer le nom de la photo
            // -------------------------------------------------
            if ($action === 'GET') {

                $id = (int)($donnees['id'] ?? 0);

                if ($id <= 0) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Identifiant invalide.'
                    ], 400);
                }

                try {
                    $stmt = $bdd->prepare(
                        "SELECT fiphoto FROM fiches WHERE fiid = :id"
                    );
                    $stmt->execute(['id' => $id]);

                    $photo = $stmt->fetchColumn();

                    if ($photo === false) {
                        retourJSON([
                            'success' => false,
                            'message' => 'Fiche introuvable.'
                        ], 404);
                    }

                    retourJSON([
                        'success' => true,
                        'data' => $photo
                    ]);
                } catch (Throwable $e) {
                    error_log('API photo GET : ' . $e->getMessage());

                    retourJSON([
                        'success' => false,
                        'message' => 'Erreur lors de la récupération de la photo.'
                    ], 500);
                }
            }

            // -------------------------------------------------
            // SET / UPDATE : enregistrer le nom de la photo
            // sur une fiche existante
            // -------------------------------------------------
            if ($action === 'SET' || $action === 'UPDATE') {

                $id = (int)($donnees['id'] ?? 0);
                $photo = (string)($donnees['photo'] ?? '');

                if (
                    $id <= 0 ||
                    !preg_match(
                        '/^[A-Za-z0-9._-]{1,200}\.(jpg|jpeg|png|webp)$/i',
                        $photo
                    )
                ) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Identifiant ou nom de photo invalide.'
                    ], 400);
                }

                try {

                    $stmt = $bdd->prepare(
                        "UPDATE fiches
                 SET fiphoto = :photo
                 WHERE fiid = :id"
                    );

                    $stmt->execute([
                        'photo' => $photo,
                        'id' => $id
                    ]);

                    // Vérifier que la fiche existe
                    if ($stmt->rowCount() === 0) {

                        $verif = $bdd->prepare(
                            "SELECT fiid FROM fiches WHERE fiid = :id"
                        );
                        $verif->execute(['id' => $id]);

                        if (!$verif->fetchColumn()) {
                            retourJSON([
                                'success' => false,
                                'message' => 'Fiche introuvable.'
                            ], 404);
                        }
                    }

                    retourJSON([
                        'success' => true,
                        'message' => 'Photo enregistrée.',
                        'id' => $id
                    ]);
                } catch (Throwable $e) {

                    error_log('API photo UPDATE : ' . $e->getMessage());

                    retourJSON([
                        'success' => false,
                        'message' => 'Erreur lors de l’enregistrement de la photo.'
                    ], 500);
                }
            }

            // -------------------------------------------------
            // DELETE : supprimer la photo FTP et vider le champ
            // -------------------------------------------------
            if ($action === 'DELETE') {

                $id = (int)($donnees['id'] ?? 0);

                if ($id <= 0) {
                    retourJSON([
                        'success' => false,
                        'message' => 'Identifiant invalide.'
                    ], 400);
                }

                try {

                    // Récupération de la photo actuelle
                    $stmt = $bdd->prepare(
                        "SELECT fiphoto
                 FROM fiches
                 WHERE fiid = :id
                 LIMIT 1"
                    );

                    $stmt->execute(['id' => $id]);
                    $nomPhoto = $stmt->fetchColumn();

                    if ($nomPhoto === false) {
                        retourJSON([
                            'success' => false,
                            'message' => 'Fiche introuvable.'
                        ], 404);
                    }

                    // Suppression FTP si une photo existe
                    if ($nomPhoto !== '' && $nomPhoto !== null) {

                        if (!supprimerPhotoFTP((string)$nomPhoto)) {

                            retourJSON([
                                'success' => false,
                                'message' => 'La suppression de la photo a échoué.'
                            ], 500);
                        }
                    }

                    // Vider le champ dans la base
                    $stmt = $bdd->prepare(
                        "UPDATE fiches
                 SET fiphoto = ''
                 WHERE fiid = :id"
                    );

                    $stmt->execute(['id' => $id]);

                    retourJSON([
                        'success' => true,
                        'message' => 'Photo supprimée.',
                        'id' => $id
                    ]);
                } catch (Throwable $e) {

                    error_log('API photo DELETE : ' . $e->getMessage());

                    retourJSON([
                        'success' => false,
                        'message' => 'Erreur lors de la suppression de la photo.'
                    ], 500);
                }
            }

            retourJSON([
                'success' => false,
                'message' => 'Action photo non autorisée.'
            ], 400);

            break;

        default:
            retourJSON([
                'success' => false,
                'message' => 'Type de requête inconnu.'
            ], 400);
    }  // switch

}
