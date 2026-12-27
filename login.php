<?php
require_once __DIR__ . '/functions/helpers.php';
demarrerSession();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/functions/auth.php';

if (estConnecte()) {
    header("Location: index.php");
    exit();
}

$erreur = '';
// ?? : null coalescing operator.
$savedEmail = $_COOKIE['remember_email'] ?? '';
if (!is_string($savedEmail)) {
    $savedEmail = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = postTexte('email');
    $password = is_string($_POST['password'] ?? '') ? ($_POST['password'] ?? '') : '';

    if (!csrfValide()) {
        $erreur = "Session expirée, veuillez réessayer.";
    } elseif ($email === '' || $password === '') {
        $erreur = "Veuillez remplir tous les champs.";
    } elseif (connecterUtilisateur($pdo, $email, $password)) {
        if (isset($_POST['remember'])) {
            setcookie('remember_email', $email, [
                'expires' => time() + (30 * 24 * 3600),
                'path' => '/',
            ]);
        } else {
            setcookie('remember_email', '', [
                'expires' => time() - 3600,
                'path' => '/',
            ]);
        }

        // Un panier rempli avant la connexion est conservé.
        header("Location: " . (empty($_SESSION['panier']) ? 'index.php' : 'panier.php'));
        exit();
    } else {
        $erreur = "E-mail ou mot de passe incorrect.";
    }
}

$titrePage = 'Connexion';
require_once __DIR__ . '/includes/header.php';
?>

<div class="card panel auth-card">
    <div class="card-body">
        <h1 class="page-title">Connexion</h1>
        <?php if (isset($_GET['inscrit'])): ?>
            <div class="alert alert-success">Inscription réussie ! Connectez-vous.</div>
        <?php endif; ?>
        <?php if ($erreur): ?>
            <div class="alert alert-danger"><?= e($erreur) ?></div>
        <?php endif; ?>
        <form method="POST">
            <?= champCsrf() ?>
            <div class="mb-3">
                <label class="form-label" for="email">E-mail</label>
                <input type="email" id="email" name="email" class="form-control" autocomplete="email" value="<?= e($email ?? $savedEmail) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Mot de passe</label>
                <input type="password" id="password" name="password" autocomplete="current-password" class="form-control" required>
            </div>
            <div class="mb-3 form-check">
                <input type="checkbox" name="remember" class="form-check-input" id="rem" <?= $savedEmail ? 'checked' : '' ?>>
                <label class="form-check-label" for="rem">Se souvenir de mon e-mail</label>
            </div>
            <button type="submit" class="btn btn-primary w-100">Se connecter</button>
        </form>
        <a href="index.php" class="btn btn-outline-secondary w-100 mt-2">Découvrir les produits sans compte</a>
        <p class="mt-3 mb-0">Pas encore de compte ? <a href="register.php">S'inscrire</a></p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
