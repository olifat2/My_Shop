# MyShop

MyShop est une application Laravel de gestion commerciale et de vente en ligne.

## Fonctionnalités actuelles

- Produits mèches/extensions et produits capillaires
- SKU, prix d’achat, prix de vente et seuil d’alerte
- Stock journalisé par mouvements traçables
- Catalogue, recherche, filtres de catégorie et panier
- Commandes client et gestion administrative
- Profils client et administrateur
- Photos de profil et adresse de livraison client
- Politiques d’accès pour les profils et commandes

## Prérequis

- PHP 8.2+
- Extensions : mbstring, sqlite3/pdo_sqlite, dom, xml, simplexml
- Composer
- Node.js 20+
- npm

## Installation locale

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Pour créer le compte administrateur initial, renseignez avant le seed :

```dotenv
ADMIN_FIRSTNAME=Administrateur
ADMIN_LASTNAME=MyShop
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=un-mot-de-passe-fort
```

Sans `ADMIN_EMAIL` et `ADMIN_PASSWORD`, aucun administrateur n’est créé automatiquement.

Pour réinitialiser les données locales :

```bash
php artisan migrate:fresh --seed
```

## Validation

```bash
composer validate
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse app --no-progress
npm run build
```

## Comptabilité du stock

Le stock est calculé à partir de `stock_movements`. Les mouvements autorisés sont `initial`, `adjustment`, `sale`, `cancel_sale`, `return` et `loss`. Les ventes et annulations utilisent une référence métier pour éviter les doublons.

## Rôles

- `client` : catalogue, panier, profil et commandes personnelles
- `admin` : tableau de bord, produits, clients, commandes et profil administrateur

Une inscription publique crée toujours un utilisateur client. Le rôle ne peut pas être modifié depuis les formulaires publics.

## Limitations actuelles

- Aucun paiement bancaire réel
- Aucun tableau de livraison externe
- Aucun email réel configuré par défaut
- Aucun module PWA, API desktop ou synchronisation hors ligne

## Publication

Consultez [CHANGELOG.md](CHANGELOG.md) pour les changements de la version stabilisée.

Avant tout déploiement ou tag, suivez [docs/SAUVEGARDE_RELEASE.md](docs/SAUVEGARDE_RELEASE.md).

## Licence

Projet privé : licence à définir avant publication publique.
