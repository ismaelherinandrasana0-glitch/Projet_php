<?php
// À inclure en haut de chaque page protégée.
// Si on n'est pas connecté, on est renvoyé vers la page de connexion.
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit;
}

// ----- Protection CSRF : un jeton secret dans chaque formulaire POST -----
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

function csrf_champ(): string
{
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function csrf_verifier(): void
{
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        die('Requête invalide.');
    }
}

// ----- Rôles : admin (tout) ou secretaire (étudiants et inscriptions) -----
function est_admin(): bool
{
    return ($_SESSION['user_role'] ?? '') === 'admin';
}

// À mettre en haut des pages réservées à l'administrateur
function exiger_admin(): void
{
    if (!est_admin()) {
        flash("Cette page est réservée à l'administrateur.", 'erreur');
        header('Location: tableau_bord.php');
        exit;
    }
}
