# Vue d'ensemble de l'architecture MyShop 2.0

- **Statut :** Architecture générale retenue ; détails d'intégration à préciser

## 1. Composants

- **myShop Manager** : interface de gestion mobile-first, prévue sous forme de PWA.
- **Backend Laravel** : API et logique métier centralisées.
- **PostgreSQL** : base de données principale.
- **Stockage de fichiers** : photographies et autres médias produits.
- **myShop Online** : plateforme existante, dont la future intégration utilisera le catalogue partagé après définition des règles de publication et de synchronisation.

## 2. Communication initiale

Pour le premier environnement de test, le backend Laravel est hébergé sur un ordinateur Ubuntu et le téléphone Android de la gérante accède à l'interface depuis le même réseau Wi-Fi.

Le frontend ne se connecte jamais directement à PostgreSQL. Toute lecture ou modification passe par l'API Laravel, qui applique les validations et les autorisations.

```mermaid
flowchart LR
    Phone[Smartphone Android] --> PWA[myShop Manager - PWA]
    PWA -->|HTTP / HTTPS sur Wi-Fi local| API[API Laravel]
    API --> Logic[Services et règles métier]
    Logic --> DB[(PostgreSQL)]
    Logic --> Storage[Stockage des images]
    Online[myShop Online - évolution future] -.-> API
```

## 3. Organisation logicielle

L'orientation retenue est un monolithe modulaire Laravel : un backend commun, structuré par responsabilités métier. Les domaines d'activité sont des configurations métier contrôlées et non des applications indépendantes.

## 4. Sécurité et isolation

- Les utilisateurs accèdent aux boutiques auxquelles ils sont associés.
- Les requêtes métier doivent être limitées au contexte de la boutique autorisée.
- Les opérations sensibles sont validées côté serveur.
- Les fichiers envoyés sont contrôlés et stockés via les mécanismes Laravel.
- Les secrets d'environnement ne sont jamais versionnés.

## 5. Éléments différés

La synchronisation avec myShop Online, la gestion multi-sites physiques, le mode hors ligne complet, les ventes et la gestion de stock ne sont pas définis ici. Ils feront l'objet de conceptions spécifiques avant implémentation.
