# Administration des domaines métier

Ces commandes sont des outils d’administration du catalogue global MyShop. Les domaines restent curatés et maintenus par l’équipe MyShop.

## Lister les domaines

```bash
php artisan myshop:domains
```

## Créer un domaine

```bash
php artisan myshop:domain:create electronics "Électronique et accessoires" \
  --initial-version=1.0.0 \
  --description="Téléphones, accessoires et équipements électroniques." \
  --notes="Configuration initiale." \
  --yes
```

L’option `--initial-version` indique le numéro de la première version en brouillon. Le nom `--initial-version` est volontaire : `--version` est une option réservée par Symfony Console.

Le code technique doit être en minuscules, commencer par une lettre ou un chiffre et utiliser uniquement des lettres ASCII, chiffres et tirets (ex. `electronics`, `beauty-care`).

La création est atomique : le domaine et sa première version en brouillon sont enregistrés ensemble. Le domaine est initialement actif afin que sa première version puisse être préparée et publiée. Cela ne suffit pas à autoriser la création de boutiques : il faut d’abord publier une version valide et la définir par défaut.

## Consulter un domaine

```bash
php artisan myshop:domain:inspect electronics
```

## Modifier le nom ou la description

```bash
php artisan myshop:domain:update electronics \
  --name="Électronique, téléphonie et accessoires" \
  --description="Catalogue des produits électroniques." \
  --yes
```

Pour effacer la description :

```bash
php artisan myshop:domain:update electronics --clear-description --yes
```

Le code technique est immuable après création.

## Activer et désactiver

```bash
php artisan myshop:domain:deactivate electronics --yes
php artisan myshop:domain:activate electronics --yes
```

La désactivation empêche l’utilisation du domaine pour les nouvelles boutiques. Elle ne supprime ni les versions ni la version par défaut, et ne détache pas les boutiques déjà créées de leur version historique.
