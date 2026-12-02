---
tags: [adr]
estado: Aceptada
fecha: 2026-12-02
owner: "@TU_NOMBRE"
---
# ADR-0001 · Docker Compose en lugar de XAMPP / LAMP instalado

## Estado
Aceptada · 2026-12-02

## Contexto
La Pokédex se desarrolló en local con XAMPP (Apache + PHP + MySQL instalados en Windows). Para la práctica hay que desplegarla en un servidor Linux de forma que **cualquiera pueda repetir el despliegue** siguiendo solo la guía.

## Decisión
Se despliega con **Docker Compose**: un contenedor `web` (imagen propia basada en `php:8.3-apache`) y un contenedor `db` (`mysql:8.4`). Toda la configuración está en `docker-compose.yml`, `Dockerfile` y `.env`.

## Alternativas consideradas
| Opción | A favor | En contra |
|---|---|---|
| LAMP instalado con `apt` | Clásico, sin capa extra | Depende de la versión de la distro; pasos manuales difíciles de repetir |
| XAMPP en Linux | Igual que en desarrollo | No pensado para producción; un único paquete monolítico |
| **Docker Compose** | Reproducible, versiones fijadas, la infraestructura queda en Git | Hay que aprender Docker; una capa más que diagnosticar |
| Kubernetes | Escalable | Desproporcionado para una app de dos contenedores |

## Consecuencias
- ✅ Despliegue en 3 comandos y documentado en `docs/deployment.md`.
- ✅ La BD se inicializa sola con el volcado (`/docker-entrypoint-initdb.d`).
- ⚠️ Los scripts de inicialización solo se ejecutan con el volumen vacío → ver [[INC-002 Access denied tras cambiar DB_PASSWORD]].
- ⚠️ Los puertos publicados por Docker no los filtra `ufw` (documentado en `deployment.md`).

## Relacionado
- [[2026-12-02 Reunión de arranque]]
- [[Docker Compose]]
