<?php
session_start();
if (!isset($_SESSION['user_email']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit();
}
require_once 'backend.php';

// Fetch payments with order info
$reqPayments = $pdo->query("SELECT p.id, p.date, p.montant, p.type, p.mobileMoney, c.idCommande FROM Paiement p LEFT JOIN Commande c ON p.commande_id = c.idCommande ORDER BY p.date DESC");
$payments = $reqPayments->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Gestion des paiements - Admin - Tora</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include 'menu.php'; ?>
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h2 class="text-3xl font-bold mb-6">Gestion des paiements</h2>
        <table class="w-full table-auto border-collapse border border-gray-300">
            <thead>
                <tr class="bg-green-100">
                    <th class="border border-gray-300 px-4 py-2">ID Paiement</th>
                    <th class="border border-gray-300 px-4 py-2">Date</th>
                    <th class="border border-gray-300 px-4 py-2">Montant</th>
                    <th class="border border-gray-300 px-4 py-2">Type</th>
                    <th class="border border-gray-300 px-4 py-2">Mobile Money</th>
                    <th class="border border-gray-300 px-4 py-2">ID Commande</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $payment): ?>
                <tr>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($payment['id']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($payment['date']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($payment['montant']) ?> $</td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($payment['type']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($payment['mobileMoney']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($payment['idCommande']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</body>
</html>
