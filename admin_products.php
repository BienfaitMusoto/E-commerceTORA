<?php
session_start();
if (!isset($_SESSION['user_email']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit();
}
require_once 'backend.php';

// Fetch products with category and seller
$reqProducts = $pdo->query("SELECT p.idProduit, p.nom, p.prix, p.description, p.photo, c.nom as category, p.quantite, u.nom as seller FROM Produit p LEFT JOIN CategorieProduit c ON p.categorie_id = c.idProduit LEFT JOIN Utilisateur u ON p.utilisateur_id = u.idUtilisateur ORDER BY p.idProduit DESC");
$products = $reqProducts->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Gestion des produits - Admin - Tora</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include 'menu.php'; ?>
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h2 class="text-3xl font-bold mb-6">Gestion des produits</h2>
        <table class="w-full table-auto border-collapse border border-gray-300">
            <thead>
                <tr class="bg-green-100">
                    <th class="border border-gray-300 px-4 py-2">Nom</th>
                    <th class="border border-gray-300 px-4 py-2">Prix</th>
                    <th class="border border-gray-300 px-4 py-2">Catégorie</th>
                    <th class="border border-gray-300 px-4 py-2">Quantité</th>
                    <th class="border border-gray-300 px-4 py-2">Vendeur</th>
                    <th class="border border-gray-300 px-4 py-2">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                <tr>
                    <td class="border border-gray-300 px-4 py-2">
                        <?php if (!empty($product['photo'])): ?>
                            <img src="<?= htmlspecialchars($product['photo']) ?>" alt="<?= htmlspecialchars($product['nom']) ?>" class="w-16 h-16 object-cover rounded" />
                        <?php else: ?>
                            <span>Aucune photo</span>
                        <?php endif; ?>
                    </td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($product['nom']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($product['prix']) ?> $</td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($product['description']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($product['category']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($product['quantite']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($product['seller']) ?></td>
                    <td class="border border-gray-300 px-4 py-2">
                        <form class="delete-product-form" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ?');">
                            <input type="hidden" name="action" value="admin_delete_product" />
                            <input type="hidden" name="id" value="<?= $product['idProduit'] ?>" />
                            <button type="submit" class="bg-red-600 text-white px-2 py-1 rounded hover:bg-red-700 transition">Supprimer</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div id="alert-container" style="position: fixed; top: 1rem; right: 1rem; z-index: 1000;"></div>
    </main>
    <script>
        function showAlert(message, type = 'success') {
            const alertContainer = document.getElementById('alert-container');
            const alert = document.createElement('div');
            alert.textContent = message;
            alert.style.backgroundColor = type === 'success' ? '#22c55e' : '#dc2626'; // green or red
            alert.style.color = 'white';
            alert.style.padding = '1rem';
            alert.style.marginBottom = '0.5rem';
            alert.style.borderRadius = '0.375rem';
            alert.style.boxShadow = '0 2px 4px rgba(0,0,0,0.1)';
            alert.style.opacity = '1';
            alert.style.transition = 'opacity 0.5s ease';

            alertContainer.appendChild(alert);

            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            }, 3000);
        }

        async function handleAjaxFormSubmit(event) {
            event.preventDefault();
            const form = event.target;
            const formData = new FormData(form);
            try {
                const response = await fetch('backend.php', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                });
                const data = await response.json();
                if (data.success) {
                    showAlert(data.success, 'success');
                    setTimeout(() => location.reload(), 3000);
                } else if (data.error) {
                    showAlert('Erreur: ' + data.error, 'error');
                } else {
                    showAlert('Erreur inconnue', 'error');
                }
            } catch (error) {
                showAlert('Erreur réseau: ' + error.message, 'error');
            }
        }

        document.querySelectorAll('.delete-product-form').forEach(form => {
            form.addEventListener('submit', handleAjaxFormSubmit);
        });
    </script>
</body>
</html>
