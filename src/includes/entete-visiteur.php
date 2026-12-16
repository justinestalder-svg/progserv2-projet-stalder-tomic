<?php
// En-tête des pages publiques (personne non connectée) : logo + choix de la langue.
// On l'inclut avec :
// require __DIR__ . '/../includes/entete-visiteur.php';
// Il utilise $langue et $textes, qui viennent de utils/langue.php.

/** @var string $langue */

// Début des liens de langue.
// Sur la page « nouveau mot de passe », le lien du mail contient un jeton :
// on le garde dans le lien, sinon la page dirait « lien invalide » après le changement de langue.
$debutLienLangue = '?';
if (isset($_GET['jeton']) && is_string($_GET['jeton'])) {
    $debutLienLangue = '?jeton=' . urlencode($_GET['jeton']) . '&';
}
?>
<header class="barre-publique">
    <!-- Logo : un rond orange + le nom du site -->
    <a href="index.php" class="logo">
        <span class="logo-rond"></span>
        SoundMatch
    </a>

    <!-- Choix de la langue : la langue active est soulignée -->
    <span class="langues">
        <?php if ($langue === 'fr') { ?>
            <a href="<?= htmlspecialchars($debutLienLangue . 'langue=fr') ?>" class="langue-active">FR</a>
        <?php } else { ?>
            <a href="<?= htmlspecialchars($debutLienLangue . 'langue=fr') ?>">FR</a>
        <?php } ?>
        ·
        <?php if ($langue === 'en') { ?>
            <a href="<?= htmlspecialchars($debutLienLangue . 'langue=en') ?>" class="langue-active">EN</a>
        <?php } else { ?>
            <a href="<?= htmlspecialchars($debutLienLangue . 'langue=en') ?>">EN</a>
        <?php } ?>
    </span>
</header>
