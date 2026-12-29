# Consulter le contenu d'une version de domaine métier

La commande `myshop:domain:version:inspect` affiche le contenu détaillé d'une version, qu'elle soit en brouillon, publiée ou dépréciée.

```bash
php artisan myshop:domain:version:inspect haircare 1.1.0
```

Le rapport contient :

1. Les informations du domaine et de la version (état, publication, défaut, dépréciation).
2. Les catégories avec leurs identifiants, parents, codes, noms, états actif/sélectionnable et ordre.
3. Les caractéristiques avec leurs identifiants, codes, noms, types, unités, options et états actifs.
4. Les associations avec les identifiants de catégorie/caractéristique, leur portée (`product` ou `variant`), leur caractère obligatoire et leur ordre.

Les éléments inactifs sont également affichés : le rapport vise à restituer l'intégralité du contenu enregistré, pas seulement ce qui est proposé aux utilisateurs.

La commande est strictement en lecture seule. Elle ne crée, ne modifie et ne supprime aucun élément.

Pour une version publiée ou dépréciée, le rapport rappelle qu'elle est en consultation uniquement. Pour un brouillon, il rappelle que les services de gestion existants peuvent être utilisés pour les modifications.
