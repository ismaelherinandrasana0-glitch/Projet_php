<?php
session_start();
$_SESSION = [];       // on vide la session
session_destroy();    // on la détruit
header('Location: connexion.php?deco=1');
exit;
