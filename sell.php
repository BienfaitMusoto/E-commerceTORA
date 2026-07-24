<?php
session_start();
if (!isset($_SESSION['user_email']) || ($_SESSION['user_role'] ?? '') !== 'vendeur') {
    // Seuls les vendeurs connectés peuvent accéder
    header('Location: login.php');
    exit();
}
require_once 'backend.php';

$sell_error = '';
$sell_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Ensure seller_id is available from session; fallback to DB lookup by email
        if (!isset($_SESSION['user_id'])) {
            $reqUser = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = ?");
            $reqUser->execute([$_SESSION['user_email']]);
            $userRow = $reqUser->fetch();
            $_SESSION['user_id'] = $userRow ? $userRow['idUtilisateur'] : 0;
        }
        $seller_id = $_SESSION['user_id'];

        $name = trim($_POST['product_name']);
        $price = floatval($_POST['product_price']);
        $category_id = intval($_POST['product_category']);
        $condition = $_POST['product_condition'] ?? null;
        $description = trim($_POST['product_description']);

        // Validation des champs
        if (empty($name) || $price <= 0 || $category_id <= 0 || empty($description) || empty($condition)) {
            $sell_error = 'Veuillez remplir tous les champs correctement.';
        } else {
            // Gestion du téléchargement de l'image
            $imagePath = 'uploads/default.png';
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

            $req = $pdo->prepare("INSERT INTO Produit (nom, prix, categorie_id, quantite, description, utilisateur_id, photo, `condition`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            if ($req->execute([$name, $price, $category_id, 0, $description, $seller_id, $imagePath, $condition])) {
                $sell_success = 'Produit ajouté avec succès.';
            } else {
                $sell_error = 'Erreur lors de l\'ajout du produit.';
            }
        }
    }

// Récupérer les catégories pour le select
$reqCat = $pdo->query("SELECT idProduit, nom FROM CategorieProduit ORDER BY nom ASC");
$categories = $reqCat->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Vendre un produit - Tora</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background-color: #ffffff;
        }
        .gradient-bg {
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
        }
        .text-primary {
            color: #16a34a;
        }
        .btn-primary {
            background-color: #16a34a;
            color: white;
        }
        .btn-primary:hover {
            background-color: #15803d;
        }
        .card-hover {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(22, 163, 74, 0.5), 0 10px 10px -5px rgba(22, 163, 74, 0.3);
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include 'menu.php'; ?>
    <main class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h2 class="text-3xl font-bold mb-6">Vendre un produit</h2>
        <?php if ($sell_error): ?>
            <div class="mb-4 text-red-600 font-semibold"><?= htmlspecialchars($sell_error) ?></div>
        <?php elseif ($sell_success): ?>
            <div class="mb-4 text-green-600 font-semibold"><?= htmlspecialchars($sell_success) ?></div>
        <?php endif; ?>
<form method="POST" action="sell.php" enctype="multipart/form-data" class="space-y-6">
            <div>
                <label for="product_name" class="block mb-1 font-semibold">Nom du produit</label>
                <input type="text" name="product_name" id="product_name" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-green-500" />
            </div>
            <div>
                <label for="product_price" class="block mb-1 font-semibold">Prix ($)</label>
                <input type="number" name="product_price" id="product_price" min="0" step="0.01" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-green-500" />
            </div>
            <div>
                <label for="product_category" class="block mb-1 font-semibold">Catégorie</label>
                <select name="product_category" id="product_category" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-green-500">
                    <option value="">Sélectionner une catégorie</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['idProduit'] ?>"><?= htmlspecialchars($cat['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="product_condition" class="block mb-1 font-semibold">Condition</label>
                <select name="product_condition" id="product_condition" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-green-500">
                    <option value="new">Neuf</option>
                    <option value="like-new">Comme neuf</option>
                    <option value="good">Bon état</option>
                    <option value="fair">État correct</option>
                </select>
            </div>
            <div>
                <label for="product_image" class="block mb-1 font-semibold">Photo du produit</label>
                <input type="file" name="product_image" id="product_image" accept="image/*" class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-green-500" />
            </div>
            <div>
                <label for="product_description" class="block mb-1 font-semibold">Description</label>
                <textarea name="product_description" id="product_description" rows="4" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-green-500"></textarea>
            </div>
            <button type="submit" class="w-full bg-green-600 text-white py-2 rounded hover:bg-green-700 transition">Publier le produit</button>
        </form>
    </main>
    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            menu.classList.toggle('hidden');
        }
    </script>
</body>
