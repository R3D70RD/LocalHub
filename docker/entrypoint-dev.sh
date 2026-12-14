#!/bin/sh
set -eu

# Garantit que les dossiers de stockage existent et sont inscriptibles par
# Apache (www-data) même après un clone frais ou un montage de volume.
mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

# Lien relatif : fonctionne aussi bien dans le conteneur que sur l'hôte.
# Créé directement avec `ln` : `storage:link --relative` exige le paquet
# symfony/filesystem, absent des dépendances du projet.
mkdir -p public storage/app/public
ln -sfn ../storage/app/public public/storage

exec "$@"
