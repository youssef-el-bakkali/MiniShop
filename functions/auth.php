<?php
// on appel cette fonction dans la page 'register.php' pour inscrire un utilisateur dans la base de donnees.
function inscrireUtilisateur($pdo, $nom, $email, $password) {
// le role de '?' pour proteger contre les injections SQL
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->fetch()) {
        return "Cet e-mail est déjà utilisé !"; 
    }
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO users (nom, email, password, role) VALUES (?, ?, ?, 'client')");
    if ($stmt->execute([$nom, $email, $passwordHash])) {
        return true; 
    }
    return "Erreur lors de l'inscription.";
}
// on appel cette fonction dans la page 'login.php' pour connecter un utilisateur dans la base de donnees.
function connecterUtilisateur($pdo, $email, $password) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
// header.php , panier.php , admin_produits.php
        $_SESSION['user'] = [
            'id' => $user['id'],
            'nom' => $user['nom'],
            'email' => $user['email'],
            'role' => $user['role']
        ];
        return true;
    }
    return false;
}

function estConnecte() {
    return isset($_SESSION['user']);
}

function estAdmin() {
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin';
}

function exigerConnexion() {
    if (!estConnecte()) {
        header("Location: login.php");
        exit();
    }
}