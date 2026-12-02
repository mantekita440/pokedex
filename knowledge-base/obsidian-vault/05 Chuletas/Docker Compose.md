---
tags: [chuleta, docker]
---
# Chuleta · Docker Compose

| Para… | Comando |
|---|---|
| Levantar (y reconstruir si cambió algo) | `docker compose up -d --build` |
| Estado y salud | `docker compose ps` |
| Logs en directo de un servicio | `docker compose logs -f db` |
| Entrar en un contenedor | `docker compose exec web bash` |
| Parar / arrancar | `docker compose stop` / `docker compose start` |
| Borrar contenedores (conserva datos) | `docker compose down` |
| Borrar **también** volúmenes | `docker compose down -v` |
| Ver la configuración final con `.env` aplicado | `docker compose config` |
| Actualizar imágenes | `docker compose pull && docker compose up -d` |
| Espacio en disco de Docker | `docker system df` |

> [!warning]
> Los scripts de `/docker-entrypoint-initdb.d` solo se ejecutan con el volumen **vacío**. Ver [[INC-002 Access denied tras cambiar DB_PASSWORD]].

## Relacionado

- [[ADR-0001 Docker Compose en lugar de XAMPP]]
- [[INC-001 BookStack no arranca sin APP_KEY]]
- [[INC-002 Access denied tras cambiar DB_PASSWORD]]
