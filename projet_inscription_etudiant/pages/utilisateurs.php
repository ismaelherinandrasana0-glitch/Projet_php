<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';
exiger_admin();

$users = $pdo->query('SELECT id, nom, email, role, created_at FROM users ORDER BY role, nom')->fetchAll();

$titre = 'Utilisateurs';
$menu  = 'utilisateurs';
include '../includes/header.php';
?>

<div class="entete-page">
    <h2 class="titre-page">Utilisateurs <span class="badge"><?= count($users) ?></span></h2>
    <a href="utilisateur_form.php" class="btn">+ Ajouter un utilisateur</a>
</div>

<div class="card">
    <table>
        <tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Créé le</th><th>Actions</th></tr>
        <?php foreach ($users as $u): ?>
        <tr>
            <td><strong><?= h($u['nom']) ?></strong> <?= (int) $u['id'] === (int) $_SESSION['user_id'] ? '<span class="badge">Vous</span>' : '' ?></td>
            <td><?= h($u['email']) ?></td>
            <td><span class="badge <?= $u['role'] === 'admin' ? '' : 'badge-gris' ?>"><?= h($u['role']) ?></span></td>
            <td><?= h(date('d/m/Y', strtotime($u['created_at']))) ?></td>
            <td class="actions">
                <a href="utilisateur_form.php?id=<?= $u['id'] ?>" class="btn btn-sm">✏️ Modifier</a>
                <?php if ((int) $u['id'] !== (int) $_SESSION['user_id']): ?>
                    <?= bouton_supprimer('utilisateur_supprimer.php', (int) $u['id'], 'Vous allez supprimer le compte de ' . $u['nom'] . ' (' . $u['email'] . ').') ?>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
