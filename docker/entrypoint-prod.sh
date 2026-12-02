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

php artisan storage:link
exec apache2-foreground
