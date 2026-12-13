<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/fonctions.php';
exiger_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: utilisateurs.php'); exit; }
csrf_verifier();

$id = (int) ($_POST['id'] ?? 0);

if ($id === (int) $_SESSION['user_id']) {
    flash('Vous ne pouvez pas supprimer votre propre compte.', 'erreur');   // il reste ainsi toujours un administrateur
} else {
    $st = $pdo->prepare('DELETE FROM users WHERE id = ?');
    $st->execute([$id]);
    flash($st->rowCount() ? 'Utilisateur supprimé avec succès.' : 'Utilisateur introuvable.',
          $st->rowCount() ? 'succes' : 'erreur');
}
header('Location: utilisateurs.php');
exit;
