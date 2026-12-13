<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';

// ----- Chiffres des cartes -----
$total      = (int) $pdo->query('SELECT COUNT(*) FROM students WHERE archive = 0')->fetchColumn();
$ce_mois    = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE archive = 0
                                 AND DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')")->fetchColumn();
$nb_dep     = (int) $pdo->query('SELECT COUNT(*) FROM departements')->fetchColumn();
$nb_par     = (int) $pdo->query('SELECT COUNT(*) FROM parcours')->fetchColumn();
$en_attente = (int) $pdo->query("SELECT COUNT(*) FROM inscriptions WHERE statut = 'en_attente'")->fetchColumn();

// ----- Répartition par département et par parcours -----
$par_dep = $pdo->query('
    SELECT d.nom, COUNT(s.student_id) AS nb
    FROM departements d
    LEFT JOIN students s ON s.departement_id = d.id AND s.archive = 0
    GROUP BY d.id, d.nom
    ORDER BY nb DESC, d.nom')->fetchAll();

$par_parcours = $pdo->query('
    SELECT p.nom, d.code, COUNT(s.student_id) AS nb
    FROM parcours p
    JOIN departements d ON d.id = p.departement_id
    LEFT JOIN students s ON s.parcours_id = p.id AND s.archive = 0
    GROUP BY p.id, p.nom, d.code
    ORDER BY nb DESC, p.nom')->fetchAll();

$max_dep = max(1, ...array_column($par_dep, 'nb'));
$max_par = max(1, ...array_column($par_parcours, 'nb'));

// ----- Derniers étudiants inscrits -----
$derniers = $pdo->query('
    SELECT s.*, d.nom AS departement, p.nom AS parcours
    FROM students s
    JOIN departements d ON d.id = s.departement_id
    JOIN parcours     p ON p.id = s.parcours_id
    WHERE s.archive = 0
    ORDER BY s.created_at DESC, s.student_id DESC
    LIMIT 8')->fetchAll();

$titre = 'Tableau de bord';
$menu  = 'tableau';
include '../includes/header.php';
?>

<div class="entete-page">
    <h2 class="titre-page">Tableau de bord</h2>
    <a href="etudiant_form.php" class="btn">+ Ajouter un étudiant</a>
</div>

<div class="stats">
    <div class="stat"><span class="stat-icone">🎓</span><div><strong><?= $total ?></strong><small>Total étudiants</small></div></div>
    <div class="stat"><span class="stat-icone">📅</span><div><strong><?= $ce_mois ?></strong><small>Inscrits ce mois</small></div></div>
    <div class="stat"><span class="stat-icone">⏳</span><div><strong><?= $en_attente ?></strong><small>Inscriptions en attente</small></div></div>
    <div class="stat"><span class="stat-icone">🏛️</span><div><strong><?= $nb_dep ?></strong><small>Départements</small></div></div>
    <div class="stat"><span class="stat-icone">📚</span><div><strong><?= $nb_par ?></strong><small>Parcours</small></div></div>
</div>

<div class="deux-colonnes">
    <div class="card">
        <h3 class="titre-section">Étudiants par département</h3>
        <?php foreach ($par_dep as $l): ?>
            <div class="ligne-barre">
                <span><?= h($l['nom']) ?></span>
                <div class="barre"><div style="width: <?= round($l['nb'] / $max_dep * 100) ?>%"></div></div>
                <strong><?= $l['nb'] ?></strong>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <h3 class="titre-section">Étudiants par parcours</h3>
        <?php foreach ($par_parcours as $l): ?>
            <div class="ligne-barre">
                <span><?= h($l['nom']) ?> <small class="gris">(<?= h($l['code']) ?>)</small></span>
                <div class="barre"><div style="width: <?= round($l['nb'] / $max_par * 100) ?>%"></div></div>
                <strong><?= $l['nb'] ?></strong>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <div class="entete-page">
        <h3 class="titre-section" style="border:0;margin:0">Derniers étudiants inscrits</h3>
        <a href="etudiants.php" class="btn btn-sm btn-gris">Voir tous les étudiants →</a>
    </div>

    <?php if (!$derniers): ?>
        <p class="vide">Aucun étudiant enregistré pour le moment.</p>
    <?php else: ?>
    <table>
        <tr><th>Photo</th><th>Matricule</th><th>Étudiant</th><th>Département / Parcours</th><th>Inscrit le</th><th></th></tr>
        <?php foreach ($derniers as $e): ?>
        <tr>
            <td><?= avatar($e) ?></td>
            <td><span class="badge"><?= $e['student_id'] ?></span></td>
            <td><strong><?= h($e['prenom'] . ' ' . $e['nom']) ?></strong><br><small class="gris"><?= h($e['email']) ?></small></td>
            <td><?= h($e['departement']) ?><br><small class="gris"><?= h($e['parcours']) ?></small></td>
            <td><?= h(date('d/m/Y', strtotime($e['created_at']))) ?></td>
            <td><a href="etudiant_detail.php?id=<?= $e['student_id'] ?>" class="btn btn-sm btn-gris">Détail</a></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
