#!/bin/sh
# Everything that Statamic writes lives in /data, so a new image keeps the articles and the settings.
set -e
for dir in content users storage public/assets resources/addons; do
  if [ ! -d "/data/$dir" ]; then
    mkdir -p "/data/$dir"
    if [ -d "/app/$dir" ]; then cp -a "/app/$dir/." "/data/$dir/"; fi
  fi
  rm -rf "/app/$dir"
  mkdir -p "$(dirname "/app/$dir")"
  ln -s "/data/$dir" "/app/$dir"
done
# The name and the fields of the collection come with the image.
cp /app/site-defaults/articles.yaml /data/content/collections/articles.yaml
php artisan statamic:stache:clear
exec frankenphp run --config /etc/frankenphp/Caddyfile
