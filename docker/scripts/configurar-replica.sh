#!/usr/bin/env bash

# shellcheck source=docker/scripts/comun.sh
source "$(dirname "$0")/comun.sh"

clave=$(sql_texto "${REPLICA_CLAVE:?falta REPLICA_CLAVE en .env}")

echo "1) Usuario de replicación en el primario"
sql_en mysql <<SQL
CREATE USER IF NOT EXISTS 'replicador'@'$IP_REPLICA' IDENTIFIED BY '$clave';
GRANT REPLICATION SLAVE ON *.* TO 'replicador'@'$IP_REPLICA';
SQL

echo "2) Transacciones ya hechas en el primario (la réplica las da por aplicadas)"
gtid=$(echo "SELECT @@GLOBAL.gtid_executed;" | sql_en mysql -N -s | tr -d '\n')
echo "   $gtid"

# RESET MASTER es la forma de MySQL 8.0 (en 8.4 se llama RESET BINARY LOGS AND GTIDS)
echo "3) Conectar la réplica al primario"
sql_en mysql-replica <<SQL
STOP REPLICA;
RESET MASTER;
SET GLOBAL gtid_purged = '$gtid';
CHANGE REPLICATION SOURCE TO
    SOURCE_HOST = 'mysql',
    SOURCE_PORT = 3306,
    SOURCE_USER = 'replicador',
    SOURCE_PASSWORD = '$clave',
    SOURCE_AUTO_POSITION = 1,
    SOURCE_SSL = 1;
START REPLICA;
SET PERSIST super_read_only = ON;
SQL

echo "4) Estado de la réplica"
sleep 3
echo "SHOW REPLICA STATUS\G" | sql_en mysql-replica \
    | grep -E 'Replica_IO_Running|Replica_SQL_Running|Seconds_Behind_Source|Last_.*Error:'
echo "Si Replica_IO_Running y Replica_SQL_Running dicen Yes, la réplica funciona."
