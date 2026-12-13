<?php
// Fonctions communes à toutes les pages

// ===== Petits outils d'affichage =====

// Raccourci pour htmlspecialchars (à utiliser pour TOUT affichage)
function h($texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Affiche l'erreur d'un champ juste sous ce champ
function err(array $erreurs, string $champ): string
{
    return isset($erreurs[$champ])
        ? '<small class="err">' . h($erreurs[$champ]) . '</small>'
        : '';
}

// Initiales affichées quand l'étudiant n'a pas de photo
function initiales(string $prenom, string $nom): string
{
    return mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
}

// Message affiché sur la page suivante (après une redirection)
function flash(string $message, string $type = 'succes'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

// Petit badge coloré pour le statut d'une inscription
function badge_statut(string $statut): string
{
    $textes = ['en_attente' => 'En attente', 'validee' => 'Validée', 'refusee' => 'Refusée'];
    return '<span class="badge badge-' . h($statut) . '">' . h($textes[$statut] ?? $statut) . '</span>';
}

// Bouton « Supprimer » : un petit formulaire POST envoyé après confirmation (SweetAlert)
function bouton_supprimer(string $action, int $id, string $texte, string $libelle = '🗑️ Supprimer'): string
{
    return '<form method="post" action="' . h($action) . '" class="form-suppr">'
         . csrf_champ()
         . '<input type="hidden" name="id" value="' . $id . '">'
         . '<button type="button" class="btn btn-sm btn-rouge" onclick="confirmerSuppression(this.form, '
         . h(json_encode($texte, JSON_UNESCAPED_UNICODE)) . ')">' . $libelle . '</button>'
         . '</form>';
}

// Liens de pagination : 1 2 3 ...
function pagination(int $page, int $nbPages, array $params = []): string
{
    if ($nbPages <= 1) return '';
    $html = '<div class="pagination">';
    for ($i = 1; $i <= $nbPages; $i++) {
        $url   = '?' . http_build_query(array_merge($params, ['page' => $i]));
        $html .= '<a href="' . h($url) . '" class="' . ($i === $page ? 'actif' : '') . '">' . $i . '</a>';
    }
    return $html . '</div>';
}

// En-tête de colonne cliquable pour trier un tableau
function lien_tri(string $col, string $label, string $triActuel, string $ordreActuel): string
{
    $ordre  = ($col === $triActuel && $ordreActuel === 'ASC') ? 'desc' : 'asc';
    $params = array_merge($_GET, ['tri' => $col, 'ordre' => $ordre, 'page' => 1]);
    $fleche = $col === $triActuel ? ($ordreActuel === 'ASC' ? ' ▲' : ' ▼') : '';
    return '<a href="?' . h(http_build_query($params)) . '">' . $label . $fleche . '</a>';
}

// ===== Listes utilisées dans les formulaires =====

function niveaux(): array
{
    return ['L1', 'L2', 'L3', 'M1', 'M2'];
}

// Années académiques proposées : précédente, courante, suivante
function annees_academiques(): array
{
    $y = (int) date('Y');
    return [($y - 1) . '-' . $y, $y . '-' . ($y + 1), ($y + 1) . '-' . ($y + 2)];
}

// L'année académique commence en septembre
function annee_courante(): string
{
    $y = (int) date('Y');
    return date('n') >= 9 ? $y . '-' . ($y + 1) : ($y - 1) . '-' . $y;
}

function liste_departements(PDO $pdo): array
{
    return $pdo->query('SELECT id, nom FROM departements ORDER BY nom')->fetchAll();
}

// Parcours regroupés par département : [id du département => [parcours, ...]]
function parcours_par_departement(PDO $pdo): array
{
    $res = [];
    foreach ($pdo->query('SELECT id, departement_id, nom FROM parcours ORDER BY nom') as $p) {
        $res[$p['departement_id']][] = ['id' => (int) $p['id'], 'nom' => $p['nom']];
    }
    return $res;
}

// ===== ALGORITHME DU MATRICULE =====
// Matricule = 5 chiffres : préfixe du département (2 chiffres) + numéro d'ordre (3 chiffres)
// Ex. Informatique (préfixe 30) : 30000, 30001, 30002 ... jusqu'à 30999
function genererMatricule(PDO $pdo, int $departementId): int
{
    // 1) Le préfixe du département donne le début de la plage : 30 -> 30000
    $st = $pdo->prepare('SELECT prefixe FROM departements WHERE id = ?');
    $st->execute([$departementId]);
    $debut = (int) $st->fetchColumn() * 1000;
    $fin   = $debut + 999;

    // 2) Dernier matricule du département. On regarde TOUS les étudiants (archivés compris)
    //    pour ne jamais réattribuer un ancien matricule. (Pas de COUNT(*) + 1 : faux après une suppression.)
    $st = $pdo->prepare('SELECT MAX(student_id) FROM students WHERE departement_id = ?');
    $st->execute([$departementId]);
    $dernier = $st->fetchColumn();

    // 3) Premier étudiant : début de la plage
    if ($dernier === null || $dernier === false) {
        return $debut;
    }
    // 4) Plage pleine : on refuse
    if ((int) $dernier >= $fin) {
        throw new RuntimeException('Département complet : plus aucun matricule disponible.');
    }
    // 5) Sinon : dernier + 1
    return (int) $dernier + 1;
}

// ===== Formulaire étudiant (ajout et modification) =====

function etudiant_vide(): array
{
    return [
        'nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '',
        'date_naissance' => '', 'sexe' => '', 'ville' => '',
        'departement_id' => 0, 'parcours_id' => 0,
        'niveau' => 'L1', 'annee_academique' => annee_courante(),
    ];
}

// Lit les données envoyées par le formulaire
function lire_formulaire_etudiant(): array
{
    return [
        'nom'              => trim($_POST['nom'] ?? ''),
        'prenom'           => trim($_POST['prenom'] ?? ''),
        'email'            => trim($_POST['email'] ?? ''),
        'telephone'        => trim($_POST['telephone'] ?? ''),
        'date_naissance'   => trim($_POST['date_naissance'] ?? ''),
        'sexe'             => $_POST['sexe'] ?? '',
        'ville'            => trim($_POST['ville'] ?? ''),
        'departement_id'   => (int) ($_POST['departement_id'] ?? 0),
        'parcours_id'      => (int) ($_POST['parcours_id'] ?? 0),
        'niveau'           => $_POST['niveau'] ?? 'L1',
        'annee_academique' => $_POST['annee_academique'] ?? '',
    ];
}

// Vérifie les données côté serveur. $id = matricule de l'étudiant modifié (null pour un ajout)
function valider_etudiant(PDO $pdo, array $d, ?int $id = null): array
{
    $erreurs = [];

    if ($d['nom'] === '')    $erreurs['nom']    = 'Le nom est obligatoire.';
    if ($d['prenom'] === '') $erreurs['prenom'] = 'Le prénom est obligatoire.';
    if ($d['ville'] === '')  $erreurs['ville']  = 'La ville est obligatoire.';

    // E-mail valide et unique
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = "L'e-mail n'est pas valide.";
    } else {
        $st = $pdo->prepare('SELECT COUNT(*) FROM students WHERE email = ? AND student_id <> ?');
        $st->execute([$d['email'], $id ?? 0]);
        if ($st->fetchColumn() > 0) $erreurs['email'] = 'Cet e-mail existe déjà.';
    }

    if ($d['telephone'] !== '' && !preg_match('/^[0-9+ ]{8,20}$/', $d['telephone'])) {
        $erreurs['telephone'] = 'Téléphone invalide (8 à 20 chiffres, + et espaces autorisés).';
    }

    // Date de naissance : valide, pas dans le futur, 16 ans minimum
    $date = DateTime::createFromFormat('!Y-m-d', $d['date_naissance']);
    if (!$date || $date->format('Y-m-d') !== $d['date_naissance']) {
        $erreurs['date_naissance'] = 'Date de naissance invalide.';
    } elseif ($date > new DateTime('today')) {
        $erreurs['date_naissance'] = 'La date ne peut pas être dans le futur.';
    } elseif ($date->diff(new DateTime('today'))->y < 16) {
        $erreurs['date_naissance'] = "L'étudiant doit avoir au moins 16 ans.";
    }

    if (!in_array($d['sexe'], ['M', 'F'], true)) $erreurs['sexe'] = 'Choisissez M ou F.';

    // Le département doit exister, et le parcours doit appartenir à CE département
    $st = $pdo->prepare('SELECT COUNT(*) FROM departements WHERE id = ?');
    $st->execute([$d['departement_id']]);
    if (!$st->fetchColumn()) {
        $erreurs['departement_id'] = 'Choisissez un département.';
    } else {
        $st = $pdo->prepare('SELECT COUNT(*) FROM parcours WHERE id = ? AND departement_id = ?');
        $st->execute([$d['parcours_id'], $d['departement_id']]);
        if (!$st->fetchColumn()) $erreurs['parcours_id'] = 'Parcours invalide pour ce département.';
    }

    return $erreurs;
}

// Photo de l'étudiant (ou ses initiales s'il n'en a pas)
function avatar(array $e): string
{
    if (!empty($e['photo'])) {
        return '<img src="../uploads/' . h($e['photo']) . '" class="avatar" alt="Photo de ' . h($e['prenom']) . '">';
    }
    return '<span class="avatar avatar-initiales">' . h(initiales($e['prenom'], $e['nom'])) . '</span>';
}
