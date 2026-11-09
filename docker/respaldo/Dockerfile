FROM debian:trixie-slim

# SSH y rsync reciben los respaldos; cron corre cada noche la limpieza y la verificación del repositorio
# la hora de Montevideo va en /etc/localtime porque las tareas de cron no heredan la variable TZ del contenedor
# las claves de host que genera el paquete se borran: las propias se crean al arrancar, en un volumen
RUN apt-get update \
    && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends openssh-server rsync cron tzdata \
    && rm -rf /var/lib/apt/lists/* /etc/ssh/ssh_host_* \
    && ln -sf /usr/share/zoneinfo/America/Montevideo /etc/localtime \
    && echo America/Montevideo > /etc/timezone \
    && sed -i '/pam_loginuid/s/required/optional/' /etc/pam.d/cron /etc/pam.d/sshd

# lo mismo que "Preparar este equipo como servidor de respaldo" de grum-admin: el usuario respaldo, sin contraseña, dueño del repositorio
RUN useradd -m -s /bin/bash -c "Receptor de respaldos GRUM" respaldo \
    && usermod -L respaldo \
    && install -d -m 750 -o respaldo -g respaldo /srv/respaldos \
    && install -d -m 700 -o respaldo -g respaldo /home/respaldo/.ssh \
    && install -m 600 -o respaldo -g respaldo /dev/null /home/respaldo/.ssh/authorized_keys \
    && install -d -m 700 /etc/ssh/claves

COPY grum-admin/ /opt/grum-admin/
COPY docker/respaldo/sshd.conf /etc/ssh/sshd_config.d/50-grum.conf
COPY docker/respaldo/iniciar.sh /usr/local/bin/iniciar.sh

# el mismo script de los otros servidores, con el rol respaldo y su tarea diaria de las 02:30
RUN sed -i 's/^SERVIDOR_ROL=.*/SERVIDOR_ROL="respaldo"/' /opt/grum-admin/config/grum.conf \
    && chmod 750 /opt/grum-admin/admin_servidor.sh /opt/grum-admin/modulos/*.sh /usr/local/bin/iniciar.sh \
    && printf 'SHELL=/bin/bash\nPATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin\n30 2 * * * root /opt/grum-admin/admin_servidor.sh --respaldo-auto >> /var/log/grum/respaldo_auto.log 2>&1\n' > /etc/cron.d/grum-respaldos

CMD ["/usr/local/bin/iniciar.sh"]
