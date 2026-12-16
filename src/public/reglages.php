<?php

session_start();

require_once __DIR__ . '/../utils/autoloader.php';
require_once __DIR__ . '/../utils/langue.php';

use Comptes\CompteManager;
use Profils\Profil;
use Profils\ProfilManager;
use Partages\PartageInstaManager;

// Page privée : si personne n'est connecté, on renvoie vers la connexion
if (!isset($_SESSION['id_compte'])) {
    header('Location: connexion.php');
    exit();
}

$compteManager = new CompteManager();
$profilManager = new ProfilManager();
$partageManager = new PartageInstaManager();

// Le compte et le profil de la personne connectée
$compte = $compteManager->getCompteById($_SESSION['id_compte']);
$profil = $profilManager->getProfilByCompteId($_SESSION['id_compte']);

// Pas encore de profil : il faut d'abord répondre aux questions
if ($profil === null) {
    header('Location: creer-profil.php');
    exit();
}

// Photo : 5 Mo maximum, seulement JPG ou PNG
const TAILLE_PHOTO_MAXIMUM = 5 * 1024 * 1024;
const EXTENSIONS_PHOTO = ['jpg', 'jpeg', 'png'];

// Valeurs affichées dans le formulaire : au départ, celles de la base
$pseudo = $compte->getPseudo();
$dateNaissance = $profil->getDateNaissance()->format('Y-m-d');
$genre = $profil->getGenre();
$instagram = $profil->getNomInstagram();

$erreurs = [];
$succes = false;

// A. Bouton « Ne plus partager » : on retire un partage d'Instagram
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['retirer_partage'])) {
    $partageManager->removePartage($profil->getId(), (int) $_POST['retirer_partage']);
    $succes = true;
}

// B. Bouton « Enregistrer » : on modifie le profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enregistrer'])) {
    $pseudo = trim($_POST['pseudo'] ?? '');
    $dateNaissance = $_POST['date_naissance'] ?? '';
    $genre = $_POST['genre'] ?? '';
    $instagram = trim($_POST['instagram'] ?? '');
    // On enlève le @ au début s'il y en a un
    $instagram = ltrim($instagram, '@');

    // 1. Pseudo : mêmes règles qu'à l'inscription
    if (!preg_match('/^[A-Za-z0-9._]{3,20}$/', $pseudo)) {
        $erreurs['pseudo'] = $textes['erreur_pseudo'];
    } else {
        // Le pseudo ne doit pas déjà être pris par QUELQU'UN D'AUTRE
        $autreCompte = $compteManager->getCompteByPseudo($pseudo);
        if ($autreCompte !== null && $autreCompte->getId() !== $compte->getId()) {
            $erreurs['pseudo'] = $textes['erreur_pseudo_utilise'];
        }
    }

    // 2. Date de naissance : au bon format, et 18 ans ou plus
    $date = DateTime::createFromFormat('Y-m-d', $dateNaissance);

    if ($date === false || $date > new DateTime()) {
        $erreurs['date_naissance'] = $textes['erreur_date_naissance'];
    } else if ($date->diff(new DateTime())->y < Profil::AGE_MINIMUM) {
        $erreurs['date_naissance'] = $textes['erreur_age'];
    }

    // 3. Genre : une des 3 réponses possibles
    if (!in_array($genre, Profil::GENRES)) {
        $erreurs['genre'] = $textes['erreur_genre'];
    }

    // 4. Instagram : 2 à 30 caractères (lettres, chiffres, point ou tiret bas)
    if (!preg_match('/^[A-Za-z0-9._]{2,30}$/', $instagram)) {
        $erreurs['instagram'] = $textes['erreur_instagram'];
    }

    // 5. Photo : FACULTATIVE ici (on garde l'ancienne si on n'en choisit pas)
    $photo = $_FILES['photo'] ?? null;
    $nouvellePhoto = false;

    if ($photo !== null && $photo['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($photo['error'] !== UPLOAD_ERR_OK) {
            $erreurs['photo'] = $textes['erreur_photo'];
        } else {
            $extension = pathinfo($photo['name'], PATHINFO_EXTENSION);
            $extension = strtolower($extension);
            
            if ($photo['size'] > TAILLE_PHOTO_MAXIMUM) {
                $erreurs['photo'] = $textes['erreur_photo_taille'];
            } else if (!in_array($extension, EXTENSIONS_PHOTO) || getimagesize($photo['tmp_name']) === false) {
                $erreurs['photo'] = $textes['erreur_photo_format'];
            } else {
                $nouvellePhoto = true;
            }
        }
    }

    // 6. Tout est bon : on enregistre
    if (empty($erreurs)) {
        try {
            // Nouvelle photo : on l'enregistre et on supprime l'ancienne
            if ($nouvellePhoto) {
                $dossierPhotos = __DIR__ . '/uploads/photos';
                if (!is_dir($dossierPhotos)) {
                    mkdir($dossierPhotos, 0755, true);
                }

                $nomPhoto = uniqid('photo_') . '.' . $extension;
                move_uploaded_file($photo['tmp_name'], $dossierPhotos . '/' . $nomPhoto);

                $anciennePhoto = __DIR__ . '/' . $profil->getPhotoProfil();
                if (is_file($anciennePhoto)) {
                    unlink($anciennePhoto);
                }

                $profil->setPhotoProfil('uploads/photos/' . $nomPhoto);
            }

            // Le profil (les setters revérifient les données)
            $profil->setDateNaissance($date);
            $profil->setGenre($genre);
            $profil->setNomInstagram($instagram);
            $profilManager->updateProfil($profil);

            // Le pseudo est dans la table compte
            $compte->setPseudo($pseudo);
            $compteManager->updateCompte($compte);

            // On met aussi à jour le pseudo dans la session
            $_SESSION['pseudo'] = $pseudo;

            $succes = true;
        } catch (InvalidArgumentException $e) {
            $erreurs['general'] = $textes['erreur_donnees_invalides'];
        }
    }
}

// Les personnes à qui j'ai partagé mon Instagram (avec leur pseudo)
$partages = [];

foreach ($partageManager->getPartagesEnvoyes($profil->getId()) as $partage) {
    $autreProfil = $profilManager->getProfilById($partage->getIdProfilDestinataire());
    $autreCompteDuPartage = $compteManager->getCompteById($autreProfil->getIdCompte());

    $partages[] = [
        'id_profil' => $autreProfil->getId(),
        'pseudo' => $autreCompteDuPartage->getPseudo(),
    ];
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($textes['reglages_titre']) ?> | SoundMatch</title>
    <!-- Polices de la maquette (Google Fonts) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700&family=DM+Sans:wght@400;700&display=swap" rel="stylesheet">
    <!-- Notre CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <?php require __DIR__ . '/../includes/entete.php'; ?>

    <main class="page-compte">
        <a href="index.php" class="lien-retour"><?= htmlspecialchars($textes['reglages_retour']) ?></a>
        <h1><?= htmlspecialchars($textes['reglages_titre']) ?></h1>

        <?php if ($succes) { ?>
            <p class="message-succes"><?= htmlspecialchars($textes['reglages_succes']) ?></p>
        <?php } ?>

        <?php if (isset($erreurs['general'])) { ?>
            <p class="message-erreur"><?= htmlspecialchars($erreurs['general']) ?></p>
        <?php } ?>

        <!-- 2 colonnes : petit menu à gauche, cartes à droite -->
        <div class="compte-colonnes">
            <!-- Menu de la page (liens vers les sections plus bas) -->
            <nav class="menu-compte">
                <a href="#profil"><?= htmlspecialchars($textes['reglages_mon_profil']) ?></a>
                <a href="#instagram"><?= htmlspecialchars($textes['reglages_instagram']) ?></a>
                <a href="#compte"><?= htmlspecialchars($textes['reglages_compte']) ?></a>
                <a href="#supprimer" class="lien-danger"><?= htmlspecialchars($textes['reglages_supprimer']) ?></a>
            </nav>

            <div class="compte-sections">
                <form method="post" enctype="multipart/form-data">
                    <!-- Mon profil -->
                    <section id="profil" class="carte">
                        <h2><?= htmlspecialchars($textes['reglages_mon_profil']) ?></h2>

                        <div class="groupe-champ photo-ligne">
                            <!-- htmlspecialchars aussi sur le chemin de la photo -->
                            <img src="<?= htmlspecialchars($profil->getPhotoProfil()) ?>" alt="<?= htmlspecialchars($textes['reglages_photo']) ?>" width="100" class="photo-profil">
                            <div>
                                <!-- Le label sert de bouton : cliquer dessus ouvre le choix du fichier -->
                                <label for="photo" class="bouton bouton-secondaire bouton-petit"><?= htmlspecialchars($textes['reglages_changer_photo']) ?></label>
                                <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png" class="champ-fichier">
                                <p class="aide"><?= htmlspecialchars($textes['reglages_photo_aide']) ?></p>
                                <?php if (isset($erreurs['photo'])) { ?>
                                    <p class="message-erreur"><?= htmlspecialchars($erreurs['photo']) ?></p>
                                <?php } ?>
                            </div>
                        </div>

                        <div class="groupe-champ">
                            <label for="pseudo"><?= htmlspecialchars($textes['inscription_pseudo']) ?></label>
                            <input type="text" id="pseudo" name="pseudo" required minlength="3" maxlength="20" class="champ"
                                value="<?= htmlspecialchars($pseudo) ?>">
                            <?php if (isset($erreurs['pseudo'])) { ?>
                                <p class="message-erreur"><?= htmlspecialchars($erreurs['pseudo']) ?></p>
                            <?php } ?>
                        </div>

                        <div class="groupe-champ">
                            <label for="date_naissance"><?= htmlspecialchars($textes['creer_profil_date']) ?></label>
                            <input type="date" id="date_naissance" name="date_naissance" required class="champ"
                                value="<?= htmlspecialchars($dateNaissance) ?>">
                            <?php if (isset($erreurs['date_naissance'])) { ?>
                                <p class="message-erreur"><?= htmlspecialchars($erreurs['date_naissance']) ?></p>
                            <?php } ?>
                        </div>

                        <!-- « Je suis » : 3 petites pilules -->
                        <fieldset class="choix-pilules">
                            <legend><?= htmlspecialchars($textes['creer_profil_genre']) ?></legend>
                            <label class="pilule">
                                <input type="radio" name="genre" value="femme" required <?php if ($genre === 'femme') { ?>checked<?php } ?>>
                                <?= htmlspecialchars($textes['genre_femme']) ?>
                            </label>
                            <label class="pilule">
                                <input type="radio" name="genre" value="homme" <?php if ($genre === 'homme') { ?>checked<?php } ?>>
                                <?= htmlspecialchars($textes['genre_homme']) ?>
                            </label>
                            <label class="pilule">
                                <input type="radio" name="genre" value="autre" <?php if ($genre === 'autre') { ?>checked<?php } ?>>
                                <?= htmlspecialchars($textes['genre_autre']) ?>
                            </label>
                            <?php if (isset($erreurs['genre'])) { ?>
                                <p class="message-erreur"><?= htmlspecialchars($erreurs['genre']) ?></p>
                            <?php } ?>
                        </fieldset>
                    </section>

                    <!-- Instagram -->
                    <section id="instagram" class="carte">
                        <h2><?= htmlspecialchars($textes['reglages_instagram']) ?></h2>
                        <label for="instagram"><?= htmlspecialchars($textes['creer_profil_instagram']) ?></label>
                        <!-- Le @ est affiché devant le champ -->
                        <div class="champ-instagram">
                            @<input type="text" id="instagram" name="instagram" required minlength="2" maxlength="31" class="champ"
                                value="<?= htmlspecialchars($instagram) ?>">
                        </div>
                        <?php if (isset($erreurs['instagram'])) { ?>
                            <p class="message-erreur"><?= htmlspecialchars($erreurs['instagram']) ?></p>
                        <?php } ?>
                    </section>

                    <div class="compte-enregistrer">
                        <button type="submit" name="enregistrer" class="bouton"><?= htmlspecialchars($textes['reglages_enregistrer']) ?></button>
                    </div>
                </form>

                <!-- Partagé avec : un petit formulaire par personne (en dehors du grand formulaire) -->
                <section class="carte">
                    <h3><?= htmlspecialchars($textes['reglages_partage_avec']) ?></h3>

                    <?php if (empty($partages)) { ?>
                        <p class="texte-doux"><?= htmlspecialchars($textes['reglages_aucun_partage']) ?></p>
                    <?php } else { ?>
                        <ul class="liste-partages">
                            <?php foreach ($partages as $unPartage) { ?>
                                <li>
                                    <?= htmlspecialchars($unPartage['pseudo']) ?>
                                    <form method="post">
                                        <button type="submit" name="retirer_partage" value="<?= htmlspecialchars($unPartage['id_profil']) ?>" class="bouton bouton-secondaire bouton-petit">
                                            <?= htmlspecialchars($textes['reglages_ne_plus_partager']) ?>
                                        </button>
                                    </form>
                                </li>
                            <?php } ?>
                        </ul>
                    <?php } ?>
                </section>

                <!-- Compte et sécurité -->
                <section id="compte" class="carte">
                    <h2><?= htmlspecialchars($textes['reglages_compte']) ?></h2>
                    <!-- Champ non modifiable : fond plus foncé -->
                    <p class="champ champ-fixe"><?= htmlspecialchars($textes['inscription_email']) ?> : <?= htmlspecialchars($compte->getEmail()) ?></p>
                    <p class="aide"><?= htmlspecialchars($textes['reglages_email_bientot']) ?></p>
                    <div class="boutons">
                        <a href="mot-de-passe.php" class="bouton bouton-secondaire bouton-petit"><?= htmlspecialchars($textes['reglages_modifier_mdp']) ?></a>
                        <a href="appareils.php" class="bouton bouton-secondaire bouton-petit"><?= htmlspecialchars($textes['reglages_appareils']) ?></a>
                    </div>
                </section>

                <!-- Supprimer mon compte -->
                <section id="supprimer" class="carte carte-danger">
                    <h2><?= htmlspecialchars($textes['reglages_supprimer']) ?></h2>
                    <p class="texte-doux"><?= htmlspecialchars($textes['reglages_supprimer_texte']) ?></p>
                    <a href="supprimer-compte.php" class="bouton"><?= htmlspecialchars($textes['reglages_supprimer']) ?></a>
                </section>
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
