
<?php

/**
 * Gestion sécurisée des photos des membres.
 * Ce fichier ne gère que les transferts FTP.
 */

/**
 * Enregistre une photo sur le serveur FTP.
 *
 * Retourne le nom du fichier en cas de succès.
 * Retourne false en cas d'erreur.
 */
function enregistrerPhotoFTP(array $fichier)
{
    // Vérification de l'envoi
    if (
        !isset($fichier['error'], $fichier['tmp_name'], $fichier['size']) ||
        $fichier['error'] !== UPLOAD_ERR_OK ||
        !is_uploaded_file($fichier['tmp_name'])
    ) {
        return false;
    }

    // Limite de 5 Mo
    if ($fichier['size'] <= 0 || $fichier['size'] > 10 * 1024 * 1024) {
        return false;
    }

    // Vérification du fichier réel
    if (!is_file($fichier['tmp_name'])) {
        return false;
    }

    // Détection du MIME réel
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($fichier['tmp_name']);

    // Types autorisés
    $typesAutorises = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($typesAutorises[$mime])) {
        return false;
    }

    // Génération d'un nom aléatoire sécurisé
    try {
        $nomPhoto = 'photo_' . bin2hex(random_bytes(16))
            . '.' . $typesAutorises[$mime];
    } catch (Throwable $e) {
        return false;
    }

    // Connexion FTP
    $ftp = @ftp_connect(ftp_server, 21, 15);

    if (!$ftp) {
        return false;
    }

    // Authentification
    if (!@ftp_login($ftp, ftp_user, ftp_pass)) {
        ftp_close($ftp);
        return false;
    }

    // Mode passif
    if (!@ftp_pasv($ftp, true)) {
        ftp_close($ftp);
        return false;
    }

    // Destination FTP
    $destination = rtrim(ftp_dir, '/') . '/' . $nomPhoto;

    // Transfert
    $resultat = @ftp_put(
        $ftp,
        $destination,
        $fichier['tmp_name'],
        FTP_BINARY
    );

    ftp_close($ftp);

    // Vérification du transfert
    if (!$resultat) {
        return false;
    }

    return $nomPhoto;
}


/**
 * Supprime une photo du serveur FTP.
 *
 * Le paramètre doit être un nom de fichier,
 * et non un identifiant de membre.
 */
function supprimerPhotoFTP(string $nomPhoto): bool
{
    // Aucun fichier
    if ($nomPhoto === '') {
        return true;
    }

    // Protection contre les chemins
    if (
    basename($nomPhoto) !== $nomPhoto ||
    !preg_match('/^[A-Za-z0-9._-]{1,200}\.(jpg|jpeg|png|webp)$/i', $nomPhoto)
) {
    return false;
}

    // Connexion FTP
    $ftp = @ftp_connect(ftp_server, 21, 15);

    if (!$ftp) {
        return false;
    }

    // Authentification
    if (!@ftp_login($ftp, ftp_user, ftp_pass)) {
        ftp_close($ftp);
        return false;
    }

    // Mode passif
    if (!@ftp_pasv($ftp, true)) {
        ftp_close($ftp);
        return false;
    }

    // Chemin du fichier
    $chemin = rtrim(ftp_dir, '/') . '/' . $nomPhoto;

    // Suppression
    $resultat = @ftp_delete($ftp, $chemin);

    ftp_close($ftp);

    return $resultat;
}
