<?php
// Ajouter un département (avec ses 2 premiers parcours) ou le modifier (?id=)
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';
exiger_admin();

$id    = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$modif = (bool) $id;
$data  = ['nom' => '', 'code' => '', 'prefixe' => '', 'parcours1' => '', 'parcours2' => ''];
$nb_etudiants = 0;

if ($modif) {
    $st = $pdo->prepare('SELECT * FROM departements WHERE id = ?');
    $st->execute([$id]);
    $dep = $st->fetch();
    if (!$dep) { flash('Département introuvable.', 'erreur'); header('Location: departements.php'); exit; }
    $data = array_merge($data, $dep);

    $st = $pdo->prepare('SELECT COUNT(*) FROM students WHERE departement_id = ?');
    $st->execute([$id]);
    $nb_etudiants = (int) $st->fetchColumn();
}
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $data = [
        'nom'       => trim($_POST['nom'] ?? ''),
        'code'      => strtoupper(trim($_POST['code'] ?? '')),
        'prefixe'   => trim($_POST['prefixe'] ?? ''),
        'parcours1' => trim($_POST['parcours1'] ?? ''),
        'parcours2' => trim($_POST['parcours2'] ?? ''),
    ];
    // Le préfixe ne change plus dès que le département a des étudiants (leurs matricules en dépendent)
    if ($modif && $nb_etudiants > 0) $data['prefixe'] = (string) $dep['prefixe'];

    if ($data['nom'] === '' || mb_strlen($data['nom']) > 100) $erreurs['nom'] = 'Le nom est obligatoire (100 caractères maximum).';
    if ($data['code'] === '' || mb_strlen($data['code']) > 10) $erreurs['code'] = 'Le code est obligatoire (10 caractères maximum).';
    if (!ctype_digit($data['prefixe']) || $data['prefixe'] < 10 || $data['prefixe'] > 99) {
        $erreurs['prefixe'] = 'Le préfixe doit être un nombre entre 10 et 99.';
    }

    // Nom, code et préfixe doivent être uniques
    foreach (['nom', 'code', 'prefixe'] as $champ) {
        if (isset($erreurs[$champ])) continue;
        $st = $pdo->prepare("SELECT COUNT(*) FROM departements WHERE $champ = ? AND id <> ?");
        $st->execute([$data[$champ], $id ?? 0]);
        if ($st->fetchColumn() > 0) $erreurs[$champ] = 'Cette valeur existe déjà.';
    }

    // Un nouveau département doit avoir au moins 2 parcours
    if (!$modif) {
        if ($data['parcours1'] === '') $erreurs['parcours1'] = 'Le premier parcours est obligatoire.';
        if ($data['parcours2'] === '') $erreurs['parcours2'] = 'Le deuxième parcours est obligatoire.';
        if ($data['parcours1'] !== '' && mb_strtolower($data['parcours1']) === mb_strtolower($data['parcours2'])) {
            $erreurs['parcours2'] = 'Les deux parcours doivent être différents.';
        }
    }

    if (empty($erreurs)) {
        try {
            if ($modif) {
                $pdo->prepare('UPDATE departements SET nom = ?, code = ?, prefixe = ? WHERE id = ?')
                    ->execute([$data['nom'], $data['code'], (int) $data['prefixe'], $id]);
                flash('Département modifié avec succès.');
            } else {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO departements (nom, code, prefixe) VALUES (?, ?, ?)')
                    ->execute([$data['nom'], $data['code'], (int) $data['prefixe']]);
                $depId = (int) $pdo->lastInsertId();
                $ins = $pdo->prepare('INSERT INTO parcours (nom, departement_id) VALUES (?, ?)');
                $ins->execute([$data['parcours1'], $depId]);
                $ins->execute([$data['parcours2'], $depId]);
                $pdo->commit();
                flash('Département enregistré avec succès (avec ses 2 parcours).');
            }
            header('Location: departements.php');
            exit;
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $erreurs['global'] = "Erreur lors de l'enregistrement.";
        }
    }
}

$titre = $modif ? 'Modifier un département' : 'Ajouter un département';
$menu  = 'departements';
include '../includes/header.php';
?>

<h2 class="titre-page"><?= $titre ?></h2>

<?php if ($erreurs): ?>
    <div class="alerte alerte-erreur">
        <strong>Veuillez corriger les erreurs :</strong>
        <ul><?php foreach ($erreurs as $msg): ?><li><?= h($msg) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" action="departement_form.php<?= $modif ? '?id=' . $id : '' ?>" novalidate>
    <?= csrf_champ() ?>
    <div class="card">
        <div class="grid">
            <label>Nom *
                <input type="text" name="nom" value="<?= h($data['nom']) ?>" placeholder="ex. Informatique">
                <?= err($erreurs, 'nom') ?>
            </label>
            <label>Code *
                <input type="text" name="code" value="<?= h($data['code']) ?>" placeholder="ex. INFO" maxlength="10">
                <?= err($erreurs, 'code') ?>
            </label>
            <label>Préfixe du matricule * (10 à 99)
                <input type="text" name="prefixe" value="<?= h($data['prefixe']) ?>" placeholder="ex. 30" <?= $nb_etudiants > 0 ? 'readonly' : '' ?>>
                <?= err($erreurs, 'prefixe') ?>
                <?php if ($nb_etudiants > 0): ?><small class="aide">Non modifiable : ce département a déjà des étudiants.</small><?php endif; ?>
            </label>
        </div>

        <?php if (!$modif): ?>
        <h3 class="titre-section" style="margin-top:1.5rem">Parcours (au moins deux)</h3>
        <div class="grid">
            <label>Parcours 1 *
                <input type="text" name="parcours1" value="<?= h($data['parcours1']) ?>">
                <?= err($erreurs, 'parcours1') ?>
            </label>
            <label>Parcours 2 *
                <input type="text" name="parcours2" value="<?= h($data['parcours2']) ?>">
                <?= err($erreurs, 'parcours2') ?>
            </label>
        </div>
        <p class="aide">D'autres parcours pourront être ajoutés ensuite dans la page « Parcours ».</p>
        <?php endif; ?>
    </div>

    <div class="boutons">
        <button type="submit" class="btn"><?= $modif ? 'Mettre à jour' : 'Enregistrer' ?></button>
        <a href="departements.php" class="btn btn-gris">Annuler</a>
    </div>
</form>

<?php include '../includes/footer.php'; ?>
