<?php
// Ajouter un utilisateur ou le modifier (?id=)
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';
exiger_admin();

$id    = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$modif = (bool) $id;
$moi   = $modif && $id === (int) $_SESSION['user_id'];   // on modifie son propre compte ?
$data  = ['nom' => '', 'email' => '', 'role' => 'secretaire'];

if ($modif) {
    $st = $pdo->prepare('SELECT id, nom, email, role FROM users WHERE id = ?');
    $st->execute([$id]);
    $user = $st->fetch();
    if (!$user) { flash('Utilisateur introuvable.', 'erreur'); header('Location: utilisateurs.php'); exit; }
    $data = $user;
}
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $data['nom']   = trim($_POST['nom'] ?? '');
    $data['email'] = trim($_POST['email'] ?? '');
    $data['role']  = $moi ? $user['role'] : ($_POST['role'] ?? '');   // on ne peut pas changer son propre rôle
    $mdp           = $_POST['mot_de_passe'] ?? '';

    if ($data['nom'] === '') $erreurs['nom'] = 'Le nom est obligatoire.';
    if (!in_array($data['role'], ['admin', 'secretaire'], true)) $erreurs['role'] = 'Rôle invalide.';

    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = "L'e-mail n'est pas valide.";
    } else {
        $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
        $st->execute([$data['email'], $id ?? 0]);
        if ($st->fetchColumn() > 0) $erreurs['email'] = 'Cet e-mail est déjà utilisé.';
    }

    // Mot de passe obligatoire à la création, facultatif à la modification
    if (!$modif && $mdp === '')                      $erreurs['mot_de_passe'] = 'Le mot de passe est obligatoire.';
    elseif ($mdp !== '' && strlen($mdp) < 6)         $erreurs['mot_de_passe'] = 'Au moins 6 caractères.';

    if (empty($erreurs)) {
        try {
            if ($modif) {
                $pdo->prepare('UPDATE users SET nom = ?, email = ?, role = ? WHERE id = ?')
                    ->execute([$data['nom'], $data['email'], $data['role'], $id]);
                if ($mdp !== '') {
                    $pdo->prepare('UPDATE users SET mot_de_passe = ? WHERE id = ?')
                        ->execute([password_hash($mdp, PASSWORD_DEFAULT), $id]);
                }
                if ($moi) {   // on met à jour la session
                    $_SESSION['user_nom']   = $data['nom'];
                    $_SESSION['user_email'] = $data['email'];
                }
                flash('Utilisateur modifié avec succès.');
            } else {
                $pdo->prepare('INSERT INTO users (nom, email, mot_de_passe, role) VALUES (?, ?, ?, ?)')
                    ->execute([$data['nom'], $data['email'], password_hash($mdp, PASSWORD_DEFAULT), $data['role']]);
                flash('Utilisateur enregistré avec succès.');
            }
            header('Location: utilisateurs.php');
            exit;
        } catch (PDOException $ex) {
            $erreurs['global'] = "Erreur lors de l'enregistrement.";
        }
    }
}

$titre = $modif ? 'Modifier un utilisateur' : 'Ajouter un utilisateur';
$menu  = 'utilisateurs';
include '../includes/header.php';
?>

<h2 class="titre-page"><?= $titre ?></h2>

<?php if ($erreurs): ?>
    <div class="alerte alerte-erreur">
        <strong>Veuillez corriger les erreurs :</strong>
        <ul><?php foreach ($erreurs as $msg): ?><li><?= h($msg) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" action="utilisateur_form.php<?= $modif ? '?id=' . $id : '' ?>" novalidate>
    <?= csrf_champ() ?>
    <div class="card">
        <div class="grid">
            <label>Nom *
                <input type="text" name="nom" value="<?= h($data['nom']) ?>">
                <?= err($erreurs, 'nom') ?>
            </label>
            <label>E-mail *
                <input type="email" name="email" value="<?= h($data['email']) ?>">
                <?= err($erreurs, 'email') ?>
            </label>
            <label>Rôle *
                <select name="role" <?= $moi ? 'disabled' : '' ?>>
                    <option value="secretaire" <?= $data['role'] === 'secretaire' ? 'selected' : '' ?>>Secrétaire (étudiants et inscriptions)</option>
                    <option value="admin" <?= $data['role'] === 'admin' ? 'selected' : '' ?>>Administrateur (tout)</option>
                </select>
                <?= err($erreurs, 'role') ?>
                <?php if ($moi): ?><small class="aide">Vous ne pouvez pas changer votre propre rôle.</small><?php endif; ?>
            </label>
            <label><?= $modif ? 'Nouveau mot de passe' : 'Mot de passe *' ?>
                <input type="password" name="mot_de_passe" autocomplete="new-password">
                <?= err($erreurs, 'mot_de_passe') ?>
                <small class="aide"><?= $modif ? 'Laissez vide pour ne pas le changer. ' : '' ?>6 caractères minimum.</small>
            </label>
        </div>
    </div>
    <div class="boutons">
        <button type="submit" class="btn"><?= $modif ? 'Mettre à jour' : 'Enregistrer' ?></button>
        <a href="utilisateurs.php" class="btn btn-gris">Annuler</a>
    </div>
</form>

<?php include '../includes/footer.php'; ?>
