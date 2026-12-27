# MiniShop - Projet PHP 8 & MySQL & bootstrap

Application web de gestion de boutique en ligne réalisée en PHP 8 natif et MySQL (avec PDO), sans utilisation de framework.

## Captures d'écran

**Catalogue**
![Catalogue des produits](docs/captures/catalogue.png)

**Page produit**
![Page d'un produit](docs/captures/produit.png)

**Panier en thème sombre**
![Panier en thème sombre](docs/captures/panier-sombre.png)

**Gestion des produits (admin)**
![Gestion des produits](docs/captures/admin.png)

## Installation et configuration

1. Placer le dossier `MiniShop` dans le répertoire `htdocs` (XAMPP) ou `www` (WAMP).
2. Démarrer les services Apache et MySQL.
3. Créer une base de données nommée `minishop` dans phpMyAdmin, puis importer le fichier `minishop.sql` situé à la racine du projet.
4. Si nécessaire, adapter les identifiants de connexion dans le fichier `config/db.php` (par défaut : utilisateur `root`, mot de passe vide).
5. Lancer le projet depuis le navigateur via : `http://localhost/MiniShop/index.php`

## Comptes de test

Deux comptes sont déjà créés dans la base de données pour tester l'application :

- Compte Administrateur :
  Email : admin@minishop.ma
  Mot de passe : password

- Compte Client :
  Email : client@minishop.ma
  Mot de passe : password

## Fonctionnalités principales

- Authentification : inscription, connexion et déconnexion avec gestion des sessions et hachage des mots de passe (password_hash / password_verify).
- Catalogue de produits : affichage des produits, barre de recherche par mot-clé, troncature des descriptions longues, formatage des prix en MAD et génération automatique des slugs.
- Gestion Admin (CRUD) : ajout, modification et suppression de produits réservés uniquement aux comptes ayant le rôle admin. Un produit déjà commandé ne peut pas être supprimé.
- Photos et vidéos : plusieurs photos et vidéos par produit, ajoutées depuis la page admin, avec choix de la photo principale et galerie sur la page du produit.
- Panier et commandes : ajout et modification des quantités en session, calcul des totaux et validation de commande sécurisée par une transaction PDO (enregistrement dans les tables commandes et lignes_commande et mise à jour du stock).
- Sécurité : requêtes préparées, protection XSS (`htmlspecialchars`) et jetons CSRF sur les formulaires.
- Gestion des cookies : sauvegarde du thème (clair/sombre), mémorisation de la dernière recherche, affichage des 3 derniers produits consultés et option "Se souvenir de mon email" lors de la connexion.

## Structure des dossiers

- `config/` : connexion à la base de données (`db.php`).
- `functions/` : fonctions métiers (`auth.php`, `produits.php`, `panier.php`, `medias.php`) et fonctions communes (`helpers.php`).
- `assets/` : feuille de style (`css/style.css`), en complément de Bootstrap, et animations légères (`js/app.js`).
- `uploads/produits/` : photos et vidéos envoyées par l'admin (non versionnées). Ce dossier doit être accessible en écriture.
- `docs/captures/` : captures d'écran du README.
- `includes/` : éléments communs de mise en page (`header.php`, `footer.php`).
- Racine : pages principales (`index.php`, `produit.php`, `panier.php`, `admin_produits.php`, `login.php`, `register.php`, `logout.php`) et script SQL (`minishop.sql`).