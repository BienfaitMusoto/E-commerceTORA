<?php
session_start();
if (isset($_SESSION['user_email'])) {
    // Rediriger les utilisateurs connectés selon leur rôle
    if ($_SESSION['user_role'] === 'admin') {
        header('Location: admin.php');
    } elseif ($_SESSION['user_role'] === 'vendeur') {
        header('Location: dashboard/vendeur.php');
    } else {
        header('Location: index.php');
    }
    exit();
}

$register_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'backend.php'; // Inclure les fonctions backend ou connexion DB

$nom = trim($_POST['name']);
$email = trim($_POST['email']);
$tel = trim($_POST['phone']);
$username = trim($_POST['username']);
$password = $_POST['password'];
$role = $_POST['role'] ?? 'client'; // Default to client if not set

// Validate role input
$valid_roles = ['client', 'vendeur'];
if (!in_array($role, $valid_roles)) {
    $register_error = 'Type de compte invalide.';
} elseif (empty($nom) || empty($email) || empty($tel) || empty($username) || empty($password)) {
    $register_error = 'Veuillez remplir tous les champs.';
} else {
    $req = $pdo->prepare("SELECT idUtilisateur FROM Utilisateur WHERE username = ? OR email = ?");
    $req->execute([$username, $email]);
    if ($req->rowCount() > 0) {
        $register_error = 'Nom d\'utilisateur ou email déjà utilisé.';
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $req = $pdo->prepare("INSERT INTO Utilisateur (nom, email, tel, role, username, password) VALUES (?, ?, ?, ?, ?, ?)");
        if ($req->execute([$nom, $email, $tel, $role, $username, $hashedPassword])) {
            $userId = $pdo->lastInsertId();
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_name'] = $nom;
            $_SESSION['user_role'] = $role;

            // Si le rôle est 'client', créer également une entrée dans la table Client
            if ($role === 'client') {
                $reqClient = $pdo->prepare("INSERT INTO Client (nom, adresse, tel, email) VALUES (?, ?, ?, ?)");
                $reqClient->execute([$nom, '', $tel, $email]);
                $clientId = $pdo->lastInsertId();
                $_SESSION['client_id'] = $clientId;
            }

            header('Location: index.php');
            exit();
        } else {
            $register_error = 'Erreur lors de la création du compte.';
        }
    }
}
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Inscription - Tora</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full bg-white p-8 rounded shadow">
        <h1 class="text-2xl font-bold mb-6 text-center">Créer un compte</h1>
        <?php if ($register_error): ?>
            <div class="mb-4 text-red-600 font-semibold"><?= htmlspecialchars($register_error) ?></div>
        <?php endif; ?>
        <form method="POST" action="register.php" class="space-y-4">
            <div>
                <label for="name" class="block mb-1 font-semibold">Nom complet</label>
                <input type="text" name="name" id="name" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-green-500" />
            </div>
            <div>
                <label for="username" class="block mb-1 font-semibold">Nom d'utilisateur</label>
                <input type="text" name="username" id="username" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-green-500" />
            </div>
            <div>
                <label for="email" class="block mb-1 font-semibold">Email</label>
                <input type="email" name="email" id="email" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-green-500" />
            </div>
            <div>
                <label for="phone" class="block mb-1 font-semibold">Téléphone</label>
                <input type="tel" name="phone" id="phone" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-green-500" />
            </div>
            <div>
                <label for="role" class="block mb-1 font-semibold">Type de compte</label>
                <select name="role" id="role" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-green-500">
                    <option value="client" selected>Client</option>
                    <option value="vendeur">Vendeur</option>
                </select>
            </div>
            <div>
                <label for="password" class="block mb-1 font-semibold">Mot de passe</label>
                <input type="password" name="password" id="password" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-green-500" />
            </div>
            <button type="submit" class="w-full bg-green-600 text-white py-2 rounded hover:bg-green-700 transition">Créer le compte</button>
        </form>
        <p class="mt-4 text-center text-gray-600">
            Déjà un compte? <a href="login.php" class="text-green-600 hover:underline">Se connecter</a>
        </p>
    </div>
</body>
</html>
