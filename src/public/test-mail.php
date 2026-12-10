<?php
require_once __DIR__ . '/../utils/autoloader.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// 1. Lire la configuration du serveur mail
$config = parse_ini_file(__DIR__ . '/../config/mail.ini');

$host = $config['host'];
$port = (int) $config['port'];
$authentication = filter_var($config['authentication'], FILTER_VALIDATE_BOOLEAN);
$username = $config['username'];
$password = $config['password'];
$fromEmail = $config['from_email'];
$fromName = $config['from_name'];

// 2. Créer l'objet PHPMailer (true = il lance une Exception en cas d'erreur)
$mail = new PHPMailer(true);

try {
    // 3. Se connecter au serveur SMTP
    $mail->isSMTP();
    $mail->Host = $host;
    $mail->Port = $port;
    $mail->SMTPAuth = $authentication;
    if ($authentication) {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Username = $username;
        $mail->Password = $password;
    }
    $mail->CharSet = 'UTF-8';
    $mail->Encoding = 'base64';

    // 4. Expéditeur et destinataire
    $mail->setFrom($fromEmail, $fromName);
    $mail->addAddress('test@exemple.ch', 'Test');

    // 5. Contenu du mail
    $mail->isHTML(true);
    $mail->Subject = 'Test SoundMatch';
    $mail->Body = '<p>Bonjour ! Ceci est un <b>mail de test</b> envoyé par SoundMatch.</p>';
    $mail->AltBody = 'Bonjour ! Ceci est un mail de test envoyé par SoundMatch.';

    // 6. Envoyer
    $mail->send();
    echo 'Mail envoyé !';
} catch (Exception $e) {
    echo 'Erreur : ' . $mail->ErrorInfo;
}
