# PharmaSys API

API de gestion pour pharmacie fournissant des endpoints pour gérer les produits, catégories, stocks, ventes et utilisateurs.

## Prérequis

- PHP 8.2 ou supérieur
- MySQL 5.7 ou supérieur
- Composer pour la gestion des dépendances

## Installation

1. Clonez le dépôt :
   ```
   git clone https://github.com/DOUMBAJC/pharmacie-manager.git
   cd pharmacie-manager
   ```

2. Installez les dépendances :
   ```
   composer install
   ```

3. Créez un fichier .env basé sur le modèle .env.example :
   ```
   cp .env.example .env
   ```

4. Configurez votre base de données et autres paramètres dans le fichier .env.

5. Lancez les migrations pour créer les tables de la base de données :
   ```
   php calvino migrate
   ```

6. Lancez le serveur de développement :
   ```
   php -S localhost:8000 -t public
   ```

## Configuration CORS

Pour sécuriser votre API, vous devez configurer le domaine autorisé à accéder à l'API via CORS. Dans le fichier .env, définissez la variable `CORS_ALLOWED_ORIGINS` avec le domaine de votre application frontale :

```
CORS_ALLOWED_ORIGINS=http://localhost:3000
```

## Authentification

L'API utilise un système d'authentification JWT (JSON Web Token). Pour vous authentifier :

1. Appelez l'endpoint `/auth/login` avec vos identifiants.
2. Utilisez le token retourné dans le header `Authorization` pour les requêtes suivantes :
   `Authorization: Bearer YOUR_TOKEN`

### Gestion des Sessions

Le système implémente une gestion avancée des sessions utilisateur :

- **Limite de sessions** : Chaque utilisateur est limité à 3 sessions actives simultanées.
- **Déconnexion automatique** : Lorsqu'un utilisateur tente de se connecter avec une 4ème session, la session la plus ancienne est automatiquement déconnectée.
- **Gestion des sessions** : Les utilisateurs peuvent consulter et gérer leurs sessions actives.
- **Refresh token** : Système de rafraîchissement de token pour maintenir la session sans nouvelle authentification.

## Fonctionnalités

### Authentification et Gestion des Sessions
- Connexion utilisateur avec génération de token JWT
- Limitation à 3 sessions actives par utilisateur
- Déconnexion automatique de la session la plus ancienne
- Rafraîchissement de token
- Déconnexion d'une session spécifique ou de toutes les autres sessions
- Gestion du profil utilisateur
- Changement de mot de passe (normal et forcé pour mots de passe par défaut)

### Gestion des Utilisateurs (Admin)
- Listing, création, modification et suppression d'utilisateurs
- Activation/désactivation de comptes utilisateur
- Enregistrement de nouveaux utilisateurs

### Gestion des Produits
- Listing, création, modification et suppression de produits
- Tri des produits par catégorie

### Gestion des Catégories
- Listing, création, modification et suppression de catégories
- Récupération des icônes de catégories

### Gestion des Fabricants/Fournisseurs
- Listing, création, modification et suppression de fabricants

### Gestion des Clients
- Listing, création, modification et suppression de clients

### Gestion des Ventes
- Listing, création et consultation des ventes
- Récupération des transactions liées à une vente
- Génération de factures

### Notifications
- Listing des notifications
- Marquage comme lu (individuel ou global)
- Suppression de notifications (individuelle ou globale)

### Tableau de Bord
- Statistiques générales
- Graphiques de ventes (périodiques)
- Graphiques de produits
- Suivi des stocks faibles
- Ventes mensuelles
- Produits expirés
- Clients du jour
- Catégories populaires
- Ventes récentes
- Produits les plus vendus
- Livraisons récentes
- Graphiques de livraisons
- Meilleurs fabricants

## Endpoints d'API

L'API offre les endpoints suivants :

### Authentification
- `POST /auth/login` - Connexion utilisateur
- `POST /auth/logout` - Déconnexion (nécessite un token)
- `GET /auth/profile` - Informations du profil (nécessite un token)
- `PUT /auth/profile` - Mettre à jour le profil (nécessite un token)
- `POST /auth/password` - Changer le mot de passe (nécessite un token)
- `POST /auth/force-change-password` - Changer un mot de passe par défaut
- `POST /auth/refresh-token` - Rafraîchir le token d'authentification
- `GET /auth/sessions` - Lister les sessions actives de l'utilisateur
- `POST /auth/sessions/logout/{sessionId}` - Déconnecter une session spécifique
- `POST /auth/sessions/logout-others` - Déconnecter toutes les autres sessions

### Utilisateurs (Admin)
- `GET /users` - Liste des utilisateurs
- `GET /users/{id}` - Détails d'un utilisateur
- `POST /users` - Créer un utilisateur
- `PUT /users/{id}` - Mettre à jour un utilisateur
- `DELETE /users/{id}` - Supprimer un utilisateur
- `PUT /users/{id}/status` - Activer/désactiver un utilisateur
- `POST /auth/register` - Enregistrer un nouvel utilisateur

### Notifications
- `GET /notifications` - Liste des notifications
- `GET /notifications/{id}` - Détails d'une notification
- `PUT /notifications/{id}/read` - Marquer une notification comme lue
- `PUT /notifications/read-all` - Marquer toutes les notifications comme lues
- `DELETE /notifications/{id}` - Supprimer une notification
- `DELETE /notifications` - Supprimer toutes les notifications

### Produits
- `GET /products` - Liste des produits
- `GET /products/{id}/sort` - Trier les produits par catégorie
- `GET /products/{id}` - Détails d'un produit
- `POST /products` - Créer un produit
- `PUT /products/{id}` - Mettre à jour un produit
- `DELETE /products/{id}` - Supprimer un produit

### Catégories
- `GET /categories` - Liste des catégories
- `GET /categories/icons` - Liste des icônes disponibles
- `GET /categories/{id}` - Détails d'une catégorie
- `POST /categories` - Créer une catégorie
- `PUT /categories/{id}` - Mettre à jour une catégorie
- `DELETE /categories/{id}` - Supprimer une catégorie

### Fabricants
- `GET /manufacturers` - Liste des fabricants
- `GET /manufacturers/{id}` - Détails d'un fabricant
- `POST /manufacturers` - Créer un fabricant
- `PUT /manufacturers/{id}` - Mettre à jour un fabricant
- `DELETE /manufacturers/{id}` - Supprimer un fabricant

### Clients
- `GET /customers` - Liste des clients
- `GET /customers/{id}` - Détails d'un client
- `POST /customers` - Créer un client
- `PUT /customers/{id}` - Mettre à jour un client
- `DELETE /customers/{id}` - Supprimer un client

### Ventes
- `GET /sales` - Liste des ventes
- `GET /sales/{id}` - Détails d'une vente
- `POST /sales` - Créer une vente
- `GET /sales/{id}/transactions` - Transactions liées à une vente
- `GET /sales/invoice/{id}` - Générer une facture

### Tableau de bord
- `GET /dashboard/stats` - Statistiques générales
- `GET /dashboard/sales-chart` - Données pour graphique des ventes
- `GET /dashboard/products-chart` - Données pour graphique des produits
- `GET /dashboard/low-stock` - Produits en stock faible
- `GET /dashboard/monthly-sales` - Ventes mensuelles
- `GET /dashboard/expired-products` - Produits expirés
- `GET /dashboard/todays-customers` - Clients du jour
- `GET /dashboard/popular-categories` - Catégories populaires
- `GET /dashboard/recent-sales` - Ventes récentes
- `GET /dashboard/notifications` - Notifications du tableau de bord
- `GET /dashboard/top-selling-products` - Produits les plus vendus
- `GET /dashboard/sales-chart/{period}` - Graphique des ventes par période
- `GET /dashboard/recent-deliveries` - Livraisons récentes
- `GET /dashboard/deliveries-chart/{period}` - Graphique des livraisons
- `GET /dashboard/top-manufacturers` - Meilleurs fabricants

## Sécurité

Le système implémente plusieurs mesures de sécurité :

- **Authentification JWT** : Tokens d'accès sécurisés avec expiration
- **Refresh Tokens** : Système de rafraîchissement de session sécurisé
- **Limitation de sessions** : Maximum 3 sessions actives par utilisateur
- **Journalisation des activités** : Toutes les actions importantes sont enregistrées
- **Protection contre les mots de passe par défaut** : Détection et obligation de changement
- **Middlewares de sécurité** : Protection des routes sensibles par authentification et rôles

## Licence

Propriétaire - Tous droits réservés