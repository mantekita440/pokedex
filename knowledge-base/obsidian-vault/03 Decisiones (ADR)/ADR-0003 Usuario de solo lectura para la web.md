---
tags: [adr]
estado: Aceptada
fecha: 2026-12-02
owner: "@TU_NOMBRE"
---
# ADR-0003 · Usuario de base de datos de solo lectura para la web

## Estado
Aceptada · 2026-12-02

## Contexto
La aplicación solo **consulta** datos: no tiene formularios que escriban. El propio volcado recomienda no usar `root` desde la web.

## Decisión
La web se conecta con el usuario `pokedex_web`, creado en el primer arranque por `db/02-usuario-web.sh` con **`GRANT SELECT ON pokedex_db.*`** y nada más. `root` solo se usa para administración y copias de seguridad.

## Alternativas consideradas
- Usar `root` desde la web → descartado: una inyección SQL podría borrar la base de datos o leer otras.
- Usar `MYSQL_USER` de la imagen oficial → descartado: le concede **todos** los privilegios sobre la base de datos.

## Consecuencias
- ✅ Principio de mínimo privilegio.
- ⚠️ Las credenciales del usuario se fijan en el primer arranque; cambiarlas después requiere `ALTER USER` (ver [[INC-002 Access denied tras cambiar DB_PASSWORD]]).

## Relacionado

- [[ADR-0002 MySQL 8.4 LTS]]
- [[MySQL]]
- [[INC-002 Access denied tras cambiar DB_PASSWORD]]
- [[Roles y responsabilidades]]
