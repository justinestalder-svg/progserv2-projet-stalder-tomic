<?php
// Démarre la session
session_start();



require_once __DIR__ . '/../utils/autoloader.php';
require_once __DIR__ . '/../utils/langue.php';

use Comptes\CompteManager;

// Après 5 erreurs de mot de passe, le compte est bloqué pendant 15 minutes
const ECHECS_MAXIMUM = 5;
const DUREE_BLOCAGE = '+15 minutes';

$identifiant = '';
$erreur = null;

// Le formulaire a été envoyé
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = trim($_POST['identifiant'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    if ($identifiant === '' || $motDePasse === '') {
        $erreur = $textes['erreur_champs_vides'];
    } else {
        $compteManager = new CompteManager();

        // On cherche le compte par adresse mail, ou par pseudo
        if (filter_var($identifiant, FILTER_VALIDATE_EMAIL)) {
            $compte = $compteManager->getCompteByEmail($identifiant);
        } else {
            $compte = $compteManager->getCompteByPseudo($identifiant);
        }

        if ($compte !== null && $compte->getBloqueJusqua() !== null && $compte->getBloqueJusqua() > new DateTime()) {
            // Le compte est bloqué : on refuse, même si le mot de passe est juste
            $erreur = $textes['erreur_bloque'] . ' ' . $compte->getBloqueJusqua()->format('H:i') . ".";
        } else if ($compte !== null && password_verify($motDePasse, $compte->getMotDePasseHash())) {
            // Mot de passe correct : on remet le compteur d'échecs à zéro
            $compte->setNbEchecsConnexion(0);
            $compte->setBloqueJusqua(null);
            $compteManager->updateCompte($compte);

            if (!$compte->isEmailConfirme()) {
                // Adresse mail pas encore confirmée : on ne connecte pas (ce n'est pas un échec)
                $erreur = $textes['erreur_email_non_confirme'];
            } else {
                // On garde la personne connectée dans la session
                $_SESSION['id_compte'] = $compte->getId();
                $_SESSION['pseudo'] = $compte->getPseudo();
                $_SESSION['role'] = $compte->getRole();

                // On l'envoie sur sa page privée
                header('Location: index.php');
                exit();
            }
        } else {
            // Mauvais mot de passe : on compte l'échec, et on bloque après 5 échecs
            if ($compte !== null) {
                $echecs = $compte->getNbEchecsConnexion() + 1;

                if ($echecs >= ECHECS_MAXIMUM) {
                    $compte->setBloqueJusqua(new DateTime(DUREE_BLOCAGE));
                    $echecs = 0;
                }

                $compte->setNbEchecsConnexion($echecs);
                $compteManager->updateCompte($compte);
            }

            // Toujours le même message, pour ne pas révéler si le compte existe
            $erreur = $textes['erreur_connexion'];
        }
    }
}


?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($textes['connexion_titre']) ?> | SoundMatch</title>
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

    <main class="page-auth">
        <!-- Colonne de gauche : le texte d'accueil -->
        <div class="auth-texte">
            <p class="sur-titre"><?= htmlspecialchars($textes['connexion_sur_titre']) ?></p>
            <p class="grand-titre"><?= htmlspecialchars($textes['connexion_accroche']) ?></p>
            <p class="texte-doux"><?= htmlspecialchars($textes['connexion_accroche_texte']) ?></p>
        </div>

        <!-- Colonne de droite : le formulaire dans une carte -->
        <div class="carte carte-formulaire">
            <h1><?= htmlspecialchars($textes['connexion_titre']) ?></h1>

            <?php if ($erreur !== null) { ?>
                <p class="message-erreur"><?= htmlspecialchars($erreur) ?></p>
            <?php } ?>

            <form method="post">
                <div class="groupe-champ">
                    <label for="identifiant"><?= htmlspecialchars($textes['connexion_identifiant']) ?></label>
                    <input type="text" id="identifiant" name="identifiant" placeholder="<?= htmlspecialchars($textes['placeholder_email']) ?>"
                        required maxlength="255" autocomplete="username" class="champ"
                        value="<?= htmlspecialchars($identifiant) ?>">
                </div>

                <div class="groupe-champ">
                    <label for="mot_de_passe"><?= htmlspecialchars($textes['connexion_mot_de_passe']) ?></label>
                    <!-- On ne remet jamais le mot de passe dans le champ après une erreur -->
                    <input type="password" id="mot_de_passe" name="mot_de_passe"
                        required autocomplete="current-password" class="champ">
                    <a href="mot-de-passe-oublie.php" class="aide"><?= htmlspecialchars($textes['connexion_mdp_oublie']) ?></a>
                </div>

                <button type="submit" class="bouton bouton-large"><?= htmlspecialchars($textes['connexion_bouton']) ?></button>
            </form>

            <div class="bas-carte">
                <span><?= htmlspecialchars($textes['connexion_pas_de_compte']) ?></span>
                <a href="inscription.php"><?= htmlspecialchars($textes['connexion_lien_inscription']) ?></a>
            </div>
        </div>
    </main>
</body>

<?php if (!$cookiesAcceptes) { ?>
    <p>
        <?= htmlspecialchars($textes['cookies_message']) ?>
        <a href="?cookies=ok"><?= htmlspecialchars($textes['cookies_ok']) ?></a>
    </p>
<?php } ?>


</html>
