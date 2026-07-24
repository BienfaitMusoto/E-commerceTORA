<?php
session_start();
if (!isset($_SESSION['user_email'])) {
    header('Location: login.php');
    exit();
}
require_once 'backend.php';

$user_role = $_SESSION['user_role'] ?? '';
$user_id = $_SESSION['user_id'] ?? 0;

$req = $pdo->prepare("SELECT p.idProduit, p.nom, p.prix, p.description, p.photo, c.nom as category, p.quantite, u.nom as seller
                      FROM Produit p
                      LEFT JOIN CategorieProduit c ON p.categorie_id = c.idProduit
                      LEFT JOIN Utilisateur u ON p.utilisateur_id = u.idUtilisateur
                      ORDER BY p.idProduit DESC");
$req->execute();
$products = $req->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Produits - Tora</title>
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
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h2 class="text-3xl font-bold mb-6">Tous les produits</h2>
        <?php if (empty($products)): ?>
            <p class="text-center text-gray-500">Aucun produit disponible.</p>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($products as $product): ?>
                    <div class="bg-white rounded-lg shadow-lg overflow-hidden card-hover">
                    <?php if (!empty($product['photo'])): ?>
                        <img src="<?= htmlspecialchars($product['photo']) ?>" alt="<?= htmlspecialchars($product['nom']) ?>" class="w-full h-48 object-cover" />
                    <?php else: ?>
                        <img src="uploads/default.png" alt="<?= htmlspecialchars($product['nom']) ?>" class="w-full h-48 object-cover" />
                    <?php endif; ?>
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-2"><?= htmlspecialchars($product['nom']) ?></h3>
                        <p class="text-gray-600 text-sm mb-3"><?= htmlspecialchars(substr($product['description'], 0, 80)) ?>...</p>
                        <div class="flex justify-between items-center space-x-2">
                            <span class="text-xl font-bold text-green-600"><?= htmlspecialchars($product['prix']) ?> $</span>
                            <a href="product_detail.php?id=<?= $product['idProduit'] ?>" class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700 transition">Voir</a>
                            <?php if ($product['seller'] != $_SESSION['user_name']): ?>
                            <button class="add-to-cart-btn bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700 transition" data-product-id="<?= $product['idProduit'] ?>">Ajouter au panier</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            menu.classList.toggle('hidden');
        }
    </script>
    <script>
        document.querySelectorAll('.add-to-cart-btn').forEach(button => {
            button.addEventListener('click', () => {
                const productId = button.getAttribute('data-product-id');
                fetch('backend.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'add_to_cart',
                        product_id: productId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.success);
                    } else if (data.error) {
                        alert('Erreur: ' + data.error);
                    }
                })
                .catch(error => {
                    alert('Erreur réseau: ' + error);
                });
            });
        });
    </script>
</body>
</html>
