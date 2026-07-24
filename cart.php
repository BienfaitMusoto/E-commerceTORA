<?php
session_start();
if (!isset($_SESSION['client_id']) || ($_SESSION['user_role'] ?? '') === 'admin') {
    // Only logged-in non-admin client users can access
    header('Location: login.php');
    exit();
}
require_once 'backend.php';

$client_id = $_SESSION['client_id'] ?? 0;

$cartItems = [];
if ($client_id) {
    // Fetch cart items by joining LigneCommande, Commande, Produit
    $req = $pdo->prepare("
        SELECT p.idProduit AS id, p.nom AS name, p.prix AS price, '' AS image, lc.quantite AS quantity
        FROM lignecommande lc
        JOIN commande c ON lc.commande_id = c.idCommande
        JOIN produit p ON lc.produit_id = p.idProduit
        WHERE c.client_id = ? AND c.date IS NULL
    ");
    $req->execute([$client_id]);
    $cartItems = $req->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Panier - Tora</title>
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
    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h2 class="text-3xl font-bold mb-6">Mon Panier</h2>
        <?php if (empty($cartItems)): ?>
            <p class="text-center text-gray-500">Votre panier est vide.</p>
        <?php else: ?>
            <table class="w-full border-collapse border border-gray-300">
                <thead>
                    <tr class="bg-green-100">
                        <th class="border border-gray-300 px-4 py-2">Produit</th>
                        <th class="border border-gray-300 px-4 py-2">Prix</th>
                        <th class="border border-gray-300 px-4 py-2">Quantité</th>
                        <th class="border border-gray-300 px-4 py-2">Total</th>
                    </tr>
                </thead>
            <tbody>
                <?php
                $totalPrice = 0;
                foreach ($cartItems as $item):
                    $itemTotal = $item['price'] * $item['quantity'];
                    $totalPrice += $itemTotal;
                ?>
                <tr>
                    <td class="border border-gray-300 px-4 py-2 flex items-center gap-4">
                        <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="w-16 h-16 object-cover rounded" />
                        <span><?= htmlspecialchars($item['name']) ?></span>
                    </td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($item['price']) ?> $</td>
                    <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($item['quantity']) ?></td>
                    <td class="border border-gray-300 px-4 py-2"><?= number_format($itemTotal, 2) ?> $</td>
            <td class="border border-gray-300 px-4 py-2">
                <button class="place-order-btn bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700 transition" data-product-id="<?= $item['id'] ?>">Commander</button>
            </td>
        </tr>
        <?php endforeach; ?>
        <tr>
            <td colspan="4" class="text-right font-bold px-4 py-2">Total</td>
            <td class="font-bold px-4 py-2"><?= number_format($totalPrice, 2) ?> $</td>
        </tr>
    </tbody>
    </table>
<?php endif; ?>

<!-- Payment method selection modal -->
<div id="paymentModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg p-6 w-80">
        <h3 class="text-xl font-semibold mb-4">Choisissez la méthode de paiement</h3>
        <select id="paymentMethodSelect" class="w-full border border-gray-300 rounded px-3 py-2 mb-4">
            <option value="">-- Sélectionnez --</option>
            <option value="airtel_money">Airtel Money</option>
            <option value="orange_money">Orange Money</option>
            <option value="mpesa">M-Pesa</option>
        </select>
        <div class="flex justify-end space-x-2">
            <button id="cancelPaymentBtn" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Annuler</button>
            <button id="confirmPaymentBtn" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Payer</button>
        </div>
    </div>
</div>

</main>
<script>
    function toggleMobileMenu() {
        const menu = document.getElementById('mobileMenu');
        menu.classList.toggle('hidden');
    }
</script>
<script>
    let selectedProductId = null;

    document.querySelectorAll('.place-order-btn').forEach(button => {
        button.addEventListener('click', () => {
            selectedProductId = button.getAttribute('data-product-id');
            // Show payment modal
            document.getElementById('paymentModal').classList.remove('hidden');
        });
    });

    document.getElementById('cancelPaymentBtn').addEventListener('click', () => {
        // Hide payment modal
        document.getElementById('paymentModal').classList.add('hidden');
        selectedProductId = null;
        document.getElementById('paymentMethodSelect').value = '';
    });

    document.getElementById('confirmPaymentBtn').addEventListener('click', () => {
        const paymentMethod = document.getElementById('paymentMethodSelect').value;
        if (!paymentMethod) {
            alert('Veuillez sélectionner une méthode de paiement.');
            return;
        }
        if (!selectedProductId) {
            alert('Produit non sélectionné.');
            return;
        }

        // First place the order
        fetch('backend.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'place_order',
                product_id: selectedProductId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Then simulate payment
                fetch('backend.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'simulate_payment',
                        product_id: selectedProductId,
                        payment_method: paymentMethod
                    })
                })
                .then(response => response.json())
                .then(paymentData => {
                    if (paymentData.success) {
                        alert(paymentData.success);
                        location.reload();
                    } else if (paymentData.error) {
                        alert('Erreur de paiement: ' + paymentData.error);
                    }
                })
                .catch(error => {
                    alert('Erreur réseau lors du paiement: ' + error);
                });
            } else if (data.error) {
                alert('Erreur: ' + data.error);
            }
        })
        .catch(error => {
            alert('Erreur réseau: ' + error);
        });

        // Hide payment modal
        document.getElementById('paymentModal').classList.add('hidden');
        selectedProductId = null;
        document.getElementById('paymentMethodSelect').value = '';
    });
</script>
</body>
</html>
