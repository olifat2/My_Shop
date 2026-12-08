# Documentation MyShop 2.0

Cette documentation accompagne le développement de MyShop 2.0. Elle distingue la vision du produit, les besoins fonctionnels, l'architecture technique, la conception des données, les décisions d'architecture et les règles de développement.

## Parcours de lecture

1. [Vision du projet](project/vision.md)
2. [Glossaire](project/glossary.md)
3. [Vue d'ensemble du système](architecture/system-overview.md)
4. [Présentation du catalogue](requirements/catalogue/catalogue-overview.md)
5. [Conception technique du catalogue](requirements/catalogue/catalogue-technical-design.md)
6. [Configuration du domaine capillaire](requirements/catalogue/domains/haircare.md)
7. [État de la conception de la base de données](database/README.md)
8. [Décisions d'architecture](decisions/)
9. [Règles de développement](development/README.md)

## Statut des documents

Les documents portent un statut :

- **Validé** : décision métier ou technique retenue pour le périmètre courant.
- **Proposé** : solution recommandée, à confirmer lors de la conception détaillée.
- **À préciser** : information qui nécessite un arbitrage ou une vérification métier.
- **Reporté** : fonctionnalité volontairement exclue de la version en cours.

La conception du catalogue est validée comme base de travail pour le schéma relationnel. Les détails physiques des tables, types SQL, index, contraintes composites et stratégies de stockage des attributs restent à finaliser dans le document de conception de la base.

## Règles de maintenance

- Toute modification importante du périmètre fonctionnel doit mettre à jour les exigences correspondantes.
- Toute décision architecturale structurante doit être documentée dans `decisions/` sous forme d'ADR.
- Les diagrammes et dictionnaires de données doivent rester cohérents avec les migrations Laravel réellement appliquées.
- Une fonctionnalité non implémentée ne doit pas être présentée comme disponible.
- Les configurations métier du système ne doivent pas être confondues avec les catégories effectivement adoptées par une boutique.
