<?php

session_start();

require_once __DIR__ . '/../utils/autoloader.php';
require_once __DIR__ . '/../utils/langue.php';

use Comptes\Compte;
use Comptes\CompteManager;

// Page privée : si personne n'est connecté, on renvoie vers la connexion
if (!isset($_SESSION['id_compte'])) {
    header('Location: connexion.php');
    exit();
}

// Page réservée aux admins : sinon, accès refusé
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: 403.php');
    exit();
}

$compteManager = new CompteManager();

// Message d'erreur affiché au-dessus du tableau (vide = pas d'erreur)
$erreur = '';

// Changement du rôle d'un compte
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'changer_role') {
    $idCompte = 0;
    if (isset($_POST['id_compte'])) {
        $idCompte = (int) $_POST['id_compte'];
    }

    $role = '';
    if (isset($_POST['role'])) {
        $role = $_POST['role'];
    }

    if (!in_array($role, Compte::ROLES, true)) {
        $erreur = $textes['erreur_role_invalide'];
    } elseif ($idCompte === $_SESSION['id_compte']) {
        // L'admin ne peut pas modifier son propre rôle
        $erreur = $textes['erreur_role_propre_compte'];
    } else {
        $compteManager->updateRole($idCompte, $role);
        header('Location: admin.php');
        exit();
    }
}

// Suppression d'un compte (après confirmation)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'supprimer') {
    $idCompte = 0;
    if (isset($_POST['id_compte'])) {
        $idCompte = (int) $_POST['id_compte'];
    }

    if ($idCompte === $_SESSION['id_compte']) {
        // L'admin ne peut pas supprimer son propre compte
        $erreur = $textes['erreur_supprimer_propre_compte'];
    } else {
        $compteManager->removeCompte($idCompte);
        header('Location: admin.php');
        exit();
    }
}

// Compte à supprimer, pour afficher la demande de confirmation (null = rien à confirmer)
$compteASupprimer = null;
if (isset($_GET['supprimer'])) {
    $idASupprimer = (int) $_GET['supprimer'];
    if ($idASupprimer !== $_SESSION['id_compte']) {
        $compteASupprimer = $compteManager->getCompteById($idASupprimer);
    }
}

// Tous les comptes, pour le tableau
$comptes = $compteManager->getComptes();

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($textes['admin_titre']) ?> | SoundMatch</title>
    <!-- Polices de la maquette (Google Fonts) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700&family=DM+Sans:wght@400;700&display=swap" rel="stylesheet">
    <!-- Notre CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <?php require __DIR__ . '/../includes/entete.php'; ?>

    <main class="page-admin">
        <h1><?= htmlspecialchars($textes['admin_titre']) ?></h1>

        <?php if ($erreur !== '') { ?>
            <p class="message-erreur"><?= htmlspecialchars($erreur) ?></p>
        <?php } ?>

        <?php if ($compteASupprimer !== null) { ?>
            <!-- Demande de confirmation avant de supprimer -->
            <div class="carte carte-confirmation">
                <p>
                    <?= htmlspecialchars($textes['admin_supprimer_confirmation_debut']) ?>
                    <?= htmlspecialchars($compteASupprimer->getPseudo()) ?><?= htmlspecialchars($textes['admin_supprimer_confirmation_fin']) ?>
                </p>
                <form method="post">
                    <input type="hidden" name="action" value="supprimer">
                    <input type="hidden" name="id_compte" value="<?= htmlspecialchars($compteASupprimer->getId()) ?>">
                    <button type="submit" class="bouton"><?= htmlspecialchars($textes['admin_supprimer_oui']) ?></button>
                </form>
                <a href="admin.php" class="bouton bouton-secondaire"><?= htmlspecialchars($textes['admin_supprimer_annuler']) ?></a>
            </div>
        <?php } ?>

        <!-- Le tableau dans une carte (on peut le faire défiler sur petit écran) -->
        <div class="carte carte-tableau">
            <table class="tableau">
                <thead>
                    <tr>
                        <th><?= htmlspecialchars($textes['admin_pseudo']) ?></th>
                        <th><?= htmlspecialchars($textes['admin_email']) ?></th>
                        <th><?= htmlspecialchars($textes['admin_role']) ?></th>
                        <th><?= htmlspecialchars($textes['admin_date_inscription']) ?></th>
                        <th><?= htmlspecialchars($textes['admin_actions']) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($comptes as $compte) { ?>
                        <tr>
                            <td><?= htmlspecialchars($compte->getPseudo()) ?></td>
                            <td><?= htmlspecialchars($compte->getEmail()) ?></td>
                            <td><?= htmlspecialchars($compte->getRole()) ?></td>
                            <td><?= htmlspecialchars($compte->getDateInscription()->format('d.m.Y')) ?></td>
                            <td>
                                <?php if ($compte->getId() === $_SESSION['id_compte']) { ?>
                                    -
                                <?php } else { ?>
                                    <form method="post" class="formulaire-ligne">
                                        <input type="hidden" name="action" value="changer_role">
                                        <input type="hidden" name="id_compte" value="<?= htmlspecialchars($compte->getId()) ?>">
                                        <select name="role" class="champ champ-petit">
                                            <?php foreach (Compte::ROLES as $role) { ?>
                                                <option value="<?= htmlspecialchars($role) ?>" <?php if ($role === $compte->getRole()) { ?>selected<?php } ?>>
                                                    <?= htmlspecialchars($textes['admin_role_' . $role]) ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                        <button type="submit" class="bouton bouton-secondaire bouton-petit"><?= htmlspecialchars($textes['admin_enregistrer']) ?></button>
                                    </form>
                                    <a href="admin.php?supprimer=<?= htmlspecialchars($compte->getId()) ?>" class="lien-danger"><?= htmlspecialchars($textes['admin_supprimer']) ?></a>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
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
