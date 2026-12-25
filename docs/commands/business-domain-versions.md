# Commande de consultation des versions métier

La commande `myshop:domain:versions` affiche les versions enregistrées pour tous les domaines métier.

```bash
php artisan myshop:domain:versions
```

Pour consulter un seul domaine :

```bash
php artisan myshop:domain:versions haircare
```

La liste affiche le domaine, son état actif/inactif, le numéro et le statut de chaque version, la version par défaut, les dates de publication et de dépréciation, le motif de dépréciation lorsqu'il existe, ainsi que le nombre de boutiques rattachées.

Les statuts sont : `Brouillon`, `Publiée` et `Dépréciée`. La propriété « par défaut » est indépendante du statut : seule une version publiée d'un domaine actif peut être la version par défaut.

La commande est en lecture seule. Elle complète les commandes existantes :

- `myshop:domain:version:create` : créer un brouillon à partir d'une version publiée ;
- `myshop:domain:publish` : valider et publier un brouillon ;
- `myshop:domain:set-default` : choisir la version par défaut des nouvelles boutiques ;
- `myshop:domain:deprecate` : déprécier une version publiée non utilisée par défaut.

L'ordre d'affichage suit l'ordre de création des versions au sein de chaque domaine.
