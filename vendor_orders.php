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

$reqOrders = $pdo->prepare("
    SELECT c.idCommande as id, c.date, c.client_id, cl.nom as buyer_name, cl.email as buyer_email, cl.tel as buyer_phone, p.nom as product_name
    FROM Commande c
    JOIN Client cl ON c.client_id = cl.idClient
    JOIN LigneCommande lc ON c.idCommande = lc.commande_id
    JOIN Produit p ON lc.produit_id = p.idProduit
    WHERE p.utilisateur_id = ?
    ORDER BY c.date DESC
");
$reqOrders->execute([$vendorId]);
$orders = $reqOrders->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Mes commandes - Vendeur - Tora</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include 'menu.php'; ?>
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h2 class="text-3xl font-bold mb-6">Mes commandes</h2>
        <?php if (empty($orders)): ?>
            <p class="text-center text-gray-500">Aucune commande trouvée.</p>
        <?php else: ?>
            <table class="w-full table-auto border-collapse border border-gray-300">
                <thead>
                    <tr class="bg-green-100">
                        <th class="border border-gray-300 px-4 py-2">Produit</th>
                        <th class="border border-gray-300 px-4 py-2">Acheteur</th>
                        <th class="border border-gray-300 px-4 py-2">Email</th>
                        <th class="border border-gray-300 px-4 py-2">Téléphone</th>
                        <th class="border border-gray-300 px-4 py-2">Date</th>
                        <th class="border border-gray-300 px-4 py-2">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($order['product_name']) ?></td>
                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($order['buyer_name']) ?></td>
                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($order['buyer_email']) ?></td>
                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($order['buyer_phone']) ?></td>
                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($order['date']) ?></td>
                        <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($order['status']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>
