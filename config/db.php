<?php
$host = 'localhost';
$dbname = 'minishop';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
}

catch (PDOException $e) {
    // Le détail va dans le journal du serveur, pas à l'écran.
    error_log($e->getMessage());
    http_response_code(503);
    die("Connexion à la base de données impossible. Vérifiez que MySQL est démarré et la configuration de config/db.php.");
}
