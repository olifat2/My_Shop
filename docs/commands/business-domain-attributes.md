# Gestion des caractéristiques des domaines métier

Toutes les commandes ci-dessous ciblent une version précise d'un domaine. Les commandes de création, modification et désactivation refusent toute version qui n'est pas en brouillon.

## Lister les caractéristiques

```bash
php artisan myshop:domain:attributes haircare 1.1.0
```

La liste présente l'identifiant, le code, le nom, le type, l'unité, les options, l'état actif/inactif, le nombre d'associations et les catégories associées. Elle affiche aussi le nombre de caractéristiques sans association.

## Types disponibles

- `text` : texte libre.
- `integer` : nombre entier.
- `decimal` : nombre décimal.
- `boolean` : oui/non.
- `single_select` : choix unique ; une liste JSON d'options est obligatoire.
- `multi_select` : choix multiple ; une liste JSON d'options est obligatoire.
- `measurement` : mesure numérique ; une unité est obligatoire avec `--unit`.

Les options d'une liste doivent être un tableau JSON de couples `value` / `label` :

```json
[
  {"value":"straight","label":"Lisse"},
  {"value":"curly","label":"Bouclé"}
]
```

## Créer une caractéristique

Texte :

```bash
php artisan myshop:domain:attribute:create haircare 1.1.0 hair_origin "Origine des cheveux" text --description="Pays ou région d'origine" --yes
```

Mesure :

```bash
php artisan myshop:domain:attribute:create haircare 1.1.0 hair_length "Longueur" measurement --unit=cm --yes
```

Choix unique ou multiple :

```bash
php artisan myshop:domain:attribute:create haircare 1.1.0 hair_texture "Texture" single_select --options='[{"value":"straight","label":"Lisse"},{"value":"curly","label":"Bouclé"}]' --yes
```

Ajouter `--inactive` pour créer la caractéristique inactive.

## Modifier une caractéristique

```bash
php artisan myshop:domain:attribute:update haircare 1.1.0 42 --name="Nouvelle appellation" --description="Description mise à jour" --yes
```

Changer le type nécessite de garder une configuration valide :

- Passer à `measurement` nécessite `--unit=cm` (ou l'unité souhaitée).
- Quitter le type `measurement` nécessite `--clear-unit`.
- Passer d'un type de choix à un type non-choix nécessite `--clear-options`.
- Passer à `single_select` ou `multi_select` nécessite `--options='[...]'`.

Exemple pour transformer un choix en texte :

```bash
php artisan myshop:domain:attribute:update haircare 1.1.0 42 --type=text --clear-options --yes
```

Exemple pour modifier les options :

```bash
php artisan myshop:domain:attribute:update haircare 1.1.0 42 --options='[{"value":"wavy","label":"Ondulé"},{"value":"coily","label":"Crépu"}]' --yes
```

Options disponibles : `--code`, `--name`, `--description`, `--clear-description`, `--type`, `--unit`, `--clear-unit`, `--options`, `--clear-options`, `--active`, `--inactive`, `--yes`.

## Désactiver une caractéristique

```bash
php artisan myshop:domain:attribute:deactivate haircare 1.1.0 42 --yes
```

La caractéristique n'est pas supprimée. Ses associations restent conservées pour préserver l'historique ; une caractéristique inactive ne doit plus être proposée dans les formulaires.

## Sécurité

- Les commandes de modification refusent les versions publiées et dépréciées.
- Le service `SaveDraftAttributeTemplate` exécute les écritures dans une transaction et verrouille la version brouillon.
- Les codes doivent rester uniques dans une version.
- Les unités sont autorisées uniquement pour `measurement`.
- Les options sont autorisées uniquement pour `single_select` et `multi_select` et chaque option doit posséder un `value` et un `label` non vides et uniques.
