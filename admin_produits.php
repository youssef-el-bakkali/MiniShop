<?php
require_once __DIR__ . '/functions/helpers.php';
demarrerSession();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/functions/auth.php';
require_once __DIR__ . '/functions/produits.php';

if (!estAdmin()) {
    header("Location: index.php");
    exit();
}

$erreur = '';
// Valeurs affichées dans le formulaire (vides pour un ajout).
$form = ['id' => 0, 'nom' => '', 'description' => '', 'prix' => '', 'stock' => ''];

if (isset($_GET['modifier']) && is_numeric($_GET['modifier'])) {
    $form = getProduitById($pdo, (int)$_GET['modifier']) ?: $form;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Quand l'envoi dépasse post_max_size, PHP vide $_POST et $_FILES.
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        setFlash('danger', "Envoi trop lourd : " . ini_get('post_max_size') . " maximum en une fois. Envoyez les fichiers en plusieurs fois.");
        header("Location: admin_produits.php");
        exit();
    }

    if (!csrfValide()) {
        setFlash('danger', "Session expirée, veuillez réessayer.");
        header("Location: admin_produits.php");
        exit();
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'supprimer_media' || $action === 'photo_principale') {
        $idProduit = (int)($_POST['id_produit'] ?? 0);
        $idMedia = (int)($_POST['id_media'] ?? 0);
        if ($action === 'supprimer_media') {
            $reussi = supprimerMedia($pdo, $idMedia, $idProduit);
            $texte = "Fichier supprimé.";
        } else {
            $reussi = definirPhotoPrincipale($pdo, $idMedia, $idProduit);
            $texte = "Photo principale mise à jour.";
        }
        setFlash($reussi ? 'success' : 'danger', $reussi ? $texte : "Fichier introuvable.");
        header("Location: admin_produits.php?modifier=" . $idProduit . "#medias-produit");
        exit();
    }

    if ($action === 'supprimer') {
        if (supprimerProduit($pdo, (int)($_POST['id_produit'] ?? 0))) {
            setFlash('success', "Produit supprimé avec succès.");
        } else {
            setFlash('danger', "Ce produit a déjà été commandé, il ne peut pas être supprimé. Mettez son stock à 0 pour arrêter la vente.");
        }
        header("Location: admin_produits.php");
        exit();
    }

    $prix = postTexte('prix');
    $stock = postTexte('stock');
    $form = [
        'id' => (int)($_POST['id_produit'] ?? 0),
        'nom' => postTexte('nom'),
        'description' => postTexte('description'),
        'prix' => $prix,
        'stock' => $stock,
    ];

    if ($form['nom'] === '' || $form['description'] === '') {
        $erreur = "Veuillez remplir correctement tous les champs.";
    } elseif (mb_strlen($form['nom']) > 150) {
        $erreur = "Le nom ne doit pas dépasser 150 caractères.";
    } elseif (strlen($form['description']) > 65535) {
        $erreur = "La description est trop longue.";
    } elseif (!is_numeric($prix) || $prix < 0.01 || $prix > 99999999.99) {
        $erreur = "Le prix doit être compris entre 0,01 et 99 999 999,99 MAD.";
    } elseif (!ctype_digit($stock) || $stock > 1000000) {
        $erreur = "Le stock doit être un nombre entier entre 0 et 1 000 000.";
    } elseif ($form['id'] > 0 && !getProduitById($pdo, $form['id'])) {
        setFlash('danger', "Ce produit n'existe plus.");
        header("Location: admin_produits.php");
        exit();
    } else {
        if ($form['id'] > 0) {
            $idProduit = $form['id'];
            modifierProduit($pdo, $idProduit, $form['nom'], $form['description'], (float)$prix, (int)$stock);
            $texte = "Produit modifié avec succès.";
        } else {
            $idProduit = ajouterProduit($pdo, $form['nom'], $form['description'], (float)$prix, (int)$stock);
            $texte = "Produit ajouté avec succès.";
        }

        $erreursMedias = ajouterMedias($pdo, $idProduit, $_FILES['medias'] ?? []);
        if ($erreursMedias) {
            setFlash('warning', $texte . " Fichiers refusés : " . implode(' ', $erreursMedias));
            header("Location: admin_produits.php?modifier=" . $idProduit);
        } else {
            setFlash('success', $texte);
            header("Location: admin_produits.php");
        }
        exit();
    }
}

$enModification = $form['id'] > 0;
$produits = getProduits($pdo);
$mediasParProduit = getMediasParProduit($pdo);
$mediasForm = $mediasParProduit[$form['id']] ?? [];
$titrePage = 'Gestion des produits';
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Gestion des produits</h1>

<?php if ($erreur): ?>
    <div class="alert alert-danger"><?= e($erreur) ?></div>
<?php endif; ?>

<div class="card panel mb-4">
    <div class="card-header fw-bold">
        <?= $enModification ? 'Modifier le produit : ' . e($form['nom']) : 'Ajouter un nouveau produit' ?>
    </div>
    <div class="card-body">
        <form method="POST" action="admin_produits.php" enctype="multipart/form-data">
            <?= champCsrf() ?>
            <input type="hidden" name="action" value="enregistrer">
            <?php if ($enModification): ?>
                <input type="hidden" name="id_produit" value="<?= (int)$form['id'] ?>">
            <?php endif; ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="nom">Nom du produit</label>
                    <input type="text" id="nom" name="nom" maxlength="150" class="form-control" value="<?= e($form['nom']) ?>" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label" for="prix">Prix (MAD)</label>
                    <input type="number" id="prix" step="0.01" min="0.01" name="prix" class="form-control" value="<?= e($form['prix']) ?>" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label" for="stock">Stock</label>
                    <input type="number" id="stock" min="0" name="stock" class="form-control" value="<?= e($form['stock']) ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="description">Description</label>
                <textarea id="description" name="description" rows="3" class="form-control" required><?= e($form['description']) ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label" for="medias">Photos et vidéos</label>
                <div class="drop-zone">
                    <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
                    <input type="file" id="medias" name="medias[]" class="form-control" multiple
                           accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm"
                           data-max-image="<?= TAILLE_MAX_IMAGE ?>" data-max-video="<?= TAILLE_MAX_VIDEO ?>"
                           data-max-total="<?= (int)ini_get('post_max_size') * 1024 * 1024 ?>"
                           data-max-files="<?= (int)ini_get('max_file_uploads') ?>">
                    <p class="form-text mb-0">
                        Choisissez plusieurs fichiers ou glissez-les ici. Photos : <?= TAILLE_MAX_IMAGE / 1024 / 1024 ?> Mo maximum.
                        Vidéos MP4 ou WebM : <?= TAILLE_MAX_VIDEO / 1024 / 1024 ?> Mo maximum.
                        Jusqu'à <?= (int)ini_get('max_file_uploads') ?> fichiers par envoi, sans limite par produit.
                    </p>
                </div>
                <p class="text-danger small mt-2 mb-0" id="medias-erreur" role="alert"></p>
                <div class="media-grid" id="medias-apercu"></div>
            </div>

            <button type="submit" class="btn btn-primary">
                <?= $enModification ? 'Enregistrer les modifications' : 'Ajouter le produit' ?>
            </button>
            <?php if ($enModification): ?>
                <a href="admin_produits.php" class="btn btn-secondary">Annuler</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php if ($mediasForm): ?>
    <?php $principale = imagesSeulement($mediasForm)[0]['id'] ?? 0; ?>
    <div class="card panel mb-4" id="medias-produit">
        <div class="card-header fw-bold">Photos et vidéos enregistrées (<?= count($mediasForm) ?>)</div>
        <div class="card-body">
            <div class="media-grid mt-0">
                <?php foreach ($mediasForm as $m): ?>
                    <div class="media-item">
                        <?php if ($m['type'] === 'image'): ?>
                            <img src="<?= e(urlMedia($m)) ?>" alt="Photo de <?= e($form['nom']) ?>">
                        <?php else: ?>
                            <video src="<?= e(urlMedia($m)) ?>" controls preload="metadata"></video>
                        <?php endif; ?>
                        <div class="media-actions">
                            <?php if ($m['id'] === $principale): ?>
                                <span class="badge text-bg-primary">Principale</span>
                            <?php elseif ($m['type'] === 'image'): ?>
                                <form method="POST" action="admin_produits.php">
                                    <?= champCsrf() ?>
                                    <input type="hidden" name="action" value="photo_principale">
                                    <input type="hidden" name="id_produit" value="<?= (int)$form['id'] ?>">
                                    <input type="hidden" name="id_media" value="<?= (int)$m['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Principale</button>
                                </form>
                            <?php else: ?>
                                <span class="badge text-bg-secondary">Vidéo</span>
                            <?php endif; ?>
                            <form method="POST" action="admin_produits.php" onsubmit="return confirm('Supprimer ce fichier ?')">
                                <?= champCsrf() ?>
                                <input type="hidden" name="action" value="supprimer_media">
                                <input type="hidden" name="id_produit" value="<?= (int)$form['id'] ?>">
                                <input type="hidden" name="id_media" value="<?= (int)$m['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Supprimer ce fichier"><i class="bi bi-trash" aria-hidden="true"></i></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="card panel">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Slug</th>
                    <th>Prix</th>
                    <th>Stock</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($produits as $p): ?>
                    <tr>
                        <td><?= (int)$p['id'] ?></td>
                        <td>
                            <div class="cart-product">
                                <?= vignetteProduit($p['nom'], $mediasParProduit[$p['id']] ?? []) ?>
                                <?= e($p['nom']) ?>
                            </div>
                        </td>
                        <td><code><?= e($p['slug']) ?></code></td>
                        <td class="text-nowrap"><?= formaterPrix($p['prix']) ?></td>
                        <td><span class="badge <?= $p['stock'] > 0 ? 'bg-success' : 'bg-danger' ?>"><?= (int)$p['stock'] ?></span></td>
                        <td>
                            <div class="d-flex gap-2">
                                <a href="admin_produits.php?modifier=<?= (int)$p['id'] ?>" class="btn btn-sm btn-warning">Modifier</a>
                                <form method="POST" action="admin_produits.php" onsubmit="return confirm('Voulez-vous vraiment supprimer ce produit ?')">
                                    <?= champCsrf() ?>
                                    <input type="hidden" name="action" value="supprimer">
                                    <input type="hidden" name="id_produit" value="<?= (int)$p['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
