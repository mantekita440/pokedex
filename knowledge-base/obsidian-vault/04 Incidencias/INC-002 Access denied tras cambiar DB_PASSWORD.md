---
tags: [incidencia]
estado: Resuelta
severidad: media
fecha: 2026-12-04
owner: "@TU_NOMBRE"
---
# INC-002 · Access denied tras cambiar DB_PASSWORD

## Síntoma
Después de cambiar la contraseña en `.env` y reiniciar, `db` se queda en `health: starting` y la web no arranca.

## Diagnóstico
```bash
docker compose ps          # db: unhealthy
# Repetir a mano lo que hace el healthcheck:
docker compose exec db sh -c 'mysql -h 127.0.0.1 -u"$DB_USER" -p"$DB_PASSWORD" -e "SELECT 1"'
# ERROR 1045 (28000): Access denied for user 'pokedex_web'@...
```

## Causa raíz
Los scripts de `/docker-entrypoint-initdb.d` (que crean el usuario) **solo se ejecutan cuando el volumen está vacío**. El usuario conservaba la contraseña antigua y el *healthcheck* usaba la nueva.

## Solución
Opción rápida (se pierden los datos, que se reimportan solos):
```bash
docker compose down -v && docker compose up -d
```
Opción conservadora:
```bash
docker compose exec db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "ALTER USER \"$DB_USER\"@\"%\" IDENTIFIED BY \"$DB_PASSWORD\""'
```

## Prevención
Aviso destacado en `docs/deployment.md` (paso 5) y fila en la tabla de resolución de problemas de `docs/user_manual.md`.

## Relacionado

- [[ADR-0002 MySQL 8.4 LTS]]
- [[ADR-0003 Usuario de solo lectura para la web]]
- [[MySQL]]
- [[Docker Compose]]
