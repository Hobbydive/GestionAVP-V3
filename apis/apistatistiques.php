<?php

declare(strict_types=1);

// API des statistiques
require_once __DIR__ . '/../admin/config.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../admin/bdd.php';

header('Content-Type: application/json; charset=utf-8');

function retourJSON(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (empty($_SESSION['user_id']) || empty($_SESSION['user_identifiant'])) {
    retourJSON(['success' => false, 'message' => 'Vous devez être connecté.'], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    retourJSON(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

$donnees = json_decode(file_get_contents('php://input'), true);
if (!is_array($donnees)) {
    retourJSON(['success' => false, 'message' => 'Données invalides.'], 400);
}
$action = $donnees['action'] ?? null;
if ($action !== 'GET') {
    retourJSON(['success' => false, 'message' => 'Action non autorisée.'], 400);
}
$id = $donnees['id'] ?? null;
if (!is_numeric($id) || (int)$id < 1 || (int)$id > 2100) {
    retourJSON(['success' => false, 'message' => 'Année invalide.'], 400);
}
$annee = (int)$id;
$type = $_GET['type'] ?? '';

try {
    switch ($type) {
        // Nombre et répartition des licences
        case 'nblicences':
            $requete = "SELECT annee, COUNT(*) AS total,
                SUM(CASE WHEN type = 'A' THEN 1 ELSE 0 END) AS nb_A,
                SUM(CASE WHEN type IN ('CC','C') THEN 1 ELSE 0 END) AS nb_CC,
                SUM(CASE WHEN type = 'L' THEN 1 ELSE 0 END) AS nb_L
                FROM (
                    SELECT liannee AS annee, litype AS type FROM licences WHERE liannee = :annee
                    UNION ALL
                    SELECT anannee AS annee, antype AS type FROM ancienneslicences WHERE anannee = :annee
                ) AS all_licences GROUP BY annee";
            $stmt = $bdd->prepare($requete);
            $stmt->execute([':annee' => $annee]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$data) {
                $data = [['annee' => $annee, 'total' => 0, 'nb_A' => 0, 'nb_CC' => 0, 'nb_L' => 0]];
            }
            retourJSON($data);

        case 'licences':
            $requete = "SELECT
                COALESCE(SUM(categorie = 'minimes'),0) AS nb_minimes,
                COALESCE(SUM(categorie = 'cadets'),0) AS nb_cadets,
                COALESCE(SUM(categorie = 'juniors'),0) AS nb_juniors,
                COALESCE(SUM(categorie = 'seniors'),0) AS nb_seniors,
                COALESCE(SUM(categorie = 'veterans'),0) AS nb_veterans
                FROM (
                    SELECT CASE
                        WHEN YEAR(f.finaissance) BETWEEN ca.m1 AND ca.m2 THEN 'minimes'
                        WHEN YEAR(f.finaissance) BETWEEN ca.c1 AND ca.c2 THEN 'cadets'
                        WHEN YEAR(f.finaissance) BETWEEN ca.j1 AND ca.j2 THEN 'juniors'
                        WHEN YEAR(f.finaissance) BETWEEN ca.s1 AND ca.s2 THEN 'seniors'
                        WHEN YEAR(f.finaissance) <= ca.v1 THEN 'veterans'
                        ELSE NULL END AS categorie
                    FROM licences l
                    INNER JOIN fiches f ON f.fiid = l.liid
                    INNER JOIN catages ca ON ca.annee = :annee
                    WHERE l.liannee = :annee AND l.litype IN ('A','C','CC')
                    UNION ALL
                    SELECT CASE
                        WHEN YEAR(f.finaissance) BETWEEN ca.m1 AND ca.m2 THEN 'minimes'
                        WHEN YEAR(f.finaissance) BETWEEN ca.c1 AND ca.c2 THEN 'cadets'
                        WHEN YEAR(f.finaissance) BETWEEN ca.j1 AND ca.j2 THEN 'juniors'
                        WHEN YEAR(f.finaissance) BETWEEN ca.s1 AND ca.s2 THEN 'seniors'
                        WHEN YEAR(f.finaissance) <= ca.v1 THEN 'veterans'
                        ELSE NULL END AS categorie
                    FROM ancienneslicences a
                    INNER JOIN fiches f ON f.fiid = a.anid
                    INNER JOIN catages ca ON ca.annee = :annee
                    WHERE a.anannee = :annee AND a.antype IN ('A','C','CC')
                ) t";
            $stmt = $bdd->prepare($requete);
            $stmt->execute([':annee' => $annee]);
            retourJSON($stmt->fetchAll(PDO::FETCH_ASSOC));

        // Biplaces par type
        case 'biplaces':
            $requete = "SELECT YEAR(bidate) AS annee, COUNT(*) AS total,
                SUM(CASE WHEN bitype = 'Découverte' THEN 1 ELSE 0 END) AS nb_Decouverte,
                SUM(CASE WHEN bitype IN ('Pédagogique','C') THEN 1 ELSE 0 END) AS nb_Pedagogique,
                SUM(CASE WHEN bitype = 'Q BI' THEN 1 ELSE 0 END) AS nb_QBI
                FROM biplaces WHERE YEAR(bidate) = :annee GROUP BY YEAR(bidate)";
            $stmt = $bdd->prepare($requete);
            $stmt->execute([':annee' => $annee]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$data) {
                $data = [['annee' => $annee, 'total' => 0, 'nb_Decouverte' => 0, 'nb_Pedagogique' => 0, 'nb_QBI' => 0]];
            }
            retourJSON($data);

        // Durées de vol biplace par voile, pour l'année et sur toute la période
        case 'bitempsvol':
            $requete = "SELECT COALESCE(bivoile, 'TOTAL') AS voile,
                SUM(CASE WHEN YEAR(bidate) = :annee THEN bidureevol ELSE 0 END) AS minutes_annee,
                SUM(bidureevol) AS minutes_total,
                FLOOR(SUM(bidureevol) / 60) AS total_heures,
                COUNT(*) AS total_biplaces
                FROM biplaces GROUP BY bivoile WITH ROLLUP
                HAVING minutes_annee > 0";
            $stmt = $bdd->prepare($requete);
            $stmt->execute([':annee' => $annee]);
            retourJSON($stmt->fetchAll(PDO::FETCH_ASSOC));

        // Brevets délivrés dans l'année
        case 'brevets':
            $requete = "SELECT YEAR(brdatefin) AS annee, COUNT(*) AS total,
                SUM(CASE WHEN brbrevet = 'Brevet A1' THEN 1 ELSE 0 END) AS nb_A1,
                SUM(CASE WHEN brbrevet = 'Brevet A2' THEN 1 ELSE 0 END) AS nb_A2,
                SUM(CASE WHEN brbrevet = 'Brevet B' THEN 1 ELSE 0 END) AS nb_B,
                SUM(CASE WHEN brbrevet = 'Brevet C' THEN 1 ELSE 0 END) AS nb_C,
                SUM(CASE WHEN brbrevet = 'Qualif biplaces' THEN 1 ELSE 0 END) AS nb_QBI,
                SUM(CASE WHEN brbrevet = 'Moniteur fédéral' THEN 1 ELSE 0 END) AS nb_MF
                FROM brevets WHERE YEAR(brdatefin) = :annee GROUP BY YEAR(brdatefin)";
            $stmt = $bdd->prepare($requete);
            $stmt->execute([':annee' => $annee]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$data) {
                $data = [['annee' => $annee, 'total' => 0, 'nb_A1' => 0, 'nb_A2' => 0, 'nb_B' => 0, 'nb_C' => 0, 'nb_QBI' => 0, 'nb_MF' => 0]];
            }
            retourJSON($data);

        // Séances école et vols comptabilisés dans les champs slashés
        case 'seances':
            $stmt = $bdd->prepare("SELECT COUNT(*) AS total_seance,
                SUM(CASE WHEN sevols REGEXP '(^|/)[1-9][0-9]*(/|$)' THEN 1 ELSE 0 END) AS total_seance_avec_vols
                FROM seances WHERE YEAR(sedate) = :annee");
            $stmt->execute([':annee' => $annee]);
            $statsSeances = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $stmt = $bdd->prepare("SELECT sevols, sefly FROM seances WHERE YEAR(sedate) = :annee");
            $stmt->execute([':annee' => $annee]);
            $volsEleves = 0;
            $volsPilotes = 0;
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $seance) {
                if (!empty($seance['sevols'])) {
                    $volsEleves += array_sum(array_map('intval', explode('/', $seance['sevols'])));
                }
                if (!empty($seance['sefly'])) {
                    $volsPilotes += array_sum(array_map('intval', explode('/', $seance['sefly'])));
                }
            }
            retourJSON([[
                'total_seance' => (int)($statsSeances['total_seance'] ?? 0),
                'total_seance_avec_vols' => (int)($statsSeances['total_seance_avec_vols'] ?? 0),
                'vols_eleves' => $volsEleves,
                'vols_pilotes' => $volsPilotes
            ]]);

        default:
            retourJSON(['success' => false, 'message' => 'Type de statistiques inconnu.'], 400);
    }
} catch (Throwable $e) {
    error_log('API statistiques : ' . $e->getMessage());
    retourJSON(['success' => false, 'message' => 'Erreur lors du traitement des statistiques.'], 500);
}
