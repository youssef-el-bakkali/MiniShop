<?php
require_once __DIR__ . '/medias.php';

function getProduits($pdo, $motCle = '') {
    if ($motCle !== '') {
        $stmt = $pdo->prepare("SELECT * FROM produits WHERE nom LIKE ? OR description LIKE ? ORDER BY id DESC");
        // % et _ sont cherchés comme de simples caractères.
        $terme = '%' . addcslashes($motCle, '%_\\') . '%';
        $stmt->execute([$terme, $terme]);
        return $stmt->fetchAll();
    }
    $stmt = $pdo->query("SELECT * FROM produits ORDER BY id DESC");
    return $stmt->fetchAll();
}

function getProduitById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function raccourcirDescription($texte, $limite = 100) {
    if (mb_strlen($texte, 'UTF-8') <= $limite) {
        return $texte;
    }
    return mb_substr($texte, 0, $limite, 'UTF-8') . '...';
}

function formaterPrix($prix) {
    return number_format($prix, 2, ',', ' ') . ' MAD';
}

function genererSlug($nom) {
    $slug = mb_strtolower($nom, 'UTF-8');
    $accents = ['é'=>'e', 'è'=>'e', 'ê'=>'e', 'à'=>'a', 'â'=>'a', 'î'=>'i', 'ï'=>'i', 'ô'=>'o', 'û'=>'u', 'ù'=>'u', 'ç'=>'c'];
    $slug = strtr($slug, $accents);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim($slug, '-');
}

// Ajoute un numéro si le slug existe déjà (ex : souris, souris-2).
function genererSlugUnique($pdo, $nom, $idExclu = 0) {
    $base = genererSlug($nom);
    if ($base === '') {
        $base = 'produit';
    }
    $slug = $base;
    $numero = 2;
    $stmt = $pdo->prepare("SELECT id FROM produits WHERE slug = ? AND id <> ?");
    $stmt->execute([$slug, $idExclu]);
    while ($stmt->fetch()) {
        $slug = $base . '-' . $numero;
        $numero++;
        $stmt->execute([$slug, $idExclu]);
    }
    return $slug;
}

function ajouterProduit($pdo, $nom, $description, $prix, $stock) {
    $slug = genererSlugUnique($pdo, $nom);
    $stmt = $pdo->prepare("INSERT INTO produits (nom, slug, description, prix, stock) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$nom, $slug, $description, $prix, $stock]);
    return (int)$pdo->lastInsertId();
}

function modifierProduit($pdo, $id, $nom, $description, $prix, $stock) {
    $slug = genererSlugUnique($pdo, $nom, $id);
    $stmt = $pdo->prepare("UPDATE produits SET nom = ?, slug = ?, description = ?, prix = ?, stock = ? WHERE id = ?");
    return $stmt->execute([$nom, $slug, $description, $prix, $stock, $id]);
}

// Un produit déjà commandé n'est pas supprimé, pour garder l'historique des commandes.
function supprimerProduit($pdo, $id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM lignes_commande WHERE produit_id = ?");
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() > 0) {
        return false;
    }
    $medias = getMedias($pdo, $id);
    $stmt = $pdo->prepare("DELETE FROM produits WHERE id = ?");
    $stmt->execute([$id]);
    effacerFichiers($medias);
    return true;
}

// Choisit une icône Bootstrap selon le nom du produit.
function iconeProduit($nom) {
    $icones = [
        'tapis' => 'bi-layers',
        'usb' => 'bi-usb-drive',
        'souris' => 'bi-mouse',
        'clavier' => 'bi-keyboard',
        'ecran' => 'bi-display',
        'casque' => 'bi-headphones',
        'disque' => 'bi-device-hdd',
        'webcam' => 'bi-webcam',
    ];
    $slug = genererSlug($nom);
    foreach ($icones as $mot => $icone) {
        if (str_contains($slug, $mot)) {
            return $icone;
        }
    }
    return 'bi-box-seam';
}
