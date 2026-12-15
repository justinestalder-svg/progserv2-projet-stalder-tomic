<?php

session_start();

require_once __DIR__ . '/../utils/autoloader.php';
require_once __DIR__ . '/../utils/langue.php';

// On indique au navigateur que l'accès est interdit
http_response_code(403);

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($textes['acces_refuse_titre']) ?> | SoundMatch</title>
    <!-- Polices de la maquette (Google Fonts) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700&family=DM+Sans:wght@400;700&display=swap" rel="stylesheet">
    <!-- Notre CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <?php if (isset($_SESSION['id_compte'])) { ?>
        <!-- Menu des pages connectées -->
        <?php require __DIR__ . '/../includes/entete.php'; ?>
    <?php } else { ?>
        <!-- Visiteur : logo + choix de la langue -->
        <?php require __DIR__ . '/../includes/entete-visiteur.php'; ?>
    <?php } ?>

    <main class="page-centree">
        <div class="carte">
            <h1><?= htmlspecialchars($textes['acces_refuse_titre']) ?></h1>
            <p class="texte-doux"><?= htmlspecialchars($textes['acces_refuse_message']) ?></p>
            <a href="index.php" class="bouton bouton-large"><?= htmlspecialchars($textes['acces_refuse_retour']) ?></a>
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
