# Vision du projet MyShop 2.0

- **Projet :** MyShop
- **Version de référence :** 2.0 en développement
- **Statut :** Validé comme orientation générale

## 1. Vision

MyShop est une plateforme de gestion commerciale destinée à des boutiques physiques. Elle doit aider les commerçants à recenser, organiser et gérer leurs produits avec une interface simple, tout en fournissant une structure de données suffisamment fiable pour évoluer vers une plateforme de vente en ligne.

La première expérience visée est une application de gestion accessible depuis un téléphone Android. Dans la première phase, le téléphone communique avec un backend Laravel hébergé sur un ordinateur du même réseau Wi-Fi.

## 2. Approche par domaines d'activité

MyShop ne cherche pas à imposer une catégorisation universelle à tous les commerces. La plateforme fournit des espaces métier préparés et maintenus par l'équipe MyShop.

Chaque espace métier comprend notamment :

- des modèles de catégories ;
- des caractéristiques normalisées ;
- des formulaires adaptés ;
- des règles de validation propres au domaine.

Le premier espace métier est **Mèches et produits capillaires**. Il sera éprouvé avec une boutique réelle avant d'étendre la solution à d'autres domaines.

La création libre d'un domaine par un commerçant est reportée. À terme, un commerçant pourra proposer un nouveau domaine, mais sa mise à disposition devra être contrôlée par MyShop.

## 3. Noyau commun

Le noyau commun doit fournir les fonctionnalités transversales :

- gestion des utilisateurs et des boutiques ;
- gestion du catalogue et des catégories ;
- gestion des photos ;
- gestion des variantes et des conditionnements ;
- contrôle des accès et traçabilité des opérations importantes.

Les espaces métier enrichissent ce noyau sans devenir des applications séparées.

## 4. Périmètre actuel

Le travail en cours porte sur le socle du catalogue : domaines, boutiques, catégories, caractéristiques, produits, variantes, compositions et images.

La gestion des stocks, des achats, des approvisionnements, des ventes, des inventaires et la synchronisation avec la boutique en ligne sont reportées à des phases ultérieures.

## 5. Principes directeurs

1. Simplicité d'utilisation pour le commerçant.
2. Données structurées et compréhensibles.
3. Catégories courtes et pertinentes.
4. Caractéristiques adaptées au type de produit.
5. Personnalisation possible, mais encadrée.
6. Isolation stricte des données entre boutiques.
7. Évolutivité sans complexité prématurée.
