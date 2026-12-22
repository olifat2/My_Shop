# Commande de consultation des versions métier

La commande `myshop:domain:versions` affiche les versions déjà enregistrées pour tous les domaines métier.

```bash
php artisan myshop:domain:versions
```

Pour ne consulter qu'un domaine, passer son code technique :

```bash
php artisan myshop:domain:versions haircare
```

La liste affiche, pour chaque version :

- le nom et le code du domaine ;
- l'état actif/inactif du domaine ;
- le numéro de version ;
- le statut de version (`Brouillon`, `Publiée` ou `Dépréciée`) ;
- si elle est la version par défaut des nouvelles boutiques ;
- sa date de publication, lorsqu'elle existe ;
- le nombre de boutiques déjà rattachées à cette version.

La commande ne modifie aucune donnée. Elle complète les commandes déjà présentes :

- `myshop:domain:version:create` pour créer un brouillon à partir d'une version publiée ;
- `myshop:domain:publish` pour valider et publier un brouillon ;
- `myshop:domain:set-default` pour changer la version par défaut des nouvelles boutiques.

L'ordre d'affichage suit l'ordre de création des versions au sein de chaque domaine.
