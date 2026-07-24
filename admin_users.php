<?php
session_start();
if (!isset($_SESSION['user_email']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit();
}
require_once 'backend.php';

// Fetch users including only account_validated
$reqUsers = $pdo->query("SELECT idUtilisateur, nom, email, tel, role, account_validated FROM Utilisateur ORDER BY idUtilisateur DESC");
$users = $reqUsers->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Gestion des utilisateurs - Admin - Tora</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include 'menu.php'; ?>
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h2 class="text-3xl font-bold mb-6">Gestion des utilisateurs</h2>
        <table class="w-full table-auto border-collapse border border-gray-300">
            <thead>
                <tr class="bg-green-100">
                    <th class="border border-gray-300 px-4 py-2">Nom</th>
                    <th class="border border-gray-300 px-4 py-2">Email</th>
                    <th class="border border-gray-300 px-4 py-2">Téléphone</th>
                    <th class="border border-gray-300 px-4 py-2">Rôle</th>
                    <th class="border border-gray-300 px-4 py-2">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($user['nom']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($user['email']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($user['tel']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($user['role']) ?></td>
                    <td class="border border-gray-300 px-4 py-2">
                        <?php if ($user['role'] === 'vendeur'): ?>
                            <form method="POST" action="backend.php" onsubmit="return confirm('Confirmer la modification de la validation du compte ?');" style="display:inline-block;">
                                <input type="hidden" name="action" value="toggle_account_validation" />
                                <input type="hidden" name="id" value="<?= $user['idUtilisateur'] ?>" />
                                <input type="hidden" name="account_validated" value="<?= $user['account_validated'] ? '0' : '1' ?>" />
                                <button type="submit" class="bg-<?= $user['account_validated'] ? 'blue' : 'gray' ?>-600 text-white px-2 py-1 rounded hover:bg-<?= $user['account_validated'] ? 'blue' : 'gray' ?>-700 transition">
                                    <?= $user['account_validated'] ? 'Compte Validé' : 'Compte Non validé' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                        <?php if ($user['email'] !== $_SESSION['user_email']): ?>
                        <form method="POST" action="backend.php" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');" style="display:inline-block;">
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
    </main>
</body>
</html>
