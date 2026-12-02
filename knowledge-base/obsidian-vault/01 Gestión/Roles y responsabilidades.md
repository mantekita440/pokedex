---
tags: [gestion]
owner: "@TU_NOMBRE"
actualizado: 2026-12-02
---
# Roles y responsabilidades

> Si trabajas solo/a, todos los roles son tuyos: déjalo indicado igualmente. En un equipo real cada página crítica tiene un **dueño** (*ownership*) que la mantiene al día.

| Rol | Persona | Responsabilidades | Páginas de las que es dueño/a |
|---|---|---|---|
| Responsable de infraestructura | @TU_NOMBRE | VM, Docker, despliegue, copias de seguridad | `docs/deployment.md`, [[Docker Compose]] |
| Responsable de documentación | @TU_NOMBRE | `/docs`, diagramas, manual de usuario | `docs/architecture.md`, `docs/user_manual.md` |
| Responsable de la base de conocimiento | @TU_NOMBRE | BookStack, esta bóveda, ADR | [[00 Inicio]], ADR |

## Matriz RACI
| Tarea | Infraestructura | Documentación | Base de conocimiento |
|---|---|---|---|
| Desplegar la Pokédex | **R/A** | C | I |
| Redactar `/docs` | C | **R/A** | I |
| Desplegar BookStack | **R** | I | **A** |
| Registrar incidencias | R | R | **A** |

R = realiza · A = aprueba · C = consultado · I = informado
