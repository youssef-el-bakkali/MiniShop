<?php
require_once __DIR__ . '/functions/helpers.php';
demarrerSession();

// La déconnexion passe par un formulaire : un lien extérieur ne peut pas la déclencher.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfValide()) {
    header("Location: index.php");
    exit();
}

$_SESSION = [];
// ini_get : katxof wach session eanda cookies, true ila kayna,false ila makaynach
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

header("Location: login.php");
exit();
