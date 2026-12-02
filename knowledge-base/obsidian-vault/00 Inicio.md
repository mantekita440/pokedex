---
tags: [moc]
owner: "@TU_NOMBRE"
---
# 🗂️ Bitácora del proyecto Pokédex

Cuaderno de bitácora oficial del proyecto. Aquí se registra lo que **no** cabe en el repositorio: por qué se decidió algo, qué falló y cómo se arregló, y qué se acordó en cada reunión.

> [!info] Regla de oro
> La documentación técnica *de la versión actual* (arquitectura, despliegue, API, manual) vive en el repositorio, carpeta `/docs`. Esta bóveda **enlaza** a ella, nunca la copia.
> Repositorio: https://github.com/mantekita440/pokedex

## Mapa de la bóveda

```mermaid
flowchart LR
    I((Inicio)) --> G[01 Gestión]
    I --> A[02 Actas]
    I --> D[03 Decisiones ADR]
    I --> N[04 Incidencias]
    I --> C[05 Chuletas]
    A -- "se decide en" --> D
    N -- "puede originar" --> D
```

## Gestión
- [[Objetivos y alcance]]
- [[Roles y responsabilidades]]
- [[Roadmap]]

## Actas de reuniones
- [[2026-12-02 Reunión de arranque]]

## Decisiones de arquitectura (ADR)
| ADR | Decisión | Estado |
|---|---|---|
| [[ADR-0001 Docker Compose en lugar de XAMPP]] | Contenedores en vez de LAMP instalado | Aceptada |
| [[ADR-0002 MySQL 8.4 LTS]] | Motor y versión de base de datos | Aceptada |
| [[ADR-0003 Usuario de solo lectura para la web]] | Mínimo privilegio en la BD | Aceptada |
| [[ADR-0004 BookStack y Obsidian como base de conocimiento]] | Herramientas de documentación | Aceptada |

## Incidencias
| ID | Resumen | Estado |
|---|---|---|
| [[INC-001 BookStack no arranca sin APP_KEY]] | El contenedor se queda parado al iniciar | Resuelta |
| [[INC-002 Access denied tras cambiar DB_PASSWORD]] | `db` nunca llega a *healthy* | Resuelta |

## Chuletas
- [[Docker Compose]]
- [[MySQL]]
- [[Git]]

## Cómo añadir una nota
1. `Ctrl/Cmd + N` para crear la nota en la carpeta que toque.
2. Paleta de comandos (`Ctrl/Cmd + P`) → **Plantillas: Insertar plantilla** → elige ADR, Acta o Incidencia.
3. Enlázala desde esta página.
4. Guarda en Git: paleta → **Git: Commit-and-sync**.
