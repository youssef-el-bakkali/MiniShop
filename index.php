<?php
require_once __DIR__ . '/functions/helpers.php';
demarrerSession();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/functions/auth.php';
require_once __DIR__ . '/functions/produits.php';

$recherche = '';
if (isset($_GET['rech']) && is_string($_GET['rech'])) {
    $recherche = trim($_GET['rech']);
}

// Dernière recherche mémorisée, proposée quand aucune recherche n'est en cours.
$derniereRecherche = $_COOKIE['last_search'] ?? '';
if (!is_string($derniereRecherche)) {
    $derniereRecherche = '';
}
if ($recherche !== '') {
    setcookie('last_search', $recherche, [
        'expires' => time() + (30 * 24 * 3600),
        'path' => '/',
    ]);
}

$produits = getProduits($pdo, $recherche);
$mediasParProduit = getMediasParProduit($pdo);

$derniersVus = [];
if (isset($_COOKIE['recent_products'])) {
    // json_decode pour convertir la chaine JSON en tableau PHP by true.
    $idsVus = json_decode($_COOKIE['recent_products'], true);
    if (is_array($idsVus)) {
        foreach (array_slice($idsVus, 0, 3) as $idVu) {
            $prod = getProduitById($pdo, (int)$idVu);
            if ($prod) {
                $derniersVus[] = $prod;
            }
        }
    }
}

$titrePage = 'Catalogue';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <h1>Votre matériel informatique, au même endroit</h1>
    <p>Périphériques, stockage et accessoires, avec les prix en MAD.</p>
    <form method="GET" action="index.php" class="hero-search">
        <input type="text" name="rech" class="form-control" placeholder="Rechercher un produit..." aria-label="Rechercher un produit" value="<?= e($recherche) ?>">
        <button type="submit" class="btn btn-warning">Rechercher</button>
        <?php if ($recherche !== ''): ?>
            <a href="index.php" class="btn btn-outline-light">Réinitialiser</a>
        <?php endif; ?>
    </form>
    <?php if ($recherche === '' && $derniereRecherche !== ''): ?>
        <p class="hero-last">
            Dernière recherche :
            <a href="index.php?rech=<?= urlencode($derniereRecherche) ?>"><?= e($derniereRecherche) ?></a>
        </p>
    <?php endif; ?>
</section>

<div class="d-flex justify-content-between align-items-baseline mb-3">
    <h2 class="section-title"><?= $recherche !== '' ? 'Résultats pour « ' . e($recherche) . ' »' : 'Catalogue des produits' ?></h2>
    <span class="text-muted small text-nowrap"><?= count($produits) ?> produit(s)</span>
</div>

<?php if (empty($produits)): ?>
    <div class="alert alert-info">Aucun produit trouvé.</div>
<?php else: ?>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
        <?php foreach ($produits as $i => $p): ?>
            <?php
            $medias = $mediasParProduit[$p['id']] ?? [];
            $images = imagesSeulement($medias);
            ?>
            <div class="col">
                <article class="card product-card h-100" style="--i: <?= min($i, 8) ?>">
                    <a href="produit.php?id=<?= (int)$p['id'] ?>" class="product-visual <?= $images ? 'has-photo' : '' ?>" style="view-transition-name: produit-<?= (int)$p['id'] ?>" aria-label="Voir <?= e($p['nom']) ?>">
                        <?php if ($images): ?>
                            <img src="<?= e(urlMedia($images[0])) ?>" alt="<?= e($p['nom']) ?>">
                            <?php if (isset($images[1])): ?>
                                <img src="<?= e(urlMedia($images[1])) ?>" alt="" class="second-photo" loading="lazy">
                            <?php endif; ?>
                        <?php else: ?>
                            <i class="bi <?= iconeProduit($p['nom']) ?>" aria-hidden="true"></i>
                        <?php endif; ?>
                        <?php if (count($images) < count($medias)): ?>
                            <span class="badge text-bg-dark video-badge"><i class="bi bi-play-fill" aria-hidden="true"></i> Vidéo</span>
                        <?php endif; ?>
                    </a>
                    <div class="card-body d-flex flex-column">
                        <h3 class="card-title"><?= e($p['nom']) ?></h3>
                        <small class="text-muted mb-2">Slug: <?= e($p['slug']) ?></small>
                        <p class="card-text flex-grow-1">
                            <?= e(raccourcirDescription($p['description'], 100)) ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="price"><?= formaterPrix($p['prix']) ?></span>
                            <?php if ($p['stock'] > 0): ?>
                                <span class="badge text-bg-success">En stock</span>
                            <?php else: ?>
                                <span class="badge text-bg-danger">Rupture</span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="produit.php?id=<?= (int)$p['id'] ?>" class="btn btn-outline-primary btn-sm w-50">Détails</a>
                            <form method="POST" action="panier.php" class="w-50">
                                <?= champCsrf() ?>
                                <input type="hidden" name="action" value="ajouter">
                                <input type="hidden" name="id_produit" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="btn btn-success btn-sm w-100" <?= $p['stock'] > 0 ? '' : 'disabled' ?>>+ Panier</button>
                            </form>
                        </div>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!empty($derniersVus)): ?>
    <section class="mt-5">
        <h2 class="section-title mb-3">Derniers produits consultés</h2>
        <div class="row row-cols-1 row-cols-md-3 g-3">
            <?php foreach ($derniersVus as $dv): ?>
                <div class="col">
                    <a href="produit.php?id=<?= (int)$dv['id'] ?>" class="recent-item">
                        <?= vignetteProduit($dv['nom'], $mediasParProduit[$dv['id']] ?? []) ?>
                        <span>
                            <strong><?= e($dv['nom']) ?></strong>
                            <small><?= formaterPrix($dv['prix']) ?></small>
                        </span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
