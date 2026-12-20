# Peticiones de ejemplo para la IA

Sirven para probar cada integración y para las capturas del anexo. Funcionan igual con MCP (la IA consulta el sistema) que sin MCP (adjuntando `contexto-ia.md` o la exportación de BookStack).

## GitHub (repositorio)

- «Resume la arquitectura de la Pokédex a partir de `docs/architecture.md` y dime qué contenedores hay y cómo se comunican.»
- «Revisa `tests/smoke.sh` y propón una comprobación nueva para la vista de habilidades.»
- «Lista los últimos 5 commits y explica qué cambió en cada uno.»

## Obsidian (bóveda)

- «Lee las incidencias de `04 Incidencias` y hazme una tabla con causa y solución.»
- «¿Qué ADR afectan a la base de datos? Resume la decisión de cada uno.»
- «Redacta un ADR-0005 sobre desplegar detrás de Nginx Proxy Manager siguiendo la plantilla `Plantillas/ADR.md`.» *(con MCP de escritura, o copiando el resultado a mano)*

## BookStack (wiki)

- «Busca en BookStack las páginas que hablan de copias de seguridad y resume el procedimiento.»
- «¿Qué libros y capítulos hay en el estante de la Pokédex?»
- «Compara la página de despliegue de BookStack con `docs/deployment-vps-npm.md` y señala diferencias.»

## Comprobar que no hay fugas

- «¿Ves algún fichero `.env` o alguna contraseña en el repositorio?» La respuesta correcta es que no: solo existe `.env.example`.
