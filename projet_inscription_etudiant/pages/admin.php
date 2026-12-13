<?php
// Page admin : informations du compte connecté + changement d'e-mail et de mot de passe
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';

$id = (int) $_SESSION['user_id'];

$st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$st->execute([$id]);
$user = $st->fetch();

$succes = ['email' => '', 'mdp' => ''];
$erreur = ['email' => '', 'mdp' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $mdp_actuel = $_POST['mdp_actuel'] ?? '';
    $action     = $_POST['action'] ?? '';

    // ----- Changer l'e-mail -----
    if ($action === 'email') {
        $nouvel_email = trim($_POST['nouvel_email'] ?? '');

        if (!password_verify($mdp_actuel, $user['mot_de_passe'])) {
            $erreur['email'] = 'Mot de passe actuel incorrect.';
        } elseif (!filter_var($nouvel_email, FILTER_VALIDATE_EMAIL)) {
            $erreur['email'] = "Le nouvel e-mail n'est pas valide.";
        } else {
            try {
                $pdo->prepare('UPDATE users SET email = ? WHERE id = ?')->execute([$nouvel_email, $id]);
                $_SESSION['user_email'] = $nouvel_email;
                $user['email'] = $nouvel_email;
                $succes['email'] = 'Adresse e-mail modifiée avec succès.';
            } catch (PDOException $ex) {
                $erreur['email'] = 'Cet e-mail est déjà utilisé.';
            }
        }
    }

    // ----- Changer le mot de passe -----
    if ($action === 'mdp') {
        $nouveau   = $_POST['nouveau_mdp'] ?? '';
        $confirmer = $_POST['confirmer_mdp'] ?? '';

        if (!password_verify($mdp_actuel, $user['mot_de_passe'])) {
            $erreur['mdp'] = 'Mot de passe actuel incorrect.';
        } elseif (strlen($nouveau) < 6) {
            $erreur['mdp'] = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
        } elseif ($nouveau !== $confirmer) {
            $erreur['mdp'] = 'La confirmation ne correspond pas.';
        } else {
            $pdo->prepare('UPDATE users SET mot_de_passe = ? WHERE id = ?')
                ->execute([password_hash($nouveau, PASSWORD_DEFAULT), $id]);
            $succes['mdp'] = 'Mot de passe modifié avec succès.';
        }
    }
}

$nb_etudiants = (int) $pdo->query('SELECT COUNT(*) FROM students WHERE archive = 0')->fetchColumn();
$nb_users     = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

$titre = 'Mon compte';
$menu  = 'admin';
include '../includes/header.php';
?>

<h2 class="titre-page">Administration du compte</h2>

<div class="card">
    <h3 class="titre-section">👤 Informations du compte</h3>
    <div class="infos">
        <div><span class="gris">Nom</span><strong><?= h($user['nom']) ?></strong></div>
        <div><span class="gris">E-mail</span><strong><?= h($user['email']) ?></strong></div>
        <div><span class="gris">Rôle</span><strong><?= h($user['role']) ?></strong></div>
        <div><span class="gris">Compte créé le</span><strong><?= h(date('d/m/Y', strtotime($user['created_at']))) ?></strong></div>
        <div><span class="gris">Connecté depuis</span><strong><?= h($_SESSION['connecte_le'] ?? '-') ?></strong></div>
        <div><span class="gris">Étudiants inscrits</span><strong><?= $nb_etudiants ?></strong></div>
        <div><span class="gris">Utilisateurs</span><strong><?= $nb_users ?></strong></div>
    </div>
</div>

<div class="deux-colonnes">
    <div class="card">
        <h3 class="titre-section">✉️ Changer l'adresse e-mail</h3>
        <?php if ($succes['email']): ?><div class="alerte alerte-succes"><?= h($succes['email']) ?></div><?php endif; ?>
        <?php if ($erreur['email']): ?><div class="alerte alerte-erreur"><?= h($erreur['email']) ?></div><?php endif; ?>

        <form method="post" action="admin.php">
            <?= csrf_champ() ?>
            <input type="hidden" name="action" value="email">
            <label>Nouvel e-mail
                <input type="email" name="nouvel_email" required>
            </label>
            <label>Mot de passe actuel
                <input type="password" name="mdp_actuel" required>
            </label>
            <button type="submit" class="btn">Modifier l'e-mail</button>
        </form>
    </div>

    <div class="card">
        <h3 class="titre-section">🔒 Changer le mot de passe</h3>
        <?php if ($succes['mdp']): ?><div class="alerte alerte-succes"><?= h($succes['mdp']) ?></div><?php endif; ?>
        <?php if ($erreur['mdp']): ?><div class="alerte alerte-erreur"><?= h($erreur['mdp']) ?></div><?php endif; ?>

        <form method="post" action="admin.php">
            <?= csrf_champ() ?>
            <input type="hidden" name="action" value="mdp">
            <label>Mot de passe actuel
                <input type="password" name="mdp_actuel" required>
            </label>
            <label>Nouveau mot de passe (6 caractères minimum)
                <input type="password" name="nouveau_mdp" required>
            </label>
            <label>Confirmer le nouveau mot de passe
                <input type="password" name="confirmer_mdp" required>
            </label>
            <button type="submit" class="btn">Modifier le mot de passe</button>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
