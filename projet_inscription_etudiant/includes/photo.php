<?php
// Fonctions pour gérer la photo d'un étudiant
const UPLOAD_DIR = __DIR__ . '/../uploads/';

// Enregistre la photo envoyée et retourne son nom (ou null si aucune photo envoyée)
function enregistrerPhoto(array $f): ?string
{
    if ($f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK)      throw new RuntimeException("Échec de l'envoi de la photo.");
    if ($f['size'] > 2 * 1024 * 1024)       throw new RuntimeException('Photo trop lourde (2 Mo maximum).');

    // On vérifie le vrai type du fichier (pas seulement son extension)
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null) throw new RuntimeException('Format accepté : JPG, PNG ou WEBP.');

    $nom = bin2hex(random_bytes(16)) . '.' . $ext;   // nom unique
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $nom)) {
        throw new RuntimeException("Impossible d'enregistrer la photo.");
    }
    return $nom;
}

// Supprime une photo du disque
function supprimerPhoto(?string $nom): void
{
    if (!$nom) return;
    $chemin = UPLOAD_DIR . basename($nom);
    if (is_file($chemin)) unlink($chemin);
}
