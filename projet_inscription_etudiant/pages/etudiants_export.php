<?php
// Export CSV de la liste des étudiants (s'ouvre dans Excel)
require_once '../includes/auth.php';
require_once '../config/database.php';

$lignes = $pdo->query("
    SELECT s.student_id, s.nom, s.prenom, s.date_naissance, s.sexe, s.email, s.telephone, s.ville,
           d.nom AS departement, p.nom AS parcours,
           (SELECT i.niveau FROM inscriptions i WHERE i.student_id = s.student_id
            ORDER BY i.annee_academique DESC LIMIT 1) AS niveau
    FROM students s
    JOIN departements d ON d.id = s.departement_id
    JOIN parcours     p ON p.id = s.parcours_id
    WHERE s.archive = 0
    ORDER BY s.student_id");

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="etudiants_' . date('Y-m-d') . '.csv"');

$sortie = fopen('php://output', 'w');
fwrite($sortie, "\xEF\xBB\xBF");   // pour que Excel lise bien les accents
fputcsv($sortie, ['Matricule', 'Nom', 'Prénom', 'Date de naissance', 'Sexe', 'E-mail', 'Téléphone', 'Ville', 'Département', 'Parcours', 'Niveau'], ';', '"', '');
foreach ($lignes as $l) {
    fputcsv($sortie, $l, ';', '"', '');
}
fclose($sortie);
