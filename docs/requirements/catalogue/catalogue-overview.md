# Catalogue — Présentation fonctionnelle

- **Statut :** Périmètre validé
- **Premier domaine :** Mèches et produits capillaires

## 1. Objectif

Permettre à un responsable de boutique de recenser et de décrire les produits vendus dans son commerce, depuis une interface adaptée au téléphone, avec des photos et des données structurées.

Le catalogue doit être réutilisable par plusieurs boutiques et domaines d'activité. Il constitue la base de données produit susceptible d'alimenter ultérieurement myShop Online.

## 2. Parcours général

1. Une boutique est créée et rattachée à un domaine proposé par MyShop.
2. La boutique examine les catégories suggérées pour ce domaine.
3. Elle conserve les catégories utiles, ignore celles dont elle n'a pas besoin et peut ajouter ses propres catégories.
4. Le responsable choisit une catégorie pour créer un produit.
5. Le formulaire présente les caractéristiques normalisées applicables à cette catégorie.
6. Le responsable renseigne les données, ajoute une ou plusieurs photos et définit le prix de vente.
7. S'il existe plusieurs configurations commercialisées séparément, le responsable renseigne les variantes et leurs prix.
8. Si une unité vendue contient plusieurs éléments, sa composition peut être décrite séparément.

## 3. Informations communes

Une fiche produit contient au minimum :

- désignation ;
- catégorie de la boutique ;
- description facultative ;
- marque ou libellé de marque, si connu ;
- statut de fiche ;
- une ou plusieurs photos, si disponibles.

La référence commerciale et le prix de vente sont portés par l'unité commercialisable (variante) afin de permettre des valeurs distinctes selon les déclinaisons.

La devise est déterminée par la configuration de la boutique. Le FCFA (XOF) est la devise initiale prévue pour le premier environnement.

## 4. Catégories

Les catégories officielles sont des suggestions propres au domaine. Lors de la configuration d'une boutique, elles sont copiées ou adoptées dans son espace afin que ses changements n'altèrent pas le référentiel commun.

La boutique peut ajouter une catégorie personnalisée. La création de caractéristiques personnalisées est reportée. Une catégorie personnalisée pourra éventuellement être associée à un modèle officiel pour réutiliser ses caractéristiques.

La hiérarchie initiale est limitée à deux niveaux : famille et catégorie/sous-catégorie.

## 5. Caractéristiques

Les caractéristiques sont définies par MyShop et associées aux catégories pertinentes. Elles peuvent être communes à plusieurs catégories d'un même domaine.

Une caractéristique précise notamment : son nom, son code, son type de donnée, son unité éventuelle, ses valeurs autorisées et son niveau d'application (produit ou variante).

Les valeurs doivent respecter le type défini. Les mesures sont stockées comme une valeur numérique accompagnée d'une unité, et non comme une chaîne de texte libre.

## 6. Variantes et compositions

Une variante représente une configuration vendue séparément. Elle peut posséder une référence, un prix et des caractéristiques propres.

Une composition décrit les éléments contenus dans une unité commercialisable. Les longueurs mélangées dans un seul paquet relèvent de la composition ; les longueurs vendues séparément relèvent de variantes.

Un produit sans déclinaisons visibles possède une variante principale gérée automatiquement par le système.

## 7. Photos

Un produit peut posséder plusieurs images. Une image principale peut être désignée et l'ordre d'affichage est conservé. Une image peut éventuellement être rattachée à une variante si elle illustre une déclinaison particulière.

Les fichiers sont conservés dans le stockage de l'application ; la base de données ne stocke que leur chemin et leurs métadonnées.

## 8. Statuts

Le catalogue initial utilise des statuts internes de fiche (par exemple brouillon, actif, archivé). Le statut de publication sur myShop Online sera défini séparément lorsque l'intégration sera conçue.

## 9. Hors périmètre

- Quantités disponibles et seuils de stock.
- Entrées et sorties de stock.
- Achats, approvisionnements et ventes.
- Inventaires et ajustements.
- Fournisseurs et coûts d'achat opérationnels.
- Caractéristiques personnalisées par chaque boutique.
- Création autonome de domaines d'activité.
- Synchronisation et publication en ligne.
