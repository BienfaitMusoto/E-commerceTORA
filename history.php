<?php
session_start();
if (!isset($_SESSION['user_email'])) {
    header('Location: login.php');
    exit();
}
require_once 'backend.php';

// Fetch user id
$user_email = $_SESSION['user_email'];
$reqUser = $pdo->prepare("SELECT idClient FROM Client WHERE email = ?");
$reqUser->execute([$user_email]);
$user = $reqUser->fetch();
$user_id = $user['idClient'] ?? 0;

$transactions = [];
if ($user_id) {
    $req = $pdo->prepare("SELECT * FROM Commande WHERE client_id = ? ORDER BY date DESC");
    $req->execute([$user_id]);
    $transactions = $req->fetchAll();

    // Fetch items for each transaction
    foreach ($transactions as &$transaction) {
        $reqItems = $pdo->prepare("SELECT lc.produit_id, lc.quantite, p.nom, p.prix FROM LigneCommande lc JOIN Produit p ON lc.produit_id = p.idProduit WHERE lc.commande_id = ?");
        $reqItems->execute([$transaction['idCommande']]);
        $transaction['items'] = $reqItems->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Historique des transactions - Tora</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include 'menu.php'; ?>
    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h2 class="text-3xl font-bold mb-6">Historique des transactions</h2>
        <?php if (empty($transactions)): ?>
            <p class="text-center text-gray-500">Aucune transaction trouvée.</p>
        <?php else: ?>
            <?php foreach ($transactions as $transaction): ?>
                <div class="border rounded-lg p-6 mb-4">
                    <h3 class="text-xl font-semibold mb-2">Transaction #<?= htmlspecialchars($transaction['idCommande']) ?></h3>
                    <p>Date: <?= htmlspecialchars($transaction['date']) ?></p>
                    <h4 class="font-semibold mt-4 mb-2">Articles:</h4>
                    <ul class="list-disc list-inside">
                        <?php foreach ($transaction['items'] as $item): ?>
                            <li><?= htmlspecialchars($item['nom']) ?> - Quantité: <?= htmlspecialchars($item['quantite']) ?> - Prix: <?= htmlspecialchars($item['prix']) ?> $</li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</body>
</html>
