<?php
require_once __DIR__ . '/../functions/helpers.php';

demarrerSession();

if (isset($_GET['theme']) && in_array($_GET['theme'], ['light', 'dark'], true)) {
    $theme = $_GET['theme'];
    setcookie('theme', $theme, [
        'expires' => time() + (30 * 24 * 3600),
        'path' => '/',
    ]);
} else {
    $theme = ($_COOKIE['theme'] ?? '') === 'dark' ? 'dark' : 'light';
}

// On garde les autres paramètres de l'URL (ex : id du produit) en changeant de thème.
$autreTheme = $theme === 'light' ? 'dark' : 'light';
$lienTheme = '?' . http_build_query(array_merge($_GET, ['theme' => $autreTheme]));

$nbArticlesPanier = isset($_SESSION['panier']) ? array_sum($_SESSION['panier']) : 0;
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="fr" data-bs-theme="<?= $theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($titrePage) ? e($titrePage) . ' - MiniShop' : 'MiniShop' ?></title>
    <?php // Transition entre les pages : dans la page et non dans style.css, sinon Chrome la lit parfois trop tard. ?>
    <style>@view-transition { navigation: auto; }</style>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset('assets/css/style.css') ?>" rel="stylesheet">
    <script src="<?= asset('assets/js/app.js') ?>" defer></script>
</head>
<body>
<nav class="navbar site-nav sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="bi bi-bag-check-fill" aria-hidden="true"></i> MiniShop</a>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="<?= e($lienTheme) ?>" class="btn btn-sm btn-outline-secondary" id="theme-toggle">
                <span class="vers-sombre"><i class="bi bi-moon" aria-hidden="true"></i> Sombre</span>
                <span class="vers-clair"><i class="bi bi-sun" aria-hidden="true"></i> Clair</span>
            </a>

            <a href="panier.php" class="btn btn-sm btn-warning" id="cart-link" data-count="<?= (int)$nbArticlesPanier ?>">
                <i class="bi bi-cart3" aria-hidden="true"></i> Panier (<?= (int)$nbArticlesPanier ?>)
            </a>

            <?php if (isset($_SESSION['user'])): ?>
                <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                    <a href="admin_produits.php" class="btn btn-sm btn-primary">Gestion Produits</a>
                <?php endif; ?>
                <span class="mx-2 small">Bonjour, <strong><?= e($_SESSION['user']['nom']) ?></strong></span>
                <form method="POST" action="logout.php">
                    <?= champCsrf() ?>
                    <button type="submit" class="btn btn-sm btn-danger">Déconnexion</button>
                </form>
            <?php else: ?>
                <a href="login.php" class="btn btn-sm btn-outline-primary">Connexion</a>
                <a href="register.php" class="btn btn-sm btn-primary">Inscription</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<main class="container py-4">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
<?php endif; ?>
