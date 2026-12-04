#!/bin/sh
set -e

# Railway dan sejenisnya memberi nomor port lewat variabel PORT.
PORT="${PORT:-80}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Jika folder foto dipasang sebagai Volume (kosong saat pertama), isi dengan foto bawaan tanpa menimpa foto yang sudah ada.
cp -an /opt/img-bawaan/. /var/www/html/assets/img/ 2>/dev/null || true
chown -R www-data:www-data /var/www/html/assets/img 2>/dev/null || true

exec docker-php-entrypoint "$@"
