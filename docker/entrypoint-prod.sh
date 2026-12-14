#!/bin/sh
set -eu

APP_PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${APP_PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost \*:${APP_PORT}>/" /etc/apache2/sites-available/000-default.conf

# Reconstruction complète optionnelle : à utiliser une seule fois via
# RESET_DATABASE=true quand une migration précédente a laissé des tables
# partielles. Retirer la variable après le déploiement.
if [ "${RESET_DATABASE:-false}" = "true" ]; then
    echo "RESET_DATABASE=true : suppression et recréation de toutes les tables."
    php artisan migrate:fresh --force
else
    php artisan migrate --force
fi

# Données de référence indispensables : pays, régions, villes, quartiers,
# catégories et compte administrateur. Idempotent, donc rejouable à chaque
# démarrage sans créer de doublons.
php artisan db:seed --class=ReferenceSeeder --force

mkdir -p \
    storage/app/public \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Un volume persistant monté au démarrage peut être possédé par root : on
# remet les droits à Apache (www-data) avant de créer le lien public.
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

# Lien relatif vers les médias. `storage:link --relative` exige le paquet
# symfony/filesystem (absent) : on crée le lien directement.
mkdir -p public storage/app/public
ln -sfn ../storage/app/public public/storage

exec apache2-foreground
