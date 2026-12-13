<?php
// Ajouter un étudiant (sans ?id=) ou le modifier (avec ?id=matricule)
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';
require_once '../includes/photo.php';

$id       = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$modif    = (bool) $id;
$etudiant = null;

if ($modif) {
    $st = $pdo->prepare('SELECT * FROM students WHERE student_id = ?');
    $st->execute([$id]);
    $etudiant = $st->fetch();
    if (!$etudiant) {
        flash('Étudiant introuvable.', 'erreur');
        header('Location: etudiants.php');
        exit;
    }
    $data = array_merge(etudiant_vide(), $etudiant);   // formulaire prérempli
    $data['telephone'] = $data['telephone'] ?? '';
    $data['ville']     = $data['ville'] ?? '';
} else {
    $data = etudiant_vide();
}
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $data = lire_formulaire_etudiant();
    if ($modif) {
        $data['departement_id'] = (int) $etudiant['departement_id'];   // le département ne change jamais (il décide du matricule)
    }
    $erreurs = valider_etudiant($pdo, $data, $modif ? $id : null);

    if (!$modif) {   // niveau et année : uniquement pour la première inscription
        if (!in_array($data['niveau'], niveaux(), true))                          $erreurs['niveau'] = 'Niveau invalide.';
        if (!in_array($data['annee_academique'], annees_academiques(), true))     $erreurs['annee_academique'] = 'Année invalide.';
    }

    // Photo (facultative) : on la range dans uploads/ si tout le reste est correct
    $photo = null;
    if (empty($erreurs)) {
        try {
            $photo = enregistrerPhoto($_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        } catch (RuntimeException $ex) {
            $erreurs['photo'] = $ex->getMessage();
        }
    }

    if (empty($erreurs) && !$modif) {
        // ===== CREATE : étudiant + sa première inscription, en une seule transaction =====
        try {
            $pdo->beginTransaction();
            $matricule = genererMatricule($pdo, $data['departement_id']);

            $pdo->prepare('INSERT INTO students
                (student_id, nom, prenom, date_naissance, sexe, email, telephone, ville, departement_id, parcours_id, photo)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)')->execute([
                $matricule, $data['nom'], $data['prenom'], $data['date_naissance'], $data['sexe'],
                $data['email'], $data['telephone'] ?: null, $data['ville'],
                $data['departement_id'], $data['parcours_id'], $photo,
            ]);
            $pdo->prepare("INSERT INTO inscriptions (student_id, annee_academique, type, statut, niveau)
                           VALUES (?, ?, 'inscription', 'en_attente', ?)")
                ->execute([$matricule, $data['annee_academique'], $data['niveau']]);
            $pdo->commit();

            flash("Étudiant enregistré avec succès. Matricule attribué : $matricule.");
            header('Location: etudiants.php');   // Post/Redirect/Get
            exit;
        } catch (RuntimeException $ex) {         // département complet
            $pdo->rollBack();
            supprimerPhoto($photo);
            $erreurs['global'] = $ex->getMessage();
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            supprimerPhoto($photo);              // pas de photo orpheline
            $erreurs['global'] = "Erreur lors de l'enregistrement.";
        }
    } elseif (empty($erreurs) && $modif) {
        // ===== UPDATE : on garde, remplace ou retire la photo =====
        $ancienne = $etudiant['photo'];
        if ($photo !== null)                    $finale = $photo;      // nouvelle photo
        elseif (isset($_POST['retirer_photo'])) $finale = null;        // photo retirée
        else                                    $finale = $ancienne;   // inchangée

        try {
            $pdo->prepare('UPDATE students SET nom = ?, prenom = ?, date_naissance = ?, sexe = ?, email = ?,
                           telephone = ?, ville = ?, parcours_id = ?, photo = ? WHERE student_id = ?')->execute([
                $data['nom'], $data['prenom'], $data['date_naissance'], $data['sexe'], $data['email'],
                $data['telephone'] ?: null, $data['ville'], $data['parcours_id'], $finale, $id,
            ]);
            if ($finale !== $ancienne) supprimerPhoto($ancienne);   // l'ancienne photo n'est plus utile

            flash('Étudiant modifié avec succès.');
            header('Location: etudiants.php');
            exit;
        } catch (PDOException $ex) {
            supprimerPhoto($photo);
            $erreurs['global'] = 'Erreur lors de la modification.';
        }
    }
}

$departements  = liste_departements($pdo);
$tous_parcours = parcours_par_departement($pdo);
$photo_actuelle = $modif ? $etudiant['photo'] : null;

$nomDepartement = '';
foreach ($departements as $d) {
    if ((int) $d['id'] === (int) $data['departement_id']) $nomDepartement = $d['nom'];
}

$titre = $modif ? 'Modifier un étudiant' : 'Ajouter un étudiant';
$menu  = 'etudiants';
include '../includes/header.php';
?>

<h2 class="titre-page">
    <?= $modif ? 'Modifier : ' . h($etudiant['prenom'] . ' ' . $etudiant['nom']) : 'Ajouter un étudiant' ?>
    <?php if ($modif): ?><span class="badge">Matricule <?= $id ?></span><?php endif; ?>
</h2>

<?php if ($erreurs): ?>
    <div class="alerte alerte-erreur">
        <strong>Veuillez corriger les erreurs :</strong>
        <ul><?php foreach ($erreurs as $msg): ?><li><?= h($msg) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" action="etudiant_form.php<?= $modif ? '?id=' . $id : '' ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_champ() ?>

    <div class="card">
        <h3 class="titre-section">👤 Informations personnelles</h3>
        <div class="grid">
            <label>Nom *
                <input type="text" name="nom" value="<?= h($data['nom']) ?>">
                <?= err($erreurs, 'nom') ?>
            </label>
            <label>Prénom *
                <input type="text" name="prenom" value="<?= h($data['prenom']) ?>">
                <?= err($erreurs, 'prenom') ?>
            </label>
            <label>E-mail *
                <input type="email" name="email" value="<?= h($data['email']) ?>">
                <?= err($erreurs, 'email') ?>
            </label>
            <label>Téléphone
                <input type="tel" name="telephone" value="<?= h($data['telephone']) ?>" placeholder="ex. 0341234567">
                <?= err($erreurs, 'telephone') ?>
            </label>
            <label>Date de naissance *
                <input type="date" name="date_naissance" max="<?= date('Y-m-d') ?>" value="<?= h($data['date_naissance']) ?>">
                <?= err($erreurs, 'date_naissance') ?>
            </label>
            <fieldset>
                <legend>Sexe *</legend>
                <label class="inline"><input type="radio" name="sexe" value="M" <?= $data['sexe'] === 'M' ? 'checked' : '' ?>> Masculin</label>
                <label class="inline"><input type="radio" name="sexe" value="F" <?= $data['sexe'] === 'F' ? 'checked' : '' ?>> Féminin</label>
                <?= err($erreurs, 'sexe') ?>
            </fieldset>
            <label>Ville *
                <input type="text" name="ville" value="<?= h($data['ville']) ?>">
                <?= err($erreurs, 'ville') ?>
            </label>
        </div>
    </div>

    <div class="card">
        <h3 class="titre-section">📚 Études</h3>
        <div class="grid">
            <?php if ($modif): ?>
                <label>Département (non modifiable)
                    <input type="text" value="<?= h($nomDepartement) ?>" disabled>
                    <input type="hidden" name="departement_id" id="dep" value="<?= (int) $data['departement_id'] ?>">
                </label>
            <?php else: ?>
                <label>Département *
                    <select name="departement_id" id="dep">
                        <option value="0">-- Choisir --</option>
                        <?php foreach ($departements as $d): ?>
                            <option value="<?= $d['id'] ?>" <?= (int) $data['departement_id'] === (int) $d['id'] ? 'selected' : '' ?>><?= h($d['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= err($erreurs, 'departement_id') ?>
                </label>
            <?php endif; ?>

            <label>Parcours *
                <select name="parcours_id" id="par"></select>
                <?= err($erreurs, 'parcours_id') ?>
            </label>

            <?php if (!$modif): ?>
                <label>Niveau *
                    <select name="niveau">
                        <?php foreach (niveaux() as $n): ?>
                            <option value="<?= $n ?>" <?= $data['niveau'] === $n ? 'selected' : '' ?>><?= $n ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= err($erreurs, 'niveau') ?>
                </label>
                <label>Année académique *
                    <select name="annee_academique">
                        <?php foreach (annees_academiques() as $a): ?>
                            <option value="<?= h($a) ?>" <?= $data['annee_academique'] === $a ? 'selected' : '' ?>><?= h($a) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= err($erreurs, 'annee_academique') ?>
                </label>
            <?php endif; ?>
        </div>
        <?php if (!$modif): ?>
            <p class="aide">Le matricule est généré automatiquement selon le département.</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3 class="titre-section">📷 Photo de l'étudiant</h3>
        <div class="bloc-photo">
            <label>Photo (JPG, PNG ou WEBP, 2 Mo maximum) - facultative
                <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp">
                <?= err($erreurs, 'photo') ?>
            </label>
            <img id="apercu" class="apercu" alt="Aperçu de la photo"
                 <?php if ($photo_actuelle): ?>src="../uploads/<?= h($photo_actuelle) ?>"<?php else: ?>style="display:none"<?php endif; ?>>
            <?php if ($photo_actuelle): ?>
                <label class="inline"><input type="checkbox" name="retirer_photo"> Supprimer la photo actuelle</label>
                <small class="aide">Laissez le champ vide pour garder la photo actuelle.</small>
            <?php endif; ?>
        </div>
    </div>

    <div class="boutons">
        <button type="submit" class="btn"><?= $modif ? 'Mettre à jour' : 'Enregistrer' ?></button>
        <a href="etudiants.php" class="btn btn-gris">Annuler</a>
    </div>
</form>

<script>
// Parcours de chaque département (envoyés par PHP)
const parcours = <?= json_encode((object) $tous_parcours, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>;
const dep = document.getElementById('dep');
const par = document.getElementById('par');

// Remplit la liste des parcours selon le département choisi
function remplirParcours(selection) {
    const liste = parcours[dep.value] || [];
    par.innerHTML = '';
    par.add(new Option(liste.length ? '-- Choisir --' : "-- Choisir d'abord un département --", 0));
    liste.forEach(p => par.add(new Option(p.nom, p.id, false, p.id == selection)));
}
dep.addEventListener('change', () => remplirParcours(0));
remplirParcours(<?= (int) $data['parcours_id'] ?>);

// Aperçu immédiat de la photo choisie
document.getElementById('photo').addEventListener('change', e => {
    const f = e.target.files[0], img = document.getElementById('apercu');
    if (f) { img.src = URL.createObjectURL(f); img.style.display = 'block'; }
});
</script>

<?php include '../includes/footer.php'; ?>
