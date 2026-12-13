<?php
// « Suppression » d'un étudiant : il est archivé (archive = 1), jamais effacé.
// Ainsi son matricule ne peut pas être réattribué à quelqu'un d'autre.
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: etudiants.php'); exit; }
csrf_verifier();

$id = (int) ($_POST['id'] ?? 0);
$st = $pdo->prepare('UPDATE students SET archive = 1 WHERE student_id = ?');
$st->execute([$id]);

flash($st->rowCount() ? 'Étudiant supprimé avec succès (archivé, son matricule ne sera pas réattribué).' : 'Étudiant introuvable.',
      $st->rowCount() ? 'succes' : 'erreur');
header('Location: etudiants.php');
exit;
