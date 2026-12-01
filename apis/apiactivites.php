<?php

declare(strict_types=1);

// =====================================================
// API DE CREATION DES UTILISATEURS
// =====================================================

require_once __DIR__ . '/../admin/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../admin/bdd.php';
require_once __DIR__ . '/../includes/permissions.php';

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

    if (!isset($donnees['action']) || !in_array($donnees['action'], ['GET', 'SET', 'UPDATE', 'DELETE'], true)) {
    http_response_code(400);
    exit(json_encode(['ok' => false]));
} else {

    // -----------------------------------------------------
    // VERIFICATION DES AUTORISATIONS
    // -----------------------------------------------------

    if (in_array($donnees['action'], ['SET', 'UPDATE', 'DELETE'], true)) {

        if (!avp_has_role('GESTION') && !avp_has_role('ADMIN')) {
            retourJSON([
                'success' => false,
                'message' => 'Vous n’avez pas l’autorisation de modifier ces données.'
            ], 403);
        }
    }

    // -----------------------------------------------------
    // VERIFICATION CSRF POUR LES ACTIONS DE MODIFICATION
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

        // -----------------------------------------------------------------------------------------------
        //

        case 'listebiplaces':

            if ($donnees['action'] !== 'GET') {
                http_response_code(400);
                retourJSON([
                    'success' => false,
                    'message' => 'Action non autorisée pour ce type.'
                ]);
                break;
            }

            $du = $donnees['du'] ?? null;
            $au = $donnees['au'] ?? null;

            if (!isset($du) || !isset($au)) {
                http_response_code(400);
                retourJSON([
                    'success' => false,
                    'message' => 'Dates invalides',
                    'du' => $du,
                    'au' => $au
                ]);
                break;
            }

            $requete = "SELECT * FROM biplaces WHERE bidate BETWEEN :du AND :au ORDER BY bidate DESC";
            $stmt = $bdd->prepare($requete);
            $stmt->execute(['du' => $du, 'au' => $au]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);


            retourJSON([
                'success' => true,
                'message' => 'Liste biplaces envoyée',
                'intervalle' => $du . ' - ' . $au,
                'data' => $data
            ]);

            break;



        // ************************* Liste séances ************************************************
        case 'listeseances':


            $du = $donnees['du'] ?? null;
            $au = $donnees['au'] ?? null;
            if (!isset($du) || !isset($au)) {
                http_response_code(400);
                retourJSON([
                    'success' => false,
                    'message' => 'Dates invalides',
                    'du' => $du,
                    'au' => $au
                ]);
                break;
            }

            $requete = "SELECT * FROM seances WHERE seDate BETWEEN :du AND :au ORDER BY sedate DESC";
            $stmt = $bdd->prepare($requete);
            $stmt->execute(['du' => $du, 'au' => $au]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            retourJSON($data);
            break;


        // ************************* Liste eleves ************************************************
        case 'listeeleves':

            if ($donnees['action'] === 'GET') {

                $requete = "SELECT fiches.*, eleve.* FROM eleve 
        INNER JOIN fiches ON fiches.fiid = eleve.fiid WHERE fiEcole = true ORDER BY fiches.finom";

                $stmt = $bdd->query($requete);
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

                retourJSON($data);
                break;
            }


            // ************************* ecole ************************************************
        case 'ecole':

            if ($donnees['action'] === 'GET') {
                $id = $donnees['id'] ?? 0;
                if ($id != 0) {
                    $requete = "SELECT fiches.*, eleve.* FROM fiches INNER JOIN eleve ON fiches.fiid = eleve.fiid WHERE fiches.fiid = :id";

                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['id' => $id]);
                    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    retourJSON($data);
                    break;
                } else {
                    $requete = "SELECT fiches.*, eleve.* FROM fiches INNER JOIN eleve ON fiches.fiid = eleve.fiid WHERE fiEcole = true ORDER BY fiches.finom";
                    $stmt = $bdd->query($requete);
                    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    retourJSON($data);
                    break;
                }
            }

            // *********************************************** élève ************************************************

        case 'eleve':

            if ($donnees['action'] === 'GET') {

                if (!isset($donnees['id'])) {
                    retourJSON(['error' => 'ID manquant']);
                    break;
                }

                $id = $donnees['id'] ?? 0;
                try {
                    if ($id != 0) {
                        $requete = "SELECT fiches.*, eleve.* FROM fiches INNER JOIN eleve ON fiches.fiid = eleve.fiid WHERE fiches.fiid = :id";
                        $stmt = $bdd->prepare($requete);
                        $stmt->execute(['id' => $id]);
                        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        retourJSON($data);
                        break;
                    }
                } catch (Exception $e) {
                    retourJSON(['error' => $e->getMessage()]);
                }
            } // if eleve GET


            if ($donnees['action'] === 'SET') {

                try {
                    $id = $donnees['data']['id'] ?? 0;
                    $requete = "SELECT COUNT(*) FROM eleve WHERE fiid = :id";


                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['id' => $id]);
                    $count = $stmt->fetchColumn();

                    if ($donnees['data']['chkabandon'] === false) {  // abandon
                        if ($count == 0) {

                            // enregistrer nouvel eleve
                            $requete = "INSERT INTO eleve (fiid, eldebut, elniveauvise, elfini, eldateobtention) VALUES
                                    (:id, :eldebut, :elniveauvise, :elfini, :eldateobtention)";
                            $stmt = $bdd->prepare($requete);
                            $stmt->execute([
                                'id' => $id,
                                'eldebut' => $donnees['data']['datedebut'],
                                'elniveauvise' => $donnees['data']['nivvise'],
                                'elfini' => 'false',
                                'eldateobtention' => $donnees['data']['dateobt']
                            ]);
                            // retourJSON([
                            //     'id' => $id,
                            //     'datedebut' => $donnees['data']['datedebut'],
                            //     'nivvise' => $donnees['data']['nivvise'],
                            //     'fini' => $donnees['data']['fini'],
                            //     'dateobt' => $donnees['data']['dateobt']
                            // ]);
                            // return;

                            // cocher case école dans fiches
                            $requete = "UPDATE fiches SET fiecole = 1 WHERE fiid = :id";
                            $stmt = $bdd->prepare($requete);
                            $stmt->execute(['id' => $id]);

                            retourJSON(['status' => 'success']);
                            return;
                        }
                        retourJSON(['status' => 'error', 'message' => 'Élève déjà existant']);
                        return;
                    }
                } catch (Exception $e) {
                    retourJSON(['error' => $e->getMessage()]);
                }
            } // if eleve SET

            if ($donnees['action'] === 'DELETE') {
                $id = $donnees['fiid'] ?? 0;
                if ($id != 0) {
                    $requete = "DELETE FROM eleve WHERE fiid = :id";
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['id' => $id]);

                    retourJSON(['status' => 'success']);
                    break;
                } else {
                    retourJSON(['status' => 'error', 'message' => 'ID non fourni']);
                    break;
                }
            } // if eleve DELETE


            // ***************************** Listes ***************************************************
        case 'listebrevets':

            if ($donnees['action'] === 'GET') {
                $requete = "SELECT fiches.*, brevets.* FROM fiches INNER JOIN brevets ON fiches.fiid = brevets.brideleve  ORDER BY fiches.finom ASC, brevets.brdatefin ASC";

                $stmt = $bdd->query($requete);
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                retourJSON($data);

                break;
            } // if listebrevets GET

            if ($donnees['action'] === 'DELETE') {
                $id = $donnees['id'] ?? 0;
                if ($id != 0) {
                    $requete = "DELETE FROM brevets WHERE brid = :id";
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['id' => $id]);

                    retourJSON(['status' => 'success']);
                    break;
                } else {
                    retourJSON(['status' => 'error', 'message' => 'ID non fourni']);
                    break;
                }
            } // if listebrevets DELETE

            // ************************* Liste moniteurs ************************************************
        case 'biplaceurs':

            if ($donnees['action'] === 'GET') {

                $requete = "
    SELECT fiches.finom, fiches.fiprenom, fiches.finiveau
    FROM fiches
    INNER JOIN niveaux ON niveaux.ninom = fiches.finiveau
    WHERE niveaux.nibiplaceur = 1

    UNION

    SELECT fiches.finom, fiches.fiprenom, eleve.elniveauvise
    FROM fiches
    INNER JOIN eleve ON fiches.fiid = eleve.fiid
    INNER JOIN niveaux ON niveaux.ninom = eleve.elniveauvise
    WHERE niveaux.nibiplaceur = 1
";


                $stmt = $bdd->query($requete);
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

                retourJSON($data);
                break;
            } // if biplaceur GET

            // ---------------------------------------------------------------------------------------------
            //

        case 'biplace':

    // ======================= GET =======================
    if ($donnees['action'] === 'GET') {

        try {

            $id = (int)($donnees['id'] ?? 0);

            $requete = "SELECT * FROM biplaces WHERE biid = :id";
            $stmt = $bdd->prepare($requete);
            $stmt->execute(['id' => $id]);

            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            retourJSON([
                'success' => true,
                'data' => $data ?: null
            ]);

        } catch (Throwable $e) {

            error_log('Erreur GET biplace : ' . $e->getMessage());

            retourJSON([
                'success' => false,
                'message' => 'Erreur lors de la récupération du biplace.'
            ], 500);
        }
    }


    // ======================= SET =======================
    if ($donnees['action'] === 'SET') {

        $data = $donnees['data'] ?? [];

        $requete = "INSERT INTO biplaces 
        (binom, bilicence, bipilote, bidate, bimeteo, bisite, bitype, binbvols, bimontant, bivoile, bidureevol)
        VALUES 
        (:binom, :bilicence, :bipilote, :bidate, :bimeteo, :bisite, :bitype, :binbvols, :bimontant, :bivoile, :biduree)";

        try {

            $stmt = $bdd->prepare($requete);

            $stmt->execute([
                'binom'      => $data['binom'] ?? '',
                'bilicence'  => $data['bilicence'] ?? '',
                'bipilote'   => $data['bipilote'] ?? '',
                'bidate'     => $data['bidate'] ?? '',
                'bimeteo'    => $data['bimeteo'] ?? '',
                'bisite'     => $data['bisite'] ?? '',
                'bitype'     => $data['bitype'] ?? '',
                'binbvols'   => $data['binbvols'] ?? 0,
                'bimontant'  => $data['bimontant'] ?? 0,
                'bivoile'     => $data['bivoile'] ?? '',
                'biduree'     => $data['biduree'] ?? ''
            ]);

            $idmax = $bdd->lastInsertId();

            retourJSON([
                'success' => true,
                'id' => $idmax
            ]);

        } catch (Throwable $e) {

            error_log('Erreur SET biplace : ' . $e->getMessage());

            retourJSON([
                'success' => false,
                'message' => 'Erreur lors de l’enregistrement du biplace.'
            ], 500);
        }
    }


    // ======================= UPDATE =======================
    if ($donnees['action'] === 'UPDATE') {

        $data = $donnees['data'] ?? [];
        $id = (int)($donnees['id'] ?? 0);

        if ($id <= 0) {
            retourJSON([
                'success' => false,
                'message' => 'ID non fourni'
            ], 400);
        }

        $requete = "UPDATE biplaces SET 
            binom = :binom,
            bilicence = :bilicence,
            bipilote = :bipilote,
            bidate = :bidate,
            bimeteo = :bimeteo,
            bisite = :bisite,
            bitype = :bitype,
            binbvols = :binbvols,
            bimontant = :bimontant,
            bivoile = :bivoile,
            bidureevol = :biduree
            WHERE biid = :id";

        try {

            $stmt = $bdd->prepare($requete);

            $stmt->execute([
                'id'         => $id,
                'binom'      => $data['binom'] ?? '',
                'bilicence'  => $data['bilicence'] ?? '',
                'bipilote'   => $data['bipilote'] ?? '',
                'bidate'     => $data['bidate'] ?? '',
                'bimeteo'    => $data['bimeteo'] ?? '',
                'bisite'     => $data['bisite'] ?? '',
                'bitype'     => $data['bitype'] ?? '',
                'binbvols'   => $data['binbvols'] ?? 0,
                'bimontant'  => $data['bimontant'] ?? 0,
                'bivoile'     => $data['bivoile'] ?? '',
                'biduree'     => $data['biduree'] ?? ''
            ]);

            retourJSON([
                'success' => true,
                'id' => $id
            ]);

        } catch (Throwable $e) {

            error_log('Erreur UPDATE biplace : ' . $e->getMessage());

            retourJSON([
                'success' => false,
                'message' => 'Erreur lors de la modification.'
            ], 500);
        }
    }


    // ======================= DELETE =======================
    if ($donnees['action'] === 'DELETE') {

        $id = (int)($donnees['id'] ?? 0);

        if ($id <= 0) {
            retourJSON([
                'success' => false,
                'message' => 'ID non fourni'
            ], 400);
        }

        try {

            $requete = "DELETE FROM biplaces WHERE biid = :id";
            $stmt = $bdd->prepare($requete);
            $stmt->execute(['id' => $id]);

            retourJSON([
                'success' => true,
                'id' => $id
            ]);

        } catch (Throwable $e) {

            error_log('Erreur DELETE biplace : ' . $e->getMessage());

            retourJSON([
                'success' => false,
                'message' => 'Erreur lors de la suppression.'
            ], 500);
        }
    }

    break;
            // ************************* Liste moniteurs ************************************************
        case 'moniteurs':

            if ($donnees['action'] === 'GET') {

                $requete = "
    SELECT fiches.finom, fiches.fiprenom, fiches.finiveau
    FROM fiches
    INNER JOIN niveaux ON niveaux.ninom = fiches.finiveau
    WHERE niveaux.nienseignant = 1

    UNION

    SELECT fiches.finom, fiches.fiprenom, eleve.elniveauvise
    FROM fiches
    INNER JOIN eleve ON fiches.fiid = eleve.fiid
    INNER JOIN niveaux ON niveaux.ninom = eleve.elniveauvise
    WHERE niveaux.nienseignant = 1
";


                $stmt = $bdd->query($requete);
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

                retourJSON($data);
                break;
            } // if biplaceur GET


            // -----------------------------------------------------------------------------------------------
            //
        case 'volseleve':

            if ($donnees['action'] === 'GET') {

                $id = $donnees['id'] ?? 0;

                if ($id > 0) {
                    $requete = "SELECT * FROM vol_ecole WHERE fiid = :id  ORDER BY vodate";
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['id' => $id]);
                    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    retourJSON($data);
                } else {
                    $requete = "SELECT * FROM vol_ecole  ORDER BY vodate";
                    $stmt = $bdd->query($requete);
                    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    retourJSON($data);
                }

                break;
            } // if volseleve action GET

            // -----------------------------------------------------------------------------------------------
            //
        case 'niveaux':

            if ($donnees['action'] === 'GET') {

                $requete = "SELECT * FROM niveaux ORDER BY niordre";
                $stmt = $bdd->query($requete);
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                retourJSON($data);

                break;
            } // if niveaux action GET
            break;

        // -----------------------------------------------------------------------------------------------
        //

        case 'licence':

            if ($donnees['action']  === 'SET') {


                $myid = $donnees['data']['myid'];
                $lidate = $donnees['data']['lidate'];
                $litype = $donnees['data']['litype'];
                $ffp = $donnees['data']['ffp'];
                $club = $donnees['data']['club'];
                $cv = $donnees['data']['cv'];
                $reglement = $donnees['data']['reglement'];
                $numero_licence = $donnees['data']['numero_licence'];

                try {

                    $requete = "SELECT MAX(coid) FROM compta";
                    $newid = $bdd->query($requete)->fetchColumn();

                    if (doubleval($ffp) > 0) {
                        $newid++;
                        $requete = "INSERT INTO compta (coid, codate, cocompte, codesignation, codebit, coreglement, comembreid) VALUES
         (:newid, :lidate, '467000', 'Licence FFP', :ffp, :reglement, :myid)";
                        $stmt = $bdd->prepare($requete);
                        $stmt->execute(['newid' => $newid, 'lidate' => $lidate, 'ffp' => $ffp, 'reglement' => $reglement, 'myid' => $myid]);
                    }

                    if (doubleval($club) > 0) {
                        $newid++;
                        $requete = "INSERT INTO compta (coid, codate, cocompte, codesignation, codebit, coreglement, comembreid) VALUES
         (:newid, :lidate, '756100', 'Adhésion club', :club, :reglement, :myid)";
                        $stmt = $bdd->prepare($requete);
                        $stmt->execute(['newid' => $newid, 'lidate' => $lidate, 'club' => $club, 'reglement' => $reglement, 'myid' => $myid]);
                    }

                    if (doubleval($cv) > 0) {
                        $newid++;
                        $requete = "INSERT INTO compta (coid, codate, cocompte, codesignation, codebit, coreglement, comembreid) VALUES
         (:newid, :lidate, '758500', 'Contribution volontaire', :cv, :reglement, :myid)";
                        $stmt = $bdd->prepare($requete);
                        $stmt->execute(['newid' => $newid, 'lidate' => $lidate, 'cv' => $cv, 'reglement' => $reglement, 'myid' => $myid]);
                    }


                    $annee_en_cours = date('Y');
                    if (date('m') == 12) $annee_en_cours++;

                    $requete = "SELECT * FROM licences WHERE liid = :id";  //vérifier si licence déjà dans fichier, si oui transfert anciennes licences
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['id' => $myid]);
                    foreach ($stmt as $row) {
                        $myanneedlt = $row[1];
                        $myiddlt = $row[0];
                        $lidatedlt = $lidate;
                        $litypedlt = $litype;

                        $requete = "DELETE FROM licences WHERE liid = :id";
                        $stmt = $bdd->prepare($requete);
                        $stmt->execute(['id' => $myid]);

                        $requete = "INSERT INTO ancienneslicences VALUES (:id, :myanneedlt, :lidatedlt, :litypedlt, :reglement)";
                        $stmt = $bdd->prepare($requete);
                        $stmt->execute(['id' => $myid, 'myanneedlt' => $myanneedlt, 'lidatedlt' => $lidatedlt, 'litypedlt' => $litypedlt, 'reglement' => $reglement]);
                    }

                    $requete = "INSERT INTO licences VALUES (:id, :annee_en_cours, :lidate, :litype, :reglement)";
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['id' => $myid, 'annee_en_cours' => $annee_en_cours, 'lidate' => $lidate, 'litype' => $litype, 'reglement' => $reglement]);

                    $requete = "UPDATE fiches SET filicence = :numero_licence WHERE fiid = :id";
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['numero_licence' => $numero_licence, 'id' => $myid]);

                    retourJSON([
                        'success' => true,
                        'numero_licence' => $numero_licence,
                        'annee_en_cours' => $annee_en_cours,
                        'id' => $myid
                    ]);
                } catch (Exception $e) {
                    retourJSON(['error' => $e->getMessage()]);
                }
            } // if licence SET

            if ($donnees['action'] === 'DELETE') {
                try {

                    $id = $donnees['id'];

                    $requete = "DELETE FROM licences WHERE liid = :id";
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['id' => $id]);

                    $requete = "UPDATE fiches SET filicence = '' WHERE fiid = :id";
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['id' => $id]);

                    retourJSON(['success' => true, 'id' => $id]);
                } catch (Exception $e) {
                    retourJSON(['error' => $e->getMessage()]);
                }
            } // if licence DELETE

            break;


        // ---------------------------------------------------------------------------------------------------------------------------------
        case 'brevet':
            if ($donnees['action'] === 'SET') {
                try {
                    $data = $donnees['data'];
                    $id = $data['id'];
                    $datedebut = $data['datedebut'];
                    $nivvise = $data['nivvise'];
                    $dateobt = $data['dateobt'];

                    $requete = "INSERT INTO ancienseleves VALUES (:id, :eldebut, :elniveauvise, :elfini, :eldateobtention)";
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['id' => $id, 'eldebut' => $datedebut, 'elniveauvise' => $nivvise, 'elfini' => $dateobt, 'eldateobtention' => $dateobt]);   // tranférer eleve dans base ancien élève

                    $requete = "SELECT max(brid) FROM brevets";
                    $idmax = $bdd->query($requete)->fetchColumn() + 1;

                    $requete = "INSERT INTO brevets (brid,brideleve, brbrevet, brdatedebut, brdatefin) VALUES (:idmax, :ideleve, :brevet, :datedebut, :datefin)";
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['idmax' => $idmax, 'ideleve' => $id, 'brevet' => $nivvise, 'datedebut' => $datedebut, 'datefin' => $dateobt]);   // tranférer eleve dans base ancien élève

                    $requete = "DELETE FROM eleve WHERE fiid = :id";
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['id' => $id]);  // effacer eleve de la base eleve

                    $requete = "UPDATE fiches SET fiecole = '0', finiveau = :nivvise WHERE fiid = :id";
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['nivvise' => $nivvise, 'id' => $id]);  // enlever la coche école de la fiche membre


                    retourJSON(['success' => true, 'id' => $id]);
                } catch (Exception $e) {

                    retourJSON(['error' => $e->getMessage()]);
                }
            } // if brevet SET
            break;

        // ---------------------------------------------------------------------------------------------------------------------------------
        case 'abandon':
            if ($donnees['action'] === 'SET') {
                try {
                    $data = $donnees['data'];
                    $id = $data['id'];
                    $datedebut = $data['datedebut'];
                    $nivvise = $data['nivvise'];
                    $dateobt = $data['dateobt'];
                    $nivact = $data['nivact'];

                    $requete = "INSERT INTO abandons (abideleve, abbrevet, abdatedebut, abdateabandon) VALUES (:ideleve, :brevet, :datedebut, CURDATE())";
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['ideleve' => $id, 'brevet' => $nivvise, 'datedebut' => $datedebut]);   // eleve dans base abandonn

                    $requete = "DELETE FROM eleve WHERE fiid = :ideleve";
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['ideleve' => $id]);  // effacer eleve de la base eleve

                    $requete = "UPDATE fiches SET fiecole = '0', finiveau = :finiveau WHERE fiid = :ideleve";
                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['finiveau' => $nivact, 'ideleve' => $id]);  // enlever la coche école de la fiche membre

                    retourJSON(['success' => true, 'id' => $id]);
                } catch (Exception $e) {

                    retourJSON(['error' => $e->getMessage()]);
                }
            } // if abandon SET
            break;

        // -------------------------------------------------------------------------------------------------------------------------
        case 'newetape':

            if ($donnees['action'] === 'SET') {

                try {

                    $data = $donnees['data'];

                    $id        = (int)$data['id'];
                    $datedebut  = $data['datedebut'];
                    $nivvise   = $data['nivvise'];
                    $fini      = $data['fini'];
                    $dateobt   = $data['dateobt'];

                    $bdd->beginTransaction();

                    // --------------------------------------------------
                    // 1 - TRANSFERT DANS ANCIENSELEVES
                    // --------------------------------------------------

                    $requete = "INSERT INTO ancienseleves
                (fiid, eldebut, elniveauvise, elfini, eldateobtention)
                VALUES (:id, :datedebut, :nivvise, :fini, :dateobt)";

                    $stmt = $bdd->prepare($requete);

                    $stmt->execute([
                        'id'       => $id,
                        'datedebut' => $datedebut,
                        'nivvise'  => $nivvise,
                        'fini'     => $fini,
                        'dateobt'  => $dateobt
                    ]);


                    // --------------------------------------------------
                    // 2 - ENREGISTRER LE BREVET OBTENU
                    // --------------------------------------------------

                    $requete = "INSERT INTO brevets
                (brideleve, brbrevet, brdatedebut, brdatefin)
                VALUES (:id, :brevet, :datedebut, :dateobt)";

                    $stmt = $bdd->prepare($requete);

                    $stmt->execute([
                        'id'       => $id,
                        'brevet'   => $nivvise,
                        'datedebut' => $datedebut,
                        'dateobt'  => $dateobt
                    ]);


                    // --------------------------------------------------
                    // 3 - RECHERCHER L'ORDRE DU NIVEAU OBTENU
                    // --------------------------------------------------

                    $requete = "SELECT niordre
                        FROM niveaux
                        WHERE ninom = :niveau";

                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['niveau' => $nivvise]);

                    $niordre = $stmt->fetchColumn();

                    if ($niordre === false) {
                        throw new Exception("Niveau obtenu introuvable dans la table niveaux");
                    }


                    // --------------------------------------------------
                    // 4 - RECHERCHER LE NIVEAU SUIVANT
                    // --------------------------------------------------

                    $ordreSuivant = (int)$niordre + 1;

                    $requete = "SELECT ninom
                        FROM niveaux
                        WHERE niordre = :ordre";

                    $stmt = $bdd->prepare($requete);
                    $stmt->execute(['ordre' => $ordreSuivant]);

                    $niveauSuivant = $stmt->fetchColumn();

                    if ($niveauSuivant === false) {
                        throw new Exception("Aucun niveau suivant trouvé");
                    }


                    // --------------------------------------------------
                    // 5 - METTRE A JOUR ELEVE
                    // --------------------------------------------------

                    $requete = "UPDATE eleve
    SET eldebut = :datedebut,
        elniveauvise = :niveau,
        elfini = 'false',
        eldateobtention = '0000-00-00'
    WHERE fiid = :id";

                    $stmt = $bdd->prepare($requete);

                    $stmt->execute([
                        'datedebut' => $dateobt,
                        'niveau'    => $niveauSuivant,
                        'id'        => $id
                    ]);


                    // --------------------------------------------------
                    // 6 - METTRE A JOUR LE NIVEAU DANS FICHES
                    // --------------------------------------------------

                    $requete = "UPDATE fiches
    SET finiveau = :niveau
    WHERE fiid = :id";

                    $stmt = $bdd->prepare($requete);

                    $stmt->execute([
                        'niveau' => $nivvise,
                        'id'     => $id
                    ]);

                    // --------------------------------------------------
                    // 7 - VALIDATION
                    // --------------------------------------------------

                    $bdd->commit();

                    retourJSON([
                        'success' => true,
                        'id' => $id,
                        'niveau_obtenu' => $nivvise,
                        'niveau_suivant' => $niveauSuivant
                    ]);
                } catch (Exception $e) {

                    if ($bdd->inTransaction()) {
                        $bdd->rollBack();
                    }

                    retourJSON([
                        'error' => $e->getMessage()
                    ]);
                }
            }

            break;

                // ************************* SEANCES ************************************************
        case 'seance':

            try {

                $action = $donnees['action'];
                $data   = $donnees['data'] ?? [];
                $seid   = (int)($donnees['seid'] ?? $data['seid'] ?? $donnees['id'] ?? 0);

                // --------------------------------------------------
                // UTILITAIRE : découper les listes séparées par /
                // --------------------------------------------------
                $liste = function ($valeur): array {
                    if ($valeur === null || trim((string)$valeur) === '') {
                        return [];
                    }

                    return array_map('trim', explode('/', (string)$valeur));
                };

                // --------------------------------------------------
                // UTILITAIRE : retrouver le FIID à partir d'un nom
                // --------------------------------------------------
                $normaliser = function ($nom): string {
                    $nom = trim((string)$nom);
                    $nom = preg_replace('/\s+/', ' ', $nom);

                    if (function_exists('mb_strtolower')) {
                        $nom = mb_strtolower($nom, 'UTF-8');
                    } else {
                        $nom = strtolower($nom);
                    }

                    if (function_exists('iconv')) {
                        $tmp = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nom);
                        if ($tmp !== false) {
                            $nom = $tmp;
                        }
                    }

                    return trim($nom);
                };

                // --------------------------------------------------
                // UTILITAIRE : recréer vol_ecole à partir des listes
                // --------------------------------------------------
                $synchroniserVols = function ($date, $eleves, $volsEleves, $pilotes, $volsPilotes)
                    use ($bdd, $liste, $normaliser) {

                    // Supprimer toutes les données de vols de cette date
                    $stmt = $bdd->prepare("DELETE FROM vol_ecole WHERE vodate = :date AND votypepilote IN ('E', 'P')");
                    $stmt->execute(['date' => $date]);

                    // Charger toutes les fiches pour retrouver les FIID
                    $stmt = $bdd->query("SELECT fiid, finom, fiprenom FROM fiches");
                    $fiches = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    $rechercherFiid = function ($nomRecherche) use ($fiches, $normaliser) {

                        $nomRecherche = $normaliser($nomRecherche);

                        foreach ($fiches as $fiche) {

                            $nom1 = $normaliser(
                                trim($fiche['finom'] . ' ' . $fiche['fiprenom'])
                            );

                            $nom2 = $normaliser(
                                trim($fiche['fiprenom'] . ' ' . $fiche['finom'])
                            );

                            if ($nomRecherche === $nom1 || $nomRecherche === $nom2) {
                                return (int)$fiche['fiid'];
                            }
                        }

                        return null;
                    };

                    $insert = $bdd->prepare("
                        INSERT INTO vol_ecole
                        (fiid, vodate, vonbvols, vonom, votypepilote)
                        VALUES
                        (:fiid, :date, :vols, :nom, :type)
                    ");

                    // -------------------------
                    // ELEVES
                    // -------------------------
                    $listeEleves = $liste($eleves);
                    $listeVolsE  = $liste($volsEleves);

                    foreach ($listeEleves as $i => $nom) {

                        if ($nom === '') {
                            continue;
                        }

                        $nbVols = isset($listeVolsE[$i])
                            ? (int)$listeVolsE[$i]
                            : 0;

                        $fiid = $rechercherFiid($nom);

                        if ($fiid === null) {
                            throw new Exception("Élève introuvable dans fiches : " . $nom);
                        }

                        try {
    $insert->execute([
        'fiid'  => $fiid,
        'date'  => $date,
        'vols'  => $nbVols,
        'nom'   => $nom,
        'type'  => 'E'
    ]);
} catch (Throwable $e) {
    throw new Exception("INSERT ELEVE [$nom] : " . $e->getMessage());
}
                    }

                    // -------------------------
                    // PILOTES
                    // -------------------------
                    $listePilotes = $liste($pilotes);
                    $listeVolsP   = $liste($volsPilotes);

                    foreach ($listePilotes as $i => $nom) {

                        if ($nom === '') {
                            continue;
                        }

                        $nbVols = isset($listeVolsP[$i])
                            ? (int)$listeVolsP[$i]
                            : 0;

                        $fiid = $rechercherFiid($nom);

                        if ($fiid === null) {
                            throw new Exception("Pilote introuvable dans fiches : " . $nom);
                        }

                        try {
    $insert->execute([
        'fiid'  => $fiid,
        'date'  => $date,
        'vols'  => $nbVols,
        'nom'   => $nom,
        'type'  => 'P'
    ]);
} catch (Throwable $e) {
    throw new Exception("INSERT PILOTE [$nom] : " . $e->getMessage());
}
                    }
                };

                // ==================================================
                // GET
                // ==================================================
                if ($action === 'GET') {

                    if ($seid > 0) {

                        $stmt = $bdd->prepare("SELECT * FROM seances WHERE seid = :id");
                        $stmt->execute(['id' => $seid]);
                        $dataSeance = $stmt->fetch(PDO::FETCH_ASSOC);

                        if ($dataSeance) {
                            retourJSON([
                                'success' => true,
                                'data' => $dataSeance
                            ]);
                        }
                    }

                    retourJSON([
                        'success' => false,
                        'message' => 'Séance introuvable'
                    ], 404);
                }

                // ==================================================
                // SET
                // ==================================================
                if ($action === 'SET') {

    $bdd->beginTransaction();

    $requete = "
        INSERT INTO seances
        (sedate, selieux, semoniteurs, semeteo,
         seeleves, seniveaux, sevols, sepilotes, sefly, seinfos)
        VALUES
        (:sedate, :selieux, :semoniteurs, :semeteo,
         :seeleves, :seniveaux, :sevols, :sepilotes, :sefly, :seinfos)
    ";

    $stmt = $bdd->prepare($requete);

    $stmt->execute([
        'sedate'      => $data['sedate'],
        'selieux'     => $data['selieux'] ?? '',
        'semoniteurs' => $data['semoniteurs'] ?? '',
        'semeteo'     => $data['semeteo'] ?? '',
        'seeleves'    => $data['seeleves'] ?? '',
        'seniveaux'   => $data['seniveaux'] ?? '',
        'sevols'      => $data['sevols'] ?? '',
        'sepilotes'   => $data['sepilotes'] ?? '',
        'sefly'       => $data['sefly'] ?? '',
        'seinfos'     => $data['seinfos'] ?? ''
    ]);

    // Récupérer le seid généré automatiquement
    $seid = (int)$bdd->lastInsertId();

    $synchroniserVols(
        $data['sedate'],
        $data['seeleves'] ?? '',
        $data['sevols'] ?? '',
        $data['sepilotes'] ?? '',
        $data['sefly'] ?? ''
    );

    $bdd->commit();

    retourJSON([
        'success' => true,
        'action' => 'SET',
        'seid' => $seid,
        'message' => 'Séance enregistrée et vols synchronisés'
    ]);
}
                // ==================================================
                // UPDATE
                // ==================================================
                if ($action === 'UPDATE') {

                    if ($data['seid'] <= 0) {
                        retourJSON([
                            'success' => false,
                            'message' => 'seid manquant'
                        ], 400);
                    }

                    $bdd->beginTransaction();

                    $requete = "
                        UPDATE seances SET
                            sedate      = :sedate,
                            selieux     = :selieux,
                            semoniteurs = :semoniteurs,
                            semeteo     = :semeteo,
                            seeleves    = :seeleves,
                            seniveaux   = :seniveaux,
                            sevols      = :sevols,
                            sepilotes   = :sepilotes,
                            sefly       = :sefly,
                            seinfos     = :seinfos
                        WHERE seid = :seid
                    ";

                    $stmt = $bdd->prepare($requete);

                    $stmt->execute([
                        'seid'        => $data['seid'],
                        'sedate'      => $data['sedate'],
                        'selieux'     => $data['selieux'] ?? '',
                        'semoniteurs' => $data['semoniteurs'] ?? '',
                        'semeteo'     => $data['semeteo'] ?? '',
                        'seeleves'    => $data['seeleves'] ?? '',
                        'seniveaux'   => $data['seniveaux'] ?? '',
                        'sevols'   => $data['sevols'] ?? '',
                        'sepilotes'   => $data['sepilotes'] ?? '',
                        'sefly'       => $data['sefly'] ?? '',
                        'seinfos'     => $data['seinfos'] ?? ''
                    ]);

                    $synchroniserVols(
                        $data['sedate'],
                        $data['seeleves'] ?? '',
                        $data['sevols'] ?? '',
                        $data['sepilotes'] ?? '',
                        $data['sefly'] ?? ''
                    );

                    $bdd->commit();
                    retourJSON([
                        'success' => true,
                        'action' => 'UPDATE',
                        'seid' => $data['seid'],
                        'message' => 'Séance modifiée et vols synchronisés'
                    ]);
                }

// ==================================================
// DELETE
// ==================================================
              

    if ($action === 'DELETE') {

    $seid = (int)($donnees['seid'] ?? 0);

    if ($seid <= 0) {
        retourJSON([
            'success' => false,
            'message' => 'seid manquant'
        ], 400);
    }

    $bdd->beginTransaction();

    try {

        // Récupérer la date avant suppression
        $stmt = $bdd->prepare("
            SELECT sedate
            FROM seances
            WHERE seid = :id
        ");

        $stmt->execute(['id' => $seid]);
        $date = $stmt->fetchColumn();

        if (!$date) {
            throw new Exception("Séance introuvable");
        }

        // Supprimer les vols de cette date
        $stmt = $bdd->prepare("
            DELETE FROM vol_ecole
            WHERE vodate = :date AND votypepilote IN ('E', 'P')
        ");

        $stmt->execute(['date' => $date]);

        // Supprimer la séance
        $stmt = $bdd->prepare("
            DELETE FROM seances
            WHERE seid = :id
        ");

        $stmt->execute(['id' => $seid]);

        $bdd->commit();

        retourJSON([
            'success' => true,
            'action' => 'DELETE',
            'seid' => $seid,
            'message' => 'Séance et vols supprimés'
        ]);
    
       } catch (Throwable $e) {

        if ($bdd->inTransaction()) {
            $bdd->rollBack();
        }

        throw $e;
    }

    } // FIN IF DELETE

    break;

    } catch (Throwable $e) { // FIN TRY GENERAL SEANCE

        if ($bdd->inTransaction()) {
            $bdd->rollBack();
        }

        error_log('Erreur seance : ' . $e->getMessage());

        retourJSON([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }

// ------------------------------------------------------------------------------------------------------

case 'vols':
            // Fonction non implémentée (conservée pour compatibilité)
            break;
    } // switch $donnees['type']
}
