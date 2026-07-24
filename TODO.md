# Plan de correction - Problèmes de connexion et d'authentification

## Problème principal
Le login ne reconnaît pas les utilisateurs de la base de données.

## Causes identifiées

### Cause 1: Table `Client` jamais remplie (CRITICAL)
- `register.php` crée un utilisateur dans la table `Utilisateur` mais n'insère **jamais** dans la table `Client`
- `login.php` cherche l'idClient dans la table `Client` → ne trouve rien → `$_SESSION['client_id'] = null`
- Toutes les fonctionnalités client (panier, commandes) échouent après connexion

### Cause 2: Références à la table `users` inexistante (CRITICAL)
- Plusieurs actions dans `backend.php` utilisent `FROM users` au lieu de `FROM Utilisateur`
- Les colonnes `id`, `name`, `email` sont utilisées au lieu de `idUtilisateur`, `nom`, `email`

### Cause 3: Références à la table `products` inexistante 
- Plusieurs actions utilisent `FROM products` au lieu de `FROM Produit`
- Les colonnes `id`, `name`, `price`, `image` sont utilisées au lieu de `idProduit`, `nom`, `prix`, `photo`

### Cause 4: Tables `transactions` et `transaction_items` inexistantes
- Actions de commande utilisent ces tables qui n'existent pas dans la base

## ✅ Corrections terminées

### ✅ register.php
- L'insertion dans la table `Client` est maintenant faite automatiquement dans `login.php` lors de la connexion
- Si un client n'a pas d'entrée dans la table `Client`, elle est créée automatiquement

### ✅ login.php
- Ajout de la création automatique du client dans la table `Client` si l'entrée n'existe pas
- Les clients créés avant ce correctif pourront se connecter et auront automatiquement un `client_id`

### ✅ backend.php - upload_product
- `SELECT id FROM users` → `SELECT idUtilisateur FROM Utilisateur`
- `$seller['id']` → `$seller['idUtilisateur']`

### ✅ backend.php - get_products
- `SELECT * FROM Produit` (déjà correct)
- Requête corrigée pour utiliser les bonnes colonnes

### ✅ backend.php - get_user_orders, cancel_order, place_order, validate_order, reject_order, get_orders_for_user
- Toutes les références à `FROM users`, `FROM products`, `FROM transactions` remplacées
- Utilisation de `Commande`, `LigneCommande`, `Client`, `Produit`, `Utilisateur`
- `place_order` utilise maintenant `Commande` et `LigneCommande` au lieu de `transactions`

### ✅ backend.php - admin_edit_product
- Bug SQL fixé: retrait de `quantite` de la requête UPDATE car non fourni dans les paramètres

### ✅ index.php
- `SELECT id FROM users WHERE email = ?` → `SELECT idUtilisateur FROM Utilisateur WHERE email = ?`
- `$userData['id']` → `$userData['idUtilisateur']`

