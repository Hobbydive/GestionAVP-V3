<?php
declare(strict_types=1);
require_once __DIR__ . '../admin/config.php';

function setValeurCodee(string $valeur): string
{
   
$cle = CODE_CHAMPS_BASE;

    $iv = random_bytes(16);

    $chiffre = openssl_encrypt(
        $valeur,
        'AES-256-CBC',
        $cle,
        OPENSSL_RAW_DATA,
        $iv
    );

    return base64_encode($iv . $chiffre);
}

function getValeurDecodee(string $valeurCodee): string|false
{
    $cle = CODE_CHAMPS_BASE;

    $data = base64_decode($valeurCodee, true);

    if ($data === false || strlen($data) < 32) {
        return false;
    }

    $iv = substr($data, 0, 16);
    $chiffre = substr($data, 16);

    return openssl_decrypt(
        $chiffre,
        'AES-256-CBC',
        $cle,
        OPENSSL_RAW_DATA,
        $iv
    );
}


// Recommandation MySQL
// Texte initial	            VARCHAR conseillé
// 50 caractères	            VARCHAR(128)
// 100 caractères	            VARCHAR(200)
// 255 caractères	            VARCHAR(400)
// 500 caractères	            VARCHAR(800)
// 1 000 caractères	            VARCHAR(1500)

// Si tu veux coder des champs de base de données dont la longueur initiale est inconnue, 
// je te conseille TEXT plutôt que VARCHAR.

