# Base de conocimiento del proyecto

Además de la documentación técnica en `/docs`, el equipo mantiene una **base de conocimiento** para lo que no cabe en el código: decisiones de diseño (ADR), incidencias y su solución, actas y reparto de tareas.

Se usan dos herramientas complementarias:

| | BookStack | Obsidian |
|---|---|---|
| Papel | **Wiki oficial** del equipo | **Bitácora de trabajo** |
| Dónde viven los datos | Servidor propio (Docker, esta carpeta `bookstack/`) | Ficheros Markdown en `obsidian-vault/`, versionados en **este mismo repositorio** |
| Quién la lee | Equipo, profesora, cliente (con usuarios y permisos) | Quien trabaja en el proyecto |
| Edición | Navegador: editor visual (WYSIWYG) o Markdown | App de escritorio/móvil, Markdown |
| Historial | Revisiones por página dentro de BookStack | Historial de Git |

```mermaid
flowchart LR
    T[Trabajo diario] -->|notas rápidas, borradores| O[Obsidian<br/>bitácora en Git]
    O -->|cuando está maduro| B[BookStack<br/>wiki oficial]
    B -->|enlaza, no copia| R[Repositorio<br/>/docs]
    O -->|enlaza, no copia| R
```

Flujo de trabajo: se anota en **Obsidian** mientras se trabaja; cuando una decisión, incidencia o procedimiento está cerrado, se **publica en BookStack**, que es la referencia oficial. Ninguna de las dos copia `/docs`: enlazan a él.

---

## 1. BookStack (wiki autoalojada)

### 1.1 Despliegue

Requisitos: la misma VM con Docker de [docs/deployment.md](../docs/deployment.md) (pasos 1 a 4). BookStack necesita unos 1,5 GB de RAM adicionales.

```bash
cd ~/pokedex/knowledge-base/bookstack

# 1. Generar la clave de cifrado (copiar la línea base64:... que muestra)
docker run -it --rm --entrypoint /bin/bash lscr.io/linuxserver/bookstack:latest appkey

# 2. Configurar
cp .env.example .env
nano .env      # APP_URL con la IP de la VM, APP_KEY y las dos contraseñas

# 3. Arrancar
docker compose up -d
docker compose ps                    # bookstack-db debe estar "healthy"
docker compose logs -f bookstack     # esperar a que termine la migración de la BD (Ctrl+C para salir)
```

| Variable de `.env` | Ejemplo | Notas |
|---|---|---|
| `APP_URL` | `http://192.168.1.50:6875` | Debe coincidir **exactamente** con la URL del navegador, o fallarán estilos e inicio de sesión |
| `APP_KEY` | `base64:...` | Obligatoria. Sin ella el contenedor se detiene (ver INC-001 en la bóveda) |
| `BOOKSTACK_DB_PASSWORD` | | Usuario `bookstack` de MariaDB |
| `BOOKSTACK_DB_ROOT_PASSWORD` | | `root` de MariaDB |
| `BOOKSTACK_PORT` | `6875` | Puerto publicado |

Abre `http://IP_DE_LA_VM:6875` e inicia sesión con el administrador por defecto: **`admin@admin.com` / `password`**. **Cámbialos inmediatamente** (avatar › *Mi cuenta* / *Editar perfil*).

### 1.2 Configuración inicial

1. **Idioma**: avatar › *Mi cuenta* › *Preferencias* › Español.
2. **Nombre de la aplicación**: *Ajustes* › *Personalización* › «Wiki Pokédex».
3. **Diagramas Mermaid**: BookStack no los dibuja de serie. Pega el contenido de [`bookstack/mermaid-head.html`](bookstack/mermaid-head.html) en *Ajustes* › *Personalización* › *Contenido HTML personalizado en la cabecera*. A partir de ahí, los bloques ` ```mermaid ` escritos con el editor Markdown se muestran como diagramas al ver la página. Existe una versión más completa en el [hack oficial *Mermaid Viewer*](https://www.bookstackapp.com/hacks/mermaid-viewer).
4. **Usuarios y roles**: *Ajustes* › *Usuarios*. Un usuario por miembro del equipo con rol **Editor**; la profesora, con rol **Visor**.
5. **Editor por defecto** (opcional): *Ajustes* › *Personalización* › editor Markdown, para escribir igual que en el repositorio.

### 1.3 Estructura de la wiki

Jerarquía *Estantes › Libros › Capítulos › Páginas*, siguiendo el ciclo de vida del proyecto:

```mermaid
flowchart TB
    W((Wiki Pokédex))
    W --> E1[Estante 1 · Visión general]
    W --> E2[Estante 2 · Arquitectura y diseño]
    W --> E3[Estante 3 · Operaciones y despliegue]
    W --> E4[Estante 4 · Incidencias y mantenimiento]
    E1 --> L1[Libro: Gestión y planificación] --> P1["Objetivos, alcance y KPI<br/>Roles y responsabilidades<br/>Actas y roadmap"]
    E2 --> L2[Libro: Diseño técnico] --> P2["Arquitectura → enlace a docs/architecture.md<br/>Modelo de datos (ERD)<br/>Capítulo ADR: una página por decisión"]
    E3 --> L3[Libro: Manuales de sistema] --> P3["Aprovisionamiento de la VM<br/>Despliegue → enlace a docs/deployment.md<br/>Copias de seguridad y recuperación"]
    E4 --> L4[Libro: Soporte técnico] --> P4["Runbook: la Pokédex no responde<br/>Registro de incidencias (post-mortem)"]
```

Buenas prácticas aplicadas:

- **Dueño por página**: cada página crítica indica al principio quién la mantiene.
- **Historial**: *Revisiones* de cada página muestra quién cambió qué y cuándo; se puede comparar y restaurar.
- **Sin duplicados**: los procedimientos que ya están en `/docs` se enlazan, no se copian.

### 1.4 Operación

| Tarea | Comando (desde `knowledge-base/bookstack`) |
|---|---|
| Estado / logs | `docker compose ps` · `docker compose logs -f bookstack` |
| Copia de la base de datos | `docker compose exec -T bookstack-db sh -c 'exec mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" bookstack' \| gzip > bookstack_$(date +%F).sql.gz` |
| Copia completa (BD + imágenes subidas) | `docker compose stop && sudo tar czf bookstack_$(date +%F).tgz data/ && docker compose start` |
| Actualizar | `docker compose pull && docker compose up -d` |

Las páginas y libros se pueden exportar desde la propia interfaz (menú *Exportar*: PDF, HTML, Markdown, texto o ZIP portable).

---

## 2. Obsidian (bitácora en Markdown + Git)

La bóveda está en [`obsidian-vault/`](obsidian-vault/00%20Inicio.md) y ya contiene la estructura, plantillas y ejemplos de ADR, actas, incidencias y chuletas.

### 2.1 Instalación y apertura

1. Descarga Obsidian desde [obsidian.md](https://obsidian.md/download) (Windows, macOS, Linux; gratuito).
2. Clona el repositorio **en tu equipo** (necesitas Git instalado):
   ```bash
   git clone https://github.com/mantekita440/pokedex.git
   ```
3. En Obsidian: *Abrir carpeta como bóveda* › selecciona `pokedex/knowledge-base/obsidian-vault` › *Confiar en el autor*.
4. Abre la nota **00 Inicio**: es el índice de toda la bóveda.

### 2.2 Plantillas

*Ajustes* › *Complementos principales* › activa **Plantillas**. La carpeta `Plantillas` ya está configurada. Para usarlas: paleta de comandos (`Ctrl/Cmd + P`) › *Plantillas: Insertar plantilla* › ADR, Acta o Incidencia.

### 2.3 Sincronización con Git (trabajo en equipo)

1. *Ajustes* › *Complementos de la comunidad* › *Activar* › *Explorar* › busca **Git** (autor Vinzent03) › *Instalar* › *Activar*.
2. La bóveda es una subcarpeta del repositorio: el complemento usa el repositorio que la contiene. Si no lo detecta, revisa en los ajustes del complemento la opción de ruta base del repositorio (*custom base path*).
3. Ajustes recomendados del complemento: *pull* al iniciar, *commit-and-sync* automático cada 10 minutos y mensaje de commit `docs(bitácora): {{date}}`.
4. Prueba: crea una nota, paleta › **Git: Commit-and-sync**, y comprueba en GitHub que aparece.

Cada miembro del equipo clona el repositorio y abre la misma carpeta: Git sincroniza los cambios y su historial sirve de auditoría.

### 2.4 Por qué Mermaid y Markdown aquí también

Obsidian dibuja los bloques ` ```mermaid ` de forma nativa y guarda todo como Markdown plano: las notas se leen igual en Obsidian, en GitHub y en cualquier editor, sin depender de la herramienta.
