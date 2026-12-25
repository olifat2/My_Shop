# Déprécier une version de domaine métier

La dépréciation retire une version publiée du parcours normal d'affectation aux nouvelles boutiques. Elle ne supprime pas la version, ses catégories ou ses caractéristiques.

## Préparer le remplacement

Pour un domaine actif, il faut :

1. Créer une nouvelle version brouillon depuis une version publiée.
2. Modifier et valider le brouillon.
3. Publier la nouvelle version et la définir par défaut.
4. Déprécier l'ancienne version non-default.

Exemple :

```bash
php artisan myshop:domain:version:create haircare 1.1.0 --from=1.0.0 --notes="Mise à jour du référentiel" --yes
# Modifier le brouillon et vérifier sa validation
php artisan myshop:domain:publish haircare 1.1.0 --default --yes
php artisan myshop:domain:deprecate haircare 1.0.0 --reason="Remplacée par la version 1.1.0" --yes
```

## Commande

```bash
php artisan myshop:domain:deprecate <domain> <version> --reason="Motif obligatoire"
```

`--yes` supprime la confirmation interactive ; il ne supprime jamais l'obligation de fournir un motif.

La commande enregistre le motif et la date de dépréciation. Le motif doit contenir au maximum 2 000 caractères.

## Protections

- Seule une version publiée peut être dépréciée.
- Le motif est obligatoire.
- Une version par défaut d'un domaine actif ne peut pas être dépréciée. Il faut d'abord publier une version de remplacement et la définir par défaut avec `myshop:domain:set-default`.
- Un domaine actif doit conserver au moins une autre version publiée. Pour retirer entièrement un domaine, désactivez le domaine avant de déprécier sa dernière version.
- Une version dépréciée ne peut pas être réactivée ni voir ses métadonnées modifiées.
- Les boutiques déjà rattachées restent sur leur version actuelle. Aucune migration de boutique n'est effectuée automatiquement.

La commande `myshop:domain:versions` affiche également la date et le motif de dépréciation.
