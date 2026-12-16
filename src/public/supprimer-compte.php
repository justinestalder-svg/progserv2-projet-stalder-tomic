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

$compteManager = new CompteManager();
$compte = $compteManager->getCompteById($_SESSION['id_compte']);

// Le compte n'existe plus (déjà supprimé) : on renvoie vers la connexion
if ($compte === null) {
    header('Location: connexion.php');
    exit();
}

$erreur = null;

// Le formulaire a été envoyé
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // On ne fait jamais de trim() sur un mot de passe : les espaces comptent
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    // 1. On vérifie le mot de passe, pour être sûr que c'est bien la personne
    if (!password_verify($motDePasse, $compte->getMotDePasseHash())) {
        $erreur = $textes['erreur_supprimer_mdp'];
    } else {
        // 2. Mot de passe juste : on supprime le compte et toutes ses données
        $compteManager->removeCompte($compte->getId());

        // 3. On déconnecte la personne (on vide la session)
        session_destroy();

        // 4. Retour à l'accueil
        header('Location: index.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($textes['reglages_supprimer']) ?> | SoundMatch</title>
    <!-- Polices de la maquette (Google Fonts) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700&family=DM+Sans:wght@400;700&display=swap" rel="stylesheet">
    <!-- Notre CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <?php require __DIR__ . '/../includes/entete.php'; ?>

    <main class="page-centree">
        <div class="carte carte-danger">
            <h1><?= htmlspecialchars($textes['reglages_supprimer']) ?></h1>
            <p class="texte-doux"><?= htmlspecialchars($textes['supprimer_texte']) ?></p>

            <form method="post">
                <!-- Mot de passe pour confirmer -->
                <div class="groupe-champ">
                    <label for="mot_de_passe"><?= htmlspecialchars($textes['supprimer_mot_de_passe']) ?></label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe"
                        required autocomplete="current-password" class="champ">
                    <?php if ($erreur !== null) { ?>
                        <p class="message-erreur"><?= htmlspecialchars($erreur) ?></p>
                    <?php } ?>
                </div>

                <!-- Annuler à gauche, Supprimer à droite -->
                <div class="boutons-formulaire">
                    <a href="reglages.php" class="bouton bouton-secondaire"><?= htmlspecialchars($textes['mdp_annuler']) ?></a>
                    <button type="submit" class="bouton"><?= htmlspecialchars($textes['supprimer_bouton']) ?></button>
                </div>
            </form>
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
