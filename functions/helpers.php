<?php
// Protège l'affichage contre les failles XSS.
function e($texte) {
    return htmlspecialchars((string)$texte, ENT_QUOTES, 'UTF-8');
}

// Jeton CSRF : prouve que le formulaire vient bien de notre site.
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function champCsrf() {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function csrfValide() {
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

// Message affiché une seule fois, après une redirection (voir header.php).
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// Démarre la session avec un cookie protégé.
function demarrerSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}

// Lit un champ texte du formulaire (vide s'il manque ou si ce n'est pas du texte).
function postTexte($cle) {
    $valeur = $_POST[$cle] ?? '';
    return is_string($valeur) ? trim($valeur) : '';
}

// Ajoute la date du fichier à son adresse, pour que le navigateur prenne la dernière version.
function asset($chemin) {
    return $chemin . '?v=' . filemtime(__DIR__ . '/../' . $chemin);
}
