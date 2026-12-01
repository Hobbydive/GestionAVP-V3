<?php

$dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4';
$user = DB_USER;
$password = DB_PASS;

try{
	$bdd = new PDO(
    $dsn,
    $user,
    $password,
    [
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]
);
}catch(PDOException  $e){
	error_log("Echec lors de la connexion: ".$e->getMessage());
	echo "Echec lors de la connexion: ".$e->getMessage();

}

log_db_call('CONNECT');


 // fonction connexions à la base de données et journalisation des appels SQL

function log_db_call($sql = null) {

    $bt = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 5);
    $caller = $bt[0] ?? [];

    $file = $caller['file'] ?? 'unknown';
    $line = $caller['line'] ?? 0;

    $uri = $_SERVER['REQUEST_URI'] ?? 'cli';

    date_default_timezone_set('Europe/Paris');

    $log = date('Y-m-d H:i:s') . " | $uri |";

    if ($sql) {
        $log .= " | $sql";
    }

    $log .= PHP_EOL;

    $fichier = __DIR__ . '/db_calls.log';

    // Ajout du nouveau log
    file_put_contents($fichier, $log, FILE_APPEND | LOCK_EX);

    // -----------------------------------------
    // Limitation à 1000 lignes
    // -----------------------------------------

    $lignes = file($fichier, FILE_IGNORE_NEW_LINES);

    if ($lignes !== false && count($lignes) > 1000) {

        $lignes = array_slice($lignes, -1000);

        file_put_contents(
            $fichier,
            implode(PHP_EOL, $lignes) . PHP_EOL,
            LOCK_EX
        );
    }
}
