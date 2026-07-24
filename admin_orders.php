<?php
session_start();
if (!isset($_SESSION['user_email']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit();
}
require_once 'backend.php';

// Fetch orders with client info
$reqOrders = $pdo->query("SELECT o.idCommande, o.date, c.nom as client_name FROM Commande o LEFT JOIN Client c ON o.client_id = c.idClient ORDER BY o.date DESC");
$orders = $reqOrders->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Gestion des commandes - Admin - Tora</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include 'menu.php'; ?>
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h2 class="text-3xl font-bold mb-6">Gestion des commandes</h2>
        <table class="w-full table-auto border-collapse border border-gray-300">
            <thead>
                <tr class="bg-green-100">
                    <th class="border border-gray-300 px-4 py-2">ID Commande</th>
                    <th class="border border-gray-300 px-4 py-2">Date</th>
                    <th class="border border-gray-300 px-4 py-2">Client</th>
                    <th class="border border-gray-300 px-4 py-2">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($order['idCommande']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($order['date']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($order['client_name']) ?></td>
                    <td class="border border-gray-300 px-4 py-2">
                        <a href="order_detail.php?id=<?= $order['idCommande'] ?>" class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700 transition">Voir détails</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</body>
</html>
