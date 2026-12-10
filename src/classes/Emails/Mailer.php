<?php

namespace Emails;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Classe qui envoie les mails du site avec PHPMailer.
// Elle lit la configuration du serveur mail dans config/mail.ini.
class Mailer {
    // Le contenu de mail.ini (host, port, username, ...)
    private array $config;

    public function __construct() {
        $config = parse_ini_file(__DIR__ . '/../../config/mail.ini');

        // parse_ini_file renvoie false si le fichier n'existe pas ou est mal écrit
        if ($config === false) {
            throw new \Exception("Impossible de lire le fichier de configuration mail.ini.");
        }

        $this->config = $config;
    }

    // Adresse du site, pour construire les liens dans les mails
    public function getUrlSite(): string {
        return $this->config['url_site'];
    }

    // Envoie un mail : true si l'envoi a réussi, false sinon
    public function envoyer(string $email, string $sujet, string $html, string $texte): bool {
        $host = $this->config['host'];
        $port = (int) $this->config['port'];
        $authentication = filter_var($this->config['authentication'], FILTER_VALIDATE_BOOLEAN);
        $username = $this->config['username'];
        $password = $this->config['password'];
        $fromEmail = $this->config['from_email'];
        $fromName = $this->config['from_name'];

        // true = PHPMailer lance une Exception en cas d'erreur
        $mail = new PHPMailer(true);

        try {
            // Se connecter au serveur SMTP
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

            // Expéditeur et destinataire
            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($email);

            // Contenu du mail (HTML + version texte pour les messageries sans HTML)
            $mail->isHTML(true);
            $mail->Subject = $sujet;
            $mail->Body = $html;
            $mail->AltBody = $texte;

            // Envoyer
            $mail->send();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
