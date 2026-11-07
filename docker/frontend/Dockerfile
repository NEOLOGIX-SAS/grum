FROM nginx:1.31-alpine

COPY docker/frontend/nginx.conf /etc/nginx/conf.d/default.conf
COPY src/vista/ /opt/grum/vista/

# al arrancar, copia vista/ al volumen que comparte con el backend: nginx entrega desde ahí lo estático y el backend ejecuta las páginas .php
CMD ["sh", "-c", "mkdir -p /var/www/html/vista && find /var/www/html/vista -mindepth 1 -delete && cp -a /opt/grum/vista/. /var/www/html/vista/ && exec nginx -g 'daemon off;'"]
