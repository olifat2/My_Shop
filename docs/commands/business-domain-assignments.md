# Gestion des associations catégories-caractéristiques

Les commandes ciblent une version précise du domaine. La consultation est permise pour tous les statuts ; la création, la modification et le retrait sont réservés aux versions en brouillon.

## Lister les associations

```bash
php artisan myshop:domain:assignments haircare 1.1.0
```

La liste présente l'identifiant de l'association, la catégorie, la caractéristique, le type, la portée (produit ou variante), le caractère obligatoire et l'ordre d'affichage.

## Associer une caractéristique à une catégorie

```bash
php artisan myshop:domain:assignment:create haircare 1.1.0 12 35 --scope=product --yes
```

Paramètres :
- `domain` : code du domaine.
- `version` : numéro de version en brouillon.
- `category` : identifiant de la catégorie finale sélectionnable.
- `attribute` : identifiant de la caractéristique active.
- `--scope=product|variant` : niveau auquel la valeur sera portée (défaut : `product`).
- `--required` : rend la caractéristique obligatoire (défaut : facultative).
- `--optional` : explicite le caractère facultatif.
- `--sort=0` : ordre d'affichage, entier positif ou nul.
- `--yes` : confirme sans interaction.

Une caractéristique ne peut être associée qu'une seule fois à une même catégorie dans une version. La catégorie et la caractéristique doivent appartenir à la version ciblée. Les catégories parentes non sélectionnables et les éléments inactifs sont refusés.

## Modifier une association

```bash
php artisan myshop:domain:assignment:update haircare 1.1.0 78 --scope=variant --required --sort=3 --yes
```

Options disponibles :
- `--scope=product|variant`
- `--required` ou `--optional`
- `--sort=ENTIER`

Il faut fournir au moins une option de modification. Pour rendre une caractéristique facultative, utiliser `--optional`.

## Retirer une association

```bash
php artisan myshop:domain:assignment:unassign haircare 1.1.0 78 --yes
```

Le retrait supprime physiquement la ligne dans `category_attribute_templates`. La catégorie et la caractéristique restent intactes. Ce n'est pas une désactivation historique : si une conservation historique est nécessaire, il faudra faire évoluer le modèle de données avant d'adopter cette opération dans un processus d'audit.

## Règles de sécurité

- Les écritures passent par `SaveDraftCategoryAttributeAssignment`.
- Seules les versions en brouillon peuvent être modifiées.
- Une catégorie active et sélectionnable est requise.
- Une caractéristique active est requise.
- Les associations en double, les portées inconnues et les ordres négatifs sont refusés.
- Les versions publiées ou dépréciées restent immuables.
