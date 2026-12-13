<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';
exiger_admin();

// READ : départements avec le nombre de parcours et d'étudiants
$departements = $pdo->query('
    SELECT d.*,
           (SELECT COUNT(*) FROM parcours p  WHERE p.departement_id = d.id) AS nb_parcours,
           (SELECT COUNT(*) FROM students s  WHERE s.departement_id = d.id) AS nb_etudiants
    FROM departements d
    ORDER BY d.prefixe')->fetchAll();

$titre = 'Départements';
$menu  = 'departements';
include '../includes/header.php';
?>

<div class="entete-page">
    <h2 class="titre-page">Départements <span class="badge"><?= count($departements) ?></span></h2>
    <a href="departement_form.php" class="btn">+ Ajouter un département</a>
</div>

<div class="card">
    <table>
        <tr><th>Nom</th><th>Code</th><th>Préfixe</th><th>Plage de matricules</th><th>Parcours</th><th>Étudiants</th><th>Actions</th></tr>
        <?php foreach ($departements as $d): ?>
        <tr>
            <td><strong><?= h($d['nom']) ?></strong></td>
            <td><?= h($d['code']) ?></td>
            <td><span class="badge"><?= $d['prefixe'] ?></span></td>
            <td><?= $d['prefixe'] * 1000 ?> à <?= $d['prefixe'] * 1000 + 999 ?></td>
            <td><?= $d['nb_parcours'] ?></td>
            <td><?= $d['nb_etudiants'] ?></td>
            <td class="actions">
                <a href="departement_form.php?id=<?= $d['id'] ?>" class="btn btn-sm">✏️ Modifier</a>
                <?= bouton_supprimer('departement_supprimer.php', (int) $d['id'],
                    'Vous allez supprimer le département ' . $d['nom'] . ($d['nb_parcours'] ? ' et ses ' . $d['nb_parcours'] . ' parcours' : '') . '. Impossible s\'il contient des étudiants.') ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
