<?php

function initPanier() {
    if (!isset($_SESSION['panier'])) {
        $_SESSION['panier'] = [];
    }
}

// Enregistre une quantité sans dépasser le stock. Renvoie true ou un message.
function fixerQuantitePanier($pdo, $idProduit, $quantite) {
    $stmt = $pdo->prepare("SELECT stock FROM produits WHERE id = ?");
    $stmt->execute([$idProduit]);
    $stock = $stmt->fetchColumn();

    if ($stock === false || $stock <= 0) {
        retirerDuPanier($idProduit);
        return "Ce produit n'est plus disponible.";
    }
    $_SESSION['panier'][$idProduit] = min($quantite, (int)$stock);
    if ($quantite > $stock) {
        return "Stock limité : la quantité a été ajustée à $stock.";
    }
    return true;
}

function ajouterAuPanier($pdo, $idProduit, $quantite = 1) {
    initPanier();
    $idProduit = (int)$idProduit;
    $quantite = max(1, (int)$quantite) + ($_SESSION['panier'][$idProduit] ?? 0);
    return fixerQuantitePanier($pdo, $idProduit, $quantite);
}

function modifierQuantitePanier($pdo, $idProduit, $quantite) {
    initPanier();
    $idProduit = (int)$idProduit;
    $quantite = (int)$quantite;

    if ($quantite <= 0) {
        retirerDuPanier($idProduit);
        return true;
    }
    return fixerQuantitePanier($pdo, $idProduit, $quantite);
}

function retirerDuPanier($idProduit) {
    initPanier();
    unset($_SESSION['panier'][(int)$idProduit]);
}

function viderPanier() {
    $_SESSION['panier'] = [];
}

function getDetailsPanier($pdo) {
    initPanier();
    $details = [];

    foreach ($_SESSION['panier'] as $idProduit => $quantite) {
        $stmt = $pdo->prepare("SELECT id, nom, prix, stock FROM produits WHERE id = ?");
        $stmt->execute([$idProduit]);
        $produit = $stmt->fetch();

        if ($produit) {
            $sousTotal = $produit['prix'] * $quantite;
            $details[] = [
                'id' => $produit['id'],
                'nom' => $produit['nom'],
                'prix' => $produit['prix'],
                'quantite' => $quantite,
                'stock' => $produit['stock'],
                'sous_total' => $sousTotal
            ];
        } else {
            // Le produit a été supprimé du catalogue entre-temps.
            retirerDuPanier($idProduit);
        }
    }

    $totalGeneral = array_sum(array_column($details, 'sous_total'));

    return [
        'articles' => $details,
        'total' => $totalGeneral
    ];
}

function validerCommande($pdo, $userId) {
    $panierData = getDetailsPanier($pdo);
    $articles = $panierData['articles'];
    $total = $panierData['total'];

    if (empty($articles)) {
        return "Votre panier est vide.";
    }

    try {
        $pdo->beginTransaction();

        $stmtCmd = $pdo->prepare("INSERT INTO commandes (user_id, total) VALUES (?, ?)");
        $stmtCmd->execute([$userId, $total]);
        
        $commandeId = $pdo->lastInsertId();

        $stmtLigne = $pdo->prepare("INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire) VALUES (?, ?, ?, ?)");
        $stmtStock = $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id = ? AND stock >= ?");

        foreach ($articles as $art) {
            $stmtStock->execute([$art['quantite'], $art['id'], $art['quantite']]);
            if ($stmtStock->rowCount() === 0) {
                throw new RuntimeException("Stock insuffisant pour le produit : " . $art['nom']);
            }

            $stmtLigne->execute([
                $commandeId,
                $art['id'],
                $art['quantite'],
                $art['prix']
            ]);
        }

        $pdo->commit();

        viderPanier();

        return true;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // Le détail d'une erreur SQL va dans le journal, pas à l'écran.
        if ($e instanceof PDOException) {
            error_log($e->getMessage());
            return "La commande n'a pas pu être enregistrée. Veuillez réessayer.";
        }
        return $e->getMessage();
    }
}