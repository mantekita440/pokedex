---
tags:
  - gestion
owner: Andrés Manteca Arcas
actualizado: 2026-12-02
---
# Objetivos y alcance

## Objetivo
Desplegar una aplicación web real (la Pokédex PHP + MySQL) de forma **reproducible** y dejarla **documentada** para que cualquier persona pueda desplegarla, usarla y mantenerla sin ayuda.

## Dentro del alcance
- Contenerizar la aplicación (Docker Compose): web PHP/Apache + MySQL.
- Documentación *Docs as Code* en el repositorio (`/docs`) con diagramas Mermaid.
- Base de conocimiento del equipo: BookStack (wiki) y Obsidian (esta bitácora).

## Fuera del alcance
- Modificar la lógica de la Pokédex o añadir datos (movimientos, objetos).
- HTTPS y dominio público.

## Indicadores (KPI)
| Indicador | Objetivo | Cómo se mide |
|---|---|---|
| Tiempo de despliegue desde VM vacía siguiendo solo `deployment.md` | < 30 min | Lo prueba otra persona del grupo |
| Pruebas de humo superadas | 12/12 | `./tests/smoke.sh` |
| Decisiones relevantes con ADR | 100 % | Revisión de [[00 Inicio]] |
| Incidencias con causa y solución documentadas | 100 % | Carpeta 04 Incidencias |

## Relacionado

- [[Roadmap]]
- [[Roles y responsabilidades]]
- [[ADR-0001 Docker Compose en lugar de XAMPP]]
