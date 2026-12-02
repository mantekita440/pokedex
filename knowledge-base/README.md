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

### Variante en un servidor público detrás de Nginx Proxy Manager

Ejemplo: BookStack en `wiki.asir4life.com`, en el mismo servidor que ya tiene NPM. Sigue los pasos en orden.

**Paso 1 · DNS.** En tu proveedor de dominio crea un registro `A` con nombre `wiki` que apunte a la IP del servidor. Comprueba que ya resuelve: `nslookup wiki.asir4life.com`.

**Paso 2 · Averigua la red de NPM.** Es la misma que usaste con la Pokédex:

```bash
docker inspect npm --format '{{range $k,$v := .NetworkSettings.Networks}}{{$k}}{{"\n"}}{{end}}'
```

**Paso 3 · Prepara la configuración.**

```bash
cd ~/stacks/pokedex/knowledge-base/bookstack      # ajusta la ruta a donde esté tu clon
cp .env.example .env
docker run -it --rm --entrypoint /bin/bash lscr.io/linuxserver/bookstack:latest appkey
nano .env
```

En `.env` cambia solo esto: `APP_URL=https://wiki.asir4life.com` (con `https`, sin puerto ni `/` final), `APP_KEY` (pega la clave que ha mostrado el comando), las dos contraseñas y `NPM_NETWORK` (el nombre del paso 2).

**Paso 4 · Despliega sin publicar puertos.**

```bash
docker compose -f docker-compose.yml -f docker-compose.npm.yml up -d
docker compose -f docker-compose.yml -f docker-compose.npm.yml ps      # bookstack-db en "healthy"
```

**Paso 5 · Proxy Host en NPM.** *Hosts › Proxy Hosts › Add Proxy Host*. Teclea los valores a mano, sin pegar:

| Campo | Valor |
|---|---|
| Domain Names | `wiki.asir4life.com` |
| Scheme | `http` |
| Forward Hostname / IP | `bookstack-web` (sin `:80`) |
| Forward Port | `80` |
| Block Common Exploits | Activado |
| Cache Assets / Websockets | Desactivados |

En la pestaña **SSL**: *Request a new SSL Certificate*, **Force SSL** y **HTTP/2** activados, **HSTS Subdomains** desactivado. Deja **Advanced** vacío y pulsa *Save*.

**Paso 6 · Primer acceso y seguridad.** Abre `https://wiki.asir4life.com`, entra con `admin@admin.com` / `password` y **cambia ambos de inmediato**. Si quieres evitar cualquier riesgo, antes del paso 5 asigna al Proxy Host una *Access List* y quítala cuando hayas cambiado la contraseña.

**Paso 7 · Mermaid.** Sigue el punto 3 de la sección siguiente (HTML personalizado en la cabecera).

Si el navegador muestra **500** y el log de NPM dice `invalid port in upstream`, el campo *Forward Hostname* contiene `:80` o un carácter invisible: bórralo y vuelve a teclearlo.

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
