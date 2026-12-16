<?php

// On démarre la session (avant tout HTML)
session_start();

require_once __DIR__ . '/../utils/autoloader.php';
require_once __DIR__ . '/../utils/langue.php';

use Comptes\CompteManager;
use Jetons\JetonVerificationManager;

$erreurs = [];
$succes = false;

// 1. Jeton reçu dans le lien du mail (?jeton=...)
// Quand le formulaire est envoyé, le jeton revient dans un champ caché
$jeton = '';
if (isset($_GET['jeton']) && is_string($_GET['jeton'])) {
    $jeton = $_GET['jeton'];
}
if (isset($_POST['jeton']) && is_string($_POST['jeton'])) {
    $jeton = $_POST['jeton'];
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
} elseif ($jetonVerification->getType() !== 'reinitialisation_mot_de_passe') {
    $jetonValide = false;
} elseif ($jetonVerification->estExpire()) {
    $jetonValide = false;
} elseif ($jetonVerification->estUtilise()) {
    $jetonValide = false;
}

// 4. On retrouve le compte lié au jeton
$compte = null;
if ($jetonValide) {
    $compteManager = new CompteManager();
    $compte = $compteManager->getCompteById($jetonVerification->getIdCompte());

    if ($compte === null) {
        $jetonValide = false;
    }
}

// 5. Le formulaire a été envoyé (et le lien est valable)
if ($jetonValide && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // On ne fait jamais de trim() sur un mot de passe : les espaces comptent
    $nouveauMotDePasse = $_POST['nouveau_mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';

    // Les 4 règles de l'inscription
    if (
        strlen($nouveauMotDePasse) < 10
        || !preg_match('/[A-Z]/', $nouveauMotDePasse)
        || !preg_match('/[0-9]/', $nouveauMotDePasse)
        || !preg_match('/[^A-Za-z0-9]/', $nouveauMotDePasse)
    ) {
        $erreurs['nouveau'] = $textes['erreur_mot_de_passe'];
    }

    // Les deux mots de passe doivent être identiques
    if ($nouveauMotDePasse !== $confirmation) {
        $erreurs['confirmation'] = $textes['erreur_mdp_confirmation'];
    }

    // 6. Tout est bon : on enregistre le nouveau mot de passe (haché)
    if (empty($erreurs)) {
        $compte->setMotDePasseHash(password_hash($nouveauMotDePasse, PASSWORD_DEFAULT));
        // On débloque le compte (compteur d'échecs de connexion remis à zéro)
        $compte->setNbEchecsConnexion(0);
        $compte->setBloqueJusqua(null);
        $compteManager->updateCompte($compte);

        // 7. Le jeton ne peut servir qu'une seule fois
        $jetonVerification->setDateUtilisation(new DateTime());
        $jetonManager->updateJeton($jetonVerification);

        $succes = true;
    }
}

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($textes['reinitialiser_titre']) ?> | SoundMatch</title>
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
            <h1><?= htmlspecialchars($textes['reinitialiser_titre']) ?></h1>

            <?php if ($succes) { ?>
                <!-- Écran de succès -->
                <p class="message-succes"><?= htmlspecialchars($textes['reinitialiser_succes']) ?></p>
                <a href="connexion.php" class="bouton bouton-large"><?= htmlspecialchars($textes['inscription_lien_connexion']) ?></a>
            <?php } elseif (!$jetonValide) { ?>
                <!-- Lien inconnu, expiré ou déjà utilisé -->
                <p class="message-erreur"><?= htmlspecialchars($textes['erreur_lien_invalide']) ?></p>
                <a href="mot-de-passe-oublie.php" class="bouton bouton-large"><?= htmlspecialchars($textes['connexion_mdp_oublie']) ?></a>
            <?php } else { ?>
                <form method="post">
                    <!-- Le jeton est renvoyé avec le formulaire -->
                    <input type="hidden" name="jeton" value="<?= htmlspecialchars($jeton) ?>">

                    <!-- Nouveau mot de passe -->
                    <div class="groupe-champ">
                        <label for="nouveau_mot_de_passe"><?= htmlspecialchars($textes['reinitialiser_nouveau']) ?></label>
                        <input type="password" id="nouveau_mot_de_passe" name="nouveau_mot_de_passe"
                            required minlength="10" autocomplete="new-password" class="champ">
                        <ul class="aide">
                            <li><?= htmlspecialchars($textes['inscription_regle_longueur']) ?></li>
                            <li><?= htmlspecialchars($textes['inscription_regle_majuscule']) ?></li>
                            <li><?= htmlspecialchars($textes['inscription_regle_chiffre']) ?></li>
                            <li><?= htmlspecialchars($textes['inscription_regle_special']) ?></li>
                        </ul>
                        <?php if (isset($erreurs['nouveau'])) { ?>
                            <p class="message-erreur"><?= htmlspecialchars($erreurs['nouveau']) ?></p>
                        <?php } ?>
                    </div>

                    <!-- Confirmation -->
                    <div class="groupe-champ">
                        <label for="confirmation"><?= htmlspecialchars($textes['reinitialiser_confirmation']) ?></label>
                        <input type="password" id="confirmation" name="confirmation"
                            required minlength="10" autocomplete="new-password" class="champ">
                        <?php if (isset($erreurs['confirmation'])) { ?>
                            <p class="message-erreur"><?= htmlspecialchars($erreurs['confirmation']) ?></p>
                        <?php } ?>
                    </div>

                    <button type="submit" class="bouton bouton-large"><?= htmlspecialchars($textes['mdp_bouton']) ?></button>
                </form>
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
