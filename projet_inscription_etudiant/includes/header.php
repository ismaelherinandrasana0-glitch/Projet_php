<?php
// En-tête commun : barre du haut + menu latéral
// Variables attendues : $titre (titre de la page), $menu (page active du menu)
$menu = $menu ?? '';

$items = [
    // clé         => [page, icône, libellé, réservé à l'admin ?]
    'tableau'      => ['tableau_bord.php', '▣', 'Tableau de bord', false],
    'etudiants'    => ['etudiants.php',    '▤', 'Étudiants',       false],
    'departements' => ['departements.php', '▥', 'Départements',    true],
    'parcours'     => ['parcours.php',     '▦', 'Parcours',        true],
    'utilisateurs' => ['utilisateurs.php', '▧', 'Utilisateurs',    true],
    'admin'        => ['admin.php',        '⚙', 'Mon compte',      false],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($titre ?? 'Gestion des inscriptions') ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<header class="topbar">
    <button type="button" class="burger" onclick="document.getElementById('menu').classList.toggle('ouvert')">☰</button>
    <a href="tableau_bord.php" class="logo">🎓 <span>Gestion des inscriptions</span></a>
    <div class="utilisateur">
        <span class="nom-user"><?= h($_SESSION['user_nom']) ?> <small>(<?= h($_SESSION['user_role']) ?>)</small></span>
        <a href="deconnexion.php" class="btn-deco">Déconnexion</a>
    </div>
</header>

<div class="layout">
    <aside class="menu" id="menu">
        <?php foreach ($items as $cle => [$lien, $icone, $libelle, $adminSeul]): ?>
            <?php if ($adminSeul && !est_admin()) continue; ?>
            <a href="<?= $lien ?>" class="<?= $menu === $cle ? 'actif' : '' ?>"><span><?= $icone ?></span> <?= $libelle ?></a>
        <?php endforeach; ?>
    </aside>

    <div class="contenu">
    <main>
<?php if (!empty($_SESSION['flash'])): ?>
        <div class="alerte alerte-<?= h($_SESSION['flash']['type']) ?>" id="message-flash" data-type="<?= h($_SESSION['flash']['type']) ?>">
            <?= $_SESSION['flash']['type'] === 'succes' ? '✅' : '⚠️' ?> <span><?= h($_SESSION['flash']['message']) ?></span>
        </div>
<?php unset($_SESSION['flash']); endif; ?>
