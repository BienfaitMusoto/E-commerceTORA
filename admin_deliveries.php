<?php
session_start();
if (!isset($_SESSION['user_email']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit();
}
require_once 'backend.php';

// Fetch deliveries with order info
$reqDeliveries = $pdo->query("SELECT l.idLivraison, l.date, l.quantite, o.idCommande FROM Livraison l LEFT JOIN Commande o ON l.commande_id = o.idCommande ORDER BY l.date DESC");
$deliveries = $reqDeliveries->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Gestion des livraisons - Admin - Tora</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include 'menu.php'; ?>
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h2 class="text-3xl font-bold mb-6">Gestion des livraisons</h2>
        <table class="w-full table-auto border-collapse border border-gray-300">
            <thead>
                <tr class="bg-green-100">
                    <th class="border border-gray-300 px-4 py-2">ID Livraison</th>
                    <th class="border border-gray-300 px-4 py-2">Date</th>
                    <th class="border border-gray-300 px-4 py-2">Quantité</th>
                    <th class="border border-gray-300 px-4 py-2">ID Commande</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($deliveries as $delivery): ?>
                <tr>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($delivery['idLivraison']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($delivery['date']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($delivery['quantite']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($delivery['idCommande']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</body>
</html>
