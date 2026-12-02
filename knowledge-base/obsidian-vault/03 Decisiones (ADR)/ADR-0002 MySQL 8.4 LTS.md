---
tags: [adr]
estado: Aceptada
fecha: 2026-12-02
owner: "@TU_NOMBRE"
---
# ADR-0002 · MySQL 8.4 LTS como base de datos

## Estado
Aceptada · 2026-12-02

## Contexto
El volcado original indica *«Compatible con MySQL 8»* y usa `utf8mb4_unicode_ci`, `ENUM` e InnoDB con claves foráneas. Hay que elegir motor e imagen Docker.

## Decisión
Se usa la imagen oficial **`mysql:8.4`** (rama LTS de MySQL 8), fijando la versión mayor y menor.

## Alternativas consideradas
| Opción | Motivo para descartarla |
|---|---|
| `mysql:latest` | Puede saltar a una versión nueva sin avisar en un `docker compose pull` |
| MariaDB 11 | Compatible en la práctica, pero el volcado se probó con MySQL 8; se evita introducir diferencias |
| PostgreSQL | Habría que traducir el volcado y cambiar el código PHP (`LIKE`, comillas invertidas, `ENUM`) |

## Consecuencias
- ✅ El volcado se importa sin cambios.
- ✅ Versión con soporte largo.
- ⚠️ El `healthcheck` debe esperar al final de la importación (se resuelve comprobando por TCP con el usuario de la web; ver `docs/architecture.md`).

## Relacionado
- [[ADR-0003 Usuario de solo lectura para la web]]
- [[MySQL]]
