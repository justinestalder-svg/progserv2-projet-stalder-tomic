<?php

session_start();

// Détruit la session
session_destroy();

// Retour à la page de connexion
header('Location: connexion.php');
exit();
