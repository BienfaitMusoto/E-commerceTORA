<?php
session_start();

require_once 'backend.php';

$isAdmin = $_SESSION['is_admin'] ?? 0;

$product_id = intval($_GET['id'] ?? 0);
if ($product_id <= 0) {
    header('Location: products.php');
    exit();
}

$req = $pdo->prepare("SELECT p.idProduit, p.nom, p.prix, p.description, p.photo, p.`condition`, c.nom as category_name, u.nom as seller_name, u.tel as seller_phone FROM Produit p LEFT JOIN CategorieProduit c ON p.categorie_id = c.idProduit LEFT JOIN Utilisateur u ON p.utilisateur_id = u.idUtilisateur WHERE p.idProduit = ?");
$req->execute([$product_id]);
$product = $req->fetch();

if (!$product) {
    header('Location: products.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Détails du produit - <?= htmlspecialchars($product['nom']) ?></title>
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
    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
<h2 class="text-3xl font-bold mb-6"><?= htmlspecialchars($product['nom']) ?></h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div>
<?php if (!empty($product['photo'])): ?>
    <img src="<?= htmlspecialchars($product['photo']) ?>" alt="<?= htmlspecialchars($product['nom']) ?>" class="w-full rounded-lg" />
<?php else: ?>
    <img src="uploads/default.png" alt="<?= htmlspecialchars($product['nom']) ?>" class="w-full rounded-lg" />
<?php endif; ?>
            </div>
            <div>
                <p class="mb-4"><strong>Catégorie:</strong> <?= htmlspecialchars($product['category_name']) ?></p>
                <p class="mb-4"><strong>Condition:</strong> <?= htmlspecialchars($product['condition']) ?></p>
<p class="mb-4"><strong>Description:</strong> <?= nl2br(htmlspecialchars($product['description'])) ?></p>
                <p class="mb-4"><strong>Prix:</strong> <?= htmlspecialchars($product['prix']) ?> $</p>
                <p class="mb-4"><strong>Vendu par:</strong> <?= htmlspecialchars($product['seller_name']) ?> (<?= htmlspecialchars($product['seller_phone']) ?>)</p>
                <?php 
                if (isset($_SESSION['user_email'])) {
                    ?>
                        <form method="POST" action="backend.php" class="mt-4">
                    <input type="hidden" name="action" value="add_to_cart" />
                    <input type="hidden" name="product_id" value="<?= $product_id ?>" />
                    <button type="submit" class="btn-primary px-4 py-2 rounded">Ajouter au panier</button>
                        </form>
                    <?php
                }

                ?>
                
                <a href="index.php" class="inline-block mt-4 bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 transition">Retour aux produits</a>
            </div>
        </div>
    </main>
    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            menu.classList.toggle('hidden');
        }
    </script>
</body>
</html>
