# Despliegue en un VPS Debian 13 con dominio y HTTPS

Variante de [deployment.md](deployment.md) para un servidor público: **Debian 13 (trixie)**, subdominio `pokedex.asir4life.com` y certificado HTTPS automático con [Caddy](https://caddyserver.com/). Si solo quieres probar en una VM local, usa la guía normal.

> **¿Ya tienes Nginx Proxy Manager en el servidor?** Entonces los puertos 80 y 443 están ocupados y esta variante (Caddy) fallará con `port is already allocated`. Usa [deployment-vps-npm.md](deployment-vps-npm.md).

```mermaid
flowchart LR
    U([Navegador]) -->|"https://pokedex.asir4life.com<br/>:443"| C[caddy<br/>HTTPS + Let's Encrypt]
    C -->|http, red interna| W[web<br/>PHP + Apache]
    W --> D[(db<br/>MySQL 8.4)]
    DNS[(DNS: pokedex.asir4life.com<br/>→ IP del VPS)] -.-> U
```

Solo Caddy publica puertos (80 y 443). `web` y `db` quedan dentro de la red interna de Docker.

## Qué NO hay que instalar

**No se instala PHP, Apache ni MySQL en el servidor.** Van dentro de las imágenes de Docker (`php:8.3-apache` y `mysql:8.4`), que se descargan solas en el paso 7. En el VPS solo se instalan `git`, `curl`, `ufw` y Docker. Es más limpio: desinstalar el proyecto es `docker compose down -v` y el sistema queda como estaba.

## Sobre los puertos

Para que alguien vea tu web desde Internet, **el servidor tiene que escuchar en el 443 (HTTPS) y en el 80** (este último lo usa Let's Encrypt para validar el dominio y redirige a HTTPS). Eso es lo que hace cualquier página web y no es peligroso por sí mismo: quien escucha es Caddy, un servidor pensado para ello, y detrás solo llega tráfico web normal. La base de datos **nunca** se expone: MySQL no publica ningún puerto. Los puertos abiertos son 22 (SSH, para administrar), 80 y 443, nada más.

Si aun así prefieres no abrir puertos, existe la alternativa de un túnel (Cloudflare Tunnel), que exige llevar el DNS del dominio a Cloudflare y depender de un tercero; no se ha usado en este proyecto.

## 1. Apuntar el subdominio al VPS

En la zona DNS de `asir4life.com` (si el dominio está en OVH: *Web Cloud › Nombres de dominio › asir4life.com › Zona DNS › Añadir un registro*) crea **un solo registro**:

| Tipo | Subdominio | Destino |
|---|---|---|
| A | `pokedex` | IP pública IPv4 del VPS |

Si el VPS tiene IPv6, añade también un registro `AAAA` con esa IPv6. Que no exista otro registro `A`/`AAAA` para `pokedex` apuntando a otra IP: Let's Encrypt fallaría.

Comprueba la propagación desde tu ordenador (de minutos a unas horas):

```bash
nslookup pokedex.asir4life.com
```

Debe devolver la IP de tu VPS. No sigas hasta que lo haga.

## 2. Acceder y preparar el sistema

OVH te envía por correo los datos de acceso al VPS. En las imágenes de Debian de OVH el acceso inicial suele ser con el usuario `debian` (con `sudo`); si tu correo o panel indican otro, usa ese.

```bash
ssh debian@IP_DEL_VPS        # o el usuario que indique OVH
sudo apt update && sudo apt upgrade -y
sudo apt install -y git curl ca-certificates ufw
```

Si solo tienes `root`, instala `sudo` y crea un usuario normal para trabajar:

```bash
apt install -y sudo
adduser deploy                       # pide contraseña
usermod -aG sudo deploy
```

Desde otra terminal comprueba que entras con él (`ssh deploy@IP_DEL_VPS`) y continúa con ese usuario.

## 3. Cortafuegos

```bash
sudo ufw allow 22/tcp         # SSH (si usas otro puerto, cámbialo ANTES de activar)
sudo ufw allow 80/tcp         # HTTP: Let's Encrypt lo usa para validar el dominio
sudo ufw allow 443/tcp        # HTTPS
sudo ufw allow 443/udp        # HTTP/3
sudo ufw enable
sudo ufw status
```

> Docker modifica `iptables` por su cuenta y **ignora ufw** para los puertos que publica. Aquí no es problema: en esta variante solo se publican 80 y 443, que queremos abiertos. MySQL y la web interna no publican nada.

Si tu panel de OVH tiene un cortafuegos activado para el VPS, debe permitir también 22, 80 y 443; si no lo tiene, `ufw` es suficiente.

## 4. Instalar Docker Engine y Compose

Se usa el repositorio oficial de Docker, que documenta Debian 13 (trixie) como versión compatible.

```bash
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/debian/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc

echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/debian $(. /etc/os-release && echo "$VERSION_CODENAME") stable" \
  | sudo tee /etc/apt/sources.list.d/docker.list > /dev/null

sudo apt update
sudo apt install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin

sudo usermod -aG docker $USER
newgrp docker
```

Comprobación:

```bash
docker --version
docker compose version
docker run --rm hello-world
```

## 5. Descargar el proyecto

```bash
cd ~
git clone https://github.com/mantekita440/pokedex.git
cd pokedex
```

## 6. Configurar `.env`

```bash
cp .env.example .env
nano .env
```

Cambia las dos contraseñas y comprueba el dominio:

```ini
MYSQL_ROOT_PASSWORD=UnaClaveLargaYDistinta1
DB_USER=pokedex_web
DB_PASSWORD=OtraClaveLargaYDistinta2
WEB_PORT=8080
DOMAIN=pokedex.asir4life.com
```

Evita comillas simples, `$` y espacios. Las contraseñas se fijan en el primer arranque: elígelas ahora.

## 7. Desplegar con HTTPS

```bash
docker compose -f docker-compose.yml -f docker-compose.https.yml up -d --build
```

Para no escribir los dos ficheros cada vez, añade esto al `.env` (una sola línea):

```ini
COMPOSE_FILE=docker-compose.yml:docker-compose.https.yml
```

A partir de ahí basta `docker compose up -d`, `docker compose ps`, etc.

Sigue la obtención del certificado:

```bash
docker compose logs -f caddy
```

Busca una línea que indique que el certificado se ha obtenido para `pokedex.asir4life.com` (`certificate obtained successfully`). Sal con `Ctrl+C`.

## 8. Verificar

```bash
docker compose ps                                 # db, web y caddy en marcha; db y web "healthy"
curl -I https://pokedex.asir4life.com                     # HTTP/2 200
curl https://pokedex.asir4life.com/health.php             # {"status":"ok","database":"up","pokemon":1025}
./tests/smoke.sh https://pokedex.asir4life.com            # 12 comprobaciones
```

Abre `https://pokedex.asir4life.com` en el navegador: debe mostrar el candado. `http://` redirige solo a `https://`.

## 9. Mantenimiento

| Tarea | Comando |
|---|---|
| Actualizar el código | `cd ~/pokedex && git pull && docker compose up -d --build` |
| Actualizar imágenes | `docker compose pull && docker compose up -d --build` |
| Logs | `docker compose logs -f caddy web db` |
| Copia de seguridad de la BD | ver [deployment.md, 8.1](deployment.md#81-copia-de-seguridad) |
| Actualizar el sistema | `sudo apt update && sudo apt upgrade -y` |

Los certificados se renuevan solos. Se guardan en el volumen `caddy_data`: no uses `docker compose down -v` salvo que quieras perderlos (Let's Encrypt limita el número de certificados por dominio y semana).

## 10. Problemas frecuentes

| Síntoma | Causa probable | Solución |
|---|---|---|
| `caddy` registra errores de validación y no hay candado | El DNS de `pokedex` aún no apunta al VPS, o 80/443 están cerrados | `nslookup pokedex.asir4life.com`; revisa `ufw status` y el cortafuegos del proveedor; `docker compose restart caddy` |
| `port is already allocated` al arrancar | Otro servicio (Apache, nginx) usa el 80 o 443 | `sudo ss -tlnp \| grep -E ':80|:443'` y para ese servicio |
| La web responde pero sin imágenes | El navegador no llega a `raw.githubusercontent.com` | Problema de red del cliente (ver [user_manual.md](user_manual.md#resolución-de-problemas)) |
| Quiero volver a HTTP sin dominio | — | Quita `COMPOSE_FILE` del `.env` y usa `docker compose up -d`; la web vuelve al puerto 8080 |

## 11. Seguridad adicional (recomendado)

- Entra por **clave SSH** y desactiva la contraseña (`PasswordAuthentication no` en `/etc/ssh/sshd_config`, después `sudo systemctl restart ssh`). Comprueba antes que la clave funciona en otra terminal.
- No uses `root` para el día a día.
- Actualizaciones automáticas de seguridad: `sudo apt install -y unattended-upgrades`.
- Guarda el `.env` real en un gestor de contraseñas; nunca lo subas a Git.
