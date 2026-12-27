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
$nom = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
// ?? : null coalescing operator.
    $nom = postTexte('nom');
    $email = postTexte('email');
    $password = is_string($_POST['password'] ?? '') ? ($_POST['password'] ?? '') : '';

    if (!csrfValide()) {
        $erreur = "Session expirée, veuillez réessayer.";
    } elseif (!empty($nom) && !empty($email) && !empty($password)) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreur = "Veuillez saisir une adresse e-mail valide.";
        } elseif (mb_strlen($nom) > 100 || mb_strlen($email) > 150) {
            $erreur = "Le nom ou l'e-mail est trop long.";
        } elseif (strlen($password) < 8) {
            $erreur = "Le mot de passe doit contenir au moins 8 caractères.";
        } else {
            $resultat = inscrireUtilisateur($pdo, $nom, $email, $password);
            if ($resultat === true) {
                header("Location: login.php?inscrit=1");
                exit();
            } else {
                $erreur = $resultat;
            }
        }
    } else {
        $erreur = "Veuillez remplir tous les champs.";
    }
}

$titrePage = 'Inscription';
require_once __DIR__ . '/includes/header.php';
?>

<div class="card panel auth-card">
    <div class="card-body">
        <h1 class="page-title">Créer un compte</h1>
        <?php if ($erreur): ?>
            <div class="alert alert-danger"><?= e($erreur) ?></div>
        <?php endif; ?>
        <form method="POST">
            <?= champCsrf() ?>
            <div class="mb-3">
                <label class="form-label" for="nom">Nom complet</label>
                <input type="text" id="nom" name="nom" maxlength="100" class="form-control" value="<?= e($nom) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">E-mail</label>
                <input type="email" id="email" name="email" maxlength="150" class="form-control" value="<?= e($email) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Mot de passe</label>
                <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" class="form-control" required>
                <div class="form-text">8 caractères minimum.</div>
            </div>
            <button type="submit" class="btn btn-primary w-100">S'inscrire</button>
        </form>
        <p class="mt-3 mb-0">Déjà un compte ? <a href="login.php">Se connecter</a></p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
