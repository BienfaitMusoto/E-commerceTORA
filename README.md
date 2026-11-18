# E-commerce TORA

E-commerce platform built with PHP and MySQL.

## Description
TORA is a full-featured e-commerce platform that allows users to buy and sell products online. It includes user authentication, product management, shopping cart, order processing, and payment management.

## Features
- User registration and login
- Product listing and detail views
- Shopping cart functionality
- Order management
- Payment processing
- Admin dashboard for managing users, products, orders, and payments
- Vendor dashboards for managing their products and orders
- Delivery management

## Déploiement sur Render

Le dépôt inclut un `Dockerfile` PHP/Apache et un `render.yaml` pour créer le service web. L'application a également besoin d'un serveur MySQL accessible depuis Render; Render ne crée pas cette base automatiquement. Utilisez un fournisseur MySQL externe, créez une base `tora_db`, puis importez-y `tora_db.sql`.

1. Poussez ce dépôt sur GitHub/GitLab et créez un Blueprint Render depuis ce dépôt (`New` → `Blueprint`).
2. Dans les variables d'environnement du service, renseignez `DB_HOST`, `DB_USER` et `DB_PASSWORD` avec les accès fournis par votre hébergeur MySQL. `DB_NAME` vaut `tora_db` et `DB_PORT` vaut `3306` par défaut.
3. Déployez le service. Le disque persistant Render conserve les images ajoutées dans `uploads/` entre les redéploiements; le blueprint demande un plan Starter et un disque de 1 Go.
4. Après le premier déploiement et l'import SQL, connectez-vous avec le compte initial `admin` / `admin` et changez immédiatement ce mot de passe.

Les identifiants de base sont lus depuis l'environnement dans `backend.php`; ne les inscrivez pas dans le dépôt. La base doit autoriser les connexions réseau depuis Render. Les images déjà présentes dans `uploads/` sont incluses à la construction initiale; copiez-les aussi sur le disque Render si elles doivent être conservées.

