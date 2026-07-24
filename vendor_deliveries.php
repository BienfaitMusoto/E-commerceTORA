<?php
session_start();
if (!isset($_SESSION['user_email']) || ($_SESSION['user_role'] ?? '') !== 'vendeur') {
    header('Location: login.php');
    exit();
}
require_once 'backend.php';

// Get vendor id
$reqVendor = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE email = ?");
$reqVendor->execute([$_SESSION['user_email']]);
$vendor = $reqVendor->fetch();
$vendorId = $vendor['idUtilisateur'] ?? 0;

// Fetch deliveries for vendor's orders
$reqDeliveries = $pdo->prepare("
    SELECT l.idLivraison, l.date, l.quantite, o.idCommande
    FROM Livraison l
    JOIN Commande o ON l.commande_id = o.idCommande
    JOIN LigneCommande lc ON lc.commande_id = o.idCommande
    JOIN Produit p ON lc.produit_id = p.idProduit
    WHERE p.utilisateur_id = ?
    ORDER BY l.date DESC
");
$reqDeliveries->execute([$vendorId]);
$deliveries = $reqDeliveries->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Mes livraisons - Vendeur - Tora</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include 'menu.php'; ?>
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h2 class="text-3xl font-bold mb-6">Mes livraisons</h2>
        <?php if (empty($deliveries)): ?>
            <p class="text-center text-gray-500">Aucune livraison trouvée.</p>
        <?php else: ?>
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
        <?php endif; ?>
    </main>
</body>
</html>
