<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';
exiger_admin();

$liste = $pdo->query('
    SELECT p.*, d.nom AS departement,
           (SELECT COUNT(*) FROM students s WHERE s.parcours_id = p.id) AS nb_etudiants
    FROM parcours p
    JOIN departements d ON d.id = p.departement_id
    ORDER BY d.nom, p.nom')->fetchAll();

$titre = 'Parcours';
$menu  = 'parcours';
include '../includes/header.php';
?>

<div class="entete-page">
    <h2 class="titre-page">Parcours <span class="badge"><?= count($liste) ?></span></h2>
    <a href="parcours_form.php" class="btn">+ Ajouter un parcours</a>
</div>

<div class="card">
    <table>
        <tr><th>Parcours</th><th>Département</th><th>Étudiants</th><th>Actions</th></tr>
        <?php foreach ($liste as $p): ?>
        <tr>
            <td><strong><?= h($p['nom']) ?></strong></td>
            <td><?= h($p['departement']) ?></td>
            <td><?= $p['nb_etudiants'] ?></td>
            <td class="actions">
                <a href="parcours_form.php?id=<?= $p['id'] ?>" class="btn btn-sm">✏️ Modifier</a>
                <?= bouton_supprimer('parcours_supprimer.php', (int) $p['id'],
                    'Vous allez supprimer le parcours ' . $p['nom'] . ' (' . $p['departement'] . ').') ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
