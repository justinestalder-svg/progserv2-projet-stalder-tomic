<?php

// On démarre la session (avant tout HTML)
session_start();

require_once __DIR__ . '/../utils/autoloader.php';
require_once __DIR__ . '/../utils/langue.php';

// Est-ce que quelqu'un est connecté ? (la page est publique : on la lit aussi avant l'inscription)
$estConnecte = isset($_SESSION['id_compte']);

// Numéros des sections : chaque section a une clé cgu_X_titre et cgu_X_texte dans $textes
$sections = [1, 2, 3, 4, 5, 6, 7, 8];

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($textes['cgu_titre']) ?> | SoundMatch</title>
    <!-- Polices de la maquette (Google Fonts) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700&family=DM+Sans:wght@400;700&display=swap" rel="stylesheet">
    <!-- Notre CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <?php if ($estConnecte) { ?>
        <!-- Menu des pages connectées -->
        <?php require __DIR__ . '/../includes/entete.php'; ?>
    <?php } else { ?>
        <!-- Visiteur : choix de la langue -->
        <p class="langues">
            <a href="?langue=fr"><?= htmlspecialchars($textes['francais']) ?></a> | <a href="?langue=en"><?= htmlspecialchars($textes['anglais']) ?></a>
        </p>
    <?php } ?>

    <main class="page-centree page-large">
        <div class="carte">
            <h1><?= htmlspecialchars($textes['cgu_titre']) ?></h1>

            <!-- Une section courte par point : un titre + un paragraphe -->
            <?php foreach ($sections as $numero) { ?>
                <section class="section-cgu">
                    <h2><?= htmlspecialchars($numero . '. ' . $textes['cgu_' . $numero . '_titre']) ?></h2>
                    <p class="texte-doux"><?= htmlspecialchars($textes['cgu_' . $numero . '_texte']) ?></p>
                </section>
            <?php } ?>

            <div class="bas-carte">
                <?php if ($estConnecte) { ?>
                    <a href="index.php"><?= htmlspecialchars($textes['reglages_retour']) ?></a>
                <?php } else { ?>
                    <a href="inscription.php"><?= htmlspecialchars($textes['cgu_retour_inscription']) ?></a>
                <?php } ?>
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
