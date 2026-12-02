# Arquitectura

## 1. Visión general

La Pokédex es una aplicación PHP clásica (renderizado en el servidor) con una base de datos MySQL. Cada pieza corre en su propio contenedor y Docker Compose las orquesta en una única máquina virtual.

| Servicio | Imagen | Puerto interno | Publicado en la VM | Datos persistentes |
|---|---|---|---|---|
| `web` | construida desde [`Dockerfile`](../Dockerfile) (`php:8.3-apache` + `pdo_mysql`) | 80 | `8080` (variable `WEB_PORT`) | No (sin estado) |
| `db` | `mysql:8.4` (LTS) | 3306 | **No** | Volumen `pokedex_db_data` |

Solo la web está expuesta. MySQL no publica ningún puerto: únicamente es accesible desde la red interna de Docker.

## 2. Diagrama de despliegue

```mermaid
flowchart TB
    user([Navegador del usuario])
    sprites[("raw.githubusercontent.com<br/>PokeAPI/sprites")]

    subgraph vm["VM Ubuntu Server · Docker Engine"]
        subgraph net["red Docker: backend"]
            web["<b>web</b><br/>Apache 2.4 + PHP 8.3<br/>pokedex.php · health.php"]
            db[("<b>db</b><br/>MySQL 8.4<br/>pokedex_db")]
        end
        vol[/"volumen<br/>pokedex_db_data"/]
        init[/"./db (solo lectura)<br/>01-pokedex.sql<br/>02-usuario-web.sh"/]
    end

    user -- "HTTP :8080 → :80" --> web
    web -- "PDO · usuario pokedex_web<br/>(solo SELECT)" --> db
    db --- vol
    init -. primer arranque .-> db
    user -. "&lt;img src&gt; directo" .-> sprites
```

Puntos clave:

- **El servidor no descarga imágenes.** El HTML incluye la URL de PokeAPI y es el *navegador del usuario* quien las pide. Si el cliente no tiene Internet, la Pokédex funciona pero sin ilustraciones.
- **La web se conecta con un usuario de solo lectura** (`GRANT SELECT`). Aunque alguien encontrase una vulnerabilidad en el PHP, no podría modificar ni borrar datos.
- Los contenedores se encuentran por **nombre de servicio** gracias al DNS interno de Docker: la web conecta a `db:3306`.

## 3. Flujo de una petición

Ejemplo: el usuario abre la ficha de Eevee (`/?vista=ficha&n=133`).

```mermaid
sequenceDiagram
    autonumber
    actor U as Navegador
    participant A as web (Apache + PHP)
    participant M as db (MySQL)
    participant S as PokeAPI sprites

    U->>A: GET /?vista=ficha&n=133
    A->>A: DirectoryIndex → pokedex.php<br/>config.php lee DB_* del entorno
    A->>M: SELECT pokemon + generación (WHERE numero = ?)
    M-->>A: fila de Eevee
    A->>M: habilidades, formas, evoluciones, anterior/siguiente
    M-->>A: resultados
    A->>A: Construye la línea evolutiva (sube a la raíz y recorre las ramas)<br/>Genera barras y radar SVG
    A-->>U: 200 HTML
    U->>S: GET official-artwork/133.png (y sprites de la familia)
    S-->>U: imágenes PNG
    Note over U,A: Al escribir en el buscador:<br/>GET /?sugerir=texto → JSON con hasta 6 nombres
```

Todas las consultas usan **sentencias preparadas** de PDO (`?`), de modo que los parámetros de la URL nunca se concatenan en el SQL. La salida HTML pasa por `htmlspecialchars()` (función `h()`).

## 4. Primer arranque e inicialización de la base de datos

La imagen oficial de MySQL ejecuta, **solo cuando el volumen de datos está vacío**, los scripts de `/docker-entrypoint-initdb.d/` en orden alfabético. El proyecto monta ahí la carpeta [`db/`](../db).

```mermaid
sequenceDiagram
    participant C as docker compose up
    participant M as db (MySQL)
    participant W as web

    C->>M: crea el contenedor
    alt volumen vacío (primer despliegue)
        M->>M: inicializa MySQL y la contraseña de root
        M->>M: 01-pokedex.sql → crea pokedex_db, tablas y datos
        M->>M: 02-usuario-web.sh → crea pokedex_web con GRANT SELECT
        M->>M: reinicia en modo normal (acepta TCP)
    else volumen con datos
        M->>M: arranca directamente, no ejecuta los scripts
    end
    loop cada 5 s
        C->>M: healthcheck: SELECT 1 FROM pokedex_db.pokemon<br/>(por TCP, con el usuario de la web)
    end
    M-->>C: healthy
    C->>W: arranca web (depends_on: service_healthy)
```

El *healthcheck* de `db` se hace por TCP y con el usuario de la web a propósito: durante la importación MySQL solo escucha por *socket* local y el usuario aún no existe, así que la comprobación no pasa hasta que **todo** está listo. Así la web nunca arranca contra una base de datos a medio importar.

> **Consecuencia importante:** cambiar `DB_PASSWORD` en `.env` después del primer despliegue **no** cambia la contraseña en MySQL, porque los scripts no vuelven a ejecutarse. Ver [Resolución de problemas](user_manual.md#resolución-de-problemas).

## 5. Modelo de datos

Base de datos `pokedex_db` (MySQL, InnoDB, `utf8mb4_unicode_ci`). Las tablas `movimientos`, `pokemon_movimientos` y `objetos` están creadas pero vacías, preparadas para futuras versiones.

```mermaid
erDiagram
    GENERACIONES ||--o{ POKEMON : "introduce"
    GENERACIONES ||--o{ HABILIDADES : "introduce"
    TIPOS ||--o{ POKEMON : "tipo1 / tipo2"
    TIPOS ||--o{ FORMAS : "tipo1 / tipo2"
    POKEMON ||--o{ POKEMON_HABILIDADES : "tiene"
    HABILIDADES ||--o{ POKEMON_HABILIDADES : "asignada"
    POKEMON ||--o{ FORMAS : "formas alternativas"
    TIPOS_FORMA ||--o{ FORMAS : "clasifica"
    FORMAS |o--o{ FORMAS : "variante de"
    FORMAS ||--o{ FORMAS_HABILIDADES : "tiene"
    HABILIDADES ||--o{ FORMAS_HABILIDADES : "asignada"
    POKEMON ||--o{ EVOLUCIONES : "origen"
    POKEMON ||--o{ EVOLUCIONES : "destino"

    GENERACIONES {
        tinyint id PK
        varchar nombre
        varchar region
    }
    TIPOS {
        tinyint id PK
        varchar nombre UK
        varchar slug UK
        char color "hex"
    }
    POKEMON {
        smallint numero PK "Pokédex Nacional"
        varchar nombre
        tinyint generacion_id FK
        tinyint tipo1_id FK
        tinyint tipo2_id FK "NULL si monotipo"
        tinyint hp
        tinyint ataque
        tinyint defensa
        tinyint ataque_especial
        tinyint defensa_especial
        tinyint velocidad
        enum categoria "normal, bebe, legendario, singular"
        varchar etiqueta_forma
    }
    HABILIDADES {
        smallint id PK
        varchar nombre UK
        varchar nombre_en
        tinyint generacion_id FK
        text descripcion
    }
    POKEMON_HABILIDADES {
        smallint pokemon_numero PK, FK
        smallint habilidad_id PK, FK
        tinyint orden
        tinyint es_oculta
    }
    TIPOS_FORMA {
        tinyint id PK
        varchar slug UK "mega, alola, galar, cambio, genero..."
        varchar nombre
    }
    FORMAS {
        int id PK
        smallint pokemon_numero FK
        tinyint tipo_forma_id FK
        varchar nombre UK
        smallint sprite_id "imagen en PokeAPI"
        int forma_base_id FK "NULL si cuelga del base"
    }
    FORMAS_HABILIDADES {
        int forma_id PK, FK
        smallint habilidad_id PK, FK
        tinyint es_oculta
    }
    EVOLUCIONES {
        int id PK
        smallint origen_numero FK
        smallint destino_numero FK
        enum metodo "nivel, piedra, intercambio, amistad, especial"
        tinyint nivel
        varchar objeto
        varchar condicion
    }
```

Volumen de datos cargado:

| Tabla | Filas |
|---|---|
| `generaciones` | 9 |
| `tipos` | 18 |
| `pokemon` | 1025 |
| `habilidades` | 303 |
| `formas` | 168 |
| `evoluciones` | 484 |

## 6. Mapa de vistas de la aplicación

Toda la interfaz la genera `pokedex.php`; el parámetro `vista` decide qué se muestra (detalle en [api.md](api.md)).

```mermaid
flowchart LR
    L["Listado<br/>?vista=pokemon"] -->|clic en tarjeta| F["Ficha<br/>?vista=ficha&n=N"]
    F -->|anterior / siguiente<br/>línea evolutiva| F
    F -->|clic en habilidad| HD["Detalle de habilidad<br/>?vista=habilidad&id=N"]
    HL["Habilidades<br/>?vista=habilidades"] --> HD
    HD -->|clic en Pokémon| F
    L <-->|menú| HL
    B(["Buscador"]) -.->|"?sugerir=texto (JSON)"| L
```

## 7. Seguridad

| Medida | Dónde |
|---|---|
| Secretos fuera del repositorio (`.env`, ignorado por Git) | `.gitignore`, `.env.example` |
| Usuario de BD con solo `SELECT` | `db/02-usuario-web.sh` |
| MySQL sin puerto publicado | `docker-compose.yml` |
| Sentencias preparadas y escape de la salida HTML | `app/pokedex.php` |
| `php.ini` de producción (no muestra errores al visitante) | `Dockerfile` |
| Página 503 genérica si cae la BD; el detalle va al log | `app/config.php` |
| `config.php` no accesible por URL; Apache sin versión en cabeceras | `docker/apache-pokedex.conf` |

## 8. Decisiones de diseño

El razonamiento de cada decisión (con alternativas descartadas) está en los **ADR** de la base de conocimiento ([knowledge-base/](../knowledge-base/README.md)):

- ADR-0001 · Desplegar con Docker Compose en lugar de XAMPP/LAMP instalado en el sistema
- ADR-0002 · MySQL 8.4 LTS como motor de base de datos
- ADR-0003 · Usuario de base de datos de solo lectura para la web
- ADR-0004 · BookStack + Obsidian como base de conocimiento
