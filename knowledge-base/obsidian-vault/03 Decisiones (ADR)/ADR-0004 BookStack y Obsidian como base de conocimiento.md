---
tags: [adr]
estado: Aceptada
fecha: 2026-12-02
owner: "@TU_NOMBRE"
---
# ADR-0004 · BookStack + Obsidian como base de conocimiento

## Estado
Aceptada · 2026-12-02

## Contexto
La práctica pide desplegar al menos dos herramientas de gestión del conocimiento para registrar decisiones, incidencias y reuniones. Se compararon Obsidian, BookStack, Wiki.js, Trilium, Joplin, Confluence y Notion (matriz de decisión en el informe).

## Decisión
- **BookStack** (autoalojado con Docker) como **wiki oficial del equipo**, estructurada en Estantes › Libros › Capítulos › Páginas.
- **Obsidian** como **bitácora de trabajo** en Markdown, versionada y sincronizada con Git (plugin *Git*) dentro del mismo repositorio.

## Alternativas consideradas
| Herramienta | Motivo para no elegirla |
|---|---|
| Confluence | De pago y solo en la nube de Atlassian para clientes nuevos |
| Notion | SaaS: los datos quedan en servidores de terceros |
| Wiki.js | Muy buena, pero su versión 3 es una reescritura reciente que solo admite PostgreSQL; se prefiere algo más asentado |
| Trilium / Joplin | Orientadas a notas personales; colaboración limitada |

## Consecuencias
- ✅ Las dos guardan los datos en infraestructura propia.
- ✅ Obsidian = Markdown plano → mismos ficheros en Git que el resto del proyecto.
- ⚠️ BookStack no pinta Mermaid de serie: se añade un script en la cabecera personalizada.
- ⚠️ Hay que decidir qué va en cada sitio (ver la regla de oro en [[00 Inicio]]).

## Relacionado

- [[2026-12-02 Reunión de arranque]]
- [[INC-001 BookStack no arranca sin APP_KEY]]
- [[Roles y responsabilidades]]
- [[Roadmap]]
