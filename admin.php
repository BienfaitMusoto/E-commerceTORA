<?php
session_start();
if (!isset($_SESSION['user_email']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit();
}
require_once 'backend.php';

$reqStats = $pdo->query("SELECT 
    (SELECT COUNT(*) FROM Utilisateur) as total_users,
    (SELECT COUNT(*) FROM Produit) as total_products,
    (SELECT COUNT(*) FROM Commande) as total_orders,
    (SELECT COALESCE(SUM(montant),0) FROM Paiement) as total_sales
");
$stats = $reqStats->fetch();

// Récupérer les catégories
$reqCat = $pdo->query("SELECT idProduit, nom FROM CategorieProduit ORDER BY nom ASC");
$categories = $reqCat->fetchAll();

$reqUsers = $pdo->query("SELECT idUtilisateur, nom, email, tel, role FROM Utilisateur ORDER BY idUtilisateur DESC");
$users = $reqUsers->fetchAll();

// Récupérer les produits avec catégorie et vendeur
$reqProducts = $pdo->query("SELECT p.idProduit, p.nom, p.prix, c.nom as category, p.quantite, u.nom as seller FROM Produit p LEFT JOIN CategorieProduit c ON p.categorie_id = c.idProduit LEFT JOIN Utilisateur u ON p.utilisateur_id = u.idUtilisateur ORDER BY p.idProduit DESC");
$products = $reqProducts->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Admin Dashboard - Tora</title>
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
        <h2 class="text-3xl font-bold mb-6">Tableau de bord administrateur</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-green-100 p-4 rounded-lg text-center">
                <h3 class="text-xl font-semibold">Utilisateurs</h3>
                <p class="text-3xl font-bold"><?= $stats['total_users'] ?></p>
            </div>
            <div class="bg-green-100 p-4 rounded-lg text-center">
                <h3 class="text-xl font-semibold">Produits</h3>
                <p class="text-3xl font-bold"><?= $stats['total_products'] ?></p>
            </div>
            <div class="bg-green-100 p-4 rounded-lg text-center">
                <h3 class="text-xl font-semibold">Commandes</h3>
                <p class="text-3xl font-bold"><?= $stats['total_orders'] ?></p>
            </div>
            <div class="bg-green-100 p-4 rounded-lg text-center">
                <h3 class="text-xl font-semibold">Ventes totales</h3>
                <p class="text-3xl font-bold">$<?= number_format($stats['total_sales'], 2) ?></p>
            </div>
        </div>

        <!-- Categories Management -->
        <section class="mb-8">
            <h3 class="text-2xl font-semibold mb-4">Gestion des catégories</h3>
            <form method="POST" action="backend.php" class="flex gap-4 mb-4">
                <input type="hidden" name="action" value="admin_add_category" />
                <input type="text" name="name" placeholder="Nouvelle catégorie" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-green-500" required />
                <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">Ajouter</button>
            </form>
            <ul class="space-y-2">
                <?php foreach ($categories as $cat): ?>
                    <li class="flex justify-between items-center border border-gray-300 rounded p-2">
                        <span><?= htmlspecialchars($cat['nom']) ?></span>
                        <form method="POST" action="backend.php" class="flex gap-2">
                            <input type="hidden" name="action" value="admin_delete_category" />
                            <input type="hidden" name="id" value="<?= $cat['idProduit'] ?>" />
                            <button type="submit" class="bg-red-600 text-white px-2 py-1 rounded hover:bg-red-700 transition">Supprimer</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <!-- Users Management -->
        <section class="mb-8">
            <h3 class="text-2xl font-semibold mb-4">Gestion des utilisateurs</h3>
            <table class="w-full table-auto border-collapse border border-gray-300">
                <thead>
                    <tr class="bg-green-100">
                        <th class="border border-gray-300 px-4 py-2">Nom</th>
                        <th class="border border-gray-300 px-4 py-2">Email</th>
                        <th class="border border-gray-300 px-4 py-2">Téléphone</th>
                        <th class="border border-gray-300 px-4 py-2">Admin</th>
                        <th class="border border-gray-300 px-4 py-2">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($user['nom']) ?></td>
                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($user['email']) ?></td>
                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($user['tel']) ?></td>
                        <td class="border border-gray-300 px-4 py-2"><?= ($user['role'] === 'admin') ? 'Oui' : 'Non' ?></td>
                        <td class="border border-gray-300 px-4 py-2">
                            <?php if ($user['email'] !== $_SESSION['user_email']): ?>
                            <form method="POST" action="backend.php" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                <input type="hidden" name="action" value="admin_delete_user" />
                                <input type="hidden" name="id" value="<?= $user['idUtilisateur'] ?>" />
                                <button type="submit" class="bg-red-600 text-white px-2 py-1 rounded hover:bg-red-700 transition">Supprimer</button>
                            </form>
                            <?php else: ?>
                            <span class="text-gray-500">Vous</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <!-- Products Management -->
        <section>
            <h3 class="text-2xl font-semibold mb-4">Gestion des produits</h3>
            <table class="w-full table-auto border-collapse border border-gray-300">
                <thead>
                    <tr class="bg-green-100">
                        <th class="border border-gray-300 px-4 py-2">Nom</th>
                        <th class="border border-gray-300 px-4 py-2">Prix</th>
                        <th class="border border-gray-300 px-4 py-2">Catégorie</th>
                        <th class="border border-gray-300 px-4 py-2">Condition</th>
                        <th class="border border-gray-300 px-4 py-2">Vendeur</th>
                        <th class="border border-gray-300 px-4 py-2">Date d'ajout</th>
                        <th class="border border-gray-300 px-4 py-2">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                    <tr>
                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($product['nom']) ?></td>
                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($product['prix']) ?> $</td>
                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($product['category']) ?></td>
                        <td class="border border-gray-300 px-4 py-2">N/A</td>
                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($product['seller']) ?></td>
                        <td class="border border-gray-300 px-4 py-2">N/A</td>
                        <td class="border border-gray-300 px-4 py-2">
                            <form method="POST" action="backend.php" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ?');">
                                <input type="hidden" name="action" value="admin_delete_product" />
                                <input type="hidden" name="id" value="<?= $product['idProduit'] ?>" />
                                <button type="submit" class="bg-red-600 text-white px-2 py-1 rounded hover:bg-red-700 transition">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
    <div id="alert-container" style="position: fixed; top: 1rem; right: 1rem; z-index: 1000;"></div>
    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            menu.classList.toggle('hidden');
        }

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

        // AJAX for category add form
        document.querySelector('form[action="backend.php"][method="POST"]').addEventListener('submit', function(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData(form);
            fetch('backend.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.success, 'success');
                    setTimeout(() => location.reload(), 3500);
                } else if (data.error) {
                    showAlert('Erreur: ' + data.error, 'error');
                }
            })
            .catch(error => {
                showAlert('Erreur réseau: ' + error, 'error');
            });
        });

        // AJAX for category delete forms
        document.querySelectorAll('form[action="backend.php"][method="POST"]').forEach(form => {
            if (form.querySelector('input[name="action"][value="admin_delete_category"]')) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    if (!confirm('Êtes-vous sûr de vouloir supprimer cette catégorie ?')) {
                        return;
                    }
                    const formData = new FormData(form);
                    fetch('backend.php', {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin'
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showAlert(data.success, 'success');
                            setTimeout(() => location.reload(), 3500);
                        } else if (data.error) {
                            showAlert('Erreur: ' + data.error, 'error');
                        }
                    })
                    .catch(error => {
                        showAlert('Erreur réseau: ' + error, 'error');
                    });
                });
            }
        });
    </script>
</body>
</html>
