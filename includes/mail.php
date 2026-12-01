
<?php


require_once __DIR__ . '/../admin/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Envoi d'un email HTML
 */
function envoyerMail(
    string $destinataire,
    string $sujet,
    string $messageHtml,
    string $messageTexte = ''
): bool {

    $mail = new PHPMailer(true);

    try {
        // Configuration SMTP
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->Port       = MAIL_PORT;

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

        // Encodage
        $mail->CharSet = 'UTF-8';
        $mail->isHTML(true);

        // Expéditeur
        $mail->setFrom(
            MAIL_FROM_ADDRESS,
            MAIL_FROM_NAME
        );

        // Destinataire
        $mail->addAddress($destinataire);

        // Contenu
        $mail->Subject = $sujet;
        $mail->Body    = $messageHtml;

        if ($messageTexte !== '') {
            $mail->AltBody = $messageTexte;
        }

        return $mail->send();

   } catch (\Throwable $e) {
    error_log('Erreur email : ' . $mail->ErrorInfo);
    error_log('Exception : ' . $e->getMessage());

    echo '<pre style="color:red">';
    echo 'Erreur SMTP : ' . htmlspecialchars($mail->ErrorInfo);
    echo "\nException : " . htmlspecialchars($e->getMessage());
    echo '</pre>';

    return false;
}
}
