<?php
declare(strict_types=1);

require_once __DIR__ . '/../admin/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function retour_json(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Authentification
if (empty($_SESSION['user_id'])) {
    retour_json(['success' => false, 'message' => 'Session non authentifiée'], 401);
}

// Action : POST uniquement, car elle peut modifier la base
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    retour_json(['success' => false, 'message' => 'Méthode non autorisée'], 405);
}

$csrf = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
$csrfSession = (string)($_SESSION['csrf_token'] ?? '');

if ($csrfSession === '' || $csrf === '' || !hash_equals($csrfSession, $csrf)) {
    retour_json(['success' => false, 'message' => 'Jeton CSRF invalide'], 403);
}

$action = (string)($_POST['action'] ?? '');
if ($action !== 'CHECK') {
    retour_json(['success' => false, 'message' => 'Action non reconnue'], 400);
}

require_once ROOT . '/admin/bdd.php';

function annee_en_cours_api(): int {
    $annee = (int)date('Y');
    if (date('m') === '12') {
        $annee++;
    }
    return $annee;
}

try {
    $annee = annee_en_cours_api();
    $bdd->beginTransaction();

    // Verrouillage de la ligne de configuration pour éviter les appels concurrents.
    $stmt = $bdd->query("SELECT inActuelYear FROM init WHERE inID = 1 FOR UPDATE");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result) {
        throw new RuntimeException('Année introuvable dans init');
    }

    if ((int)$result['inActuelYear'] === $annee) {
        $bdd->commit();
        $_SESSION['annee_verifiee'] = $annee;
        retour_json(['success' => true, 'modifié' => 'non', 'annee' => $annee]);
    }

    // Vérifie si les catages de cette année existent déjà, pour éviter un doublon.
    $stmt = $bdd->prepare("SELECT 1 FROM catages WHERE annee = :annee LIMIT 1");
    $stmt->execute(['annee' => $annee]);
    $catagesExiste = (bool)$stmt->fetchColumn();

    if (!$catagesExiste) {
        $stmt = $bdd->prepare("
            INSERT INTO catages (annee, v1, s1, s2, j1, j2, c1, c2, m1, m2)
            VALUES (:annee, :v1, :s1, :s2, :j1, :j2, :c1, :c2, :m1, :m2)
        ");
        $stmt->execute([
            'annee' => $annee,
            'v1' => $annee - 50,
            's1' => $annee - 49,
            's2' => $annee - 26,
            'j1' => $annee - 25,
            'j2' => $annee - 19,
            'c1' => $annee - 18,
            'c2' => $annee - 15,
            'm1' => $annee - 14,
            'm2' => $annee - 12
        ]);
    }

    $stmt = $bdd->prepare("UPDATE init SET inActuelYear = :annee WHERE inID = 1");
    $stmt->execute(['annee' => $annee]);

    $bdd->commit();
    $_SESSION['annee_verifiee'] = $annee;

    retour_json([
        'success' => true,
        'modifié' => 'oui',
        'message' => 'Catages mis à jour',
        'annee' => $annee
    ]);
} catch (Throwable $e) {
    if ($bdd->inTransaction()) {
        $bdd->rollBack();
    }
    error_log('Erreur apimajannee : ' . $e->getMessage());
    retour_json(['success' => false, 'message' => 'Erreur lors de la vérification annuelle'], 500);
}
