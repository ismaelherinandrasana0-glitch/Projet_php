<?php
session_start();
require_once '../config/database.php';
require_once '../includes/fonctions.php';

// Déjà connecté ? On va directement au tableau de bord
if (isset($_SESSION['user_id'])) {
    header('Location: tableau_bord.php');
    exit;
}

$email  = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $mdp   = $_POST['mot_de_passe'] ?? '';

    $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([$email]);
    $user = $st->fetch();

    // password_verify compare le mot de passe saisi avec le mot de passe haché de la base
    if ($user && password_verify($mdp, $user['mot_de_passe'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']     = $user['id'];
        $_SESSION['user_nom']    = $user['nom'];
        $_SESSION['user_email']  = $user['email'];
        $_SESSION['user_role']   = $user['role'];
        $_SESSION['connecte_le'] = date('d/m/Y à H:i');
        header('Location: tableau_bord.php');
        exit;
    }
    $erreur = 'E-mail ou mot de passe incorrect.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion - Gestion des inscriptions</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="page-connexion">
    <div class="connexion-carte">
        <div class="connexion-logo">🎓</div>
        <h1>Gestion des inscriptions</h1>
        <p class="sous-titre">Connectez-vous pour continuer</p>

        <?php if (isset($_GET['deco'])): ?>
            <div class="alerte alerte-succes">Vous avez été déconnecté.</div>
        <?php endif; ?>
        <?php if ($erreur): ?>
            <div class="alerte alerte-erreur"><?= h($erreur) ?></div>
        <?php endif; ?>

        <form method="post" action="connexion.php">
            <label>Adresse e-mail
                <input type="email" name="email" value="<?= h($email) ?>" placeholder="exemple@gmail.com" required autofocus>
            </label>
            <label>Mot de passe
                <input type="password" name="mot_de_passe" placeholder="••••••••" required>
            </label>
            <button type="submit" class="btn btn-large">Se connecter</button>
        </form>
    </div>
</body>
</html>
