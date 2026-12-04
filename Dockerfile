# AmanYa - PHP 8.3 + Apache. Cocok untuk Railway, Render, Fly.io, VPS, dll.
FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
 && a2enmod headers \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Izinkan .htaccess (dipakai untuk menyembunyikan folder includes dan berkas .sql) + pengaturan PHP sesuai kode
COPY docker/amanya.conf /etc/apache2/conf-available/amanya.conf
COPY docker/amanya.ini  /usr/local/etc/php/conf.d/amanya.ini
RUN a2enconf amanya

COPY . /var/www/html/
# Salinan foto bawaan: dipakai entrypoint untuk mengisi Volume kosong (lihat PANDUAN-HOSTING.md)
RUN cp -a /var/www/html/assets/img /opt/img-bawaan \
 && rm -f /var/www/html/*.sql /var/www/html/Dockerfile \
 && chown -R www-data:www-data /var/www/html

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh
ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
