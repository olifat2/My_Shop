# MyShop

MyShop est une application Laravel de gestion commerciale et de vente en ligne pour une boutique. Elle relie une interface administrateur, un catalogue client, les commandes et un historique comptable des mouvements de stock.

## Fonctionnalités

- Catalogue de mèches/extensions et produits capillaires
- Gestion des prix d’achat, prix de vente et seuils d’alerte
- Références SKU et produits actifs/inactifs
- Stock calculé à partir de mouvements traçables
- Entrées initiales, ventes, annulations et ajustements d’inventaire
- Inscription publique réservée aux clients
- Administration des utilisateurs, produits et commandes
- Transactions atomiques pour les commandes
- Vérification du stock et recalcul du prix côté serveur
- Interface responsive en Blade/Tailwind

## Architecture comptable

Le stock n’est plus considéré comme une valeur modifiable sans historique. Chaque mouvement contient : produit, utilisateur, type, quantité, motif et référence.

Les ventes diminuent le stock. Une annulation restauré le stock une seule fois. Une modification de stock depuis l’administration crée un ajustement journalisé.

## Prérequis

- PHP 8.2 ou supérieur
- Extensions PHP : SQLite/MySQL, MBString, DOM, XML, SimpleXML, PDO
- Composer
- Node.js 20+
- npm

## Installation locale

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run build
php artisan serve
```

Avec une base SQLite :

```bash
php artisan migrate
php artisan db:seed
```

Le seeder crée également les comptes de démonstration suivants :

- Administrateur : `admin@myshop.local` / `AdminMyShop2026!`
- Client : `client@myshop.local` / `ClientMyShop2026!`

Le mot de passe administrateur peut être remplacé avec `ADMIN_PASSWORD` dans `.env`. Une valeur vide utilise le mot de passe de démonstration ci-dessus.

## Tests

```bash
php artisan test
npm run build
```

Le workflow GitHub Actions installe PHP 8.3, les extensions nécessaires, les dépendances Composer/npm et exécute les tests ainsi que la compilation Vite.

## Rôles

- `client` : catalogue, panier, commandes et profil
- `admin` : gestion des produits, commandes et clients

Le rôle administrateur ne peut pas être sélectionné lors d’une inscription publique.

## Prochaine évolution

Une application desktop/tablette pourra utiliser cette même base centrale par une API Laravel avec synchronisation hors ligne. La version desktop devra conserver les identifiants techniques, horodatages et journal de synchronisation pour éviter les doublons.

## Licence

Projet privé – licence à définir avant publication publique.
