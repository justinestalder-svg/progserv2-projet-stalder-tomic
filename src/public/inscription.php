<?php

// On démarre la session (avant tout HTML)
session_start();

require_once __DIR__ . '/../utils/autoloader.php';
require_once __DIR__ . '/../utils/langue.php';

use Comptes\Compte;
use Comptes\CompteManager;
use Jetons\JetonVerification;
use Jetons\JetonVerificationManager;
use Emails\Mailer;

// Valeurs du formulaire (vides au premier affichage) et messages d'erreur par champ
$pseudo = '';
$email = '';
$erreurs = [];

// Le formulaire a été envoyé
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pseudo = trim($_POST['pseudo'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';
    $cguAcceptees = isset($_POST['cgu']);

    // 1. Vérification des champs
    // 3 à 20 caractères : lettres, chiffres, point ou tiret bas
    if (!preg_match('/^[A-Za-z0-9._]{3,20}$/', $pseudo)) {
        $erreurs['pseudo'] = $textes['erreur_pseudo'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = $textes['erreur_email'];
    }

    if (
        strlen($motDePasse) < 10
        || !preg_match('/[A-Z]/', $motDePasse)
        || !preg_match('/[0-9]/', $motDePasse)
        || !preg_match('/[^A-Za-z0-9]/', $motDePasse)
    ) {
        $erreurs['mot_de_passe'] = $textes['erreur_mot_de_passe'];
    }

    if (!$cguAcceptees) {
        $erreurs['cgu'] = $textes['erreur_cgu'];
    }

    // 2. Le pseudo et l'e-mail ne doivent pas déjà être utilisés
    $compteManager = new CompteManager();

    if (!isset($erreurs['pseudo']) && $compteManager->getCompteByPseudo($pseudo) !== null) {
        $erreurs['pseudo'] = $textes['erreur_pseudo_utilise'];
    }

    if (!isset($erreurs['email']) && $compteManager->getCompteByEmail($email) !== null) {
        $erreurs['email'] = $textes['erreur_email_utilise'];
    }

    // 3. Tout est bon : on crée le compte (le mot de passe est enregistré haché, jamais en clair)
    if (empty($erreurs)) {
        $compte = new Compte(
            null,
            $pseudo,
            $email,
            password_hash($motDePasse, PASSWORD_DEFAULT),
            $langue, // la langue choisie avec le cookie
            false,
            new DateTime(),
            new DateTime()
        );

        // addCompte renvoie l'id du nouveau compte
        $idCompte = $compteManager->addCompte($compte);

        // 4. Jeton de confirmation de l'adresse mail
        // Le jeton en clair part seulement dans le mail
        $jeton = bin2hex(random_bytes(32));
        // Dans la base, on ne garde JAMAIS le jeton en clair, seulement son hash
        $jetonHash = hash('sha256', $jeton);

        // Le lien est valable 24 heures
        $dateCreation = new DateTime();
        $dateExpiration = new DateTime('+24 hours');

        $jetonVerification = new JetonVerification(
            null,
            'confirmation_email',
            $jetonHash,
            $email,
            $dateCreation,
            $dateExpiration,
            null,
            $idCompte
        );

        $jetonManager = new JetonVerificationManager();
        $jetonManager->addJeton($jetonVerification);

        // 5. Envoi du mail avec le lien de confirmation
        // Le compte existe déjà : si le mail ne part pas (ex. mail.ini illisible),
        // on n'affiche pas d'erreur PHP, on prévient simplement la personne.
        try {
            $mailer = new Mailer();
            $urlSite = $mailer->getUrlSite();
            $lien = $urlSite . '/confirmer-email.php?jeton=' . $jeton;

            $sujet = $textes['mail_confirmation_sujet'];
            $message = $textes['mail_confirmation_message'];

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

        // La personne n'est pas connectée : elle doit d'abord confirmer son adresse mail
        if ($mailEnvoye) {
            header('Location: verifier-email.php');
        } else {
            header('Location: verifier-email.php?erreur=mail');
        }
        exit();
    }
}

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($textes['inscription_titre']) ?> | SoundMatch</title>
</head>

<body>
    <p>
        <a href="?langue=fr"><?= htmlspecialchars($textes['francais']) ?></a> | <a href="?langue=en"><?= htmlspecialchars($textes['anglais']) ?></a>
    </p>

    <h1><?= htmlspecialchars($textes['inscription_titre']) ?></h1>

    <form method="post">
        <div>
            <label for="pseudo"><?= htmlspecialchars($textes['inscription_pseudo']) ?></label>
            <input type="text" id="pseudo" name="pseudo" placeholder="<?= htmlspecialchars($textes['placeholder_pseudo']) ?>"
                minlength="3" maxlength="20" required
                value="<?= htmlspecialchars($pseudo) ?>">
            <?php if (isset($erreurs['pseudo'])) { ?>
                <p><?= htmlspecialchars($erreurs['pseudo']) ?></p>
            <?php } ?>
        </div>

        <div>
            <label for="email"><?= htmlspecialchars($textes['inscription_email']) ?></label>
            <input type="email" id="email" name="email" placeholder="<?= htmlspecialchars($textes['placeholder_email']) ?>" required
                value="<?= htmlspecialchars($email) ?>">
            <?php if (isset($erreurs['email'])) { ?>
                <p><?= htmlspecialchars($erreurs['email']) ?></p>
            <?php } ?>
        </div>

        <div>
            <label for="mot_de_passe"><?= htmlspecialchars($textes['inscription_mot_de_passe']) ?></label>
            <!-- On ne remet jamais le mot de passe dans le champ après une erreur -->
            <input type="password" id="mot_de_passe" name="mot_de_passe"
                placeholder="<?= htmlspecialchars($textes['inscription_regle_longueur']) ?>" minlength="10" required>
            <ul>
                <li><?= htmlspecialchars($textes['inscription_regle_longueur']) ?></li>
                <li><?= htmlspecialchars($textes['inscription_regle_majuscule']) ?></li>
                <li><?= htmlspecialchars($textes['inscription_regle_chiffre']) ?></li>
                <li><?= htmlspecialchars($textes['inscription_regle_special']) ?></li>
            </ul>
            <?php if (isset($erreurs['mot_de_passe'])) { ?>
                <p><?= htmlspecialchars($erreurs['mot_de_passe']) ?></p>
            <?php } ?>
        </div>

        <label for="cgu">
            <input type="checkbox" id="cgu" name="cgu" required>
            <span><?= htmlspecialchars($textes['inscription_cgu_debut']) ?> <a href="cgu.php"><?= htmlspecialchars($textes['inscription_cgu_lien']) ?></a></span>
        </label>
        <?php if (isset($erreurs['cgu'])) { ?>
            <p><?= htmlspecialchars($erreurs['cgu']) ?></p>
        <?php } ?>

        <button type="submit"><?= htmlspecialchars($textes['inscription_bouton']) ?></button>
    </form>

    <div>
        <span><?= htmlspecialchars($textes['inscription_deja_compte']) ?></span>
        <a href="connexion.php"><?= htmlspecialchars($textes['inscription_lien_connexion']) ?></a>
    </div>
</body>

<?php if (!$cookiesAcceptes) { ?>
    <p>
        <?= htmlspecialchars($textes['cookies_message']) ?>
        <a href="?cookies=ok"><?= htmlspecialchars($textes['cookies_ok']) ?></a>
    </p>
<?php } ?>

</html>
