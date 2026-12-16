# Addendum — Photos du catalogue (tranche 5)

- **Statut :** Décisions V1 validées ; implémentation à vérifier localement.
- **Référence :** `docs/database/05-product-images-schema.md`.

## Comportement retenu

Une fiche produit peut avoir plusieurs images générales. Une image peut aussi être liée à une variante précise du même produit. Les deux groupes sont indépendants : il existe au plus une image principale générale par produit et au plus une image principale par variante. En l'absence d'image principale propre à une variante, l'interface peut utiliser l'image principale générale du produit.

Les fichiers sont conservés sur le disque privé Laravel `local`. Les seules métadonnées sont stockées dans PostgreSQL. Les formats de la V1 sont JPEG, PNG et WebP, avec une limite de 10 Mio par image. Les miniatures et transformations automatiques sont reportées.

L'accès au fichier ne doit pas être servi par une URL publique directe. Le futur parcours de consultation passera par une route authentifiée qui applique la `ProductImagePolicy` avant de lire le disque privé.

Les services de la tranche 5 gèrent le téléversement, le choix de l'image principale, l'ordre d'affichage et la suppression. Ils ne créent pas encore les routes ou les interfaces d'administration.
