# Changelog

## 1.0.0 - Stabilisation initiale

### Ajouté
- Gestion complète des produits avec SKU, prix d'achat, prix de vente, seuil d'alerte et image.
- Catalogue public, recherche et filtres par catégorie.
- Panier client, commandes et historique des mouvements de stock.
- Profils client et administrateur.
- Gestion des rôles, protections des routes et Policies.
- Tableau de bord administrateur avec indicateurs de stock.
- Workflow GitHub Actions pour les tests, le formatage, PHPStan et Vite.

### Sécurité et intégrité
- Référence publique limitée aux clients lors de l'inscription.
- Recalcul des prix côté serveur lors du passage de commande.
- Stock verrouillé dans les transactions de vente et annulation.
- Mouvements de stock idempotents avec types autorisés.
- Produits historiques désactivés plutôt que supprimés physiquement.
- Migration de compatibilité pour les stocks anciens.

### Limites déclarées
- Aucun paiement bancaire réel.
- Aucun transporteur ou fournisseur externe.
- Aucun module PWA, API desktop/mobile ou synchronisation hors ligne.
