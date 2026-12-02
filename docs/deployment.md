# Guía de despliegue

Esta guía lleva la Pokédex **desde una máquina virtual recién instalada hasta la aplicación funcionando**. Está pensada para que cualquier persona (un nuevo miembro del equipo, el cliente o la profesora) la siga sin ayuda. Ejecuta los comandos en el orden indicado.

```mermaid
flowchart LR
    A[1. Requisitos] --> B[2. Preparar la VM] --> C[3. Instalar Docker] --> D[4. Clonar el repo]
    D --> E[5. Configurar .env] --> F[6. Desplegar] --> G[7. Verificar]
    G --> H[8. Operación y backups]
```

## 1. Requisitos previos

| Recurso | Mínimo | Notas |
|---|---|---|
| Sistema operativo | Ubuntu Server 24.04 LTS o 26.04 LTS (64 bits) | También Debian 12/13 (ver nota en el paso 3) |
| CPU / RAM | 2 vCPU · 2 GB | 4 GB si en la misma VM se despliega también BookStack |
| Disco | 15 GB libres | Imágenes Docker ≈ 1,5 GB |
| Red | Adaptador en **modo puente** (o NAT con reenvío del puerto 8080) | La VM necesita salida a Internet para descargar imágenes |
| Usuario | Con permisos `sudo` | |

El equipo desde el que se navega necesita acceso a `raw.githubusercontent.com` para ver las ilustraciones.

## 2. Preparar la VM

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y git curl ca-certificates
ip -br a          # anota la IP de la VM (p. ej. 192.168.1.50)
```

## 3. Instalar Docker Engine y Compose

Se usa el repositorio oficial de Docker (no el paquete `docker.io` de Ubuntu, que suele ir atrasado).

```bash
# Clave GPG del repositorio de Docker
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc

# Repositorio
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] \
https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo "${UBUNTU_CODENAME:-$VERSION_CODENAME}") stable" \
| sudo tee /etc/apt/sources.list.d/docker.list > /dev/null

# Instalación
sudo apt update
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin

# Usar docker sin sudo (se aplica al volver a iniciar sesión)
sudo usermod -aG docker $USER
newgrp docker
```

> **Debian:** sustituye las dos apariciones de `linux/ubuntu` por `linux/debian`.

Comprobación:

```bash
docker --version
docker compose version
docker run --rm hello-world      # debe mostrar "Hello from Docker!"
```

## 4. Clonar el repositorio

```bash
cd ~
git clone https://github.com/mantekita440/pokedex.git
cd pokedex
```

## 5. Configurar las variables de entorno

```bash
cp .env.example .env
nano .env
```

| Variable | Ejemplo | Para qué sirve |
|---|---|---|
| `MYSQL_ROOT_PASSWORD` | `R00t-Pokedex-2026` | Contraseña de `root` de MySQL. Solo para administración y copias de seguridad |
| `DB_USER` | `pokedex_web` | Usuario con el que se conecta la web (se crea con permiso solo de lectura) |
| `DB_PASSWORD` | `W3b-Pokedex-2026` | Contraseña de ese usuario |
| `WEB_PORT` | `8080` | Puerto de la VM donde se publica la web |

> ⚠️ Elige las contraseñas **antes** del primer despliegue. MySQL solo las aplica la primera vez que crea la base de datos. No uses comillas simples (`'`), `$` ni espacios.

El fichero `.env` está en `.gitignore`: **nunca** se sube a GitHub.

## 6. Desplegar

```bash
docker compose up -d --build
```

Qué ocurre:

1. Se construye la imagen `web` (PHP 8.3 + Apache + extensión `pdo_mysql`).
2. Se descarga `mysql:8.4` y, como el volumen está vacío, importa `db/01-pokedex.sql` y crea el usuario de solo lectura (`db/02-usuario-web.sh`).
3. Cuando la base de datos supera su *healthcheck*, arranca `web`.

Puedes seguir la importación en directo (sal con `Ctrl+C`):

```bash
docker compose logs -f db
```

Busca estas líneas (se muestran abreviadas):

```text
... /usr/local/bin/docker-entrypoint.sh: running /docker-entrypoint-initdb.d/01-pokedex.sql
... /usr/local/bin/docker-entrypoint.sh: running /docker-entrypoint-initdb.d/02-usuario-web.sh
Usuario de solo lectura 'pokedex_web' creado.
... MySQL init process done. Ready for start up.
... /usr/sbin/mysqld: ready for connections. ...
```

## 7. Verificar el despliegue

Estado de los contenedores (ambos deben acabar en `healthy`; tarda unos 30 s). Salida orientativa:

```bash
docker compose ps
```

```text
NAME            IMAGE         SERVICE   STATUS                    PORTS
pokedex-db-1    mysql:8.4     db        Up 1 minute (healthy)     3306/tcp, 33060/tcp
pokedex-web-1   pokedex-web   web       Up 40 seconds (healthy)   0.0.0.0:8080->80/tcp
```

Comprobación de estado:

```bash
curl http://localhost:8080/health.php
```

```json
{"status":"ok","database":"up","pokemon":1025}
```

Prueba de humo completa (12 comprobaciones de las vistas principales):

```bash
./tests/smoke.sh
```

```text
Probando http://localhost:8080
OK     Estado (health.php)
OK     Listado completo
OK     Búsqueda por nombre
...
OK     config.php bloqueado -> 403

Todas las comprobaciones han pasado.
```

Por último, abre en el navegador de tu equipo `http://IP_DE_LA_VM:8080`.

## 8. Operación diaria

| Tarea | Comando |
|---|---|
| Ver estado | `docker compose ps` |
| Ver logs (todos / uno) | `docker compose logs -f` · `docker compose logs -f web` |
| Parar sin borrar nada | `docker compose stop` |
| Arrancar de nuevo | `docker compose start` |
| Reiniciar un servicio | `docker compose restart web` |
| Aplicar cambios del código | `git pull && docker compose up -d --build` |
| Consola MySQL (solo lectura) | `docker compose exec db sh -c 'mysql -u"$DB_USER" -p"$DB_PASSWORD" pokedex_db'` |
| Uso de recursos | `docker stats --no-stream` |

### 8.1 Copia de seguridad

```bash
mkdir -p backups
docker compose exec -T db sh -c 'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --databases pokedex_db' \
  | gzip > backups/pokedex_$(date +%F_%H%M).sql.gz
ls -lh backups/
```

La carpeta `backups/` está en `.gitignore`. Copia los ficheros fuera de la VM (otro equipo, nube…): una copia en la misma máquina no protege de la pérdida del disco.

### 8.2 Restaurar una copia

```bash
gunzip -c backups/pokedex_AAAA-MM-DD_HHMM.sql.gz \
  | docker compose exec -T db sh -c 'exec mysql -uroot -p"$MYSQL_ROOT_PASSWORD"'
```

### 8.3 Reinstalar desde cero

Borra los contenedores **y el volumen de datos**; en el siguiente arranque se vuelve a importar `01-pokedex.sql` y se aplican las contraseñas del `.env` actual.

```bash
docker compose down -v
docker compose up -d --build
```

### 8.4 Desinstalar

```bash
docker compose down -v --rmi local
```

## 9. Notas de seguridad para producción

- **Docker y el cortafuegos:** los puertos publicados con `ports:` se abren en `iptables` directamente y **no** los filtra `ufw`. Por eso MySQL no publica ningún puerto. Para limitar quién accede a la web, publícala solo en una IP concreta (`"192.168.1.50:8080:80"`) o pon un proxy inverso con HTTPS delante.
- Cambia las contraseñas de ejemplo y guarda el `.env` real en un gestor de contraseñas del equipo.
- Fija versiones de imagen (`mysql:8.4`, `php:8.3-apache`) y actualiza de forma controlada: `docker compose pull && docker compose up -d --build`.

Si algo falla, consulta [Resolución de problemas](user_manual.md#resolución-de-problemas).
