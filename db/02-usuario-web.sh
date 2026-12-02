#!/bin/bash
# Se ejecuta UNA sola vez, en el primer arranque del contenedor MySQL
# (volumen vacío), justo después de importar 01-pokedex.sql.
# Crea el usuario que usa la web, con permiso SOLO de lectura.
set -euo pipefail

mysql --protocol=socket -uroot -p"${MYSQL_ROOT_PASSWORD}" <<SQL
CREATE USER IF NOT EXISTS '${DB_USER}'@'%' IDENTIFIED BY '${DB_PASSWORD}';
GRANT SELECT ON \`pokedex_db\`.* TO '${DB_USER}'@'%';
FLUSH PRIVILEGES;
SQL

echo "Usuario de solo lectura '${DB_USER}' creado."
