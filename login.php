<?php
session_start();
if (isset($_SESSION['user_email'])) {
    // Rediriger les utilisateurs connectés selon leur rôle
    if ($_SESSION['user_role'] === 'admin') {
        header('Location: admin.php');
    } elseif ($_SESSION['user_role'] === 'vendeur') {
        header('Location: vendor_orders.php');
    } else {
        header('Location: index.php');
    }
    exit();
}

$login_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'backend.php'; // Inclure les fonctions backend ou connexion DB

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Valider les champs
    if (empty($username) || empty($password)) {
        $login_error = 'Veuillez remplir tous les champs.';
    } else {
        // Vérifier les identifiants
        $req = $pdo->prepare("SELECT idUtilisateur, nom, email, tel, role, password, account_validated FROM Utilisateur WHERE username = ?");
        $req->execute([$username]);
        $user = $req->fetch();
        if ($user && password_verify($password, $user['password'])) {
            if ($user['role'] === 'vendeur' && !$user['account_validated']) {
                $login_error = 'Votre compte n\'a pas encore été validé par l\'administrateur.';
            } else {
                $_SESSION['user_id'] = $user['idUtilisateur'];
                $_SESSION['user_name'] = $user['nom'];
                $_SESSION['user_phone'] = $user['tel'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_email'] = $user['email']; // store actual email from DB

                // For client users, fetch client_id from Client table
                if ($user['role'] === 'client') {
                    $reqClient = $pdo->prepare("SELECT idClient FROM Client WHERE email = ?");
                    $reqClient->execute([$user['email']]);
                    $client = $reqClient->fetch();
                    if ($client) {
                        $_SESSION['client_id'] = $client['idClient'];
                    } else {
                        // Create Client entry if it doesn't exist (for users created before this fix)
                        $reqCreateClient = $pdo->prepare("INSERT INTO Client (nom, adresse, tel, email) VALUES (?, '', ?, ?)");
                        $reqCreateClient->execute([$user['nom'], $user['tel'], $user['email']]);
                        $_SESSION['client_id'] = $pdo->lastInsertId();
                    }
                }

                if ($user['role'] === 'admin') {
                    header('Location: admin.php');
                } elseif ($user['role'] === 'vendeur') {
                    header('Location: vendor_orders.php');
                } else {
                    header('Location: index.php');
                }
                exit();
            }
        } else {
            $login_error = 'Nom d\'utilisateur ou mot de passe incorrect.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Connexion - Tora</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full bg-white p-8 rounded shadow">
        <h1 class="text-2xl font-bold mb-6 text-center">Connexion</h1>
        <?php if ($login_error): ?>
            <div class="mb-4 text-red-600 font-semibold"><?= htmlspecialchars($login_error) ?></div>
        <?php endif; ?>
        <form method="POST" action="login.php" class="space-y-4">
            <div>
                <label for="username" class="block mb-1 font-semibold">Nom d'utilisateur</label>
                <input type="text" name="username" id="username" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-green-500" />
            </div>
            <div>
                <label for="password" class="block mb-1 font-semibold">Mot de passe</label>
                <input type="password" name="password" id="password" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:border-green-500" />
            </div>
            <button type="submit" class="w-full bg-green-600 text-white py-2 rounded hover:bg-green-700 transition">Se connecter</button>
        </form>
        <p class="mt-4 text-center text-gray-600">
            Pas de compte? <a href="register.php" class="text-green-600 hover:underline">S'inscrire</a>
        </p>
    </div>
</body>
</html>
