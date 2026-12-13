<?php
// Fiche détaillée d'un étudiant + historique de ses inscriptions + réinscription
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$st = $pdo->prepare('
    SELECT s.*, d.nom AS departement, p.nom AS parcours
    FROM students s
    JOIN departements d ON d.id = s.departement_id
    JOIN parcours     p ON p.id = s.parcours_id
    WHERE s.student_id = ?');
$st->execute([$id]);
$e = $st->fetch();

if (!$e) {
    flash('Étudiant introuvable.', 'erreur');
    header('Location: etudiants.php');
    exit;
}

// Années déjà inscrites
$st = $pdo->prepare('SELECT * FROM inscriptions WHERE student_id = ? ORDER BY annee_academique DESC');
$st->execute([$id]);
$inscriptions = $st->fetchAll();
$deja = array_column($inscriptions, 'annee_academique');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $action = $_POST['action'] ?? '';

    // ----- Réinscription : nouvelle ligne pour une nouvelle année, SANS nouveau matricule -----
    if ($action === 'reinscrire') {
        $annee  = $_POST['annee_academique'] ?? '';
        $niveau = $_POST['niveau'] ?? '';

        if ($e['archive']) {
            flash('Cet étudiant est archivé : restaurez-le avant de le réinscrire.', 'erreur');
        } elseif (!in_array($annee, annees_academiques(), true) || !in_array($niveau, niveaux(), true)) {
            flash('Année ou niveau invalide.', 'erreur');
        } elseif (in_array($annee, $deja, true)) {
            flash("Cet étudiant est déjà inscrit pour $annee.", 'erreur');
        } else {
            $pdo->prepare("INSERT INTO inscriptions (student_id, annee_academique, type, statut, niveau)
                           VALUES (?, ?, 'reinscription', 'en_attente', ?)")->execute([$id, $annee, $niveau]);
            flash("Réinscription enregistrée pour $annee (en attente de validation).");
        }
    }

    // ----- Validation ou refus par l'administrateur -----
    if ($action === 'statut' && est_admin()) {
        $statut = $_POST['statut'] ?? '';
        if (in_array($statut, ['en_attente', 'validee', 'refusee'], true)) {
            $pdo->prepare('UPDATE inscriptions SET statut = ? WHERE id = ? AND student_id = ?')
                ->execute([$statut, (int) ($_POST['inscription_id'] ?? 0), $id]);
            flash("Statut de l'inscription mis à jour.");
        }
    }

    header('Location: etudiant_detail.php?id=' . $id);   // Post/Redirect/Get
    exit;
}

$annees_libres = array_diff(annees_academiques(), $deja);

$titre = 'Fiche étudiant';
$menu  = 'etudiants';
include '../includes/header.php';
?>

<div class="entete-page no-print">
    <h2 class="titre-page">Fiche étudiant</h2>
    <div>
        <a href="etudiants.php" class="btn btn-gris">← Retour</a>
        <a href="etudiant_form.php?id=<?= $id ?>" class="btn">✏️ Modifier</a>
        <button type="button" class="btn btn-gris" onclick="window.print()">🖨️ Imprimer la carte</button>
    </div>
</div>

<div class="card fiche">
    <div class="fiche-photo">
        <?php if ($e['photo']): ?>
            <img src="../uploads/<?= h($e['photo']) ?>" alt="Photo de <?= h($e['prenom']) ?>">
        <?php else: ?>
            <span class="grande-initiales"><?= h(initiales($e['prenom'], $e['nom'])) ?></span>
        <?php endif; ?>
    </div>
    <div class="fiche-infos">
        <h3><?= h($e['prenom'] . ' ' . $e['nom']) ?> <?= $e['archive'] ? '<span class="badge badge-refusee">Archivé</span>' : '' ?></h3>
        <p class="matricule">Matricule : <strong><?= $e['student_id'] ?></strong></p>
        <div class="infos">
            <div><span class="gris">Département</span><strong><?= h($e['departement']) ?></strong></div>
            <div><span class="gris">Parcours</span><strong><?= h($e['parcours']) ?></strong></div>
            <div><span class="gris">Date de naissance</span><strong><?= h(date('d/m/Y', strtotime($e['date_naissance']))) ?></strong></div>
            <div><span class="gris">Sexe</span><strong><?= $e['sexe'] === 'M' ? 'Masculin' : 'Féminin' ?></strong></div>
            <div><span class="gris">E-mail</span><strong><?= h($e['email']) ?></strong></div>
            <div><span class="gris">Téléphone</span><strong><?= h($e['telephone'] ?: '-') ?></strong></div>
            <div><span class="gris">Ville</span><strong><?= h($e['ville'] ?: '-') ?></strong></div>
            <div><span class="gris">Enregistré le</span><strong><?= h(date('d/m/Y', strtotime($e['created_at']))) ?></strong></div>
        </div>
    </div>
</div>

<div class="card no-print">
    <h3 class="titre-section">🗂️ Historique des inscriptions</h3>
    <?php if (!$inscriptions): ?>
        <p class="vide">Aucune inscription.</p>
    <?php else: ?>
    <table>
        <tr><th>Année académique</th><th>Type</th><th>Niveau</th><th>Statut</th><th>Date</th><?php if (est_admin()): ?><th>Validation</th><?php endif; ?></tr>
        <?php foreach ($inscriptions as $i): ?>
        <tr>
            <td><strong><?= h($i['annee_academique']) ?></strong></td>
            <td><?= $i['type'] === 'inscription' ? 'Inscription' : 'Réinscription' ?></td>
            <td><?= h($i['niveau']) ?></td>
            <td><?= badge_statut($i['statut']) ?></td>
            <td><?= h(date('d/m/Y', strtotime($i['created_at']))) ?></td>
            <?php if (est_admin()): ?>
            <td class="actions">
                <form method="post" class="form-suppr">
                    <?= csrf_champ() ?>
                    <input type="hidden" name="action" value="statut">
                    <input type="hidden" name="inscription_id" value="<?= $i['id'] ?>">
                    <?php if ($i['statut'] !== 'validee'): ?>
                        <button type="submit" name="statut" value="validee" class="btn btn-sm">✔ Valider</button>
                    <?php endif; ?>
                    <?php if ($i['statut'] !== 'refusee'): ?>
                        <button type="submit" name="statut" value="refusee" class="btn btn-sm btn-rouge">✖ Refuser</button>
                    <?php endif; ?>
                </form>
            </td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</div>

<?php if (!$e['archive']): ?>
<div class="card no-print">
    <h3 class="titre-section">🔁 Réinscrire cet étudiant</h3>
    <?php if (!$annees_libres): ?>
        <p class="vide">Il est déjà inscrit pour toutes les années proposées.</p>
    <?php else: ?>
    <form method="post" class="recherche">
        <?= csrf_champ() ?>
        <input type="hidden" name="action" value="reinscrire">
        <label>Année académique
            <select name="annee_academique">
                <?php foreach ($annees_libres as $a): ?><option value="<?= h($a) ?>"><?= h($a) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Niveau
            <select name="niveau">
                <?php foreach (niveaux() as $n): ?><option value="<?= $n ?>"><?= $n ?></option><?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="btn">Réinscrire</button>
    </form>
    <p class="aide">Le matricule <?= $e['student_id'] ?> reste le même : seule une nouvelle ligne d'inscription est ajoutée.</p>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
