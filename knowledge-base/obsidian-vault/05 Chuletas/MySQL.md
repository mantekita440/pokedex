---
tags: [chuleta, mysql]
---
# Chuleta · MySQL en el contenedor

```bash
# Consola como root
docker compose exec db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" pokedex_db'

# Copia de seguridad comprimida
docker compose exec -T db sh -c 'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --databases pokedex_db' | gzip > backups/pokedex_$(date +%F).sql.gz
```

```sql
-- Comprobaciones rápidas
SELECT COUNT(*) FROM pokemon;                      -- 1025
SHOW GRANTS FOR 'pokedex_web'@'%';                 -- solo SELECT
SELECT nombre FROM pokemon WHERE nombre LIKE 'pika%';
```

## Relacionado

- [[ADR-0002 MySQL 8.4 LTS]]
- [[ADR-0003 Usuario de solo lectura para la web]]
- [[INC-002 Access denied tras cambiar DB_PASSWORD]]
