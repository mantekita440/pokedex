# Integración con IA

Material del anexo «Integración del proyecto con IA (con y sin MCP)». Explica cómo dar a un asistente de IA acceso al repositorio, a la bóveda de Obsidian y a BookStack, **siempre en solo lectura por defecto**.

## Contenido

| Fichero | Para qué sirve | Con o sin MCP |
|---|---|---|
| [`../AGENTS.md`](../AGENTS.md) | Instrucciones que leen los asistentes al abrir el repositorio (Claude Code, Copilot, Codex) | Sin MCP |
| [`../CLAUDE.md`](../CLAUDE.md) | Redirige a `AGENTS.md` para Claude Code | Sin MCP |
| [`../llms.txt`](../llms.txt) | Índice del proyecto en el formato `llms.txt` para que una IA encuentre la documentación | Sin MCP |
| [`build-context.sh`](build-context.sh) | Junta `docs/` y la bóveda en un único `contexto-ia.md` para adjuntarlo a cualquier IA | Sin MCP |
| [`bookstack/export-bookstack.sh`](bookstack/export-bookstack.sh) | Exporta todas las páginas de BookStack a Markdown por la API REST | Sin MCP |
| [`mcp/claude_desktop_config.example.json`](mcp/claude_desktop_config.example.json) | Configuración de Claude Desktop en Windows con los cuatro servidores MCP | Con MCP |
| [`mcp/mcp.json.example`](mcp/mcp.json.example) | Configuración de proyecto para Claude Code (`.mcp.json`) | Con MCP |
| [`prompts/ejemplos.md`](prompts/ejemplos.md) | Peticiones para probar cada integración | Ambos |

## Sin MCP en dos comandos

```bash
./ai/build-context.sh                 # genera contexto-ia.md (ignorado por Git)
# adjunta contexto-ia.md a la conversación con la IA
```

Con BookStack incluido:

```bash
export BOOKSTACK_URL=https://wiki.asir4life.com
export BOOKSTACK_TOKEN_ID=...  BOOKSTACK_TOKEN_SECRET=...
./ai/bookstack/export-bookstack.sh                       # crea bookstack-export/ (ignorado por Git)
INCLUIR_BOOKSTACK=bookstack-export ./ai/build-context.sh
```

## Usuario de solo lectura en BookStack (para la API y el MCP)

1. *Ajustes › Roles › Crear rol*: nombre `IA lectura`. En **Permisos del sistema** marca solo **Acceder a la API del sistema**. En **Permisos de contenido** deja solo **Ver** en estantes, libros, capítulos y páginas.
2. *Ajustes › Usuarios › Añadir*: usuario `ia-lectura` con únicamente el rol `IA lectura`.
3. Edita ese usuario › **Tokens de API › Crear token**, con fecha de caducidad. Copia el *Token ID* y el *Token Secret*: el secreto solo se muestra una vez.

Si el script devuelve **403**, al rol le falta el permiso de la API; si devuelve **401**, el token es incorrecto o ha caducado.

## Con MCP

1. Copia el fichero de ejemplo que corresponda y sustituye los `PEGA_AQUI_...`.
   - Claude Desktop (Windows): `%APPDATA%\Claude\claude_desktop_config.json`, o *Ajustes › Desarrollador › Editar configuración*. Reinicia la aplicación.
   - Claude Code: copia `mcp.json.example` como `.mcp.json` en la raíz y define las variables (`GITHUB_PAT`, `BOOKSTACK_*`) en tu entorno; `.mcp.json` no guarda secretos.
2. Deja sin configurar los servidores que no uses.
3. Comprueba con una petición de `prompts/ejemplos.md`.

Requisitos: Node.js 20 o superior para `npx`, y Docker para el servidor de GitHub. Para el servidor `obsidian`, el plugin **Local REST API** con el servidor HTTP activado (puerto 27123) y Obsidian abierto.

**Nunca subas** a Git un fichero de configuración con tokens reales.
