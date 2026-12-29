# Gestion des catégories d'un domaine métier

Toutes les commandes ci-dessous modifient uniquement une version `draft`. Elles réutilisent `SaveDraftCategoryTemplate` et ses validations. Les catégories ne sont pas supprimées physiquement : on les désactive afin de préserver les références.

## Créer une catégorie finale sélectionnable

```bash
php artisan myshop:domain:category:create haircare 1.1.0 wigs "Perruques" perruques --assignable --sort=10 --yes
```

## Créer une famille avec une sous-catégorie

Créer d'abord la famille (non sélectionnable) :

```bash
php artisan myshop:domain:category:create haircare 1.1.0 hair-products "Produits capillaires" produits-capillaires --sort=10 --yes
```

Créer ensuite une sous-catégorie à partir de l'identifiant de la famille :

```bash
php artisan myshop:domain:category:create haircare 1.1.0 shampoos "Shampooings" shampooings --parent=ID_FAMILLE --sort=1 --yes
```

Une sous-catégorie est automatiquement rendue sélectionnable, selon la règle actuelle du modèle de catégories à deux niveaux.

Options de création : `--parent`, `--description`, `--sort`, `--assignable`, `--inactive`, `--yes`.

## Modifier une catégorie

```bash
php artisan myshop:domain:category:update haircare 1.1.0 ID_CATEGORIE --name="Nouveau nom" --slug=nouveau-slug --sort=20 --yes
```

Options disponibles :

- `--code=`, `--name=`, `--slug=`, `--description=` ;
- `--clear-description` pour effacer la description ;
- `--parent=ID` pour changer de parent ou `--make-root` pour enlever le parent ;
- `--sort=` pour l'ordre ;
- `--assignable` ou `--not-assignable` ;
- `--active` ou `--inactive` ;
- `--yes` pour confirmer sans prompt.

Au moins une modification doit être fournie. Les options contradictoires sont refusées.

## Désactiver une catégorie

```bash
php artisan myshop:domain:category:deactivate haircare 1.1.0 ID_CATEGORIE --yes
```

La catégorie reste en base et son historique est conservé. Les sous-catégories ne sont pas désactivées automatiquement ; la commande affiche un avertissement si des enfants actifs subsistent.

## Règles importantes

- Les versions publiées et dépréciées sont en lecture seule.
- Une catégorie parente ne doit pas être sélectionnable si elle possède des sous-catégories.
- Le modèle actuel accepte une hiérarchie à deux niveaux : famille et sous-catégorie finale.
- Les codes et slugs doivent être uniques dans la version concernée.
- La commande de consultation permet de retrouver les identifiants :

```bash
php artisan myshop:domain:categories haircare 1.1.0
```
