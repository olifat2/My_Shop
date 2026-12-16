# MyShop 2.0 — Tranche 5 : images des produits et variantes

- **Document :** `05-product-images-schema.md`
- **Version de conception :** 1.0
- **Statut :** Décisions validées — implémentation préparée, validation locale à effectuer
- **SGBD :** PostgreSQL
- **Dépendances :** fondations boutiques et catalogue (tranches 1 à 4)

> Cette tranche ajoute la gestion des photographies du catalogue. Elle ne modifie pas les migrations déjà exécutées. Les éventuelles adaptations de clés étrangères seront réalisées par une nouvelle migration additive.

## 1. Objectif et périmètre

Permettre à une gérante de boutique d'ajouter plusieurs photos à une fiche produit et, lorsque cela est pertinent, d'associer certaines photos à une variante précise.

La V1 couvre :

- l'enregistrement des métadonnées en base ;
- le stockage des fichiers sur un disque Laravel ;
- l'association à un produit ou à une variante du même produit ;
- la désignation d'une image principale ;
- l'ordre d'affichage ;
- la consultation protégée, le remplacement éventuel, le changement d'image principale et la suppression ;
- l'isolation entre boutiques.

Hors périmètre : vidéos, documents, bibliothèque de médias générique, édition avancée des images, génération de miniatures, CDN, publication publique et synchronisation vers myShop Online.

## 2. Décision de modélisation proposée

Une seule table métier est créée : `product_images`.

Chaque ligne décrit un fichier image. Elle est toujours rattachée à un produit. Elle peut en plus être rattachée à une variante de ce même produit.

- `product_variant_id IS NULL` : image générale du produit.
- `product_variant_id IS NOT NULL` : image qui illustre une variante particulière.

Cette structure évite une relation polymorphique difficile à protéger avec des clés étrangères PostgreSQL et permet d'imposer les règles d'isolation au niveau de la base.

## 3. Table `product_images`

| Champ | Type PostgreSQL | Null | Défaut | Description |
|---|---|---:|---|---|
| `id` | `BIGINT` | Non | Généré | Identifiant de l'image. |
| `product_id` | `BIGINT` | Non | — | Produit auquel l'image appartient toujours. |
| `product_variant_id` | `BIGINT` | Oui | `NULL` | Variante illustrée, si l'image est spécifique à une variante du produit. |
| `store_id` | `BIGINT` | Non | — | Boutique propriétaire, répétée pour les contrôles composites et l'isolation. |
| `business_domain_version_id` | `BIGINT` | Non | — | Version du domaine métier utilisée par le produit. |
| `disk` | `VARCHAR(50)` | Non | `local` | Disque Laravel sur lequel le fichier est conservé. |
| `path` | `VARCHAR(1024)` | Non | — | Chemin relatif sur le disque, jamais une URL complète. |
| `original_filename` | `VARCHAR(255)` | Oui | `NULL` | Nom d'origine pour affichage ou téléchargement. Il n'est jamais utilisé comme chemin de stockage. |
| `mime_type` | `VARCHAR(100)` | Non | — | Type MIME vérifié côté serveur. |
| `size_bytes` | `BIGINT` | Non | — | Taille réelle du fichier en octets. |
| `width` | `INTEGER` | Oui | `NULL` | Largeur en pixels, si disponible. |
| `height` | `INTEGER` | Oui | `NULL` | Hauteur en pixels, si disponible. |
| `alt_text` | `VARCHAR(255)` | Oui | `NULL` | Description courte pour l'accessibilité. |
| `sort_order` | `INTEGER` | Non | `0` | Ordre dans son groupe d'images (produit ou variante). |
| `is_primary` | `BOOLEAN` | Non | `FALSE` | Indique l'image principale de son groupe. |
| `created_at` | `TIMESTAMPTZ` | Oui | `NULL` | Date d'ajout. |
| `updated_at` | `TIMESTAMPTZ` | Oui | `NULL` | Dernière modification. |

### 3.1 Clés étrangères et cohérence

1. `FOREIGN KEY (product_id, store_id, business_domain_version_id)` référence `products (id, store_id, business_domain_version_id)` avec `ON DELETE RESTRICT`.
2. Pour les images liées à une variante, `FOREIGN KEY (product_variant_id, product_id, store_id, business_domain_version_id)` référence `product_variants (id, product_id, store_id, business_domain_version_id)` avec `ON DELETE RESTRICT`.
3. Une nouvelle contrainte unique additive sur `product_variants (id, product_id, store_id, business_domain_version_id)` sera créée avant la FK ci-dessus, car la table possède actuellement une clé unique composite qui ne contient pas `product_id`.
4. La FK composite de variante est nullable : lorsque `product_variant_id` vaut `NULL`, l'image reste une image générale du produit.
5. `UNIQUE (disk, path)` interdit d'enregistrer deux fois le même emplacement de fichier.

Ces clés empêchent qu'une image d'une boutique référence le produit ou la variante d'une autre boutique, ou qu'une image de variante référence un autre produit.

### 3.2 Contraintes `CHECK`

- `BTRIM(disk) <> ''` et `BTRIM(path) <> ''`.
- `size_bytes > 0`.
- `sort_order >= 0`.
- `mime_type` est limité à `image/jpeg`, `image/png` et `image/webp` en V1.
- `width` et `height` sont soit tous deux `NULL`, soit tous deux strictement positifs.
- `alt_text` peut être `NULL`, mais s'il est renseigné il ne peut pas être vide après trim.

La taille maximale de téléchargement est contrôlée par le service Laravel ; la valeur de base proposée est 10 Mio (10 240 Kio). Le type MIME est également vérifié à partir du contenu réel du fichier, pas seulement de son extension ou de l'en-tête envoyé par le client.

### 3.3 Index et image principale

Index proposés :

- `(product_id, product_variant_id, sort_order, id)` pour charger les images d'un produit ou d'une variante dans l'ordre ;
- `(store_id, product_id)` pour les requêtes limitées à une boutique ;
- `(product_variant_id, sort_order, id)` pour charger efficacement les images d'une variante ;
- `UNIQUE (disk, path)` pour l'unicité du fichier stocké.

Deux index uniques partiels garantissent au plus une image principale dans chaque groupe :

```sql
CREATE UNIQUE INDEX uq_product_images_one_product_primary
    ON product_images (product_id)
    WHERE product_variant_id IS NULL AND is_primary = TRUE;

CREATE UNIQUE INDEX uq_product_images_one_variant_primary
    ON product_images (product_variant_id)
    WHERE product_variant_id IS NOT NULL AND is_primary = TRUE;
```

Il y a donc :

- au plus une image principale générale par produit ;
- au plus une image principale par variante.

Une image principale de variante ne remplace pas l'image principale générale du produit. Lorsqu'une variante n'a pas de photo principale, l'interface pourra utiliser l'image principale générale du produit comme image de repli.

L'ordre est indépendant pour le groupe général du produit et pour chaque variante. Les doublons de `sort_order` ne sont pas bloqués en base ; les lectures trient par `sort_order`, puis `id`, et le service de réorganisation normalise les positions.

## 4. Stockage des fichiers

### 4.1 Disque par défaut

Le disque `local` est proposé comme valeur initiale. Dans la configuration actuelle du projet, ce disque pointe vers `storage/app/private` et n'expose pas directement les fichiers via `public/storage`.

Le fichier est servi par une route applicative protégée par l'authentification, la Policy et l'appartenance active à la boutique. La base conserve le nom du disque et le chemin relatif pour permettre une migration future vers S3 ou un autre stockage sans changer le modèle métier.

### 4.2 Convention de chemin

Le chemin est généré côté serveur et ne reprend jamais directement le nom fourni par le téléphone. Convention proposée :

```text
stores/{store_id}/products/{product_id}/{uuid}.{extension}
```

Pour les photos de variantes, le répertoire du produit reste utilisé ; la relation en base identifie la variante exacte.

### 4.3 Formats et limites V1

- Formats acceptés : JPEG, PNG et WebP.
- Taille maximale : 10 Mio par image.
- SVG, GIF animé et formats exécutables sont refusés.
- Le serveur détermine l'extension à partir du type réellement détecté.
- Les miniatures, conversions WebP automatiques, recadrages et métadonnées EXIF avancées sont reportés.

Les téléphones qui produisent un format non accepté devront fournir une version JPEG, PNG ou WebP avant l'envoi.

## 5. Règles métier

1. Seule une gérante active de la boutique peut ajouter, consulter, réorganiser, définir comme principale ou supprimer les images de ses produits.
2. Une boutique inactive ne permet pas de modifier ses médias.
3. Les images peuvent être ajoutées aux produits `draft` ou `active`, mais pas aux produits `archived`.
4. Une image générale doit appartenir au produit visé.
5. Une image de variante doit pointer vers une variante appartenant exactement au produit indiqué.
6. Lorsqu'un premier fichier est ajouté dans un groupe sans image principale, il devient automatiquement principal.
7. Définir une nouvelle image principale retire ce statut à l'ancienne image principale du même groupe, dans une transaction.
8. Définir l'image principale d'une variante ne modifie pas celle du produit, et inversement.
9. La suppression d'une image principale promeut la première image restante du même groupe, selon `(sort_order, id)`. Si aucune image ne reste, le groupe n'a plus d'image principale.
10. La réorganisation ne peut porter que sur les images du même groupe et de la même boutique ; chaque identifiant soumis doit appartenir à ce groupe.
11. Les suppressions de fichiers et les écritures en base ne sont pas une transaction distribuée. Le service doit compenser un échec d'insertion en supprimant le fichier qui vient d'être écrit ; lors d'une suppression, une erreur de stockage doit être journalisée pour permettre un nettoyage ultérieur.
12. La suppression de l'enregistrement produit reste interdite par les règles de la tranche catalogue ; les médias ne sont pas supprimés en cascade.

## 6. Modèles, services et autorisations attendus

### Modèle

- `ProductImage` : appartient à `Product`, et appartient éventuellement à `ProductVariant`.
- `Product` : relation `images()` pour les images générales et de variantes, avec un scope/une relation distincte pour les images générales.
- `ProductVariant` : relation `images()` pour les images qui lui sont propres.

### Services

- `UploadProductImage` : valide le fichier, autorise l'opération, écrit le fichier, enregistre ses métadonnées et choisit l'image principale initiale si nécessaire.
- `SetProductImagePrimary` : déplace le statut principal au sein du groupe concerné, dans une transaction.
- `ReorderProductImages` : vérifie l'appartenance et la liste d'identifiants, puis normalise `sort_order`.
- `DeleteProductImage` : supprime l'enregistrement, retire le fichier et promeut une autre image si nécessaire ; journalise les échecs de suppression du fichier.

### Policy

`ProductImagePolicy` vérifie que le compte utilisateur est la gérante active de la boutique du produit. L'accès au fichier physique doit passer par une route contrôlée ; connaître le chemin ou l'identifiant de l'image ne suffit jamais pour obtenir le fichier.

Aucun contrôleur, écran web ou endpoint API n’est créé dans cette tranche. La route de consultation/téléchargement protégée sera ajoutée lorsque le workflow web/mobile sera construit ; il ne faut jamais exposer le chemin privé comme URL publique.

## 7. Critères d'acceptation et tests

Les tests PostgreSQL et `Storage::fake('local')` devront couvrir au minimum :

1. ajout d'une image générale à un produit ;
2. ajout d'une image liée à une variante du même produit ;
3. rejet d'une variante appartenant à un autre produit ;
4. rejet d'une image d'un produit appartenant à une autre boutique ;
5. rejet des formats non autorisés et des fichiers trop volumineux ;
6. génération d'un chemin sécurisé sans réutiliser le nom original ;
7. enregistrement correct du disque, chemin, MIME, taille et dimensions ;
8. première image automatiquement principale ;
9. unicité de l'image principale générale et par variante ;
10. promotion de l'image suivante après suppression de l'image principale ;
11. réorganisation dans le groupe concerné uniquement ;
12. refus d'accès d'un utilisateur extérieur à la boutique ;
13. refus d'ajout à un produit archivé ;
14. nettoyage du fichier si l'enregistrement en base échoue ;
15. contraintes PostgreSQL sur le couple largeur/hauteur, la taille, l'ordre et l'unicité du chemin.

Les tests utilisent exclusivement la base `myshop_v2_test`. La base de développement `myshop_v2` ne doit pas être réinitialisée.

## 8. Ordre d'implémentation proposé

1. Migration additive `2026_12_16_090000_create_product_images_table.php` : ajoute la clé unique complémentaire sur `product_variants`, puis crée `product_images` et ses contraintes.
2. Modèle `ProductImage` et relations sur `Product` et `ProductVariant`.
3. `ProductImagePolicy` et enregistrement dans `AppServiceProvider`.
4. Services de dépôt, de définition de l'image principale, de réorganisation et de suppression.
5. Tests `ProductImageFoundationTest` avec PostgreSQL et `Storage::fake`.
6. Mise à jour des documents `04-product-catalogue-schema.md`, `catalogue-technical-design.md` et `docs/database/README.md`.

## 9. Décisions validées

1. Une table `product_images` unique, liée obligatoirement à un produit et facultativement à une variante du même produit.
2. Une image principale générale par produit et une image principale distincte par variante ; l'image principale générale sert de repli lorsqu'une variante n'a pas sa propre photo.
3. Stockage privé `local` par défaut ; l'accès aux fichiers passe par une route autorisée, pas par une URL publique directe.
4. JPEG, PNG et WebP uniquement en V1, avec une limite de 10 Mio par image.
5. Pas de génération de miniatures ni de conversion/recadrage automatique dans cette tranche.
6. Pas de limite métier sur le nombre total de photos par produit dans le schéma V1 ; les limites techniques de téléversement restent configurables.

Les six décisions ci-dessus ont été validées. Le paquet d’implémentation correspondant est fourni séparément ; les migrations et les tests doivent encore être exécutés dans l’environnement local avant de clôturer cette tranche.
