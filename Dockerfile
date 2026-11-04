FROM php:8.2-apache

# pdo_mysql conecta con la base; gd y exif achican y enderezan las fotos de las incidencias
RUN apt-get update && apt-get install -y --no-install-recommends libjpeg-dev libpng-dev \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install gd exif pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

# php.ini de producción (sin errores en pantalla), con la hora de Montevideo y lugar para fotos de 10 MB y 40 megapíxeles
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'date.timezone = America/Montevideo\nupload_max_filesize = 10M\npost_max_size = 12M\nmemory_limit = 512M\n' > "$PHP_INI_DIR/conf.d/grum.ini"

# src/ es la raíz del sitio y uploads/ queda un nivel arriba, fuera del alcance del navegador, como en el proyecto
COPY src/ /var/www/html/
RUN mkdir /var/www/uploads && chown www-data:www-data /var/www/uploads
