<?php
$userRole = $_SESSION['user_role'] ?? 'guest';
$userEmail = $_SESSION['user_email'] ?? null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Tora</title>
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</head>
<body>
<nav class="gradient-bg shadow-lg sticky top-0 z-50 bg-green-700">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <div class="flex items-center">
                <h1 class="text-2xl font-bold text-white"><i class="fa fa-store"></i> Tora</h1>
            </div>
            <div class="hidden md:flex items-center space-x-4">
                <a href="index.php" class="text-white hover:text-gray-200 px-3 py-2 rounded-md text-sm font-medium"><i class="fa fa-home"></i> Accueil</a>
                <a href="products.php" class="text-white hover:text-gray-200 px-3 py-2 rounded-md text-sm font-medium"><i class="fa fa-box-open"></i> Produits</a>
                <?php if ($userRole === 'vendeur'): ?>
                <a href="sell.php" class="text-white hover:text-gray-200 px-3 py-2 rounded-md text-sm font-medium"><i class="fa fa-tag"></i> Vendre</a>
                <a href="history.php" class="text-white hover:text-gray-200 px-3 py-2 rounded-md text-sm font-medium"><i class="fa fa-history"></i> Historique</a>
                <a href="cart.php" class="text-white hover:text-gray-200 px-3 py-2 rounded-md text-sm font-medium"><i class="fa fa-shopping-cart"></i> Panier</a>
                <a href="vendor_orders.php" class="text-white hover:text-gray-200 px-3 py-2 rounded-md text-sm font-medium"><i class="fa fa-clipboard-list"></i> Mes commandes</a>
                <a href="vendor_deliveries.php" class="text-white hover:text-gray-200 px-3 py-2 rounded-md text-sm font-medium"><i class="fa fa-truck"></i> Mes livraisons</a>
                <?php elseif ($userRole === 'admin'): ?>
                <a href="admin.php" class="text-white hover:text-gray-200 px-3 py-2 rounded-md text-sm font-medium"><i class="fa fa-tachometer-alt"></i> Tableau de bord</a>
                <a href="admin_vendors.php" class="text-white hover:text-gray-200 px-3 py-2 rounded-md text-sm font-medium"><i class="fa fa-users"></i> Gestion des vendeurs</a>
                <?php elseif ($userRole === 'client'): ?>
                <a href="cart.php" class="text-white hover:text-gray-200 px-3 py-2 rounded-md text-sm font-medium"><i class="fa fa-shopping-cart"></i> Panier</a>
                <a href="orders.php" class="text-white hover:text-gray-200 px-3 py-2 rounded-md text-sm font-medium"><i class="fa fa-clipboard-list"></i> Mes commandes</a>
                <?php endif; ?>
            </div>
                <?php 
                if ($userEmail) {
                    ?>
                        <div class="flex items-center space-x-2">
                <a href="logout.php" class="text-white hover:text-gray-200 px-3 py-2 rounded-md text-sm font-medium">Déconnexion</a>
            </div>
                    <?php
                } else {
                    ?>
                    <div class="flex items-center space-x-2">
                        <a href="login.php" class="text-white hover:text-gray-200 px-3 py-2 rounded-md text-sm font-medium">Connexion</a>
                        <a href="register.php" class="text-white hover:text-gray-200 px-3 py-2 rounded-md text-sm font-medium">Inscription</a>
                    </div>
                    <?php
                }
                ?>
                
          
            <div class="md:hidden">
                <button onclick="toggleMobileMenu()" class="text-white">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
            </div>
        </div>
    </div>
    <div id="mobileMenu" class="hidden md:hidden bg-green-700">
        <div class="px-2 pt-2 pb-3 space-y-1">
            <a href="index.php" class="text-white block px-3 py-2 rounded-md text-base font-medium">Accueil</a>
            <a href="products.php" class="text-white block px-3 py-2 rounded-md text-base font-medium">Produits</a>
            <?php if ($userRole === 'vendeur'): ?>
            <a href="sell.php" class="text-white block px-3 py-2 rounded-md text-base font-medium">Vendre</a>
            <a href="history.php" class="text-white block px-3 py-2 rounded-md text-base font-medium">Historique</a>
            <a href="cart.php" class="text-white block px-3 py-2 rounded-md text-base font-medium">Panier</a>
            <a href="vendor_orders.php" class="text-white block px-3 py-2 rounded-md text-base font-medium">Mes commandes</a>
            <a href="vendor_deliveries.php" class="text-white block px-3 py-2 rounded-md text-base font-medium">Mes livraisons</a>
            <?php elseif ($userRole === 'admin'): ?>
            <a href="admin.php" class="text-white block px-3 py-2 rounded-md text-base font-medium">Tableau de bord</a>
            <?php elseif ($userRole === 'client'): ?>
            <a href="cart.php" class="text-white block px-3 py-2 rounded-md text-base font-medium">Panier</a>
            <a href="orders.php" class="text-white block px-3 py-2 rounded-md text-base font-medium">Mes commandes</a>
            <?php else: ?>
            <a href="login.php" class="text-white block px-3 py-2 rounded-md text-base font-medium">Connexion</a>
            <a href="register.php" class="text-white block px-3 py-2 rounded-md text-base font-medium">Inscription</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<script>
    function toggleMobileMenu() {
        const menu = document.getElementById('mobileMenu');
        menu.classList.toggle('hidden');
    }
</script>
