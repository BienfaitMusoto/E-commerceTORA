<?php
session_start();
if (!isset($_SESSION['user_email']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit();
}
require_once 'backend.php';

// Fetch vendors with only account_validated
$reqVendors = $pdo->query("SELECT idUtilisateur, nom, email, tel, account_validated FROM Utilisateur WHERE role = 'vendeur' ORDER BY idUtilisateur DESC");
$vendors = $reqVendors->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Gestion des vendeurs - Admin - Tora</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include 'menu.php'; ?>
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h2 class="text-3xl font-bold mb-6">Gestion des vendeurs</h2>
        <table class="w-full table-auto border-collapse border border-gray-300">
            <thead>
                <tr class="bg-green-100">
                    <th class="border border-gray-300 px-4 py-2">Nom</th>
                    <th class="border border-gray-300 px-4 py-2">Email</th>
                    <th class="border border-gray-300 px-4 py-2">Téléphone</th>
                    <th class="border border-gray-300 px-4 py-2">Compte Validé</th>
                    <th class="border border-gray-300 px-4 py-2">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($vendors as $vendor): ?>
                <tr>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($vendor['nom']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($vendor['email']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($vendor['tel']) ?></td>
                    <td class="border border-gray-300 px-4 py-2">
                        <form class="toggle-validation-form" method="POST" action="backend.php" style="display:inline-block;">
                            <input type="hidden" name="action" value="toggle_account_validation" />
                            <input type="hidden" name="id" value="<?= $vendor['idUtilisateur'] ?>" />
                            <input type="hidden" name="account_validated" value="<?= $vendor['account_validated'] ? '0' : '1' ?>" />
                            <button type="submit" class="bg-<?= $vendor['account_validated'] ? 'blue' : 'gray' ?>-600 text-white px-2 py-1 rounded hover:bg-<?= $vendor['account_validated'] ? 'blue' : 'gray' ?>-700 transition">
                                <?= $vendor['account_validated'] ? 'déjà validé' : 'Valider' ?>
                            </button>
                        </form>
                    </td>
                    <td class="border border-gray-300 px-4 py-2">
                        <form method="POST" action="backend.php" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce vendeur ?');">
                            <input type="hidden" name="action" value="admin_delete_user" />
                            <input type="hidden" name="id" value="<?= $vendor['idUtilisateur'] ?>" />
                            <button type="submit" class="bg-red-600 text-white px-2 py-1 rounded hover:bg-red-700 transition">Supprimer</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</body>
</html>
