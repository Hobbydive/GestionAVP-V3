<?php
declare(strict_types=1);

// =====================================================
// API DE RECHERCHE
// =====================================================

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

// Session
if (empty($_SESSION['user_id']) || empty($_SESSION['user_identifiant'])) {
    retourJSON(['success' => false, 'message' => 'Vous devez être connecté.'], 401);
}

// Méthode
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    retourJSON(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

// Données JSON
$contenu = file_get_contents('php://input');
$donnees = json_decode($contenu, true);

if (!is_array($donnees) || json_last_error() !== JSON_ERROR_NONE) {
    retourJSON(['success' => false, 'message' => 'Données JSON invalides.'], 400);
}

// API key (configuration)
if (!defined('API_KEY') || !is_string(API_KEY) || API_KEY === '') {
    error_log('API recherche : API_KEY absente ou invalide dans la configuration.');
    retourJSON(['success' => false, 'message' => 'Configuration serveur indisponible.'], 500);
}

$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
if (!is_string($apiKey) || !hash_equals(API_KEY, $apiKey)) {
    retourJSON(['success' => false, 'message' => 'Clé API invalide.'], 403);
}

// Champs autorisés : les noms de colonnes ne peuvent pas être paramétrés SQL.
$champsAutorises = ['fiprenom', 'finom', 'fitel1', 'filicence'];
$champ = $donnees['mychamp'] ?? 'fiprenom';
$val = $donnees['mysearch'] ?? '';

if (!is_string($champ) || !in_array($champ, $champsAutorises, true)) {
    retourJSON(['success' => false, 'message' => 'Champ de recherche invalide.'], 400);
}

if (!is_string($val)) {
    retourJSON(['success' => false, 'message' => 'Recherche invalide.'], 400);
}

$val = trim($val);
if (mb_strlen($val) > 100) {
    retourJSON(['success' => false, 'message' => 'Recherche trop longue.'], 400);
}

$data = [];

try {
    // Pas de requête pour une recherche trop courte.
    if (mb_strlen($val) >= 2) {
        $requete = "SELECT * FROM fiches WHERE {$champ} LIKE :val ORDER BY finom";
        $stmt = $bdd->prepare($requete);
        $stmt->execute([':val' => $val . '%']);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    retourJSON([
        'success' => true,
        'data' => $data,
        'val' => $val,
        'champ' => $champ
    ]);

} catch (Throwable $e) {
    error_log('API recherche : ' . $e->getMessage());
    retourJSON(['success' => false, 'message' => 'Une erreur est survenue lors de la recherche.'], 500);
}
