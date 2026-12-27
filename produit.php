<?php
require_once __DIR__ . '/functions/helpers.php';
demarrerSession();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/functions/auth.php';
require_once __DIR__ . '/functions/produits.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$idProduit = (int)$_GET['id'];
$produit = getProduitById($pdo, $idProduit);

if (!$produit) {
    header("Location: index.php");
    exit();
}

$recents = [];
if (isset($_COOKIE['recent_products'])) {
    $recents = json_decode($_COOKIE['recent_products'], true);
    if (!is_array($recents)) {
        $recents = [];
    }
}

$recents = array_diff($recents, [$idProduit]);
array_unshift($recents, $idProduit);
$recents = array_slice($recents, 0, 3);

setcookie('recent_products', json_encode($recents), [
    'expires' => time() + (30 * 24 * 3600),
    'path' => '/',
]);

$medias = getMedias($pdo, $idProduit);
$titrePage = $produit['nom'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-3">
    <a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; Retour au catalogue</a>
</div>

<div class="card panel">
    <div class="card-body">
        <div class="row g-4">
            <div class="col-lg-5">
                <?php if ($medias): ?>
                    <div class="gallery" data-gallery>
                        <div class="gallery-stage" style="view-transition-name: produit-<?= $idProduit ?>">
                            <div class="gallery-track" tabindex="0" role="group" aria-label="Photos et vidéos du produit">
                                <?php foreach ($medias as $n => $m): ?>
                                    <div class="gallery-slide">
                                        <?php if ($m['type'] === 'image'): ?>
                                            <img src="<?= e(urlMedia($m)) ?>" alt="<?= e($produit['nom']) ?>, photo <?= $n + 1 ?>">
                                        <?php else: ?>
                                            <video src="<?= e(urlMedia($m)) ?>" controls playsinline preload="metadata"></video>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (count($medias) > 1): ?>
                                <button type="button" class="gallery-nav prev" aria-label="Précédent"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                                <button type="button" class="gallery-nav next" aria-label="Suivant"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                            <?php endif; ?>
                        </div>
                        <?php if (count($medias) > 1): ?>
                            <div class="gallery-thumbs">
                                <?php foreach ($medias as $n => $m): ?>
                                    <button type="button" aria-label="Afficher <?= $m['type'] === 'image' ? 'la photo' : 'la vidéo' ?> <?= $n + 1 ?>">
                                        <?php if ($m['type'] === 'image'): ?>
                                            <img src="<?= e(urlMedia($m)) ?>" alt="">
                                        <?php else: ?>
                                            <i class="bi bi-play-circle-fill" aria-hidden="true"></i>
                                        <?php endif; ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="product-visual product-visual-lg" style="view-transition-name: produit-<?= $idProduit ?>"><i class="bi <?= iconeProduit($produit['nom']) ?>" aria-hidden="true"></i></div>
                <?php endif; ?>
            </div>
            <div class="col-md-7 col-lg-4">
                <h1 class="page-title mb-2"><?= e($produit['nom']) ?></h1>
                <p class="text-muted">Référence (Slug) : <code><?= e($produit['slug']) ?></code></p>
                <hr>
                <h2 class="section-title">Description complète</h2>
                <p>
                    <?= nl2br(e($produit['description'])) ?>
                </p>
            </div>
            <div class="col-md-5 col-lg-3 product-buy d-flex flex-column justify-content-center">
                <p class="price price-lg"><?= formaterPrix($produit['prix']) ?></p>
                <p>
                    Stock disponible : 
                    <span class="badge <?= (int)$produit['stock'] > 0 ? 'bg-success' : 'bg-danger' ?>">
                        <?= $produit['stock'] ?> unités
                    </span>
                </p>

                <?php if ($produit['stock'] > 0): ?>
                    <form method="POST" action="panier.php" class="mt-3">
                        <?= champCsrf() ?>
                        <input type="hidden" name="action" value="ajouter">
                        <input type="hidden" name="id_produit" value="<?= $produit['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label" for="quantite">Quantité :</label>
                            <input type="number" id="quantite" name="quantite" value="1" min="1" max="<?= $produit['stock'] ?>" class="form-control">
                        </div>
                        <button type="submit" class="btn btn-success w-100">Ajouter au panier</button>
                    </form>
                <?php else: ?>
                    <button class="btn btn-secondary w-100" disabled>Rupture de stock</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>