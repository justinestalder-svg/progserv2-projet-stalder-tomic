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
            <h1><?= htmlspecialchars($textes['verifier_email_titre']) ?></h1>

            <!-- On explique à la personne qu'elle doit cliquer sur le lien reçu par mail -->
            <p class="texte-doux"><?= htmlspecialchars($textes['verifier_email_message']) ?></p>

            <!-- Le mail n'a pas pu partir pendant l'inscription -->
            <?php if (isset($_GET['erreur']) && $_GET['erreur'] === 'mail') { ?>
                <p class="message-erreur"><?= htmlspecialchars($textes['erreur_envoi_mail']) ?></p>
            <?php } ?>

            <a href="connexion.php" class="bouton bouton-large"><?= htmlspecialchars($textes['inscription_lien_connexion']) ?></a>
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
