<?php
// En-tête commun des pages connectées (menu).
// On l'inclut dans chaque page privée avec :
// require __DIR__ . '/../includes/entete.php';
// Il utilise $textes, qui vient de utils/langue.php.

/** @var array $textes */
?>
<header>
    <nav>
        <a href="index.php" class="logo">SoundMatch</a>
        <a href="index.php#concept"><?= htmlspecialchars($textes['menu_concept']) ?></a>
        <a href="index.php#comment"><?= htmlspecialchars($textes['menu_comment']) ?></a>
        <a href="matchs.php"><?= htmlspecialchars($textes['menu_matchs']) ?></a>
        <a href="favoris.php"><?= htmlspecialchars($textes['menu_favoris']) ?></a>
        <a href="?langue=fr">FR</a> | <a href="?langue=en">EN</a>
        <a href="reglages.php"><?= htmlspecialchars($textes['menu_reglages']) ?></a>
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') { ?>
            <a href="admin.php"><?= htmlspecialchars($textes['menu_admin']) ?></a>
        <?php } ?>
        <a href="deconnexion.php" class="bouton-contour"><?= htmlspecialchars($textes['menu_deconnexion']) ?></a>
    </nav>
</header>
