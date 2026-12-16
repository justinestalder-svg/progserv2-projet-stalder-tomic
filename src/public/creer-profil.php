<?php

session_start();

require_once __DIR__ . '/../utils/autoloader.php';
require_once __DIR__ . '/../utils/langue.php';

use Profils\Profil;
use Profils\ProfilManager;

// Page privée : si personne n'est connecté, on renvoie vers la connexion
if (!isset($_SESSION['id_compte'])) {
    header('Location: connexion.php');
    exit();
}

$profilManager = new ProfilManager();

// Si la personne a déjà un profil, elle n'a rien à faire ici
if ($profilManager->getProfilByCompteId($_SESSION['id_compte']) !== null) {
    header('Location: index.php');
    exit();
}

// Photo : 5 Mo maximum, seulement JPG ou PNG
const TAILLE_PHOTO_MAXIMUM = 5 * 1024 * 1024;
const EXTENSIONS_PHOTO = ['jpg', 'jpeg', 'png'];

// Valeurs du formulaire (vides au premier affichage) et messages d'erreur par champ
$genre = '';
$dateNaissance = '';
$instagram = '';
$erreurs = [];

// Le formulaire a été envoyé
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $genre = $_POST['genre'] ?? '';
    $dateNaissance = $_POST['date_naissance'] ?? '';
    $instagram = trim($_POST['instagram'] ?? '');

    // 1. Genre : une des 3 réponses possibles
    if (!in_array($genre, Profil::GENRES)) {
        $erreurs['genre'] = $textes['erreur_genre'];
    }

    // 2. Date de naissance : au bon format, et 18 ans ou plus
    // (le champ type="date" envoie la date au format aaaa-mm-jj)
    $date = DateTime::createFromFormat('Y-m-d', $dateNaissance);

    if ($date === false || $date > new DateTime()) {
        $erreurs['date_naissance'] = $textes['erreur_date_naissance'];
    } else if ($date->diff(new DateTime())->y < Profil::AGE_MINIMUM) {
        $erreurs['date_naissance'] = $textes['erreur_age'];
    }

    // 3. Photo : bien envoyée, pas trop lourde, et une vraie image JPG ou PNG
    $photo = $_FILES['photo'] ?? null;

    if ($photo === null || $photo['error'] !== UPLOAD_ERR_OK) {
        $erreurs['photo'] = $textes['erreur_photo'];
    } else {
        // L'extension du fichier, en minuscules (ex. "jpg")
        $extension = pathinfo($photo['name'], PATHINFO_EXTENSION);
        $extension = strtolower($extension);

        if ($photo['size'] > TAILLE_PHOTO_MAXIMUM) {
            $erreurs['photo'] = $textes['erreur_photo_taille'];
        } else if (!in_array($extension, EXTENSIONS_PHOTO) || getimagesize($photo['tmp_name']) === false) {
            // getimagesize vérifie que c'est vraiment une image (pas un fichier renommé en .jpg)
            $erreurs['photo'] = $textes['erreur_photo_format'];
        }
    }

    // 4. Instagram : on enlève le @ du début, puis 2 à 30 caractères
    //    (lettres, chiffres, point ou tiret bas, comme sur Instagram)
    $instagram = ltrim($instagram, '@');

    if (!preg_match('/^[A-Za-z0-9._]{2,30}$/', $instagram)) {
        $erreurs['instagram'] = $textes['erreur_instagram'];
    }

    // 5. Tout est bon : on enregistre la photo, puis le profil
    if (empty($erreurs)) {
        // Dossier des photos (on le crée s'il n'existe pas encore)
        $dossierPhotos = __DIR__ . '/uploads/photos';
        if (!is_dir($dossierPhotos)) {
            mkdir($dossierPhotos, 0755, true);
        }

        // Nouveau nom unique : on ne garde jamais le nom choisi par l'utilisateur
        $nomPhoto = uniqid('photo_') . '.' . $extension;
        move_uploaded_file($photo['tmp_name'], $dossierPhotos . '/' . $nomPhoto);

        try {
            $profil = new Profil(
                null,
                $genre,
                $date,
                'uploads/photos/' . $nomPhoto,
                $instagram,
                null,
                $_SESSION['id_compte']
            );

            $profilManager->addProfil($profil);

            // Profil créé : on peut aller sur l'accueil
            header('Location: index.php');
            exit();
        } catch (InvalidArgumentException $e) {
            // Sécurité en plus : la classe Profil revérifie les données
            $erreurs['general'] = $textes['erreur_donnees_invalides'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($textes['creer_profil_titre']) ?> | SoundMatch</title>
    <!-- Polices de la maquette (Google Fonts) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700&family=DM+Sans:wght@400;700&display=swap" rel="stylesheet">
    <!-- Notre CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <!-- Barre du haut : logo + information -->
    <header class="barre-publique">
        <a href="index.php" class="logo">
            <span class="logo-rond"></span>
            SoundMatch
        </a>
        <span class="barre-info"><?= htmlspecialchars($textes['creer_profil_barre']) ?></span>
    </header>

    <?php
    // Nombre de questions, pour la barre de progression (question / total * 100)
    $totalQuestions = 4;
    ?>

    <main class="page-profil">
        <h1><?= htmlspecialchars($textes['creer_profil_titre']) ?></h1>
        <p class="texte-doux"><?= htmlspecialchars($textes['creer_profil_intro']) ?></p>

        <?php if (isset($erreurs['general'])) { ?>
            <p class="message-erreur"><?= htmlspecialchars($erreurs['general']) ?></p>
        <?php } ?>

        <!-- enctype="multipart/form-data" : obligatoire pour envoyer un fichier (la photo) -->
        <form method="post" enctype="multipart/form-data">
            <!-- 1. Genre -->
            <div class="question">
                <div class="question-haut">
                    <span><?= htmlspecialchars($textes['creer_profil_question']) ?> 1 · <?= htmlspecialchars($textes['creer_profil_etape_genre']) ?></span>
                    <span>1 / <?= $totalQuestions ?></span>
                </div>
                <div class="progression">
                    <div class="progression-remplie" style="width: <?= 1 / $totalQuestions * 100 ?>%"></div>
                </div>

                <div class="carte carte-question">
                    <fieldset>
                        <legend class="titre-question"><?= htmlspecialchars($textes['creer_profil_genre']) ?></legend>
                        <label class="option">
                            <input type="radio" name="genre" value="femme" required <?php if ($genre === 'femme') { ?>checked<?php } ?>>
                            <?= htmlspecialchars($textes['genre_femme']) ?>
                        </label>
                        <label class="option">
                            <input type="radio" name="genre" value="homme" <?php if ($genre === 'homme') { ?>checked<?php } ?>>
                            <?= htmlspecialchars($textes['genre_homme']) ?>
                        </label>
                        <label class="option">
                            <input type="radio" name="genre" value="autre" <?php if ($genre === 'autre') { ?>checked<?php } ?>>
                            <?= htmlspecialchars($textes['genre_autre']) ?>
                        </label>
                        <?php if (isset($erreurs['genre'])) { ?>
                            <p class="message-erreur"><?= htmlspecialchars($erreurs['genre']) ?></p>
                        <?php } ?>
                    </fieldset>
                </div>
            </div>

            <!-- 2. Date de naissance -->
            <div class="question">
                <div class="question-haut">
                    <span><?= htmlspecialchars($textes['creer_profil_question']) ?> 2 · <?= htmlspecialchars($textes['creer_profil_etape_age']) ?></span>
                    <span>2 / <?= $totalQuestions ?></span>
                </div>
                <div class="progression">
                    <div class="progression-remplie" style="width: <?= 2 / $totalQuestions * 100 ?>%"></div>
                </div>

                <div class="carte carte-question">
                    <label for="date_naissance" class="titre-question"><?= htmlspecialchars($textes['creer_profil_date']) ?></label>
                    <input type="date" id="date_naissance" name="date_naissance" required class="champ"
                        value="<?= htmlspecialchars($dateNaissance) ?>">
                    <?php if (isset($erreurs['date_naissance'])) { ?>
                        <p class="message-erreur"><?= htmlspecialchars($erreurs['date_naissance']) ?></p>
                    <?php } ?>
                </div>
            </div>

            <!-- 3. Photo -->
            <div class="question">
                <div class="question-haut">
                    <span><?= htmlspecialchars($textes['creer_profil_question']) ?> 3 · <?= htmlspecialchars($textes['creer_profil_etape_photo']) ?></span>
                    <span>3 / <?= $totalQuestions ?></span>
                </div>
                <div class="progression">
                    <div class="progression-remplie" style="width: <?= 3 / $totalQuestions * 100 ?>%"></div>
                </div>

                <div class="carte carte-question">
                    <p class="titre-question"><?= htmlspecialchars($textes['creer_profil_photo_titre']) ?></p>
                    <div class="photo-ligne">
                        <!-- Cercle en pointillés (décoration) -->
                        <div class="photo-cercle" aria-hidden="true">📷</div>
                        <div>
                            <!-- Le label sert de bouton : cliquer dessus ouvre le choix du fichier -->
                            <label for="photo" class="bouton bouton-secondaire"><?= htmlspecialchars($textes['creer_profil_ajouter_photo']) ?></label>
                            <!-- Le vrai champ : on voit seulement le nom du fichier choisi -->
                            <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png" required class="champ-fichier">
                            <p class="aide"><?= htmlspecialchars($textes['creer_profil_photo']) ?></p>
                        </div>
                    </div>
                    <?php if (isset($erreurs['photo'])) { ?>
                        <p class="message-erreur"><?= htmlspecialchars($erreurs['photo']) ?></p>
                    <?php } ?>
                </div>
            </div>

            <!-- 4. Instagram -->
            <div class="question">
                <div class="question-haut">
                    <span><?= htmlspecialchars($textes['creer_profil_question']) ?> 4 · <?= htmlspecialchars($textes['creer_profil_etape_instagram']) ?></span>
                    <span>4 / <?= $totalQuestions ?></span>
                </div>
                <div class="progression">
                    <div class="progression-remplie" style="width: <?= 4 / $totalQuestions * 100 ?>%"></div>
                </div>

                <div class="carte carte-question">
                    <label for="instagram" class="titre-question"><?= htmlspecialchars($textes['creer_profil_instagram']) ?></label>
                    <!-- Le @ est affiché devant le champ -->
                    <div class="champ-instagram">
                        <span>@</span><input type="text" id="instagram" name="instagram" required minlength="2" maxlength="31" class="champ"
                            value="<?= htmlspecialchars($instagram) ?>">
                    </div>
                    <p class="aide"><?= htmlspecialchars($textes['creer_profil_instagram_aide']) ?></p>
                    <?php if (isset($erreurs['instagram'])) { ?>
                        <p class="message-erreur"><?= htmlspecialchars($erreurs['instagram']) ?></p>
                    <?php } ?>

                    <!-- Bas de la carte : petit texte d'aide + bouton d'envoi -->
                    <div class="bas-question">
                        <p class="aide"><?= htmlspecialchars($textes['creer_profil_bouton_aide']) ?></p>
                        <button type="submit" class="bouton"><?= htmlspecialchars($textes['creer_profil_bouton']) ?> →</button>
                    </div>
                </div>
            </div>
        </form>
    </main>

    <?php if (!$cookiesAcceptes) { ?>
        <p>
            <?= htmlspecialchars($textes['cookies_message']) ?>
            <a href="?cookies=ok"><?= htmlspecialchars($textes['cookies_ok']) ?></a>
        </p>
    <?php } ?>
</body>

</html>
