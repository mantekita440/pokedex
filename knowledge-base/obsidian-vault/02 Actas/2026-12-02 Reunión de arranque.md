---
tags: [acta]
fecha: 2026-12-02
asistentes: ["@TU_NOMBRE"]
owner: "@TU_NOMBRE"
---
# Acta · 2026-12-02 · Reunión de arranque

## Orden del día
1. Elegir el proyecto que se va a documentar.
2. Elegir las herramientas de la base de conocimiento.
3. Reparto de tareas y calendario.

## Acuerdos
- Se documenta la **Pokédex** (PHP + MySQL) ya existente. Motivo: es una aplicación real con base de datos relacional rica (formas, evoluciones, habilidades), suficiente para documentar arquitectura y despliegue.
- Se despliega con Docker Compose → [[ADR-0001 Docker Compose en lugar de XAMPP]].
- Base de conocimiento: **BookStack** (wiki del equipo) + **Obsidian** (bitácora) → [[ADR-0004 BookStack y Obsidian como base de conocimiento]].

## Tareas
- [x] Crear repositorio en GitHub — @TU_NOMBRE
- [ ] Dockerizar la aplicación — @TU_NOMBRE — 2026-12-04
- [ ] Redactar `/docs` — @TU_NOMBRE — 2026-12-07
- [ ] Desplegar BookStack — @TU_NOMBRE — 2026-12-06

## Próxima reunión
Revisión del despliegue (fecha por fijar).

## Relacionado

- [[ADR-0001 Docker Compose en lugar de XAMPP]]
- [[ADR-0004 BookStack y Obsidian como base de conocimiento]]
- [[Objetivos y alcance]]
- [[Roadmap]]
