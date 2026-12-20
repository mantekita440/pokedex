# Pokédex

> Enciclopedia web de los 1025 Pokémon de las generaciones 1 a 9 (PHP + MySQL), desplegada con Docker Compose y documentada con la filosofía **Docs as Code**.
> Proyecto de la práctica **PI-1. Documentación y gestión del conocimiento** · 2º CFGS ASIR · IES Politécnico Jesús Marín · curso 2026-27.

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![Apache](https://img.shields.io/badge/Apache-2.4-D22128?logo=apache&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.4_LTS-4479A1?logo=mysql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)

## Visión general

La aplicación permite consultar:

- **Listado de Pokémon** con buscador (por nombre o número, con sugerencias al escribir) y filtros por generación y tipo.
- **Ficha de cada Pokémon**: estadísticas base (barras y gráfico radar), habilidades (incluidas las ocultas), formas alternativas (megaevoluciones, formas regionales, cambios de forma…), línea evolutiva completa y modo *shiny*.
- **Habilidades**: listado, buscador y qué Pokémon tiene cada una.

Se despliega con dos contenedores:

| Servicio | Tecnología | Función |
|---|---|---|
| `web` | PHP 8.3 + Apache 2.4 | Genera las páginas y la respuesta JSON del buscador |
| `db` | MySQL 8.4 LTS | Base de datos `pokedex_db` (9 generaciones, 1025 Pokémon, 303 habilidades, 168 formas, 484 evoluciones) |

```mermaid
flowchart LR
    U([Navegador]) -->|HTTP :8080| W[web<br/>PHP 8.3 + Apache]
    W -->|PDO MySQL :3306<br/>usuario de solo lectura| D[(db<br/>MySQL 8.4)]
    U -.->|imágenes| S[(PokeAPI sprites<br/>GitHub)]
```

## Arranque rápido

Requisitos: Linux con Docker Engine y el plugin Compose ([guía completa paso a paso](docs/deployment.md)).

```bash
git clone https://github.com/mantekita440/pokedex.git
cd pokedex
cp .env.example .env               # cambia las dos contraseñas
docker compose up -d --build
docker compose ps                  # espera a que ambos estén "healthy"
./tests/smoke.sh                   # 12 comprobaciones automáticas
```

Abre `http://IP_DE_LA_VM:8080`.

## Documentación

| Documento | Para quién | Contenido |
|---|---|---|
| [docs/README.md](docs/README.md) | Todos | Índice y por dónde empezar según tu rol |
| [docs/architecture.md](docs/architecture.md) | Desarrollo, profesora | Contenedores, flujo de peticiones, arranque, modelo de datos |
| [docs/deployment.md](docs/deployment.md) | Sysadmin, nuevo miembro | Despliegue desde una VM vacía, operación y copias de seguridad |
| [docs/deployment-vps.md](docs/deployment-vps.md) | Sysadmin | Despliegue en VPS Debian 13 con dominio y HTTPS |
| [docs/deployment-vps-npm.md](docs/deployment-vps-npm.md) | Sysadmin | Despliegue detrás de Nginx Proxy Manager |
| [docs/api.md](docs/api.md) | Desarrollo, integraciones | Rutas, parámetros y respuestas JSON |
| [docs/user_manual.md](docs/user_manual.md) | Usuario final, soporte | Manual de uso con capturas y resolución de problemas |
| [knowledge-base/](knowledge-base/README.md) | Equipo | Base de conocimiento: BookStack (wiki) y Obsidian (bitácora) |
| [ai/](ai/README.md) | Todos | Integración con asistentes de IA, con y sin MCP |

## Estructura del repositorio

```text
pokedex/
├── app/                    # Código PHP
│   ├── pokedex.php         # Aplicación (todas las vistas)
│   ├── config.php          # Conexión a la BD y rutas de imágenes (lee variables de entorno)
│   └── health.php          # Comprobación de estado en JSON
├── db/                     # Scripts que MySQL ejecuta en el primer arranque
│   ├── 01-pokedex.sql      # Esquema y datos
│   └── 02-usuario-web.sh   # Usuario de solo lectura para la web
├── docker/apache-pokedex.conf
├── docs/                   # Documentación técnica (Docs as Code)
├── knowledge-base/         # BookStack (docker compose) + bóveda de Obsidian
├── ai/                     # Integración con IA: MCP de ejemplo y scripts
├── AGENTS.md · llms.txt    # Contexto para asistentes de IA
├── tests/smoke.sh          # Prueba de humo tras desplegar
├── Dockerfile
├── docker-compose.yml
├── docker-compose.https.yml  # Variante: Caddy + HTTPS (servidor sin proxy)
├── docker-compose.npm.yml    # Variante: detrás de Nginx Proxy Manager
└── .env.example            # Plantilla de variables de entorno (sin secretos)
```

## Créditos

Imágenes servidas desde el repositorio público [PokeAPI/sprites](https://github.com/PokeAPI/sprites). Pokémon y sus nombres son marcas de sus respectivos propietarios; este es un proyecto educativo sin ánimo de lucro.
