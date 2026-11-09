FROM php:8.3-apache

# pdo_mysql conecta con la base; gd y exif achican y enderezan las fotos de las incidencias
RUN apt-get update \
    && apt-get install -y --no-install-recommends libjpeg-dev libpng-dev \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install gd exif pdo_mysql \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/backend/conf/seguridad.ini docker/backend/conf/grum.ini $PHP_INI_DIR/conf.d/
COPY docker/backend/conf/seguridad.conf /etc/apache2/conf-enabled/seguridad.conf
COPY src/controlador/ /var/www/html/controlador/

# las fotos (uploads/) y los logs son carpetas de la VM; antes de arrancar se le entregan a www-data, el usuario de Apache
CMD ["sh", "-c", "mkdir -p /var/www/uploads /var/log/php && chown www-data:www-data /var/www/uploads /var/log/php && exec apache2-foreground"]
