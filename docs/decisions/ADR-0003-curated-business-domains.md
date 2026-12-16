# ADR-0003 — Domaines d'activité préparés et contrôlés par MyShop

- **Statut :** Acceptée
- **Date :** 2026-12-08

## Contexte

Les commerces n'ont pas les mêmes catégories, caractéristiques ni parcours de création de produits. Une classification entièrement universelle serait trop rigide ; une configuration entièrement libre risquerait de produire des données incohérentes.

## Décision

MyShop fournit des domaines d'activité préparés et maintenus par son équipe. Chaque domaine comprend des modèles de catégories, des caractéristiques normalisées, des formulaires et des règles adaptés. Les boutiques adoptent les catégories pertinentes et peuvent ajouter leurs propres catégories.

La création libre de domaines et les caractéristiques personnalisées par boutique sont reportées. Un mécanisme de proposition/validation de nouveaux domaines pourra être étudié plus tard.

## Conséquences

- Le premier domaine est « Mèches et produits capillaires ».
- Les modèles globaux ne sont jamais modifiés par une boutique.
- Les catégories opérationnelles appartiennent à chaque boutique.
- Les configurations métier doivent pouvoir évoluer sans écraser silencieusement les choix des boutiques.
