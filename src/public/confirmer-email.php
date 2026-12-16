<?php

// On démarre la session (avant tout HTML)
session_start();

require_once __DIR__ . '/../utils/autoloader.php';
require_once __DIR__ . '/../utils/langue.php';

use Comptes\CompteManager;
use Jetons\JetonVerificationManager;

// true si l'adresse a bien été confirmée, false si le lien n'est pas valable
$confirme = false;

// 1. Jeton reçu dans le lien du mail
$jeton = '';
if (isset($_GET['jeton']) && is_string($_GET['jeton'])) {
    $jeton = $_GET['jeton'];
}

// 2. Dans la base, on a enregistré le hash du jeton : on cherche avec le hash
$jetonHash = hash('sha256', $jeton);

$jetonManager = new JetonVerificationManager();
$jetonVerification = $jetonManager->getJetonByValeurHash($jetonHash);

// 3. Le lien est valable seulement si le jeton existe, est du bon type,
// n'est pas expiré et n'a pas déjà été utilisé
$jetonValide = true;

if ($jetonVerification === null) {
    $jetonValide = false;
} elseif ($jetonVerification->getType() !== 'confirmation_email') {
    $jetonValide = false;
} elseif ($jetonVerification->estExpire()) {
    $jetonValide = false;
} elseif ($jetonVerification->estUtilise()) {
    $jetonValide = false;
}

if ($jetonValide) {
    $compteManager = new CompteManager();
    $idCompte = $jetonVerification->getIdCompte();
    $compte = $compteManager->getCompteById($idCompte);

    if ($compte !== null) {
        // 4. On marque l'adresse mail comme confirmée
        $compte->setEmailConfirme(true);
        $compteManager->updateCompte($compte);

        // 5. Le jeton ne peut servir qu'une seule fois
        $jetonVerification->setDateUtilisation(new DateTime());
        $jetonManager->updateJeton($jetonVerification);

        // 6. On connecte la personne
        $_SESSION['id_compte'] = $compte->getId();
        $_SESSION['pseudo'] = $compte->getPseudo();
        $_SESSION['role'] = $compte->getRole();

        $confirme = true;
    }
}

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($textes['confirmer_email_titre']) ?> | SoundMatch</title>
    <!-- Polices de la maquette (Google Fonts) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700&family=DM+Sans:wght@400;700&display=swap" rel="stylesheet">
    <!-- Notre CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <!-- Barre du haut : logo + langue -->
    <?php require __DIR__ . '/../includes/entete-visiteur.php'; ?>

    <main class="page-centree">
        <div class="carte">
            <h1><?= htmlspecialchars($textes['confirmer_email_titre']) ?></h1>

            <?php if ($confirme) { ?>
                <p class="message-succes"><?= htmlspecialchars($textes['confirmer_email_succes']) ?></p>
                <a href="creer-profil.php" class="bouton bouton-large"><?= htmlspecialchars($textes['confirmer_email_lien_profil']) ?></a>
            <?php } else { ?>
                <p class="message-erreur"><?= htmlspecialchars($textes['erreur_lien_invalide']) ?></p>
                <a href="connexion.php" class="bouton bouton-large"><?= htmlspecialchars($textes['inscription_lien_connexion']) ?></a>
            <?php } ?>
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
