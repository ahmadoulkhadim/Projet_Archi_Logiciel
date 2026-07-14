<?php
// ============================================================
//  db.php — Connexion à la base de données
//  Inclure ce fichier dans toutes les pages avec require_once
// ============================================================

$host     = 'localhost';
$dbname   = 'mglsi_news';
$user     = 'mglsi_user';
$password = 'Dic@passer';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $user,
        $password
    );
    // Afficher les erreurs SQL proprement
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Retourner les résultats en tableau associatif (clé => valeur)
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
