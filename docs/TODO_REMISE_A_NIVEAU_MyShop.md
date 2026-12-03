# TODO canonique — Stabilisation MyShop

> Ce fichier est la seule liste de suivi retenue pour la stabilisation du projet.
> L'ancien inventaire détaillé est conservé comme historique dans `TODO_REMISE_A_NIVEAU_MyShop.HISTORIQUE.md`.

## Légende

- [ ] À faire
- [X] Effectué et vérifié

- **P0** : sécurité ou intégrité métier
- **P1** : fiabilité fonctionnelle
- **P2** : qualité et maintenabilité
- **P3** : livraison et documentation

## P0 — Intégrité des données

- [ ] **P0 — Stock** Unifier la source de vérité sur `stock_movements`.

  - Examiner `stocks`, `Stock`, `Product::stock()`, vues, contrôleurs, tableau de bord et seeder.
  - Définir la migration définitive ou temporaire de l'ancien modèle.
  - Vérifier que panier, vente, affichage et inventaire utilisent exactement le même total.
- [X] **P0 — Mouvements** Sécuriser `StockService`.

  - Calculer les ajustements dans la même transaction que le verrouillage du produit.
  - Restreindre les types autorisés : `initial`, `adjustment`, `sale`, `cancel_sale`, `return`, `loss`.
  - Refuser quantité nulle/négative incorrecte, stock négatif et ajustement sans différence.
  - Ajouter une référence/idempotence métier suffisante.
- [ ] 
- [ ] **P0 — Annulations** Rendre les transitions et annulations de commande idempotentes.

  - Définir les statuts autorisés.
  - Restaurer le stock une seule fois par commande.
  - Relier chaque mouvement `cancel_sale` à la commande et à ses lignes.
  - Tester annulation simple, répétée, retransition puis annulation, et commande multi-produits.
- [X] **P0 — Historique produit** Préserver l'historique des ventes et mouvements.

  - Désactiver ou archiver les produits historiques plutôt que les supprimer définitivement.
  - Remplacer la suppression en cascade de `stock_movements.product_id` par une clé restrictive ou un archivage.
  - Préparer une migration corrective si des données existent déjà.
- [X] **P0 — Comptes démonstration** Supprimer tous les secrets connus dans les seeders.

  - Exiger `ADMIN_EMAIL` et `ADMIN_PASSWORD` explicites pour créer un administrateur.
  - Ne pas créer de compte privilégié avec mot de passe par défaut en production.
  - Distinguer seeders de référence, démonstration et test.

## P1 — Fiabiliser les fonctionnalités

- [X] **P1 — Routes publiques** Ajouter `/`, `/produits` et le détail public de produit.
- [X] **P1 — Produits actifs** Filtrer les catalogues publics sur `actif = true`.
- [X] **P1 — Routes ressources** Limiter les ressources aux actions réellement implémentées.
- [X] **P1 — Compte administrateur** Préparer le seeding de l'utilisateur administrateur et de son profil.
- [X] **P1 — Client administratif** Implémenter la création transactionnelle d'un client depuis l'administration.
- [X] **P1 — Validation produit** Appliquer les règles conditionnelles par catégorie.

  - Valider les champs mèches/extensions et produits capillaires.
  - Valider les relations `technique_pose_id`, `effet_id` et `nature_action_id` avec `exists`.
  - Appliquer les mêmes règles à création et modification.
  - Vérifier formulaire d'édition, SKU, longueur, unités et bornes numériques.
- [X] **P1 — Commandes** Consolider la création atomique du panier.

  - Valider produit, quantité strictement positive, disponibilité et produit actif côté serveur.
  - Recalculer prix et sous-total depuis la base.
  - Garantir ensemble atomique : commande, lignes, mouvements et total.
  - Tester panier invalide, produit inactif, stock insuffisant et panier multi-produits.
- [X] **P1 — Authentification** Sécuriser les accès et l'authentification.

  - Ajouter le limitation des tentatives de connexion.
  - Vérifier visiteur, client et administrateur sur les routes sensibles.
  - Empêcher modification du rôle ou de l'identité via les formulaires.
  - Ajouter les politiques/ownership pour les profils et commandes.
  - Décider puis documenter confirmation et réinitialisation du mot de passe.
- [ ] **P1 — Seeders** Nettoyer `DatabaseSeeder`, `StatutCommandeSeeder` et `ProductDemoSeeder`.

  - Rendre les seeders répétables.
  - Éviter les doublons et les réinitialisations involontaires.
  - Aligner le comportement du seeder avec le README.
- [X] **P1 — Profil client** Compléter les informations du compte.

  - Téléphone, photo de profil, adresse de livraison et modification du mot de passe.
  - Ajouter suppression de compte si décidée dans le périmètre.
  - Corriger et étendre les vues show/edit.
- [X] **P1 — Profil administrateur** Ajouter une page de compte administrateur.

  - Informations personnelles, mot de passe et déconnexion.
  - Préparer les paramètres du magasin si plusieurs administrateurs sont envisagés.
- [X] **P1 — Catégories** Remplacer les catégories de démonstration par les catégories réelles.

  - Mèches/extensions.
  - Produits capillaires.
  - Ajouter filtrage serveur, vues adaptées et liens cohérents.
- [ ] **P1 — Parcours commande** Compléter les informations commerciales nécessaires.

  - Adresse de livraison ou retrait en boutique.
  - Paiement, confirmation, suivi et annulation.
  - Définir un état `en_attente`, `payee`, `livree`, `annulee` réellement appliqué.

## P2 — Qualité et interface

- [X] **P2 — Tableau de bord** Fiabiliser les indicateurs.

  - Limiter les commandes récentes.
  - Utiliser `stock_minimum` au lieu d'un seuil codé en dur.
  - Éliminer les N+1 lors du calcul des stocks.
  - Gérer les bases sans produits, clients ou commandes.
- [X] **P2 — Header et navigation** Adapter les actions selon visiteur, client et administrateur.

  - Ajouter une vraie recherche produit.
  - Corriger les catégories placeholder.
  - Retirer les liens vides newsletter, mentions légales, panier et contact.
- [ ] **P2 — Interface** Parcourir toutes les vues publiques, client et administrateur.

  - Vérifier boutons, formulaires, erreurs, succès, confirmations et tableau responsive.
  - Retirer les avis, badges et statistiques fictifs.
  - Vérifier le thème clair/sombre et les vues mobiles.
- [x] **P2 — Images produits** Ajouter validation, upload, stockage public et affichage avec fallback.

  - Soit validation/upload/stockage Laravel, soit placeholder unique documenté.
  - Vérifier les vues catalogue, détail et administration.
- [X] **P2 — Supprimer/archiver** Remplacer la suppression physique des produits historiques par une désactivation.
- [X] **P2 — Tests métier** Ajouter les tests produit, stock, panier, commande, annulation, profil et autorisations.
- [X] **P2 — Nettoyage** Corriger ou supprimer les contrôleurs, méthodes et tests Breeze obsolètes.

## P3 — Livraison et reproductibilité

- [X] **P3 — Tests locaux** Migrer les tests vers une base SQLite fraîche avec `RefreshDatabase`.
- [X] **P3 — Validation locale** Exécuter `composer validate`, migrations, seeders, `php artisan test`, Pint, PHPStan/Larastan et Vite.
- [X] **P3 — Installation** Vérifier `migrate:fresh --seed` sur une base fraîche.
- [X] **P3 — Données existantes** Tester la migration des anciens stocks vers `stock_movements` avec des données représentatives.
- [ ] **P3 — CI** Vérifier GitHub Actions sur un push réel avec PHP, extensions, SQLite, Composer, Node, tests, Pint et compilation Vite.
- [X] **P3 — Documentation** Aligner README, comptes seedés, licence, versions PHP/Node et état réel des fonctions.
- [ ] **P3 — Release** Faire une sauvegarde, créer un changelog, valider puis taguer une version stabilisée.

## Contrôle final

- [ ] Toutes les tâches P0 sont terminées et vérifiées.
- [ ] L'affichage du stock, les ventes et les annulations utilisent la même source.
- [ ] Les produits, mouvements et commandes historiques sont préservés.
- [ ] Aucun secret de démonstration n'est utilisable en production.
- [ ] Les migrations et seeders passent depuis une base vierge.
- [ ] Les tests, Pint, analyse statique et compilation front-end passent.
- [ ] Le README correspond exactement au dépôt publié.
- [ ] Une sauvegarde existe avant toute évolution vers PWA, API ou multi-boutiques.

## Hors périmètre immédiat

- PWA Android
- API du gestionnaire desktop/mobile
- Synchronisation hors ligne
- Multi-boutiques
- Rôles employés
- Refonte générique du modèle produit
