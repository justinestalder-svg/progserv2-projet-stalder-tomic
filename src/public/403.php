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
</head>

<body>
    <?php require __DIR__ . '/../includes/entete.php'; ?>

    <main>
        <h1><?= htmlspecialchars($textes['acces_refuse_titre']) ?></h1>
        <p><?= htmlspecialchars($textes['acces_refuse_message']) ?></p>
        <a href="index.php"><?= htmlspecialchars($textes['acces_refuse_retour']) ?></a>
    </main>

    <?php if (!$cookiesAcceptes) { ?>
        <p>
            <?= htmlspecialchars($textes['cookies_message']) ?>
            <a href="?cookies=ok"><?= htmlspecialchars($textes['cookies_ok']) ?></a>
        </p>
    <?php } ?>
</body>

</html>
