<?php
session_start();
if (!isset($_SESSION['user_email']) || ($_SESSION['is_admin'] ?? 0)) {
    header('Location: login.php');
    exit();
}
require_once 'backend.php';

$user_email = $_SESSION['user_email'];
$reqUser = $pdo->prepare("SELECT idUtilisateur as id FROM Utilisateur WHERE username = ?");
$reqUser->execute([$user_email]);
$user = $reqUser->fetch();
$user_id = $user['id'] ?? 0;

if (!$user_id) {
    // Redirect to login page if user not found instead of showing error message
    header('Location: login.php');
    exit();
}

// Fetch received orders (where user is seller)
$reqReceived = $pdo->prepare("
    SELECT t.id, t.status, t.date, u.nom as buyer_name, u.username as buyer_email, u.tel as buyer_phone, p.name as product_name
    FROM transactions t
    JOIN transaction_items ti ON t.id = ti.transaction_id
    JOIN products p ON ti.product_id = p.id
    JOIN Utilisateur u ON t.user_id = u.idUtilisateur
    WHERE p.seller_id = ?
    ORDER BY t.date DESC
");
$reqReceived->execute([$user_id]);
$receivedOrders = $reqReceived->fetchAll();

// Fetch placed orders (where user is buyer)
$reqPlaced = $pdo->prepare("
    SELECT t.id, t.status, t.date, u.nom as seller_name, u.username as seller_email, u.tel as seller_phone, p.name as product_name
    FROM transactions t
    JOIN transaction_items ti ON t.id = ti.transaction_id
    JOIN products p ON ti.product_id = p.id
    JOIN Utilisateur u ON p.seller_id = u.idUtilisateur
    WHERE t.user_id = ?
    ORDER BY t.date DESC
");
$reqPlaced->execute([$user_id]);
$placedOrders = $reqPlaced->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Mes Commandes - Tora</title>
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
        .order-details {
            display: none;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include 'menu.php'; ?>
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h2 class="text-3xl font-bold mb-6">Mes Commandes</h2>

        <section class="mb-8">
            <h3 class="text-2xl font-semibold mb-4">Commandes reçues</h3>
            <?php if (empty($receivedOrders)): ?>
                <p class="text-gray-500">Aucune commande reçue.</p>
            <?php else: ?>
                <ul class="space-y-4">
                    <?php foreach ($receivedOrders as $order): ?>
                        <li class="border border-gray-300 rounded p-4">
                            <div class="flex justify-between items-center cursor-pointer order-summary" data-order-id="<?= $order['id'] ?>">
                                <div>
                                    <strong><?= htmlspecialchars($order['product_name']) ?></strong> - <?= htmlspecialchars($order['status']) ?>
                                </div>
                                <button class="toggle-details-btn text-blue-600 hover:underline">Détails</button>
                            </div>
                            <div class="order-details mt-2">
                                <p><strong>Date:</strong> <?= htmlspecialchars($order['date']) ?></p>
                                <p><strong>Acheteur:</strong> <?= htmlspecialchars($order['buyer_name']) ?> (<?= htmlspecialchars($order['buyer_email']) ?>, <?= htmlspecialchars($order['buyer_phone']) ?>)</p>
                                <?php if ($order['status'] === 'pending'): ?>
                                    <button class="approve-btn bg-green-600 text-white px-3 py-1 rounded mr-2" data-order-id="<?= $order['id'] ?>">Approuver</button>
                                    <button class="decline-btn bg-red-600 text-white px-3 py-1 rounded" data-order-id="<?= $order['id'] ?>">Refuser</button>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section>
            <h3 class="text-2xl font-semibold mb-4">Commandes passées</h3>
            <?php if (empty($placedOrders)): ?>
                <p class="text-gray-500">Aucune commande passée.</p>
            <?php else: ?>
                <ul class="space-y-4">
                    <?php foreach ($placedOrders as $order): ?>
                        <li class="border border-gray-300 rounded p-4">
                            <div class="flex justify-between items-center cursor-pointer order-summary" data-order-id="<?= $order['id'] ?>">
                                <div>
                                    <strong><?= htmlspecialchars($order['product_name']) ?></strong> - <?= htmlspecialchars($order['status']) ?>
                                </div>
                                <button class="toggle-details-btn text-blue-600 hover:underline">Détails</button>
                            </div>
                            <div class="order-details mt-2">
                                <p><strong>Date:</strong> <?= htmlspecialchars($order['date']) ?></p>
                                <p><strong>Vendeur:</strong> <?= htmlspecialchars($order['seller_name']) ?> (<?= htmlspecialchars($order['seller_email']) ?>, <?= htmlspecialchars($order['seller_phone']) ?>)</p>
                                <?php if ($order['status'] === 'pending'): ?>
                                    <button class="cancel-btn bg-yellow-600 text-white px-3 py-1 rounded" data-order-id="<?= $order['id'] ?>">Annuler</button>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </main>
    <script>
        document.querySelectorAll('.toggle-details-btn').forEach(button => {
            button.addEventListener('click', () => {
                const orderSummary = button.closest('.order-summary');
                const details = orderSummary.nextElementSibling;
                if (details.style.display === 'block') {
                    details.style.display = 'none';
                    button.textContent = 'Détails';
                } else {
                    details.style.display = 'block';
                    button.textContent = 'Fermer';
                }
            });
        });

        function sendAction(action, orderId) {
            fetch('backend.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: action,
                    order_id: orderId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.success);
                    location.reload();
                } else if (data.error) {
                    alert('Erreur: ' + data.error);
                }
            })
            .catch(error => {
                alert('Erreur réseau: ' + error);
            });
        }

        document.querySelectorAll('.approve-btn').forEach(button => {
            button.addEventListener('click', () => {
                const orderId = button.getAttribute('data-order-id');
                sendAction('validate_order', orderId);
            });
        });

        document.querySelectorAll('.decline-btn').forEach(button => {
            button.addEventListener('click', () => {
                const orderId = button.getAttribute('data-order-id');
                sendAction('reject_order', orderId);
            });
        });

        document.querySelectorAll('.cancel-btn').forEach(button => {
            button.addEventListener('click', () => {
                const orderId = button.getAttribute('data-order-id');
                sendAction('cancel_order', orderId);
            });
        });
    </script>
</body>
</html>
