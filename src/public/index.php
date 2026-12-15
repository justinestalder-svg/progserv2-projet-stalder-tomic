<?php

session_start();

require_once __DIR__ . '/../utils/autoloader.php';
require_once __DIR__ . '/../utils/langue.php';

use Profils\ProfilManager;
use Matchs\MatchDuoManager;
use Comptes\CompteManager;

// Est-ce que quelqu'un est connecté ?
$estConnecte = isset($_SESSION['id_compte']);

// Les 3 meilleurs matchs (seulement si la personne est connectée)
$meilleursMatchs = [];

if ($estConnecte) {
    $profilManager = new ProfilManager();
    $matchManager = new MatchDuoManager();
    $compteManager = new CompteManager();

    // On cherche le profil de la personne connectée
    // (il n'existe pas encore si elle n'a pas répondu aux questions du premier lancement)
    $monProfil = $profilManager->getProfilByCompteId($_SESSION['id_compte']);
    // Pas encore de profil : il faut d'abord répondre aux questions
    if ($monProfil === null) {
        header('Location: creer-profil.php');
        exit();
    }

    if ($monProfil !== null) {
        // Les matchs sont déjà triés du plus compatible au moins compatible
        $matchs = $matchManager->getMatchsByProfilId($monProfil->getId());

        foreach ($matchs as $match) {
            // On s'arrête quand on en a 3
            if (count($meilleursMatchs) === 3) {
                break;
            }

            // On retrouve l'autre personne du match, puis son pseudo
            $autreProfil = $profilManager->getProfilById($match->getIdAutreProfil($monProfil->getId()));
            $autreCompte = $compteManager->getCompteById($autreProfil->getIdCompte());

            $meilleursMatchs[] = [
                'id_match' => $match->getId(),
                'pseudo' => $autreCompte->getPseudo(),
                'age' => $autreProfil->getAge(),
                'score' => $match->getScoreGlobal(),
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SoundMatch</title>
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
        <!-- Visiteur : choix de la langue + liens vers le compte -->
        <header>
            <nav>
                <a href="index.php" class="logo">SoundMatch</a>
                <span class="menu-liens">
                    <a href="?langue=fr"><?= htmlspecialchars($textes['francais']) ?></a> | <a href="?langue=en"><?= htmlspecialchars($textes['anglais']) ?></a>
                </span>
                <a href="connexion.php" class="bouton-contour"><?= htmlspecialchars($textes['accueil_se_connecter']) ?></a>
                <a href="inscription.php" class="bouton-plein"><?= htmlspecialchars($textes['accueil_creer_compte']) ?></a>
            </nav>
        </header>
    <?php } ?>

    <main>
        <!-- Accroche -->
        <section class="hero">
            <!-- Colonne de gauche : le texte -->
            <div class="hero-texte">
                <p class="sur-titre"><?= htmlspecialchars($textes['accueil_sur_titre']) ?></p>
                <h1><?= htmlspecialchars($textes['accueil_accroche']) ?></h1>
                <p class="texte-doux"><?= htmlspecialchars($textes['accueil_texte']) ?></p>

                <?php if ($estConnecte) { ?>
                    <p><?= htmlspecialchars($textes['profil_bonjour']) ?> <?= htmlspecialchars($_SESSION['pseudo']) ?> 👋</p>
                <?php } ?>

                <div class="boutons">
                    <?php if ($estConnecte) { ?>
                        <a href="session.php" class="bouton-plein"><?= htmlspecialchars($textes['accueil_commencer']) ?></a>
                    <?php } else { ?>
                        <a href="inscription.php" class="bouton-plein"><?= htmlspecialchars($textes['accueil_creer_compte']) ?></a>
                    <?php } ?>

                    <a href="#comment" class="bouton-contour"><?= htmlspecialchars($textes['menu_comment']) ?></a>
                </div>
            </div>

            <!-- Colonne de droite : carte décorative (pas cliquable) -->
            <div class="carte carte-session" aria-hidden="true">
                <div class="carte-session-haut">
                    <strong><?= htmlspecialchars($textes['session_titre']) ?></strong>
                    <span class="texte-doux">0/20</span>
                </div>
                <div class="pochette">
                    <div class="disque"></div>
                </div>
                <div class="boutons">
                    <span class="bouton-contour">✕ <?= htmlspecialchars($textes['session_ignore']) ?></span>
                    <span class="bouton-plein">✓ <?= htmlspecialchars($textes['session_aime']) ?></span>
                </div>
            </div>
        </section>

        <!-- Le concept : 3 étapes -->
        <section id="concept">
            <p class="sur-titre"><?= htmlspecialchars($textes['menu_concept']) ?></p>
            <h2><?= htmlspecialchars($textes['concept_titre']) ?></h2>
            <ol class="etapes">
                <li class="carte">
                    <span class="chiffre">1</span>
                    <h3><?= htmlspecialchars($textes['concept_ecoute_titre']) ?></h3>
                    <p class="texte-doux"><?= htmlspecialchars($textes['concept_ecoute_texte']) ?></p>
                </li>
                <li class="carte">
                    <span class="chiffre">2</span>
                    <h3><?= htmlspecialchars($textes['concept_choisis_titre']) ?></h3>
                    <p class="texte-doux"><?= htmlspecialchars($textes['concept_choisis_texte']) ?></p>
                </li>
                <li class="carte">
                    <span class="chiffre">3</span>
                    <h3><?= htmlspecialchars($textes['concept_match_titre']) ?></h3>
                    <p class="texte-doux"><?= htmlspecialchars($textes['concept_match_texte']) ?></p>
                </li>
            </ol>
        </section>

        <!-- Comment ça marche ? -->
        <section id="comment" class="carte comment">
            <!-- À gauche : l'explication -->
            <div>
                <h2><?= htmlspecialchars($textes['menu_comment']) ?></h2>
                <p class="texte-doux"><?= htmlspecialchars($textes['comment_texte']) ?></p>
            </div>

            <!-- À droite : l'exemple Toi + Léa -->
            <div class="exemple">
                <p class="sur-titre"><?= htmlspecialchars($textes['comment_exemple_titre']) ?></p>
                <div class="exemple-ligne">
                    <span class="cercle cercle-accent"><?= htmlspecialchars($textes['comment_toi']) ?></span>
                    <span class="pourcentage">86%</span>
                    <span class="cercle"><?= htmlspecialchars($textes['comment_lea']) ?></span>
                </div>
                <p class="texte-doux"><?= htmlspecialchars($textes['comment_exemple']) ?></p>
            </div>
        </section>

        <!-- Tes meilleurs matchs (seulement si connecté) -->
        <?php if ($estConnecte) { ?>
            <section class="meilleurs-matchs">
                <h2><?= htmlspecialchars($textes['accueil_meilleurs_matchs']) ?></h2>

                <?php if (empty($meilleursMatchs)) { ?>
                    <p class="texte-doux"><?= htmlspecialchars($textes['accueil_aucun_match']) ?></p>
                    <a href="session.php" class="bouton-plein"><?= htmlspecialchars($textes['accueil_commencer']) ?></a>
                <?php } else { ?>
                    <ul class="grille-matchs">
                        <?php foreach ($meilleursMatchs as $unMatch) { ?>
                            <li>
                                <a href="compatibilite.php?id=<?= htmlspecialchars($unMatch['id_match']) ?>" class="carte carte-match">
                                    <span class="cercle"><?= htmlspecialchars(mb_strtoupper(mb_substr($unMatch['pseudo'], 0, 1))) ?></span>
                                    <span class="match-nom">
                                        <strong><?= htmlspecialchars($unMatch['pseudo']) ?></strong>
                                        <span class="texte-doux"><?= htmlspecialchars($unMatch['age']) ?> <?= htmlspecialchars($textes['accueil_ans']) ?></span>
                                    </span>
                                    <span class="pourcentage"><?= htmlspecialchars($unMatch['score']) ?>%</span>
                                </a>
                            </li>
                        <?php } ?>
                    </ul>
                    <a href="matchs.php" class="bouton-contour voir-tous"><?= htmlspecialchars($textes['accueil_voir_matchs']) ?></a>
                <?php } ?>
            </section>
        <?php } ?>
    </main>

    <footer>
        <p class="texte-doux"><?= htmlspecialchars($textes['accueil_description']) ?></p>
    </footer>

    <?php if (!$cookiesAcceptes) { ?>
        <p>
            <?= htmlspecialchars($textes['cookies_message']) ?>
            <a href="?cookies=ok"><?= htmlspecialchars($textes['cookies_ok']) ?></a>
        </p>
    <?php } ?>
</body>

</html>
