# AGENTS.md · Contexto para asistentes de IA

Este fichero lo leen los asistentes de IA (Claude Code, Copilot, Codex y similares) al abrir el repositorio. Resume lo que necesitan saber para trabajar en él sin romper nada.

## Qué es

Pokédex web en **PHP 8.3 + MySQL 8.4**, desplegada con **Docker Compose**. Práctica PI-1 (2º ASIR): documentación como código y gestión del conocimiento.

## Mapa del repositorio

| Ruta | Contenido |
|---|---|
| `app/` | Código PHP. `pokedex.php` es la aplicación; `config.php` lee la configuración de variables de entorno |
| `db/` | Volcado SQL y script que crea el usuario de solo lectura |
| `docker-compose*.yml` | Básico (puerto 8080), Caddy con HTTPS, o detrás de Nginx Proxy Manager |
| `docs/` | Documentación por roles: usuario, administrador, desarrollador |
| `knowledge-base/` | BookStack (wiki) y bóveda de Obsidian (ADR, incidencias, actas) |
| `tests/smoke.sh` | 12 comprobaciones tras desplegar |
| `ai/` | Integración con IA: configuraciones MCP de ejemplo y scripts |

## Comandos

```bash
docker compose up -d --build          # arrancar
./tests/smoke.sh                      # probar (o pasar la URL pública)
docker compose logs -f web            # ver logs
```

## Reglas

- **No escribas secretos** en ningún fichero versionado. Las contraseñas van en `.env` (ignorado); en el repositorio solo existe `.env.example`.
- La web usa un usuario de base de datos **solo con SELECT** (ADR-0003). No añadas consultas que escriban.
- Toda consulta SQL que use datos de la petición va con **PDO y sentencias preparadas** (`prepare` + `execute`).
- Si cambias el comportamiento, actualiza el `.md` correspondiente de `docs/` en el mismo commit.
- Los diagramas se escriben en **Mermaid** dentro del Markdown, no como imágenes.
- Las decisiones técnicas nuevas se registran como ADR en `knowledge-base/obsidian-vault/03 Decisiones (ADR)/` usando la plantilla.
- Mensajes de commit en español, con prefijo: `docs:`, `fix:`, `feat:`.
