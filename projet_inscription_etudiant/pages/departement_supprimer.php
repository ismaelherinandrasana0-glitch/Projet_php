<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';
exiger_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: departements.php'); exit; }
csrf_verifier();

$id = (int) ($_POST['id'] ?? 0);

// Refus s'il reste des étudiants (même archivés) : leurs matricules dépendent de ce département
$st = $pdo->prepare('SELECT COUNT(*) FROM students WHERE departement_id = ?');
$st->execute([$id]);
$nb = (int) $st->fetchColumn();

if ($nb > 0) {
    flash("Suppression impossible : $nb étudiant(s) sont rattachés à ce département.", 'erreur');
} else {
    // Les parcours du département sont supprimés avec lui (ON DELETE CASCADE)
    $pdo->prepare('DELETE FROM departements WHERE id = ?')->execute([$id]);
    flash('Département supprimé avec succès.');
}
header('Location: departements.php');
exit;
