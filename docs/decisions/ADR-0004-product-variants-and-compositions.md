# ADR-0004 — Séparer produits, variantes et compositions

- **Statut :** Acceptée comme règle métier ; implémentation détaillée à concevoir
- **Date :** 2026-12-08

## Contexte

Dans le domaine capillaire, un même modèle peut être vendu en plusieurs longueurs distinctes. D'autres paquets contiennent plusieurs lots ou plusieurs longueurs dans une seule unité vendue.

## Décision

Trois notions sont séparées :

1. **Produit** : fiche générale du modèle ou de la référence.
2. **Variante** : configuration vendue séparément, avec référence et prix potentiellement propres.
3. **Composition** : description des composants inclus dans une unité vendue.

Un produit sans déclinaisons visibles possède une variante principale créée automatiquement et masquée dans l'interface.

## Exemples

- Un modèle vendu séparément en 12'', 14'' et 16'' possède trois variantes.
- Un paquet contenant quatre lots de 44'' possède une seule variante et une composition indiquant quatre lots, chacun de 44''.
- Un paquet comprenant plusieurs longueurs possède plusieurs lignes de composition.

## Conséquences

Le futur module de stock pourra suivre l'unité réellement commercialisée (variante) sans confondre la quantité vendue et le contenu du paquet. La structure exacte des lignes de composition sera finalisée dans le schéma relationnel.
