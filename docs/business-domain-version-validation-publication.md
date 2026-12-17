# Validation et publication des versions de domaine

## Objectif

Une version de domaine ne devient utilisable par les nouvelles boutiques qu'après validation de sa configuration. Les seeders ne constituent pas une condition de publication.

Deux services sont disponibles :

- `ValidateBusinessDomainVersion` : contrôle une version sans la modifier et retourne un rapport.
- `PublishBusinessDomainVersion` : publie uniquement une version en brouillon qui passe les contrôles, dans une transaction.

## Critères bloquants

1. Le domaine existe, possède un code et un nom non vides, et est actif.
2. La version possède un identifiant non vide.
3. La version contient au moins une catégorie active.
4. La version contient au moins une catégorie active sélectionnable pour les produits.
5. Les catégories actives ont un code, un nom, un slug et un ordre d'affichage valide.
6. La hiérarchie active est cohérente :
   - une famille avec des sous-catégories actives n'est pas sélectionnable ;
   - une famille sans sous-catégorie active doit être sélectionnable ;
   - une sous-catégorie active doit avoir un parent actif ;
   - une sous-catégorie est sélectionnable et son parent est une famille non sélectionnable ;
   - la profondeur est limitée à deux niveaux.
7. Les caractéristiques actives ont un code, un nom et un type pris en charge.
8. Une caractéristique de type `measurement` possède une unité ; les autres types n'en possèdent pas.
9. Les types `single_select` et `multi_select` possèdent une liste d'options non vide, avec des codes et libellés non vides et des codes uniques. Les autres types ne possèdent pas de liste d'options.
10. Toute association utilisée par une catégorie active référence une caractéristique active, une catégorie sélectionnable et un niveau `product` ou `variant` valide.

## Avertissements non bloquants

Les caractéristiques personnalisées ne sont pas obligatoires pour qu'un domaine soit techniquement utilisable : les produits disposent déjà de champs communs (nom, marque, description et variantes/prix).

La validation signale donc, sans bloquer la publication :
- l'absence totale de caractéristiques personnalisées ;
- une catégorie sélectionnable sans caractéristique personnalisée active ;
- une caractéristique active qui n'est associée à aucune catégorie active.

Ces avertissements permettront à la future interface de validation d'expliquer ce qui manque sans refuser inutilement des domaines simples.

## Rapport

`ValidateBusinessDomainVersion::handle($version)` retourne un objet `BusinessDomainVersionValidationResult` :

- `isValid` : la version peut-elle être publiée ?
- `errors` : motifs bloquants ;
- `warnings` : points d'attention ;
- `counts` : nombres de catégories, caractéristiques et associations.

`toArray()` expose le même résultat dans une structure adaptée à une future réponse JSON ou à une vue Blade.

## Publication

Le service de publication :
1. verrouille le domaine et la version dans une transaction ;
2. refuse toute version qui n'est pas en brouillon ;
3. exécute la validation ;
4. interrompt l'opération si des erreurs existent ;
5. change l'ancienne version par défaut uniquement après validation ;
6. enregistre le statut `published`, la date de publication et éventuellement la valeur par défaut.

Le modèle `BusinessDomainVersion` applique également la validation lors d'une transition Eloquent directe de `draft` vers `published`. Cela évite qu'un `update()` ordinaire contourne le service. Les écritures SQL directes restent hors du cycle métier Laravel et ne constituent pas une méthode de publication prise en charge.

## Données de démonstration Haircare

Le test d'intégration réutilise les deux seeders existants uniquement comme fixture de test. Il vérifie que la configuration capillaire actuelle passe la validation : 23 catégories actives, 16 sélectionnables, 15 caractéristiques actives et 87 associations actives.

Les seeders ne sont pas appelés par les services de validation ou de publication.
