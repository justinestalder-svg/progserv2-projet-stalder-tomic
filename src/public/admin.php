<?php

session_start();

require_once __DIR__ . '/../utils/autoloader.php';
require_once __DIR__ . '/../utils/langue.php';

use Comptes\CompteManager;

// Page privée : si personne n'est connecté, on renvoie vers la connexion
if (!isset($_SESSION['id_compte'])) {
    header('Location: connexion.php');
    exit();
}

// Page réservée aux admins : sinon, accès refusé
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: 403.php');
    exit();
}

$compteManager = new CompteManager();

// Tous les comptes, pour le tableau
$comptes = $compteManager->getComptes();

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($textes['admin_titre']) ?> | SoundMatch</title>
</head>

<body>
    <?php require __DIR__ . '/../includes/entete.php'; ?>

    <main>
        <h1><?= htmlspecialchars($textes['admin_titre']) ?></h1>

        <table>
            <thead>
                <tr>
                    <th><?= htmlspecialchars($textes['admin_pseudo']) ?></th>
                    <th><?= htmlspecialchars($textes['admin_email']) ?></th>
                    <th><?= htmlspecialchars($textes['admin_role']) ?></th>
                    <th><?= htmlspecialchars($textes['admin_date_inscription']) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($comptes as $compte) { ?>
                    <tr>
                        <td><?= htmlspecialchars($compte->getPseudo()) ?></td>
                        <td><?= htmlspecialchars($compte->getEmail()) ?></td>
                        <td><?= htmlspecialchars($compte->getRole()) ?></td>
                        <td><?= htmlspecialchars($compte->getDateInscription()->format('d.m.Y')) ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </main>

    <?php if (!$cookiesAcceptes) { ?>
        <p>
            <?= htmlspecialchars($textes['cookies_message']) ?>
            <a href="?cookies=ok"><?= htmlspecialchars($textes['cookies_ok']) ?></a>
        </p>
    <?php } ?>
</body>

</html>
