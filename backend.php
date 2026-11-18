<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}


// Paramètres de connexion à la base de données
$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'tora_db';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';
$port = getenv('DB_PORT') ?: '3306';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    // Créer l'utilisateur admin par défaut s'il n'existe pas
    $reqAdmin = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE username = ?");
    $reqAdmin->execute(['admin']);
    if ($reqAdmin->rowCount() === 0) {
        $defaultPassword = password_hash('admin', PASSWORD_DEFAULT);
        $reqInsertAdmin = $pdo->prepare("INSERT INTO Utilisateur (nom, email, tel, role, username, password) VALUES (?, ?, ?, ?, ?, ?)");
        $reqInsertAdmin->execute(['admin', 'admin@example.com', '', 'admin', 'admin', $defaultPassword]);
    }
} catch (PDOException $e) {
    die(json_encode(['error' => 'Échec de la connexion : ' . $e->getMessage()]));
}

// Fonction d'assainissement des données
function sanitize($data) {
    return htmlspecialchars(trim($data));
}

// Gestion des actions selon le paramètre 'action'
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
case 'toggle_counter_validation':
        // Toggle counter_validated field for a vendor user
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        // Remove this action as counter_validated is no longer used
        echo json_encode(['error' => 'Action non supportée']);
        exit();
        break;

case 'toggle_account_validation':
        // Toggle account_validated field for a vendor user
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $idUtilisateur = intval($_POST['id']);
        $account_validated = intval($_POST['account_validated']);

        $req = $pdo->prepare("UPDATE Utilisateur SET account_validated = ? WHERE idUtilisateur = ?");
        if ($req->execute([$account_validated, $idUtilisateur])) {
            // Redirect to admin_vendors.php after successful update
            header('Location: admin_vendors.php');
            exit();
        } else {
            echo json_encode(['error' => 'Erreur lors de la mise à jour de la validation du compte']);
        }
        break;

case 'creerCompte':
        // Créer un compte client
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'client') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $nom = sanitize($_POST['nom']);
        $adresse = sanitize($_POST['adresse']);
        $tel = sanitize($_POST['tel']);
        $email = sanitize($_POST['email']);

        // Vérifier si email existe déjà
        $reqCheck = $pdo->prepare("SELECT idClient FROM Client WHERE email = ?");
        $reqCheck->execute([$email]);
        if ($reqCheck->rowCount() > 0) {
            echo json_encode(['error' => 'Email déjà utilisé.']);
            exit();
        }

        $req = $pdo->prepare("INSERT INTO Client (nom, adresse, tel, email) VALUES (?, ?, ?, ?)");
        if ($req->execute([$nom, $adresse, $tel, $email])) {
            echo json_encode(['success' => 'Compte client créé avec succès']);
        } else {
            echo json_encode(['error' => 'Erreur lors de la création du compte client.']);
        }
        break;

case 'modifierCompte':
        // Modifier un compte client
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'client') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $idClient = intval($_POST['idClient']);
        $nom = sanitize($_POST['nom']);
        $adresse = sanitize($_POST['adresse']);
        $tel = sanitize($_POST['tel']);
        $email = sanitize($_POST['email']);

        // Vérifier si email est utilisé par un autre client
        $reqCheck = $pdo->prepare("SELECT idClient FROM Client WHERE email = ? AND idClient != ?");
        $reqCheck->execute([$email, $idClient]);
        if ($reqCheck->rowCount() > 0) {
            echo json_encode(['error' => 'Email déjà utilisé par un autre client.']);
            exit();
        }

        $req = $pdo->prepare("UPDATE Client SET nom = ?, adresse = ?, tel = ?, email = ? WHERE idClient = ?");
        if ($req->execute([$nom, $adresse, $tel, $email, $idClient])) {
            echo json_encode(['success' => 'Compte client modifié avec succès']);
        } else {
            echo json_encode(['error' => 'Erreur lors de la modification du compte client.']);
        }
        break;

case 'ajouterUtilisateur':
        // Ajouter un utilisateur (admin ou vendeur)
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $nom = sanitize($_POST['nom']);
        $email = sanitize($_POST['email']);
        $tel = sanitize($_POST['tel']);
        $role = sanitize($_POST['role']); // 'admin' ou 'vendeur'
        $username = sanitize($_POST['username']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

        // Vérifier si username ou email existe déjà
        $reqCheck = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE username = ? OR email = ?");
        $reqCheck->execute([$username, $email]);
        if ($reqCheck->rowCount() > 0) {
            echo json_encode(['error' => 'Nom d\'utilisateur ou email déjà utilisé.']);
            exit();
        }

        $req = $pdo->prepare("INSERT INTO Utilisateur (nom, email, tel, role, username, password) VALUES (?, ?, ?, ?, ?, ?)");
        if ($req->execute([$nom, $email, $tel, $role, $username, $password])) {
            echo json_encode(['success' => 'Utilisateur ajouté avec succès']);
        } else {
            echo json_encode(['error' => 'Erreur lors de l\'ajout de l\'utilisateur']);
        }
        break;

case 'modifierUtilisateur':
        // Modifier un utilisateur (admin ou vendeur)
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $idUtilisateur = intval($_POST['idUtilisateur']);
        $nom = sanitize($_POST['nom']);
        $email = sanitize($_POST['email']);
        $tel = sanitize($_POST['tel']);
        $role = sanitize($_POST['role']); // 'admin' ou 'vendeur'
        $username = sanitize($_POST['username']);

        // Vérifier si username ou email est utilisé par un autre utilisateur
        $reqCheck = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE (username = ? OR email = ?) AND idUtilisateur != ?");
        $reqCheck->execute([$username, $email, $idUtilisateur]);
        if ($reqCheck->rowCount() > 0) {
            echo json_encode(['error' => 'Nom d\'utilisateur ou email déjà utilisé par un autre utilisateur.']);
            exit();
        }

        $req = $pdo->prepare("UPDATE Utilisateur SET nom = ?, email = ?, tel = ?, role = ?, username = ? WHERE idUtilisateur = ?");
        if ($req->execute([$nom, $email, $tel, $role, $username, $idUtilisateur])) {
            echo json_encode(['success' => 'Utilisateur modifié avec succès']);
        } else {
            echo json_encode(['error' => 'Erreur lors de la modification de l\'utilisateur']);
        }
        break;

case 'ajouterProduit':
        // Ajouter un produit
        if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'vendeur' && $_SESSION['user_role'] !== 'admin')) {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $nom = sanitize($_POST['nom']);
        $prix = floatval($_POST['prix']);
        $stock = intval($_POST['stock']);
        $quantite = intval($_POST['quantite']);
        $description = sanitize($_POST['description']);
        $photo = sanitize($_POST['photo']);
        $categorie_id = intval($_POST['categorie_id']);
        $utilisateur_id = intval($_SESSION['user_id']); // vendeur ou admin

        $req = $pdo->prepare("INSERT INTO Produit (nom, prix, stock, quantite, description, photo, categorie_id, utilisateur_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if ($req->execute([$nom, $prix, $stock, $quantite, $description, $photo, $categorie_id, $utilisateur_id])) {
            echo json_encode(['success' => 'Produit ajouté avec succès']);
        } else {
            echo json_encode(['error' => 'Erreur lors de l\'ajout du produit']);
        }
        break;

case 'modifierProduit':
        // Modifier un produit
        if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'vendeur' && $_SESSION['user_role'] !== 'admin')) {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $idProduit = intval($_POST['idProduit']);
        $nom = sanitize($_POST['nom']);
        $prix = floatval($_POST['prix']);
        $stock = intval($_POST['stock']);
        $quantite = intval($_POST['quantite']);
        $description = sanitize($_POST['description']);
        $photo = sanitize($_POST['photo']);
        $categorie_id = intval($_POST['categorie_id']);
        $utilisateur_id = intval($_SESSION['user_id']); // vendeur ou admin

        // Vérifier que le produit appartient à l'utilisateur ou que c'est un admin
        if ($_SESSION['user_role'] === 'vendeur') {
            $reqCheck = $pdo->prepare("SELECT idProduit FROM Produit WHERE idProduit = ? AND utilisateur_id = ?");
            $reqCheck->execute([$idProduit, $utilisateur_id]);
            if ($reqCheck->rowCount() === 0) {
                echo json_encode(['error' => 'Produit non trouvé ou non autorisé']);
                exit();
            }
        }

        $req = $pdo->prepare("UPDATE Produit SET nom = ?, prix = ?, stock = ?, quantite = ?, description = ?, photo = ?, categorie_id = ? WHERE idProduit = ?");
        if ($req->execute([$nom, $prix, $stock, $quantite, $description, $photo, $categorie_id, $idProduit])) {
            echo json_encode(['success' => 'Produit modifié avec succès']);
        } else {
            echo json_encode(['error' => 'Erreur lors de la modification du produit']);
        }
        break;

case 'passerCommande':
        // Passer une commande
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'client') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $idClient = intval($_SESSION['client_id'] ?? 0);
        $date = date('Y-m-d H:i:s');

        $req = $pdo->prepare("INSERT INTO Commande (date, client_id) VALUES (?, ?)");
        if ($req->execute([$date, $idClient])) {
            $idCommande = $pdo->lastInsertId();
            echo json_encode(['success' => 'Commande passée avec succès', 'idCommande' => $idCommande]);
        } else {
            echo json_encode(['error' => 'Erreur lors de la création de la commande']);
        }
        break;

case 'annulerCommande':
        // Annuler une commande
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'client') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $idCommande = intval($_POST['idCommande']);
        $idClient = intval($_SESSION['user_id']);

        // Vérifier que la commande appartient au client
        $reqCheck = $pdo->prepare("SELECT idCommande FROM Commande WHERE idCommande = ? AND idClient = ?");
        $reqCheck->execute([$idCommande, $idClient]);
        if ($reqCheck->rowCount() === 0) {
            echo json_encode(['error' => 'Commande non trouvée ou non autorisée']);
            exit();
        }

        $req = $pdo->prepare("DELETE FROM Commande WHERE idCommande = ?");
        if ($req->execute([$idCommande])) {
            echo json_encode(['success' => 'Commande annulée avec succès']);
        } else {
            echo json_encode(['error' => 'Erreur lors de l\'annulation de la commande']);
        }
        break;

case 'ajouterCommande':
        // Ajouter une ligne de commande
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'client') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $idCommande = intval($_POST['idCommande']);
        $idProduit = intval($_POST['idProduit']);
        $quantite = intval($_POST['quantite']);

        $req = $pdo->prepare("INSERT INTO LigneCommande (idCommande, idProduit, quantite) VALUES (?, ?, ?)");
        if ($req->execute([$idCommande, $idProduit, $quantite])) {
            echo json_encode(['success' => 'Ligne de commande ajoutée avec succès']);
        } else {
            echo json_encode(['error' => 'Erreur lors de l\'ajout de la ligne de commande']);
        }
        break;

case 'annulerLigneCommande':
        // Annuler une ligne de commande
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'client') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $idLigne = intval($_POST['id']);

        $req = $pdo->prepare("DELETE FROM LigneCommande WHERE id = ?");
        if ($req->execute([$idLigne])) {
            echo json_encode(['success' => 'Ligne de commande annulée avec succès']);
        } else {
            echo json_encode(['error' => 'Erreur lors de l\'annulation de la ligne de commande']);
        }
        break;

case 'programmerLivraison':
        // Programmer une livraison
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'vendeur') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $date = sanitize($_POST['date']);
        $quantite = intval($_POST['quantite']);
        $idCommande = intval($_POST['idCommande']);

        $req = $pdo->prepare("INSERT INTO Livraison (date, quantite, idCommande) VALUES (?, ?, ?)");
        if ($req->execute([$date, $quantite, $idCommande])) {
            echo json_encode(['success' => 'Livraison programmée avec succès']);
        } else {
            echo json_encode(['error' => 'Erreur lors de la programmation de la livraison']);
        }
        break;

case 'annulerLivraison':
        // Annuler une livraison
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'vendeur') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $idLivraison = intval($_POST['idLivraison']);

        $req = $pdo->prepare("DELETE FROM Livraison WHERE idLivraison = ?");
        if ($req->execute([$idLivraison])) {
            echo json_encode(['success' => 'Livraison annulée avec succès']);
        } else {
            echo json_encode(['error' => 'Erreur lors de l\'annulation de la livraison']);
        }
        break;

case 'effectuerPaiement':
        // Effectuer un paiement
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'client') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $date = sanitize($_POST['date']);
        $montant = floatval($_POST['montant']);
        $type = sanitize($_POST['type']);
        $mobileMoney = sanitize($_POST['mobileMoney']);
        $idCommande = intval($_POST['idCommande']);

        $req = $pdo->prepare("INSERT INTO Paiement (date, montant, type, mobileMoney, idCommande) VALUES (?, ?, ?, ?, ?)");
        if ($req->execute([$date, $montant, $type, $mobileMoney, $idCommande])) {
            echo json_encode(['success' => 'Paiement effectué avec succès']);
        } else {
            echo json_encode(['error' => 'Erreur lors de l\'effectuation du paiement']);
        }
        break;

case 'annulerPaiement':
        // Annuler un paiement
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'client') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $idPaiement = intval($_POST['idPaiement']);

        $req = $pdo->prepare("DELETE FROM Paiement WHERE id = ?");
        if ($req->execute([$idPaiement])) {
            echo json_encode(['success' => 'Paiement annulé avec succès']);
        } else {
            echo json_encode(['error' => 'Erreur lors de l\'annulation du paiement']);
        }
        break;

    // Admin: Get stats
    case 'admin_stats':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $stats = [];

        // Total users
        $req = $pdo->query("SELECT COUNT(*) as total_users FROM Utilisateur");
        $stats['total_users'] = $req->fetch()['total_users'];

        // Total products
        $req = $pdo->query("SELECT COUNT(*) as total_products FROM Produit");
        $stats['total_products'] = $req->fetch()['total_products'];

        // Total orders
        $req = $pdo->query("SELECT COUNT(*) as total_orders FROM Commande");
        $stats['total_orders'] = $req->fetch()['total_orders'];

        // Total sales amount
        $req = $pdo->query("SELECT COALESCE(SUM(montant),0) as total_sales FROM Paiement");
        $stats['total_sales'] = $req->fetch()['total_sales'];

        echo json_encode($stats);
        break;

    // Admin: Manage categories
    case 'admin_get_categories':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $req = $pdo->query("SELECT * FROM CategorieProduit ORDER BY nom ASC");
        $categories = $req->fetchAll();
        echo json_encode($categories);
        break;

    case 'admin_add_category':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $name = sanitize($_POST['name']);
        $req = $pdo->prepare("INSERT INTO CategorieProduit (nom) VALUES (?)");
        if ($req->execute([$name])) {
            echo json_encode(['success' => 'Catégorie ajoutée']);
        } else {
            echo json_encode(['error' => 'Erreur lors de l\'ajout de la catégorie']);
        }
        break;

    case 'admin_edit_category':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $id = intval($_POST['id']);
        $name = sanitize($_POST['name']);
        $req = $pdo->prepare("UPDATE CategorieProduit SET nom = ? WHERE idProduit = ?");
        if ($req->execute([$name, $id])) {
            echo json_encode(['success' => 'Catégorie modifiée']);
        } else {
            echo json_encode(['error' => 'Erreur lors de la modification de la catégorie']);
        }
        break;

    case 'admin_delete_category':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $id = intval($_POST['id']);
        $req = $pdo->prepare("DELETE FROM CategorieProduit WHERE idProduit = ?");
        if ($req->execute([$id])) {
            echo json_encode(['success' => 'Catégorie supprimée']);
        } else {
            echo json_encode(['error' => 'Erreur lors de la suppression de la catégorie']);
        }
        break;

    // Admin: Manage users
    case 'admin_get_users':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $req = $pdo->query("SELECT idUtilisateur, nom, email, tel, role FROM Utilisateur ORDER BY idUtilisateur DESC");
        $users = $req->fetchAll();
        echo json_encode($users);
        break;

    case 'admin_delete_user':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $id = intval($_POST['id']);
        $req = $pdo->prepare("DELETE FROM Utilisateur WHERE idUtilisateur = ?");
        if ($req->execute([$id])) {
            echo json_encode(['success' => 'Utilisateur supprimé']);
        } else {
            echo json_encode(['error' => 'Erreur lors de la suppression de l\'utilisateur']);
        }
        break;

    // Admin: Manage products
    case 'admin_get_products':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $req = $pdo->query("SELECT p.idProduit, p.nom, p.prix, c.nom as category, p.quantite, u.nom as seller FROM Produit p LEFT JOIN CategorieProduit c ON p.categorie_id = c.idProduit LEFT JOIN Utilisateur u ON p.utilisateur_id = u.idUtilisateur ORDER BY p.idProduit DESC");
        $products = $req->fetchAll();
        echo json_encode($products);
        break;

    case 'admin_delete_product':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $id = intval($_POST['id']);
        $req = $pdo->prepare("DELETE FROM Produit WHERE idProduit = ?");
        if ($req->execute([$id])) {
            echo json_encode(['success' => 'Produit supprimé']);
        } else {
            echo json_encode(['error' => 'Erreur lors de la suppression du produit']);
        }
        break;

    case 'admin_edit_product':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $id = intval($_POST['id']);
        $name = sanitize($_POST['name']);
        $price = floatval($_POST['price']);
        $category_id = intval($_POST['category_id']);
        $description = sanitize($_POST['description']);
        $req = $pdo->prepare("UPDATE Produit SET nom = ?, prix = ?, description = ?, categorie_id = ? WHERE idProduit = ?");
        if ($req->execute([$name, $price, $description, $category_id, $id])) {
            echo json_encode(['success' => 'Produit modifié']);
        } else {
            echo json_encode(['error' => 'Erreur lors de la modification du produit']);
        }
        break;

case 'login':
        $username = sanitize($_POST['username']);
        $password = $_POST['password'];

        $req = $pdo->prepare("SELECT idUtilisateur, nom, email, tel, role, password FROM Utilisateur WHERE username = ?");
        $req->execute([$username]);
        $user = $req->fetch();
        if ($user) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['idUtilisateur'];
                $_SESSION['user_name'] = $user['nom'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_phone'] = $user['tel'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['is_admin'] = ($user['role'] === 'admin');
                echo json_encode(['success' => 'Connexion réussie']);
            } else {
                echo json_encode(['error' => 'Mot de passe incorrect.']);
            }
        } else {
            echo json_encode(['error' => 'Nom d\'utilisateur non trouvé.']);
        }
        break;

    case 'logout':
        session_destroy();
        header("Location:index.php");
        exit();
        break;

    case 'upload_product':
        if (!isset($_SESSION['user_email'])) {
            echo json_encode(['error' => 'Non autorisé']);
            exit();
        }

        $name = sanitize($_POST['product_name']);
        $price = floatval($_POST['product_price']);
        $category_id = intval($_POST['product_category']);
        $condition = sanitize($_POST['product_condition']);
        $description = sanitize($_POST['product_description']);
        $seller_email = $_SESSION['user_email'];
        $dateAdded = date('Y-m-d H:i:s');

        // Récupérer l'ID du vendeur
        $reqSeller = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = ?");
        $reqSeller->execute([$seller_email]);
        $seller = $reqSeller->fetch();
        if (!$seller) {
            echo json_encode(['error' => 'Vendeur introuvable']);
            exit();
        }
        $seller_id = $seller['idUtilisateur'];

        // Gérer le téléchargement de l'image
        $imagePath = 'uploads/default.png'; // image par défaut
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $tmpName = $_FILES['product_image']['tmp_name'];
            $fileName = basename($_FILES['product_image']['name']);
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array($fileExt, $allowedExts)) {
                $newFileName = uniqid('img_') . '.' . $fileExt;
                $destination = $uploadDir . $newFileName;
                if (move_uploaded_file($tmpName, $destination)) {
                    $imagePath = $destination;
                }
            }
        }

        $req = $pdo->prepare("INSERT INTO Produit (nom, prix, categorie_id, `condition`, description, photo, utilisateur_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($req->execute([$name, $price, $category_id, $condition, $description, $imagePath, $seller_id])) {
            echo json_encode(['success' => 'Produit ajouté avec succès']);
        } else {
            echo json_encode(['error' => 'Erreur lors de l\'ajout du produit']);
        }
        break;

    case 'get_products':
        if (!isset($_SESSION['user_email'])) {
            echo json_encode(['error' => 'Non autorisé']);
            exit();
        }
        // Récupérer l'ID de l'utilisateur connecté
        $reqUser = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = ?");
        $reqUser->execute([$_SESSION['user_email']]);
        $user = $reqUser->fetch();
        if (!$user) {
            echo json_encode(['error' => 'Utilisateur introuvable']);
            exit();
        }
        $user_id = $user['idUtilisateur'];

        // Récupérer les produits
        $req = $pdo->query("SELECT p.idProduit, p.nom, p.prix, c.nom as category, p.quantite, p.description, p.condition, p.photo, p.utilisateur_id, u.nom as seller FROM Produit p LEFT JOIN CategorieProduit c ON p.categorie_id = c.idProduit LEFT JOIN Utilisateur u ON p.utilisateur_id = u.idUtilisateur ORDER BY p.idProduit DESC");
        $products = $req->fetchAll();
        echo json_encode($products);
        break;

    case 'get_user':
        if (isset($_SESSION['user_email'])) {
            echo json_encode([
                'email' => $_SESSION['user_email'],
                'name' => $_SESSION['user_name'],
                'phone' => $_SESSION['user_phone']
            ]);
        } else {
            echo json_encode(null);
        }
        break;

    // Gestion des commandes utilisateur
    case 'get_user_orders':
        if (!isset($_SESSION['user_email'])) {
            echo json_encode(['error' => 'Non autorisé']);
            exit();
        }
        // Récupérer l'ID de l'utilisateur connecté
        $reqUser = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = ?");
        $reqUser->execute([$_SESSION['user_email']]);
        $user = $reqUser->fetch();
        if (!$user) {
            echo json_encode(['error' => 'Utilisateur introuvable']);
            exit();
        }
        $user_id = $user['idUtilisateur'];

        // Récupérer les commandes de l'utilisateur (via Commande et client_id)
        $req = $pdo->prepare("SELECT c.idCommande, c.date, 'pending' as status FROM Commande c JOIN Client cl ON c.idClient = cl.idClient WHERE cl.email = ? ORDER BY c.date DESC");
        $req->execute([$_SESSION['user_email']]);
        $orders = $req->fetchAll();

        echo json_encode($orders);
        break;

    case 'cancel_order':
        if (!isset($_SESSION['user_email'])) {
            echo json_encode(['error' => 'Non autorisé']);
            exit();
        }
        $order_id = intval($_POST['order_id']);

        // Vérifier que la commande appartient à l'utilisateur
        $reqUser = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = ?");
        $reqUser->execute([$_SESSION['user_email']]);
        $user = $reqUser->fetch();
        if (!$user) {
            echo json_encode(['error' => 'Utilisateur introuvable']);
            exit();
        }

        $reqCheck = $pdo->prepare("SELECT c.idCommande FROM Commande c JOIN Client cl ON c.idClient = cl.idClient WHERE c.idCommande = ? AND cl.email = ?");
        $reqCheck->execute([$order_id, $_SESSION['user_email']]);
        if ($reqCheck->rowCount() === 0) {
            echo json_encode(['error' => 'Commande non trouvée ou non autorisée']);
            exit();
        }

        // Supprimer la commande
        $reqDelete = $pdo->prepare("DELETE FROM Commande WHERE idCommande = ?");
        if ($reqDelete->execute([$order_id])) {
            echo json_encode(['success' => 'Commande annulée']);
        } else {
            echo json_encode(['error' => 'Erreur lors de l\'annulation de la commande']);
        }
        break;

    // Gestion des produits utilisateur
    case 'get_user_products':
        if (!isset($_SESSION['user_email'])) {
            echo json_encode(['error' => 'Non autorisé']);
            exit();
        }
        // Récupérer l'ID de l'utilisateur connecté
        $reqUser = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = ?");
        $reqUser->execute([$_SESSION['user_email']]);
        $user = $reqUser->fetch();
        if (!$user) {
            echo json_encode(['error' => 'Utilisateur introuvable']);
            exit();
        }
        $user_id = $user['idUtilisateur'];

        // Récupérer les produits de l'utilisateur
        $req = $pdo->prepare("SELECT * FROM Produit WHERE utilisateur_id = ? ORDER BY idProduit DESC");
        $req->execute([$user_id]);
        $products = $req->fetchAll();
        echo json_encode($products);
        break;

    case 'edit_user_product':
        // ... already correct, keep as is ...
        if (!isset($_SESSION['user_email'])) {
            echo json_encode(['error' => 'Non autorisé']);
            exit();
        }
        $id = intval($_POST['id']);
        $name = sanitize($_POST['name']);
        $price = floatval($_POST['price']);
        $category_id = intval($_POST['category_id']);
        $condition = sanitize($_POST['condition']);
        $description = sanitize($_POST['description']);
        $image = sanitize($_POST['image']);

        // Vérifier que le produit appartient à l'utilisateur
        $reqUser = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = ?");
        $reqUser->execute([$_SESSION['user_email']]);
        $user = $reqUser->fetch();
        if (!$user) {
            echo json_encode(['error' => 'Utilisateur introuvable']);
            exit();
        }
        $user_id = $user['idUtilisateur'];

        $reqCheck = $pdo->prepare("SELECT idProduit FROM Produit WHERE idProduit = ? AND utilisateur_id = ?");
        $reqCheck->execute([$id, $user_id]);
        if ($reqCheck->rowCount() === 0) {
            echo json_encode(['error' => 'Produit non trouvé ou non autorisé']);
            exit();
        }

        $req = $pdo->prepare("UPDATE Produit SET nom = ?, prix = ?, categorie_id = ?, `condition` = ?, description = ?, photo = ? WHERE idProduit = ?");
        if ($req->execute([$name, $price, $category_id, $condition, $description, $image, $id])) {
            echo json_encode(['success' => 'Produit modifié']);
        } else {
            echo json_encode(['error' => 'Erreur lors de la modification du produit']);
        }
        break;

    case 'delete_user_product':
        if (!isset($_SESSION['user_email'])) {
            echo json_encode(['error' => 'Non autorisé']);
            exit();
        }
        $id = intval($_POST['id']);

        // Vérifier que le produit appartient à l'utilisateur
        $reqUser = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = ?");
        $reqUser->execute([$_SESSION['user_email']]);
        $user = $reqUser->fetch();
        if (!$user) {
            echo json_encode(['error' => 'Utilisateur introuvable']);
            exit();
        }
        $user_id = $user['idUtilisateur'];

        $reqCheck = $pdo->prepare("SELECT idProduit FROM Produit WHERE idProduit = ? AND utilisateur_id = ?");
        $reqCheck->execute([$id, $user_id]);
        if ($reqCheck->rowCount() === 0) {
            echo json_encode(['error' => 'Produit non trouvé ou non autorisé']);
            exit();
        }

        // Vérifier si le produit est dans une commande (via LigneCommande)
        $reqOrderCheck = $pdo->prepare("SELECT lc.id FROM LigneCommande lc JOIN Commande c ON lc.commande_id = c.idCommande WHERE lc.produit_id = ? AND c.date IS NOT NULL LIMIT 1");
        $reqOrderCheck->execute([$id]);
        if ($reqOrderCheck->rowCount() > 0) {
            echo json_encode(['error' => 'Impossible de supprimer un produit commandé']);
            exit();
        }

        $req = $pdo->prepare("DELETE FROM Produit WHERE idProduit = ?");
        if ($req->execute([$id])) {
            echo json_encode(['success' => 'Produit supprimé']);
        } else {
            echo json_encode(['error' => 'Erreur lors de la suppression du produit']);
        }
        break;

case 'add_to_cart':
        if (!isset($_SESSION['client_id'])) {
            echo json_encode(['error' => 'Non autorisé']);
            exit();
        }
        $product_id = intval($_POST['product_id']);
        $client_id = $_SESSION['client_id'];

        // Vérifier si le produit existe
        $reqProduct = $pdo->prepare("SELECT idProduit FROM produit WHERE idProduit = ?");
        $reqProduct->execute([$product_id]);
        $product = $reqProduct->fetch();
        if (!$product) {
            echo json_encode(['error' => 'Produit introuvable']);
            exit();
        }

        try {
            $pdo->beginTransaction();

            // Vérifier si un panier (commande) en attente existe pour le client
            $reqCart = $pdo->prepare("SELECT idCommande FROM commande WHERE client_id = ? AND date IS NULL");
            $reqCart->execute([$client_id]);
            $cart = $reqCart->fetch();

            if ($cart) {
                $cart_id = $cart['idCommande'];
            } else {
                // Créer un nouveau panier (commande) en attente
                $reqInsertCart = $pdo->prepare("INSERT INTO commande (client_id) VALUES (?)");
                $reqInsertCart->execute([$client_id]);
                $cart_id = $pdo->lastInsertId();
            }

            // Vérifier si le produit est déjà dans le panier
            $reqCheck = $pdo->prepare("SELECT id FROM lignecommande WHERE commande_id = ? AND produit_id = ?");
            $reqCheck->execute([$cart_id, $product_id]);
            if ($reqCheck->rowCount() > 0) {
                $pdo->rollBack();
                echo json_encode(['error' => 'Produit déjà dans le panier']);
                exit();
            }

            // Ajouter le produit dans la lignecommande
            $reqInsertItem = $pdo->prepare("INSERT INTO lignecommande (commande_id, produit_id, quantite) VALUES (?, ?, 1)");
            $reqInsertItem->execute([$cart_id, $product_id]);

            $pdo->commit();
            echo json_encode(['success' => 'Produit ajouté au panier']);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['error' => 'Erreur lors de l\'ajout au panier']);
        }
        break;

    case 'place_order':
        if (!isset($_SESSION['user_email']) || !isset($_SESSION['client_id'])) {
            echo json_encode(['error' => 'Non autorisé']);
            exit();
        }
        $product_id = intval($_POST['product_id']);
        $client_id = $_SESSION['client_id'];

        // Vérifier si le produit existe
        $reqProduct = $pdo->prepare("SELECT idProduit, utilisateur_id FROM Produit WHERE idProduit = ?");
        $reqProduct->execute([$product_id]);
        $product = $reqProduct->fetch();
        if (!$product) {
            echo json_encode(['error' => 'Produit introuvable']);
            exit();
        }

        // Créer une commande avec la date
        $date = date('Y-m-d H:i:s');
        $reqCommande = $pdo->prepare("INSERT INTO Commande (date, idClient) VALUES (?, ?)");
        if ($reqCommande->execute([$date, $client_id])) {
            $commande_id = $pdo->lastInsertId();

            // Ajouter la ligne de commande
            $reqLigne = $pdo->prepare("INSERT INTO LigneCommande (commande_id, produit_id, quantite, date) VALUES (?, ?, 1, ?)");
            $reqLigne->execute([$commande_id, $product_id, $date]);

            echo json_encode(['success' => 'Commande passée avec succès', 'idCommande' => $commande_id]);
        } else {
            echo json_encode(['error' => 'Erreur lors de la création de la commande']);
        }
        break;

case 'effectuerPaiement':
        // Effectuer un paiement (simulation)
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'client') {
            echo json_encode(['error' => 'Accès refusé']);
            exit();
        }
        $payment_method = sanitize($_POST['payment_method'] ?? '');
        $idCommande = intval($_POST['idCommande']);
        $montant = floatval($_POST['montant']);
        $date = date('Y-m-d H:i:s');
        $mobileMoney = sanitize($_POST['mobileMoney'] ?? '');

        $valid_methods = ['MobileMoney', 'Carte', 'Espèce'];
        if (!in_array($payment_method, $valid_methods)) {
            echo json_encode(['error' => 'Méthode de paiement invalide']);
            exit();
        }

        // Vérifier que la commande existe et appartient au client
        $reqCheck = $pdo->prepare("SELECT idCommande FROM Commande WHERE idCommande = ? AND idClient = ?");
        $reqCheck->execute([$idCommande, $_SESSION['user_id']]);
        if ($reqCheck->rowCount() === 0) {
            echo json_encode(['error' => 'Commande introuvable ou non autorisée']);
            exit();
        }

        // Insérer le paiement
        $req = $pdo->prepare("INSERT INTO Paiement (date, montant, type, mobileMoney, idCommande) VALUES (?, ?, ?, ?, ?)");
        if ($req->execute([$date, $montant, $payment_method, $mobileMoney, $idCommande])) {
            // Mettre à jour le statut de la commande en 'validée'
            $reqUpdate = $pdo->prepare("UPDATE Commande SET statut = 'validée' WHERE idCommande = ?");
            $reqUpdate->execute([$idCommande]);
            echo json_encode(['success' => 'Paiement effectué avec succès (simulation)']);
        } else {
            echo json_encode(['error' => 'Erreur lors de l\'effectuation du paiement']);
        }
        break;

    case 'validate_order':
        if (!isset($_SESSION['user_email'])) {
            echo json_encode(['error' => 'Non autorisé']);
            exit();
        }
        $order_id = intval($_POST['order_id']);
        $seller_email = $_SESSION['user_email'];

        // Récuperer l'id du vendeur
        $reqSeller = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = ?");
        $reqSeller->execute([$seller_email]);
        $seller = $reqSeller->fetch();
        if (!$seller) {
            echo json_encode(['error' => 'Vendeur introuvable']);
            exit();
        }
        $seller_id = $seller['idUtilisateur'];

        // Vérifier que la commande existe et appartient à un produit du vendeur
        $reqCheck = $pdo->prepare("SELECT c.idCommande FROM Commande c JOIN LigneCommande lc ON c.idCommande = lc.commande_id JOIN Produit p ON lc.produit_id = p.idProduit WHERE c.idCommande = ? AND p.utilisateur_id = ?");
        $reqCheck->execute([$order_id, $seller_id]);
        if ($reqCheck->rowCount() === 0) {
            echo json_encode(['error' => 'Commande non trouvée ou non autorisée']);
            exit();
        }

        echo json_encode(['success' => 'Commande validée']);
        break;

    case 'reject_order':
        if (!isset($_SESSION['user_email'])) {
            echo json_encode(['error' => 'Non autorisé']);
            exit();
        }
        $order_id = intval($_POST['order_id']);
        $seller_email = $_SESSION['user_email'];

        $reqSeller = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = ?");
        $reqSeller->execute([$seller_email]);
        $seller = $reqSeller->fetch();
        if (!$seller) {
            echo json_encode(['error' => 'Vendeur introuvable']);
            exit();
        }
        $seller_id = $seller['idUtilisateur'];

        // Supprimer la commande (rejeter)
        $reqDelete = $pdo->prepare("DELETE FROM Commande WHERE idCommande = ?");
        if ($reqDelete->execute([$order_id])) {
            echo json_encode(['success' => 'Commande rejetée']);
        } else {
            echo json_encode(['error' => 'Erreur lors du rejet de la commande']);
        }
        break;

    case 'get_orders_for_user':
        if (!isset($_SESSION['user_email'])) {
            echo json_encode(['error' => 'Non autorisé']);
            exit();
        }
        $seller_email = $_SESSION['user_email'];

        // Recuperer l'id du vendeur
        $reqSeller = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = ?");
        $reqSeller->execute([$seller_email]);
        $seller = $reqSeller->fetch();
        if (!$seller) {
            echo json_encode(['error' => 'Vendeur introuvable']);
            exit();
        }
        $seller_id = $seller['idUtilisateur'];

        // Récuperer les commandes passées pour le vendeur
        $req = $pdo->prepare("SELECT c.idCommande, c.date, cl.nom as buyer_name, cl.email as buyer_email, cl.tel as buyer_phone, p.nom as product_name FROM Commande c JOIN Client cl ON c.idClient = cl.idClient JOIN LigneCommande lc ON c.idCommande = lc.commande_id JOIN Produit p ON lc.produit_id = p.idProduit WHERE p.utilisateur_id = ? ORDER BY c.date DESC");
        $req->execute([$seller_id]);
        $orders = $req->fetchAll();

        echo json_encode($orders);
        break;

    default:
        break;
}
?>
