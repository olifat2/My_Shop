# ADR-0002 — Backend Laravel organisé en monolithe modulaire

- **Statut :** Acceptée comme orientation initiale
- **Date :** 2026-12-08

## Contexte

MyShop doit proposer plusieurs interfaces et domaines métier sans multiplier prématurément les applications et services à déployer.

## Décision

Le backend reste une application Laravel centrale, exposant une API REST et organisée en modules métier cohérents. Les espaces métier sont des configurations spécialisées du noyau commun, pas des microservices distincts.

## Conséquences

- Une seule logique métier centrale contrôle les règles et les autorisations.
- Les interfaces mobiles et web passent par l'API.
- Les frontières entre modules doivent rester explicites.
- Une séparation en services indépendants ne sera envisagée que si des besoins réels la justifient.
