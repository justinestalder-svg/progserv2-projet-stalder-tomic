<?php

// On démarre la session (avant tout HTML)
session_start();

require_once __DIR__ . '/../utils/autoloader.php';
require_once __DIR__ . '/../utils/langue.php';

use Comptes\CompteManager;
use Jetons\JetonVerification;
use Jetons\JetonVerificationManager;
use Emails\Mailer;

// Valeur du formulaire (vide au premier affichage)
$email = '';
$erreur = null;
// true quand la demande a été traitée : on affiche le message final
$demandeEnvoyee = false;

// Le formulaire a été envoyé
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // L'adresse est mal écrite (cela ne révèle rien sur les comptes)
        $erreur = $textes['erreur_email'];
    } else {
        $compteManager = new CompteManager();
        $compte = $compteManager->getCompteByEmail($email);

        // On fait le travail seulement si un compte a cette adresse
        if ($compte !== null) {
            // 1. Jeton de réinitialisation
            // Le jeton en clair part seulement dans le mail
            $jeton = bin2hex(random_bytes(32));
            // Dans la base, on ne garde JAMAIS le jeton en clair, seulement son hash
            $jetonHash = hash('sha256', $jeton);

            // Le lien est valable 1 heure
            $dateCreation = new DateTime();
            $dateExpiration = new DateTime('+1 hour');

            $jetonVerification = new JetonVerification(
                null,
                'reinitialisation_mot_de_passe',
                $jetonHash,
                null,
                $dateCreation,
                $dateExpiration,
                null,
                $compte->getId()
            );

            $jetonManager = new JetonVerificationManager();
            $jetonManager->addJeton($jetonVerification);

            // 2. Envoi du mail avec le lien
            // Si le mail ne part pas (ex. mail.ini illisible), on n'affiche pas d'erreur PHP
            try {
                $mailer = new Mailer();
                $urlSite = $mailer->getUrlSite();
                $lien = $urlSite . '/reinitialiser-mot-de-passe.php?jeton=' . $jeton;

                $sujet = $textes['mail_reinitialisation_sujet'];
                $message = $textes['mail_reinitialisation_message'];

                // Version HTML du mail
                $messageHtml = htmlspecialchars($message);
                $lienHtml = htmlspecialchars($lien);
                $html = '<p>' . $messageHtml . '</p><p><a href="' . $lienHtml . '">' . $lienHtml . '</a></p>';

                // Version texte du mail
                $texte = $message . "\n\n" . $lien;

                $mailEnvoye = $mailer->envoyer($email, $sujet, $html, $texte);
            } catch (\Exception $e) {
                $mailEnvoye = false;
            }
            // On n'affiche pas d'erreur si le mail n'est pas parti :
            // sinon, on révélerait que cette adresse a un compte.
        }

        // 3. Sécurité : TOUJOURS le même message, que le compte existe ou non
        $demandeEnvoyee = true;
    }
}

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($textes['mdp_oublie_titre']) ?> | SoundMatch</title>
    <!-- Polices de la maquette (Google Fonts) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700&family=DM+Sans:wght@400;700&display=swap" rel="stylesheet">
    <!-- Notre CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <p class="langues">
        <a href="?langue=fr"><?= htmlspecialchars($textes['francais']) ?></a> | <a href="?langue=en"><?= htmlspecialchars($textes['anglais']) ?></a>
    </p>

    <main class="page-centree">
        <div class="carte">
            <h1><?= htmlspecialchars($textes['mdp_oublie_titre']) ?></h1>

            <?php if ($demandeEnvoyee) { ?>
                <!-- Même message pour tout le monde -->
                <p class="message-succes"><?= htmlspecialchars($textes['mdp_oublie_message']) ?></p>
            <?php } else { ?>
                <p class="texte-doux"><?= htmlspecialchars($textes['mdp_oublie_intro']) ?></p>

                <form method="post">
                    <div class="groupe-champ">
                        <label for="email"><?= htmlspecialchars($textes['inscription_email']) ?></label>
                        <input type="email" id="email" name="email" placeholder="<?= htmlspecialchars($textes['placeholder_email']) ?>"
                            required maxlength="255" autocomplete="email" class="champ"
                            value="<?= htmlspecialchars($email) ?>">
                        <?php if ($erreur !== null) { ?>
                            <p class="message-erreur"><?= htmlspecialchars($erreur) ?></p>
                        <?php } ?>
                    </div>

                    <button type="submit" class="bouton bouton-large"><?= htmlspecialchars($textes['mdp_oublie_bouton']) ?></button>
                </form>
            <?php } ?>

            <div class="bas-carte">
                <a href="connexion.php"><?= htmlspecialchars($textes['inscription_lien_connexion']) ?></a>
            </div>
        </div>
    </main>

    <?php if (!$cookiesAcceptes) { ?>
        <p>
            <?= htmlspecialchars($textes['cookies_message']) ?>
            <a href="?cookies=ok"><?= htmlspecialchars($textes['cookies_ok']) ?></a>
        </p>
    <?php } ?>
</body>

</html>
