<?php
// Ajouter un parcours ou le modifier (?id=)
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';
exiger_admin();

$id    = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$modif = (bool) $id;
$data  = ['nom' => '', 'departement_id' => 0];

if ($modif) {
    $st = $pdo->prepare('SELECT * FROM parcours WHERE id = ?');
    $st->execute([$id]);
    $parcours = $st->fetch();
    if (!$parcours) { flash('Parcours introuvable.', 'erreur'); header('Location: parcours.php'); exit; }
    $data = $parcours;
}
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $data['nom'] = trim($_POST['nom'] ?? '');
    // En modification, le département ne change pas (les étudiants du parcours en dépendent)
    $data['departement_id'] = $modif ? (int) $parcours['departement_id'] : (int) ($_POST['departement_id'] ?? 0);

    if ($data['nom'] === '' || mb_strlen($data['nom']) > 100) $erreurs['nom'] = 'Le nom est obligatoire (100 caractères maximum).';

    $st = $pdo->prepare('SELECT COUNT(*) FROM departements WHERE id = ?');
    $st->execute([$data['departement_id']]);
    if (!$st->fetchColumn()) {
        $erreurs['departement_id'] = 'Choisissez un département.';
    } elseif (!isset($erreurs['nom'])) {
        // Pas deux parcours du même nom dans un département
        $st = $pdo->prepare('SELECT COUNT(*) FROM parcours WHERE nom = ? AND departement_id = ? AND id <> ?');
        $st->execute([$data['nom'], $data['departement_id'], $id ?? 0]);
        if ($st->fetchColumn() > 0) $erreurs['nom'] = 'Ce parcours existe déjà dans ce département.';
    }

    if (empty($erreurs)) {
        try {
            if ($modif) {
                $pdo->prepare('UPDATE parcours SET nom = ? WHERE id = ?')->execute([$data['nom'], $id]);
                flash('Parcours modifié avec succès.');
            } else {
                $pdo->prepare('INSERT INTO parcours (nom, departement_id) VALUES (?, ?)')
                    ->execute([$data['nom'], $data['departement_id']]);
                flash('Parcours enregistré avec succès.');
            }
            header('Location: parcours.php');
            exit;
        } catch (PDOException $ex) {
            $erreurs['global'] = "Erreur lors de l'enregistrement.";
        }
    }
}

$departements = liste_departements($pdo);
$titre = $modif ? 'Modifier un parcours' : 'Ajouter un parcours';
$menu  = 'parcours';
include '../includes/header.php';
?>

<h2 class="titre-page"><?= $titre ?></h2>

<?php if ($erreurs): ?>
    <div class="alerte alerte-erreur">
        <strong>Veuillez corriger les erreurs :</strong>
        <ul><?php foreach ($erreurs as $msg): ?><li><?= h($msg) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" action="parcours_form.php<?= $modif ? '?id=' . $id : '' ?>" novalidate>
    <?= csrf_champ() ?>
    <div class="card">
        <div class="grid">
            <label>Nom du parcours *
                <input type="text" name="nom" value="<?= h($data['nom']) ?>" placeholder="ex. Génie logiciel">
                <?= err($erreurs, 'nom') ?>
            </label>
            <label>Département *
                <select name="departement_id" <?= $modif ? 'disabled' : '' ?>>
                    <option value="0">-- Choisir --</option>
                    <?php foreach ($departements as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= (int) $data['departement_id'] === (int) $d['id'] ? 'selected' : '' ?>><?= h($d['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= err($erreurs, 'departement_id') ?>
                <?php if ($modif): ?><small class="aide">Le département d'un parcours existant ne change pas.</small><?php endif; ?>
            </label>
        </div>
    </div>
    <div class="boutons">
        <button type="submit" class="btn"><?= $modif ? 'Mettre à jour' : 'Enregistrer' ?></button>
        <a href="parcours.php" class="btn btn-gris">Annuler</a>
    </div>
</form>

<?php include '../includes/footer.php'; ?>
