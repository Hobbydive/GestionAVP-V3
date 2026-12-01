<?php
declare(strict_types=1);

require_once __DIR__ . '/../admin/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../admin/bdd.php';

header('Content-Type: application/json; charset=utf-8');

function retourJSON($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function annee_en_cours(): int {
    $annee = (int)date('Y');
    if (date('m') === '12') $annee++;
    return $annee;
}
function verifierCSRF(): void {
    $recu = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $session = $_SESSION['csrf_token'] ?? '';
    if (!$session || !$recu || !hash_equals((string)$session, (string)$recu)) {
        retourJSON(['success'=>false, 'message'=>'Jeton CSRF invalide.'], 403);
    }
}
function valeurNumerique($value): bool {
    return is_numeric($value) && is_finite((float)$value) && (float)$value >= 0;
}
function renumeroter(PDO $bdd, string $table, string $col): void {
    // Table/column names are internal constants only, never user-supplied.
    $bdd->exec('SET @rang := 0');
    $bdd->exec("UPDATE {$table} SET {$col} = (@rang := @rang + 1) ORDER BY {$col}");
}

if (empty($_SESSION['user_id']) || empty($_SESSION['user_identifiant'])) {
    retourJSON(['success'=>false, 'message'=>'Vous devez être connecté.'], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    retourJSON(['success'=>false, 'message'=>'Méthode non autorisée.'], 405);
}

$donnees = json_decode(file_get_contents('php://input'), true);
if (!is_array($donnees)) retourJSON(['success'=>false, 'message'=>'Données invalides.'], 400);

$action = $donnees['action'] ?? '';
if (!in_array($action, ['GET','SET','UPDATE','DELETE'], true)) {
    retourJSON(['success'=>false, 'message'=>'Action invalide.'], 400);
}

$type = $_GET['type'] ?? '';

// Modifications de configuration réservées à ADMIN
if ($action !== 'GET' && !avp_has_role('ADMIN')) {
    retourJSON([
        'success' => false,
        'message' => 'Modification réservée à l’administrateur.'
    ], 403);
}

if ($action !== 'GET') verifierCSRF();

try {
switch ($type) {
    case 'tarifs':
        if ($action === 'GET' && !isset($donnees['ne'])) {
            $stmt = $bdd->query('SELECT * FROM tarifs');
            retourJSON($stmt->fetchAll(PDO::FETCH_ASSOC));
        }
        if ($action === 'GET' && isset($donnees['ne'])) {
            $anneeNaissance = (int)$donnees['ne'];
            if ($anneeNaissance < 1900 || $anneeNaissance > annee_en_cours()) {
                retourJSON(['success'=>false,'message'=>'Année de naissance invalide.'], 400);
            }
            $annee = annee_en_cours();
            $stmt = $bdd->prepare('SELECT v1,s1,s2,j1,j2,c1,c2,m1,m2 FROM catages WHERE annee=:annee LIMIT 1');
            $stmt->execute(['annee'=>$annee]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) retourJSON(['success'=>false,'message'=>'Catégories non configurées pour cette année.'], 404);
            $cat = '';
            if ($anneeNaissance <= (int)$row['v1']) $cat='Vétéran';
            elseif ($anneeNaissance >= (int)$row['s1'] && $anneeNaissance <= (int)$row['s2']) $cat='Sénior';
            elseif ($anneeNaissance >= (int)$row['j1'] && $anneeNaissance <= (int)$row['j2']) $cat='Junior';
            elseif ($anneeNaissance >= (int)$row['c1'] && $anneeNaissance <= (int)$row['c2']) $cat='Cadet';
            elseif ($anneeNaissance >= (int)$row['m1'] && $anneeNaissance <= (int)$row['m2']) $cat='Minime';

            $tarifs = $bdd->query('SELECT * FROM tarifs')->fetch(PDO::FETCH_ASSOC);
            if (!$tarifs) retourJSON(['success'=>false,'message'=>'Tarifs non configurés.'], 404);
            $licence = null; $club = null;
            switch ($cat) {
                case 'Minime': case 'Cadet':
                    $licence=$tarifs['licence_mc']; $club=$tarifs['club_cm']; break;
                case 'Junior':
                    $licence=$tarifs['licence_j']; $club=$tarifs['club_autres']; break;
                case 'Sénior': case 'Vétéran':
                    $licence=$tarifs['licence_sv']; $club=$tarifs['club_autres']; break;
            }
            retourJSON([
                'success'=>true,'message'=>'GET exécuté','annee'=>$annee,
                'annee_naissance'=>$anneeNaissance,'licence'=>$licence,'club'=>$club,
                'categorie'=>$cat,'tarifs'=>$tarifs,'categories'=>$cat
            ]);
        }
        if ($action === 'UPDATE') {
            $champs=['licence_mc','licence_j','licence_sv','licence_init','licence_tandem','club_cm','club_autres'];
            $vals=[];
            foreach ($champs as $champ) {
                if (!array_key_exists($champ,$donnees) || !valeurNumerique($donnees[$champ])) {
                    retourJSON(['success'=>false,'message'=>"Valeur invalide : {$champ}."],400);
                }
                $vals[$champ]=(float)$donnees[$champ];
            }
            $stmt=$bdd->prepare('UPDATE tarifs SET licence_mc=:licence_mc, licence_j=:licence_j, licence_sv=:licence_sv, licence_init=:licence_init, licence_tandem=:licence_tandem, club_cm=:club_cm, club_autres=:club_autres');
            $stmt->execute($vals);
            retourJSON(['success'=>true,'message'=>'Tarifs modifiés']);
        }
        retourJSON(['success'=>false,'message'=>'Action non prise en charge pour les tarifs.'],400);

    case 'catages':
        if ($action==='GET') {
            $stmt=$bdd->prepare('SELECT * FROM catages WHERE annee=:annee');
            $stmt->execute(['annee'=>annee_en_cours()]);
            retourJSON($stmt->fetchAll(PDO::FETCH_ASSOC));
        }
        if ($action==='UPDATE') {
            $champs=['veteran'=>'v1','senior1'=>'s1','senior2'=>'s2','junior1'=>'j1','junior2'=>'j2','cadet1'=>'c1','cadet2'=>'c2','minime1'=>'m1','minime2'=>'m2'];
            $vals=['annee'=>annee_en_cours()];
            foreach ($champs as $input=>$col) {
                if (!isset($donnees[$input]) || !is_numeric($donnees[$input]) || (int)$donnees[$input]<1900 || (int)$donnees[$input]>annee_en_cours()) {
                    retourJSON(['success'=>false,'message'=>"Valeur invalide : {$input}."],400);
                }
                $vals[$col]=(int)$donnees[$input];
            }
            $stmt=$bdd->prepare('UPDATE catages SET v1=:v1,s1=:s1,s2=:s2,j1=:j1,j2=:j2,c1=:c1,c2=:c2,m1=:m1,m2=:m2 WHERE annee=:annee');
            $stmt->execute($vals);
            retourJSON(['success'=>true,'message'=>'UPDATE exécuté','annee'=>annee_en_cours(),'datas'=>$donnees]);
        }
        retourJSON(['success'=>false,'message'=>'Action non prise en charge pour les catégories.'],400);

    case 'sites':
        if ($action==='GET') retourJSON($bdd->query('SELECT * FROM sites ORDER BY sipos')->fetchAll(PDO::FETCH_ASSOC));
        if ($action==='DELETE' || $action==='SET') {
            if ($action==='DELETE') {
                $id=$donnees['id']??null;
                if (!is_numeric($id) || (int)$id<1) retourJSON(['success'=>false,'message'=>'ID invalide.'],400);
                $bdd->beginTransaction();
                $stmt=$bdd->prepare('DELETE FROM sites WHERE siid=:id'); $stmt->execute(['id'=>(int)$id]);
                renumeroter($bdd,'sites','sipos'); $bdd->commit();
                retourJSON(['success'=>true,'message'=>'Site supprimé','id'=>(int)$id]);
            }
            $nom=trim((string)($donnees['site']??'')); $pos=$donnees['pos']??null;
            if ($nom==='' || mb_strlen($nom)>150 || !is_numeric($pos) || (int)$pos<0) retourJSON(['success'=>false,'message'=>'Site ou position invalide.'],400);
            $bdd->beginTransaction();
            $stmt=$bdd->prepare('UPDATE sites SET sipos=sipos+1 WHERE sipos>=:pos'); $stmt->execute(['pos'=>(int)$pos]);
            $stmt=$bdd->prepare('INSERT INTO sites (sinom,sipos) VALUES (:site,:pos)'); $stmt->execute(['site'=>$nom,'pos'=>(int)$pos]);
            renumeroter($bdd,'sites','sipos'); $bdd->commit();
            retourJSON(['success'=>true,'site'=>$nom,'sipos'=>(int)$pos]);
        }
        retourJSON(['success'=>false,'message'=>'Action non prise en charge pour les sites.'],400);

    case 'meteo':
        if ($action==='GET') retourJSON($bdd->query('SELECT * FROM meteo ORDER BY mepos')->fetchAll(PDO::FETCH_ASSOC));
        if ($action==='DELETE' || $action==='SET') {
            if ($action==='DELETE') {
                $id=$donnees['id']??null;
                if (!is_numeric($id) || (int)$id<1) retourJSON(['success'=>false,'message'=>'ID invalide.'],400);
                $bdd->beginTransaction();
                $stmt=$bdd->prepare('DELETE FROM meteo WHERE meid=:id'); $stmt->execute(['id'=>(int)$id]);
                renumeroter($bdd,'meteo','mepos'); $bdd->commit();
                retourJSON(['success'=>true,'message'=>'Météo supprimée','id'=>(int)$id]);
            }
            $nom=trim((string)($donnees['meteo']??'')); $pos=$donnees['pos']??null;
            if ($nom==='' || mb_strlen($nom)>150 || !is_numeric($pos) || (int)$pos<0) retourJSON(['success'=>false,'message'=>'Météo ou position invalide.'],400);
            $bdd->beginTransaction();
            $stmt=$bdd->prepare('UPDATE meteo SET mepos=mepos+1 WHERE mepos>=:pos'); $stmt->execute(['pos'=>(int)$pos]);
            $stmt=$bdd->prepare('INSERT INTO meteo (memeteo,mepos) VALUES (:meteo,:pos)'); $stmt->execute(['meteo'=>$nom,'pos'=>(int)$pos]);
            renumeroter($bdd,'meteo','mepos'); $bdd->commit();
            retourJSON(['success'=>true,'meteo'=>$nom,'mepos'=>(int)$pos]);
        }
        retourJSON(['success'=>false,'message'=>'Action non prise en charge pour la météo.'],400);

    case 'voiles':
        if ($action==='GET') retourJSON($bdd->query('SELECT * FROM voilesbiplaces ORDER BY bipos')->fetchAll(PDO::FETCH_ASSOC));
        if ($action==='DELETE' || $action==='SET') {
            if ($action==='DELETE') {
                $id=$donnees['id']??null;
                if (!is_numeric($id) || (int)$id<1) retourJSON(['success'=>false,'message'=>'ID invalide.'],400);
                $bdd->beginTransaction();
                $stmt=$bdd->prepare('DELETE FROM voilesbiplaces WHERE biid=:id'); $stmt->execute(['id'=>(int)$id]);
                renumeroter($bdd,'voilesbiplaces','bipos'); $bdd->commit();
                retourJSON(['success'=>true,'message'=>'Voile supprimée','id'=>(int)$id]);
            }
            $nom=trim((string)($donnees['voile']??'')); $pos=$donnees['pos']??null;
            if ($nom==='' || mb_strlen($nom)>150 || !is_numeric($pos) || (int)$pos<0) retourJSON(['success'=>false,'message'=>'Voile ou position invalide.'],400);
            $bdd->beginTransaction();
            $stmt=$bdd->prepare('UPDATE voilesbiplaces SET bipos=bipos+1 WHERE bipos>=:pos'); $stmt->execute(['pos'=>(int)$pos]);
            $stmt=$bdd->prepare('INSERT INTO voilesbiplaces (bivoile,bipos) VALUES (:voile,:pos)'); $stmt->execute(['voile'=>$nom,'pos'=>(int)$pos]);
            renumeroter($bdd,'voilesbiplaces','bipos'); $bdd->commit();
            retourJSON(['success'=>true,'voile'=>$nom,'bipos'=>(int)$pos]);
        }
        retourJSON(['success'=>false,'message'=>'Action non prise en charge pour les voiles.'],400);

    case 'niveaux':
        if ($action==='GET') retourJSON($bdd->query('SELECT * FROM niveaux ORDER BY niordre')->fetchAll(PDO::FETCH_ASSOC));
        if ($action==='DELETE' || $action==='SET') {
            if ($action==='DELETE') {
                $id=$donnees['id']??null;
                if (!is_numeric($id) || (int)$id<1) retourJSON(['success'=>false,'message'=>'ID invalide.'],400);
                $bdd->beginTransaction();
                $stmt=$bdd->prepare('DELETE FROM niveaux WHERE niid=:id'); $stmt->execute(['id'=>(int)$id]);
                renumeroter($bdd,'niveaux','niordre'); $bdd->commit();
                retourJSON(['success'=>true,'message'=>'Niveau supprimé','id'=>(int)$id]);
            }
            $nom=trim((string)($donnees['niveaux']??'')); $pos=$donnees['pos']??null;
            $enseignant=$donnees['nienseignant']??0; $biplaceur=$donnees['nibiplaceur']??0;
            if ($nom==='' || mb_strlen($nom)>150 || !is_numeric($pos) || (int)$pos<0 || !in_array((int)$enseignant,[0,1],true) || !in_array((int)$biplaceur,[0,1],true)) retourJSON(['success'=>false,'message'=>'Données du niveau invalides.'],400);
            $bdd->beginTransaction();
            $stmt=$bdd->prepare('UPDATE niveaux SET niordre=niordre+1 WHERE niordre>=:pos'); $stmt->execute(['pos'=>(int)$pos]);
            $stmt=$bdd->prepare('INSERT INTO niveaux (ninom,niordre,nienseignant,nibiplaceur) VALUES (:nom,:pos,:ens,:bip)');
            $stmt->execute(['nom'=>$nom,'pos'=>(int)$pos,'ens'=>(int)$enseignant,'bip'=>(int)$biplaceur]);
            renumeroter($bdd,'niveaux','niordre'); $bdd->commit();
            retourJSON(['success'=>true,'niveau'=>$nom,'nipos'=>(int)$pos,'nienseignant'=>(int)$enseignant,'nibiplaceur'=>(int)$biplaceur]);
        }
        retourJSON(['success'=>false,'message'=>'Action non prise en charge pour les niveaux.'],400);

    default:
        retourJSON(['success'=>false,'message'=>'Type API inconnu.'],400);
}
} catch (Throwable $e) {
    if ($bdd instanceof PDO && $bdd->inTransaction()) $bdd->rollBack();
    error_log('apioutils.php : '.$e->getMessage());
    retourJSON(['success'=>false,'message'=>'Erreur interne lors du traitement.'],500);
}
