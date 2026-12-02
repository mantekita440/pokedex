---
tags: [gestion]
owner: "@TU_NOMBRE"
actualizado: 2026-12-02
---
# Roadmap

```mermaid
gantt
    title PI-1 · Documentación y gestión del conocimiento
    dateFormat YYYY-MM-DD
    axisFormat %d/%m
    section Repositorio
    Cuenta y repositorio GitHub        :done,    r1, 2026-12-02, 1d
    Dockerizar la Pokédex              :active,  r2, 2026-12-02, 2d
    Redactar /docs con Mermaid         :         r3, after r2, 3d
    section Base de conocimiento
    Matriz de decisión                 :         k1, 2026-12-03, 2d
    Desplegar BookStack                :         k2, after k1, 1d
    Configurar Obsidian + Git          :         k3, after k1, 1d
    Volcar ADR, actas e incidencias    :         k4, after k2, 2d
    section Entrega
    Capturas e informe                 :         e1, after r3, 2d
    Revisión en clase                  :milestone, e2, after e1, 0d
```

> Ajusta las fechas a tu calendario real.

## Relacionado

- [[Objetivos y alcance]]
- [[2026-12-02 Reunión de arranque]]
- [[ADR-0004 BookStack y Obsidian como base de conocimiento]]
- [[Roles y responsabilidades]]
