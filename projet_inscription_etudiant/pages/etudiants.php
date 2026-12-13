<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';

// ----- Recherche, filtre, tri, pagination (tout passe par l'URL, en GET) -----
$q        = trim($_GET['q'] ?? '');
$dep      = (int) ($_GET['dep'] ?? 0);
$archives = isset($_GET['archives']) ? 1 : 0;

$colonnes = ['student_id' => 's.student_id', 'nom' => 's.nom', 'created_at' => 's.created_at'];   // liste blanche
$tri      = array_key_exists($_GET['tri'] ?? '', $colonnes) ? $_GET['tri'] : 'created_at';
$ordre    = strtolower($_GET['ordre'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

// WHERE construit pas à pas, avec des paramètres (requêtes préparées)
$where  = ['s.archive = ?'];
$params = [$archives];
if ($q !== '') {
    $where[] = '(s.nom LIKE ? OR s.prenom LIKE ? OR s.email LIKE ? OR s.student_id LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}
if ($dep > 0) {
    $where[]  = 's.departement_id = ?';
    $params[] = $dep;
}
$condition = implode(' AND ', $where);

// Pagination : 10 étudiants par page
$parPage = 10;
$st = $pdo->prepare("SELECT COUNT(*) FROM students s WHERE $condition");
$st->execute($params);
$total   = (int) $st->fetchColumn();
$nbPages = max(1, (int) ceil($total / $parPage));
$page    = min(max(1, (int) ($_GET['page'] ?? 1)), $nbPages);
$debut   = ($page - 1) * $parPage;

$sql = "SELECT s.*, d.nom AS departement, p.nom AS parcours,
               (SELECT i.niveau FROM inscriptions i WHERE i.student_id = s.student_id
                ORDER BY i.annee_academique DESC LIMIT 1) AS niveau,
               (SELECT i.statut FROM inscriptions i WHERE i.student_id = s.student_id
                ORDER BY i.annee_academique DESC LIMIT 1) AS statut
        FROM students s
        JOIN departements d ON d.id = s.departement_id
        JOIN parcours     p ON p.id = s.parcours_id
        WHERE $condition
        ORDER BY {$colonnes[$tri]} $ordre
        LIMIT $parPage OFFSET $debut";
$st = $pdo->prepare($sql);
$st->execute($params);
$etudiants = $st->fetchAll();

$departements = liste_departements($pdo);
$filtres = ['q' => $q, 'dep' => $dep, 'tri' => $tri, 'ordre' => strtolower($ordre)] + ($archives ? ['archives' => 1] : []);

$titre = 'Étudiants';
$menu  = 'etudiants';
include '../includes/header.php';
?>

<div class="entete-page">
    <h2 class="titre-page"><?= $archives ? 'Étudiants archivés' : 'Étudiants' ?> <span class="badge"><?= $total ?></span></h2>
    <div>
        <a href="etudiants_export.php" class="btn btn-gris">⬇ Exporter en CSV</a>
        <a href="etudiant_form.php" class="btn">+ Ajouter un étudiant</a>
    </div>
</div>

<div class="card">
    <form method="get" class="recherche">
        <input type="text" name="q" value="<?= h($q) ?>" placeholder="Rechercher (nom, prénom, e-mail, matricule)">
        <select name="dep">
            <option value="0">Tous les départements</option>
            <?php foreach ($departements as $d): ?>
                <option value="<?= $d['id'] ?>" <?= $dep === (int) $d['id'] ? 'selected' : '' ?>><?= h($d['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <label class="inline"><input type="checkbox" name="archives" value="1" <?= $archives ? 'checked' : '' ?>> Archivés</label>
        <button type="submit" class="btn">Rechercher</button>
        <a href="etudiants.php" class="btn btn-gris">Réinitialiser</a>
    </form>

    <?php if (!$etudiants): ?>
        <p class="vide">Aucun étudiant trouvé.</p>
    <?php else: ?>
    <table>
        <tr>
            <th>Photo</th>
            <th><?= lien_tri('student_id', 'Matricule', $tri, $ordre) ?></th>
            <th><?= lien_tri('nom', 'Étudiant', $tri, $ordre) ?></th>
            <th>Département / Parcours</th>
            <th>Inscription</th>
            <th><?= lien_tri('created_at', 'Inscrit le', $tri, $ordre) ?></th>
            <th>Actions</th>
        </tr>
        <?php foreach ($etudiants as $e): ?>
        <tr>
            <td><?= avatar($e) ?></td>
            <td><span class="badge"><?= $e['student_id'] ?></span></td>
            <td><strong><?= h($e['prenom'] . ' ' . $e['nom']) ?></strong><br><small class="gris"><?= h($e['email']) ?></small></td>
            <td><?= h($e['departement']) ?><br><small class="gris"><?= h($e['parcours']) ?></small></td>
            <td><?= h($e['niveau']) ?><br><?= $e['statut'] ? badge_statut($e['statut']) : '-' ?></td>
            <td><?= h(date('d/m/Y', strtotime($e['created_at']))) ?></td>
            <td class="actions">
                <a href="etudiant_detail.php?id=<?= $e['student_id'] ?>" class="btn btn-sm btn-gris" title="Voir la fiche">👁</a>
                <a href="etudiant_form.php?id=<?= $e['student_id'] ?>" class="btn btn-sm">✏️ Modifier</a>
                <?php if ($archives): ?>
                    <form method="post" action="etudiant_restaurer.php" class="form-suppr">
                        <?= csrf_champ() ?>
                        <input type="hidden" name="id" value="<?= $e['student_id'] ?>">
                        <button type="submit" class="btn btn-sm">↩ Restaurer</button>
                    </form>
                <?php else: ?>
                    <?= bouton_supprimer('etudiant_supprimer.php', (int) $e['student_id'],
                        'Vous allez supprimer ' . $e['prenom'] . ' ' . $e['nom'] . ' (matricule ' . $e['student_id'] . '). Il sera archivé : son matricule ne sera jamais réattribué.') ?>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?= pagination($page, $nbPages, $filtres) ?>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
