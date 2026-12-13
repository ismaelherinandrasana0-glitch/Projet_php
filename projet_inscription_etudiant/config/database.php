<?php
// Connexion à la base de données avec PDO

$host   = 'localhost';
$dbname = 'gestion_inscriptions';
$port   = 3306;   // 3307 chez certains (XAMPP / WAMP)
$user   = 'root';
$pass   = '';     // mot de passe MySQL (vide par défaut avec XAMPP)

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données.');
}
