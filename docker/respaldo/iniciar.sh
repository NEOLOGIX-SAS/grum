#!/bin/bash

# la clave de host se genera una sola vez, en el volumen respaldo_claves
[[ -f /etc/ssh/claves/ssh_host_ed25519_key ]] || ssh-keygen -q -t ed25519 -N "" -f /etc/ssh/claves/ssh_host_ed25519_key

# sshd necesita su carpeta de separación de privilegios, que en Debian vive en /run y se borra con cada arranque
mkdir -p /run/sshd
cron
exec /usr/sbin/sshd -D -e
