FROM php:8.2-fpm-alpine

# además del mirror principal de Alpine se suma otro oficial, por si la red filtra el primero (los paquetes van firmados)
RUN sed -n 's#dl-cdn.alpinelinux.org#dl-2.alpinelinux.org#p' /etc/apk/repositories >> /etc/apk/repositories

# pdo_mysql conecta con la base; gd y exif achican y enderezan las fotos de las incidencias. Lo que solo sirve para compilar se borra al final
RUN apk add --no-cache libjpeg-turbo libpng \
    && apk add --no-cache --virtual .dependencias-compilacion libjpeg-turbo-dev libpng-dev \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install gd exif pdo_mysql \
    && apk del .dependencias-compilacion

# php.ini de producción (sin errores en pantalla), con la hora de Montevideo, lugar para fotos de 10 MB y 40 megapíxeles, y errores a un archivo
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'date.timezone = America/Montevideo\nupload_max_filesize = 10M\npost_max_size = 12M\nmemory_limit = 512M\nerror_log = /var/log/php/error.log\n' > "$PHP_INI_DIR/conf.d/grum.ini"

COPY src/controlador/ /var/www/html/controlador/

# las fotos (uploads/) y los logs son carpetas del servidor; antes de arrancar se le entregan a www-data, el usuario de php-fpm
CMD ["sh", "-c", "mkdir -p /var/www/uploads /var/log/php && chown www-data:www-data /var/www/uploads /var/log/php && exec php-fpm"]
