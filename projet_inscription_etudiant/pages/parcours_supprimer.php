<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';
exiger_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: parcours.php'); exit; }
csrf_verifier();

$id = (int) ($_POST['id'] ?? 0);

$st = $pdo->prepare('SELECT departement_id FROM parcours WHERE id = ?');
$st->execute([$id]);
$departementId = $st->fetchColumn();

if ($departementId === false) {
    flash('Parcours introuvable.', 'erreur');
} else {
    $st = $pdo->prepare('SELECT COUNT(*) FROM students WHERE parcours_id = ?');
    $st->execute([$id]);
    $nbEtudiants = (int) $st->fetchColumn();

    $st = $pdo->prepare('SELECT COUNT(*) FROM parcours WHERE departement_id = ?');
    $st->execute([$departementId]);
    $nbParcours = (int) $st->fetchColumn();

    if ($nbEtudiants > 0) {
        flash("Suppression impossible : $nbEtudiants étudiant(s) suivent ce parcours.", 'erreur');
    } elseif ($nbParcours <= 2) {
        flash('Suppression impossible : un département doit garder au moins deux parcours.', 'erreur');
    } else {
        $pdo->prepare('DELETE FROM parcours WHERE id = ?')->execute([$id]);
        flash('Parcours supprimé avec succès.');
    }
}
header('Location: parcours.php');
exit;
