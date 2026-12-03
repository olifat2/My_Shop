# Sauvegarde avant release

## 1. Vérifier l'état du dépôt

```bash
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse app --no-progress
npm run build
composer validate
```

## 2. Sauvegarder la base SQLite

```bash
cp database/database.sqlite "database/database-backup-$(date +%Y%m%d-%H%M%S).sqlite"
```

## 3. Sauvegarder les fichiers publics

```bash
tar -czf "public-storage-backup-$(date +%Y%m%d-%H%M%S).tar.gz" storage/app/public public/build
```

## 4. Sauvegarder un dépôt MySQL/PostgreSQL

Adapter les variables du fichier `.env`, puis utiliser le client officiel du moteur de base.

Exemple MySQL :

```bash
mysqldump -u USER -p DATABASE > "database-backup-$(date +%Y%m%d-%H%M%S).sql"
```

## 5. Vérifier puis publier

Après sauvegarde :

```bash
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Créez ensuite un tag uniquement après validation complète :

```bash
git add -A
git commit -m "release: stabilisation MyShop 1.0.0"
git tag -a v1.0.0 -m "MyShop 1.0.0"
git push origin main --tags
```
