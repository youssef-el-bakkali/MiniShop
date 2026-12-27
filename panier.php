<?php
require_once __DIR__ . '/functions/helpers.php';
demarrerSession();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/functions/auth.php';
require_once __DIR__ . '/functions/produits.php';
require_once __DIR__ . '/functions/panier.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!csrfValide()) {
        setFlash('danger', "Session expirée, veuillez réessayer.");
    }
    elseif ($action === 'ajouter' && isset($_POST['id_produit'])) {
        // ?? : null coalescing operator.
        $resultat = ajouterAuPanier($pdo, $_POST['id_produit'], $_POST['quantite'] ?? 1);
        if ($resultat !== true) {
            setFlash('warning', $resultat);
        } elseif (estConnecte()) {
            setFlash('success', "Produit ajouté au panier.");
        } else {
            setFlash('info', "Produit ajouté au panier. Connectez-vous pour continuer.");
        }
    }
    elseif ($action === 'modifier' && isset($_POST['id_produit'], $_POST['quantite'])) {
        $resultat = modifierQuantitePanier($pdo, $_POST['id_produit'], $_POST['quantite']);
        if ($resultat === true) {
            setFlash('success', "Quantité mise à jour.");
        } else {
            setFlash('warning', $resultat);
        }
    }
    elseif ($action === 'retirer' && isset($_POST['id_produit'])) {
        retirerDuPanier($_POST['id_produit']);
        setFlash('success', "Produit retiré du panier.");
    }
    elseif ($action === 'vider') {
        viderPanier();
        setFlash('success', "Le panier a été vidé.");
    }
    elseif ($action === 'valider' && estConnecte()) {
        $resultat = validerCommande($pdo, $_SESSION['user']['id']);
        if ($resultat === true) {
            setFlash('success', "Commande validée et enregistrée avec succès !");
        } else {
            setFlash('danger', $resultat);
        }
    }

    // Redirection : actualiser la page ne renvoie pas le formulaire.
    header("Location: panier.php");
    exit();
}

// Un visiteur peut remplir son panier, mais doit se connecter pour le voir et commander.
exigerConnexion();

$panierData = getDetailsPanier($pdo);
$articles = $panierData['articles'];
$totalGeneral = $panierData['total'];

$mediasParProduit = getMediasParProduit($pdo);
$titrePage = 'Mon panier';
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Mon panier</h1>

<?php if (empty($articles)): ?>
    <div class="empty-state">
        <i class="bi bi-cart3" aria-hidden="true"></i>
        <p>Votre panier est vide.</p>
        <a href="index.php" class="btn btn-primary">Retourner au catalogue</a>
    </div>
<?php else: ?>
    <div class="card panel">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Produit</th>
                        <th>Prix unitaire</th>
                        <th style="width: 180px;">Quantité</th>
                        <th>Sous-total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($articles as $art): ?>
                        <tr>
                            <td>
                                <a href="produit.php?id=<?= (int)$art['id'] ?>" class="cart-product">
                                    <?= vignetteProduit($art['nom'], $mediasParProduit[$art['id']] ?? []) ?>
                                    <?= e($art['nom']) ?>
                                </a>
                            </td>
                            <td class="text-nowrap"><?= formaterPrix($art['prix']) ?></td>
                            <td>
                                <form method="POST" action="panier.php" class="d-flex gap-1">
                                    <?= champCsrf() ?>
                                    <input type="hidden" name="action" value="modifier">
                                    <input type="hidden" name="id_produit" value="<?= (int)$art['id'] ?>">
                                    <input type="number" name="quantite" aria-label="Quantité" value="<?= (int)$art['quantite'] ?>" min="1" max="<?= (int)$art['stock'] ?>" class="form-control form-control-sm">
                                    <button type="submit" class="btn btn-sm btn-outline-primary">OK</button>
                                </form>
                            </td>
                            <td class="fw-bold text-nowrap"><?= formaterPrix($art['sous_total']) ?></td>
                            <td>
                                <form method="POST" action="panier.php">
                                    <?= champCsrf() ?>
                                    <input type="hidden" name="action" value="retirer">
                                    <input type="hidden" name="id_produit" value="<?= (int)$art['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Retirer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="cart-total">
                        <td colspan="3" class="text-end fw-bold fs-5">Total général :</td>
                        <td colspan="2" class="fw-bold fs-5 text-primary text-nowrap"><?= formaterPrix($totalGeneral) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between gap-2 mt-4">
        <form method="POST" action="panier.php" onsubmit="return confirm('Vider tout le panier ?')">
            <?= champCsrf() ?>
            <input type="hidden" name="action" value="vider">
            <button type="submit" class="btn btn-outline-danger">Vider le panier</button>
        </form>

        <form method="POST" action="panier.php">
            <?= champCsrf() ?>
            <input type="hidden" name="action" value="valider">
            <button type="submit" class="btn btn-success btn-lg">Valider la commande</button>
        </form>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
