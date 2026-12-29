# Consulter les catégories d'une version métier

La commande `myshop:domain:categories` affiche les catégories, leurs caractéristiques associées et les caractéristiques encore non associées d'une version.

```bash
php artisan myshop:domain:categories haircare 1.1.0
```

La commande présente :

- les catégories avec leur ID, parent, code, nom, slug, état actif, caractère sélectionnable et ordre ;
- les associations avec l'ID de l'association, l'ID de la catégorie, l'ID de la caractéristique, le type, le niveau d'application (`Produit` ou `Variante`), le caractère obligatoire et l'ordre ;
- les caractéristiques non associées, avec leur ID, code, type, unité, options et état actif.

La commande est strictement en lecture seule et peut consulter une version brouillon, publiée ou dépréciée. Les futures commandes de modification seront limitées aux versions en brouillon.
