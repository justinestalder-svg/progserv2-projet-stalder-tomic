<?php

session_start();

require_once __DIR__ . '/../utils/autoloader.php';
require_once __DIR__ . '/../utils/langue.php';

use Profils\ProfilManager;
use Series\SerieManager;
use Sessions\SessionEcoute;
use Sessions\SessionEcouteManager;
use Reactions\Reaction;
use Reactions\ReactionManager;
use Favoris\Favori;
use Favoris\FavoriManager;
use Genres\GenreMusicalManager;
use Matchs\CalculMatch;

// Page privée : si personne n'est connecté, on renvoie vers la connexion
if (!isset($_SESSION['id_compte'])) {
    header('Location: connexion.php');
    exit();
}

$profilManager = new ProfilManager();
$serieManager = new SerieManager();
$sessionManager = new SessionEcouteManager();
$reactionManager = new ReactionManager();
$favoriManager = new FavoriManager();
$genreManager = new GenreMusicalManager();

// Il faut un profil pour faire une session
$profil = $profilManager->getProfilByCompteId($_SESSION['id_compte']);

if ($profil === null) {
    header('Location: creer-profil.php');
    exit();
}

// ===== Écran de fin : après le 20e choix =====
if (isset($_GET['fin'])) {
    $sessionTerminee = $sessionManager->getSessionEcouteById((int) $_GET['fin']);

    // On vérifie que cette session est bien celle de la personne connectée
    if ($sessionTerminee === null || $sessionTerminee->getIdProfil() !== $profil->getId()) {
        header('Location: session.php');
        exit();
    }

    // On compte les « J'aime »
    $nbAimes = 0;
    $nbExtraitsSession = 0;
    foreach ($reactionManager->getReactionsBySession($sessionTerminee->getId()) as $reaction) {
        $nbExtraitsSession++;
        if ($reaction->getChoix() === 'aime') {
            $nbAimes++;
        }
    }
}

// ===== La session en cours =====
if (!isset($_GET['fin'])) {
    // On prend la première série de la base
    $series = $serieManager->getSeries();

    if (empty($series)) {
        $serie = null;
    } else {
        $serie = $series[0];

        // On reprend la session en cours, ou on en crée une nouvelle
        $session = $sessionManager->getSessionEnCoursByProfil($profil->getId());

        if ($session === null) {
            $session = new SessionEcoute(null, new DateTimeImmutable(), 'en_cours', $profil->getId(), $serie->getId());
            $session->setId($sessionManager->addSessionEcoute($session));
        }

        // Les 20 extraits de la série, dans l'ordre (rang 1 à 20)
        $extraits = $serieManager->getExtraitsBySerie($session->getIdSerie());

        // Les choix déjà faits : [id de l'extrait => 'aime' ou 'ignore']
        $choix = [];
        foreach ($reactionManager->getReactionsBySession($session->getId()) as $reaction) {
            $choix[$reaction->getIdExtrait()] = $reaction->getChoix();
        }

        // La position de l'extrait en cours = nombre de choix déjà faits
        $position = count($choix);
        $extraitEnCours = $extraits[$position];

        // ===== Les boutons (formulaires) =====
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';

            if ($action === 'aime' || $action === 'ignore') {
                // On enregistre le choix pour l'extrait en cours
                $reactionManager->addReaction(new Reaction($session->getId(), $extraitEnCours->getId(), $action, new DateTimeImmutable()));

                // C'était le dernier extrait : la session est terminée
                if ($position + 1 === count($extraits)) {
                    $sessionTerminee = new SessionEcoute($session->getId(), $session->getDateDebut(), 'terminee', $session->getIdProfil(), $session->getIdSerie());
                    $sessionManager->updateSessionEcoute($sessionTerminee);
                    // On recalcule les matchs avec les nouvelles réponses
                    $calculMatch = new CalculMatch();
                    $calculMatch->mettreAJourMatchs($profil->getId());

                    header('Location: session.php?fin=' . $session->getId());
                    exit();
                }
            } else if ($action === 'precedent' && $position > 0) {
                // On annule le dernier choix
                $reactionManager->removeReaction($session->getId(), $extraits[$position - 1]->getId());
            } else if ($action === 'favori') {
                // On ajoute ou on retire l'extrait en cours des favoris
                if ($favoriManager->getFavoriById($profil->getId(), $extraitEnCours->getId()) === null) {
                    $favoriManager->addFavori(new Favori($profil->getId(), $extraitEnCours->getId(), new DateTimeImmutable()));
                } else {
                    $favoriManager->removeFavori($profil->getId(), $extraitEnCours->getId());
                }
            } else if ($action === 'quitter') {
                // On abandonne la session : ses réactions ne sont pas gardées
                $reactionManager->removeReactionsBySession($session->getId());
                $sessionManager->removeSessionEcoute($session->getId());

                header('Location: index.php');
                exit();
            }

            // On recharge la page (évite de renvoyer le formulaire avec F5)
            header('Location: session.php');
            exit();
        }

        // ===== Ce qu'on affiche =====
        // Compteurs
        $nbAimes = 0;
        $nbIgnores = 0;
        foreach ($choix as $unChoix) {
            if ($unChoix === 'aime') {
                $nbAimes++;
            } else {
                $nbIgnores++;
            }
        }

        // Barre de progression : un symbole par extrait
        // ✓ = aimé, ✕ = ignoré, ● = en cours, · = à venir
        $barre = [];
        foreach ($extraits as $numero => $unExtrait) {
            if (isset($choix[$unExtrait->getId()])) {
                if ($choix[$unExtrait->getId()] === 'aime') {
                    $barre[] = '✓';
                } else {
                    $barre[] = '✕';
                }
            } else if ($numero === $position) {
                $barre[] = '●';
            } else {
                $barre[] = '·';
            }
        }

        // Le nom du genre de l'extrait en cours
        $genre = $genreManager->getGenreMusicalById($extraitEnCours->getIdGenre());

        // Couleur de la pochette (beige si l'extrait n'en a pas)
        $couleurPochette = $extraitEnCours->getCouleurPochette();
        if ($couleurPochette === null) {
            $couleurPochette = '#E3DACC';
        }

        // Est-ce que l'extrait en cours est dans les favoris ?
        $estFavori = $favoriManager->getFavoriById($profil->getId(), $extraitEnCours->getId()) !== null;
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($textes['session_titre']) ?> | SoundMatch</title>
    <!-- Polices de la maquette (Google Fonts) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700&family=DM+Sans:wght@400;700&display=swap" rel="stylesheet">
    <!-- Notre CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <?php require __DIR__ . '/../includes/entete.php'; ?>

    <main class="page-session">
        <?php if (isset($_GET['fin'])) { ?>
            <!-- Écran de fin -->
            <div class="carte">
                <h1><?= htmlspecialchars($textes['session_terminee']) ?></h1>
                <p class="texte-doux"><?= htmlspecialchars($textes['session_resultat_debut']) ?> <?= htmlspecialchars($nbAimes) ?> <?= htmlspecialchars($textes['session_resultat_fin']) ?> <?= htmlspecialchars($nbExtraitsSession) ?>.</p>
                <div class="boutons">
                    <a href="session.php" class="bouton"><?= htmlspecialchars($textes['session_nouvelle']) ?></a>
                    <a href="matchs.php" class="bouton bouton-secondaire"><?= htmlspecialchars($textes['session_voir_matchs']) ?></a>
                </div>
            </div>

        <?php } else if ($serie === null) { ?>
            <!-- Pas encore de musiques dans la base -->
            <div class="carte">
                <h1><?= htmlspecialchars($textes['session_titre']) ?></h1>
                <p class="texte-doux"><?= htmlspecialchars($textes['session_aucune_serie']) ?></p>
            </div>

        <?php } else if (isset($_GET['quitter'])) { ?>
            <!-- Fenêtre « Quitter la session » -->
            <div class="carte">
                <h1><?= htmlspecialchars($textes['session_quitter_titre']) ?></h1>
                <p class="texte-doux"><?= htmlspecialchars($textes['session_quitter_texte']) ?></p>
                <form method="post">
                    <button type="submit" name="action" value="quitter" class="bouton bouton-large"><?= htmlspecialchars($textes['session_quitter_bouton']) ?></button>
                </form>
                <div class="bas-carte">
                    <a href="session.php"><?= htmlspecialchars($textes['session_continuer']) ?></a>
                </div>
            </div>

        <?php } else { ?>
            <!-- La session en cours -->
            <!-- En haut : « Ta session / Extrait 8 / 20 » à gauche, compteurs à droite -->
            <div class="session-haut">
                <div>
                    <h1 class="sur-titre"><?= htmlspecialchars($textes['session_titre']) ?></h1>
                    <p class="titre-extrait">
                        <?= htmlspecialchars($textes['session_extrait']) ?> <?= htmlspecialchars($position + 1) ?>
                        <span class="texte-doux">/ <?= htmlspecialchars(count($extraits)) ?></span>
                    </p>
                </div>
                <div class="session-droite">
                    <a href="session.php?quitter=1" class="aide">✕ <?= htmlspecialchars($textes['session_quitter_lien']) ?></a>
                    <p class="pastilles">
                        <span class="pastille pastille-aime">✓ <?= htmlspecialchars($nbAimes) ?> <?= htmlspecialchars($textes['session_aimes']) ?></span>
                        <span class="pastille pastille-ignore">✕ <?= htmlspecialchars($nbIgnores) ?> <?= htmlspecialchars($textes['session_ignores']) ?></span>
                    </p>
                </div>
            </div>

            <!-- Barre de progression : un petit trait par extrait -->
            <!-- (● = en cours, · = à venir, ✓ ou ✕ = déjà fait) -->
            <div class="traits-progression" aria-hidden="true">
                <?php foreach ($barre as $symbole) { ?>
                    <?php if ($symbole === '●') { ?>
                        <div class="trait trait-actuel"></div>
                    <?php } else if ($symbole === '·') { ?>
                        <div class="trait"></div>
                    <?php } else { ?>
                        <div class="trait trait-fait"></div>
                    <?php } ?>
                <?php } ?>
            </div>

            <!-- Carte de l'extrait (avec les boutons J'ignore / J'aime) -->
            <div class="carte carte-extrait">
                <section>
                    <!-- La couleur vient de la base : c'est pour ça qu'elle reste dans style="" -->
                    <div class="pochette-extrait" style="background-color: <?= htmlspecialchars($couleurPochette) ?>;"></div>
                    <h2><?= htmlspecialchars($extraitEnCours->getTitre()) ?></h2>
                    <p class="extrait-infos">
                        <?= htmlspecialchars($extraitEnCours->getArtiste()) ?> ·
                        <span class="extrait-genre"><?= htmlspecialchars($genre->getLibelle()) ?></span>
                    </p>

                    <!-- Lecteur audio : démarre tout seul (autoplay) et recommence à la fin (loop) -->
                    <audio src="<?= htmlspecialchars($extraitEnCours->getUrlAudio()) ?>" controls autoplay loop class="lecteur"></audio>

                    <form method="post">
                        <button type="submit" name="action" value="favori" class="bouton bouton-secondaire bouton-petit">
                            <?php if ($estFavori) { ?>★ <?= htmlspecialchars($textes['session_retirer_favori']) ?><?php } else { ?>☆ <?= htmlspecialchars($textes['session_ajouter_favori']) ?><?php } ?>
                        </button>
                    </form>
                </section>

                <!-- J'ignore / J'aime : 2 gros boutons côte à côte -->
                <form method="post" class="choix-session">
                    <button type="submit" name="action" value="ignore" class="bouton bouton-secondaire bouton-gros">✕ <?= htmlspecialchars($textes['session_ignore']) ?></button>
                    <button type="submit" name="action" value="aime" class="bouton bouton-gros">✓ <?= htmlspecialchars($textes['session_aime']) ?></button>
                </form>
            </div>

            <?php if ($position > 0) { ?>
                <form method="post" class="session-precedent">
                    <button type="submit" name="action" value="precedent" class="bouton bouton-secondaire bouton-petit"><?= htmlspecialchars($textes['session_precedent']) ?></button>
                </form>
            <?php } ?>
        <?php } ?>
    </main>

    <?php if (!$cookiesAcceptes) { ?>
        <p>
            <?= htmlspecialchars($textes['cookies_message']) ?>
            <a href="?cookies=ok"><?= htmlspecialchars($textes['cookies_ok']) ?></a>
        </p>
    <?php } ?>
</body>

</html>
