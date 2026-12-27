<?php
// Photos et vidéos des produits (table produit_medias, fichiers dans uploads/produits).
const DOSSIER_MEDIAS = __DIR__ . '/../uploads/produits/';
const URL_MEDIAS = 'uploads/produits/';
const TAILLE_MAX_IMAGE = 5 * 1024 * 1024;
const TAILLE_MAX_VIDEO = 30 * 1024 * 1024;

// Types acceptés : type réel du fichier => [catégorie, extension enregistrée].
const TYPES_MEDIAS = [
    'image/jpeg' => ['image', 'jpg'],
    'image/png' => ['image', 'png'],
    'image/webp' => ['image', 'webp'],
    'image/gif' => ['image', 'gif'],
    'video/mp4' => ['video', 'mp4'],
    'video/x-m4v' => ['video', 'mp4'],
    'video/webm' => ['video', 'webm'],
];

function getMedias($pdo, $idProduit) {
    $stmt = $pdo->prepare("SELECT * FROM produit_medias WHERE produit_id = ? ORDER BY position, id");
    $stmt->execute([$idProduit]);
    return $stmt->fetchAll();
}

// Médias de tous les produits en une seule requête : [id du produit => liste de médias].
function getMediasParProduit($pdo) {
    $medias = [];
    foreach ($pdo->query("SELECT * FROM produit_medias ORDER BY position, id") as $m) {
        $medias[$m['produit_id']][] = $m;
    }
    return $medias;
}

function imagesSeulement($medias) {
    return array_values(array_filter($medias, fn($m) => $m['type'] === 'image'));
}

function urlMedia($media) {
    return URL_MEDIAS . rawurlencode($media['fichier']);
}

// Petite image du produit, ou son icône s'il n'a pas de photo.
function vignetteProduit($nom, $medias) {
    $images = imagesSeulement($medias);
    if ($images) {
        return '<img class="thumb" src="' . e(urlMedia($images[0])) . '" alt="">';
    }
    return '<span class="thumb"><i class="bi ' . iconeProduit($nom) . '" aria-hidden="true"></i></span>';
}

// Enregistre les fichiers envoyés et renvoie la liste des erreurs (vide si tout va bien).
function ajouterMedias($pdo, $idProduit, $fichiers) {
    $erreurs = [];
    if (!isset($fichiers['name']) || !is_array($fichiers['name'])) {
        return $erreurs;
    }

    $stmt = $pdo->prepare("SELECT COALESCE(MAX(position), 0) FROM produit_medias WHERE produit_id = ?");
    $stmt->execute([$idProduit]);
    $position = (int)$stmt->fetchColumn();

    $insertion = $pdo->prepare("INSERT INTO produit_medias (produit_id, type, fichier, position) VALUES (?, ?, ?, ?)");
    $finfo = new finfo(FILEINFO_MIME_TYPE);

    foreach ($fichiers['name'] as $i => $nom) {
        $code = $fichiers['error'][$i];
        $tmp = $fichiers['tmp_name'][$i];

        if ($code === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
            $erreurs[] = "$nom : fichier trop lourd.";
            continue;
        }
        if ($code !== UPLOAD_ERR_OK) {
            $erreurs[] = "$nom : l'envoi a échoué.";
            continue;
        }

        // On vérifie le contenu du fichier, pas son extension.
        $type = TYPES_MEDIAS[$finfo->file($tmp)] ?? null;
        if (!$type || ($type[0] === 'image' && !@getimagesize($tmp))) {
            $erreurs[] = "$nom : format non accepté (JPG, PNG, WebP, GIF, MP4 ou WebM).";
            continue;
        }

        [$categorie, $extension] = $type;
        $tailleMax = $categorie === 'image' ? TAILLE_MAX_IMAGE : TAILLE_MAX_VIDEO;
        if ($fichiers['size'][$i] > $tailleMax) {
            $erreurs[] = "$nom : fichier trop lourd (maximum " . ($tailleMax / 1024 / 1024) . " Mo).";
            continue;
        }

        // Nom aléatoire : évite les doublons et les noms dangereux.
        $fichier = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($tmp, DOSSIER_MEDIAS . $fichier)) {
            $erreurs[] = "$nom : impossible d'enregistrer le fichier.";
            continue;
        }
        $insertion->execute([$idProduit, $categorie, $fichier, ++$position]);
    }
    return $erreurs;
}

function effacerFichiers($medias) {
    foreach ($medias as $m) {
        $chemin = DOSSIER_MEDIAS . basename($m['fichier']);
        if (is_file($chemin)) {
            unlink($chemin);
        }
    }
}

function getMediaDuProduit($pdo, $idMedia, $idProduit) {
    $stmt = $pdo->prepare("SELECT * FROM produit_medias WHERE id = ? AND produit_id = ?");
    $stmt->execute([$idMedia, $idProduit]);
    return $stmt->fetch();
}

function supprimerMedia($pdo, $idMedia, $idProduit) {
    $media = getMediaDuProduit($pdo, $idMedia, $idProduit);
    if (!$media) {
        return false;
    }
    $pdo->prepare("DELETE FROM produit_medias WHERE id = ?")->execute([$idMedia]);
    effacerFichiers([$media]);
    return true;
}

// Place une photo en premier : c'est elle qui s'affiche dans le catalogue.
function definirPhotoPrincipale($pdo, $idMedia, $idProduit) {
    $media = getMediaDuProduit($pdo, $idMedia, $idProduit);
    if (!$media || $media['type'] !== 'image') {
        return false;
    }
    $stmt = $pdo->prepare("SELECT MIN(position) FROM produit_medias WHERE produit_id = ?");
    $stmt->execute([$idProduit]);
    $premiere = (int)$stmt->fetchColumn() - 1;
    return $pdo->prepare("UPDATE produit_medias SET position = ? WHERE id = ?")->execute([$premiere, $idMedia]);
}
