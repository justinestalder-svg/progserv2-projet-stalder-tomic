<?php

// On démarre la session (avant tout HTML)
session_start();

require_once __DIR__ . '/../utils/autoloader.php';
require_once __DIR__ . '/../utils/langue.php';

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($textes['verifier_email_titre']) ?> | SoundMatch</title>
</head>

<body>
    <p>
        <a href="?langue=fr"><?= htmlspecialchars($textes['francais']) ?></a> | <a href="?langue=en"><?= htmlspecialchars($textes['anglais']) ?></a>
    </p>

    <h1><?= htmlspecialchars($textes['verifier_email_titre']) ?></h1>

    <!-- On explique à la personne qu'elle doit cliquer sur le lien reçu par mail -->
    <p><?= htmlspecialchars($textes['verifier_email_message']) ?></p>

    <!-- Le mail n'a pas pu partir pendant l'inscription -->
    <?php if (isset($_GET['erreur']) && $_GET['erreur'] === 'mail') { ?>
        <p><?= htmlspecialchars($textes['erreur_envoi_mail']) ?></p>
    <?php } ?>

    <a href="connexion.php"><?= htmlspecialchars($textes['inscription_lien_connexion']) ?></a>

    <?php if (!$cookiesAcceptes) { ?>
        <p>
            <?= htmlspecialchars($textes['cookies_message']) ?>
            <a href="?cookies=ok"><?= htmlspecialchars($textes['cookies_ok']) ?></a>
        </p>
    <?php } ?>
</body>

</html>
