<?php
// Remet un étudiant archivé dans la liste
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: etudiants.php'); exit; }
csrf_verifier();

$pdo->prepare('UPDATE students SET archive = 0 WHERE student_id = ?')->execute([(int) ($_POST['id'] ?? 0)]);

flash('Étudiant restauré avec succès.');
header('Location: etudiants.php');
exit;
