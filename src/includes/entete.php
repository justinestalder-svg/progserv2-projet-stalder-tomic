<?php
// En-tête commun des pages connectées (menu).
// On l'inclut dans chaque page privée avec :
// require __DIR__ . '/../includes/entete.php';
// Il utilise $textes et $langue, qui viennent de utils/langue.php.

/** @var array $textes */
/** @var string $langue */

// Nom du fichier de la page actuelle (ex. "matchs.php"), pour mettre son lien en avant
$pageActuelle = basename($_SERVER['SCRIPT_NAME']);
?>
<header class="barre-connecte">
    <nav>
        <!-- À gauche : le logo -->
        <a href="index.php" class="logo">
            <span class="logo-rond"></span>
            SoundMatch
        </a>

        <!-- Au centre : les liens du site (celui de la page actuelle est dans une pilule) -->
        <div class="menu-centre">
            <a href="index.php#concept"><?= htmlspecialchars($textes['menu_concept']) ?></a>
            <a href="index.php#comment"><?= htmlspecialchars($textes['menu_comment']) ?></a>
            <?php if ($pageActuelle === 'matchs.php') { ?>
                <a href="matchs.php" class="lien-actif"><?= htmlspecialchars($textes['menu_matchs']) ?></a>
            <?php } else { ?>
                <a href="matchs.php"><?= htmlspecialchars($textes['menu_matchs']) ?></a>
            <?php } ?>
            <?php if ($pageActuelle === 'favoris.php') { ?>
                <a href="favoris.php" class="lien-actif"><?= htmlspecialchars($textes['menu_favoris']) ?></a>
            <?php } else { ?>
                <a href="favoris.php"><?= htmlspecialchars($textes['menu_favoris']) ?></a>
            <?php } ?>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') { ?>
                <?php if ($pageActuelle === 'admin.php') { ?>
                    <a href="admin.php" class="lien-actif"><?= htmlspecialchars($textes['menu_admin']) ?></a>
                <?php } else { ?>
                    <a href="admin.php"><?= htmlspecialchars($textes['menu_admin']) ?></a>
                <?php } ?>
            <?php } ?>
        </div>

        <!-- À droite : langue, réglages, déconnexion -->
        <div class="menu-droite">
            <!-- Rond de langue : affiche la langue actuelle, un clic passe à l'autre -->
            <?php if ($langue === 'fr') { ?>
                <a href="?langue=en" class="rond-icone" title="<?= htmlspecialchars($textes['anglais']) ?>">FR</a>
            <?php } else { ?>
                <a href="?langue=fr" class="rond-icone" title="<?= htmlspecialchars($textes['francais']) ?>">EN</a>
            <?php } ?>

            <!-- Rond avec l'icône des réglages -->
            <a href="reglages.php" class="rond-icone" title="<?= htmlspecialchars($textes['menu_reglages']) ?>" aria-label="<?= htmlspecialchars($textes['menu_reglages']) ?>">⚙</a>

            <a href="deconnexion.php" class="bouton bouton-secondaire bouton-petit"><?= htmlspecialchars($textes['menu_deconnexion']) ?></a>
        </div>
    </nav>
</header>
