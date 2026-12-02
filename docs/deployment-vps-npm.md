# Despliegue detrás de Nginx Proxy Manager (NPM)

Variante de [deployment-vps.md](deployment-vps.md) para un servidor que **ya tiene Nginx Proxy Manager** escuchando en los puertos 80 y 443. Es la que usa este proyecto en el VPS de OVH. NPM gestiona el subdominio y el certificado de Let's Encrypt; la Pokédex no abre ningún puerto.

```mermaid
flowchart LR
    U([Navegador]) -->|"https://pokedex.asir4life.com :443"| N["npm<br/>Nginx Proxy Manager<br/>(certificado Let's Encrypt)"]
    N -->|"http://pokedex-web:80<br/>red Docker compartida"| W[pokedex-web<br/>PHP + Apache]
    W -->|red privada backend| D[(db<br/>MySQL 8.4)]
```

Por qué no se usa Caddy aquí: NPM ya ocupa los puertos 80 y 443, así que un segundo servidor web daría el error `port is already allocated`.

## 1. Requisitos

- NPM funcionando en Docker (contenedor `npm`).
- Registro DNS **A** `pokedex` → IP del VPS (ya creado). Comprueba: `nslookup pokedex.asir4life.com`.
- Docker y el proyecto clonado (pasos 2 a 5 de [deployment-vps.md](deployment-vps.md)). Los pasos de PHP y puertos no cambian: no se instala PHP y no se abre ningún puerto nuevo.

## 2. Averiguar la red de NPM

Los contenedores se alcanzan por nombre solo si están en la **misma red Docker**. Pregúntale a Docker en qué red está NPM:

```bash
docker inspect npm --format '{{range $k,$v := .NetworkSettings.Networks}}{{$k}} {{end}}'
```

Si sale una sola red, es esa. Si salen varias, elige la que comparte con tus otros servicios (la misma donde está, por ejemplo, `lamp-ciber`):

```bash
docker network inspect NOMBRE_DE_LA_RED --format '{{range .Containers}}{{.Name}} {{end}}'
```

## 3. Configurar y desplegar

```bash
cd ~/stacks/pokedex            # o la carpeta donde clonaste el proyecto
cp .env.example .env
nano .env
```

Cambia las dos contraseñas y pon el nombre de red del paso 2:

```ini
MYSQL_ROOT_PASSWORD=UnaClaveLargaYDistinta1
DB_USER=pokedex_web
DB_PASSWORD=OtraClaveLargaYDistinta2
NPM_NETWORK=nombre_de_la_red_de_npm
```

Si antes intentaste la variante Caddy y falló, limpia los restos (los datos de MySQL se conservan):

```bash
docker compose -f docker-compose.yml -f docker-compose.https.yml down --remove-orphans
docker volume rm pokedex_caddy_data pokedex_caddy_config
```

Despliega:

```bash
docker compose -f docker-compose.yml -f docker-compose.npm.yml up -d --build
docker compose -f docker-compose.yml -f docker-compose.npm.yml ps
```

Para no repetir los ficheros añade al `.env`: `COMPOSE_FILE=docker-compose.yml:docker-compose.npm.yml`.

Comprueba que NPM alcanza la web (debe responder `{"status":"ok",...}`):

```bash
docker exec npm curl -s http://pokedex-web/health.php
```

> Si `curl` no existe dentro del contenedor de NPM, salta esta comprobación: el paso 4 la hace de forma visual.

## 4. Crear el Proxy Host en NPM

En el panel de NPM: **Hosts › Proxy Hosts › Add Proxy Host**.

| Pestaña | Campo | Valor |
|---|---|---|
| Details | Domain Names | `pokedex.asir4life.com` |
| Details | Scheme | `http` |
| Details | Forward Hostname / IP | `pokedex-web` |
| Details | Forward Port | `80` |
| Details | Block Common Exploits | activado |
| SSL | SSL Certificate | *Request a new SSL Certificate* |
| SSL | Force SSL | activado |
| SSL | HTTP/2 Support | activado |
| SSL | Email / Terms | tu correo y aceptar los términos de Let's Encrypt |

Pulsa **Save**. NPM pide el certificado en ese momento (validación por el puerto 80, que ya está abierto). Cuando el estado sea *Online*, abre `https://pokedex.asir4life.com`.

Verificación desde fuera:

```bash
curl https://pokedex.asir4life.com/health.php
./tests/smoke.sh https://pokedex.asir4life.com
```

## 5. Consecuencias de colgar la Pokédex de NPM

| Aspecto | Efecto |
|---|---|
| Puertos | Ninguno nuevo. La web no publica puertos y MySQL tampoco |
| Certificados | Los pide y renueva NPM junto con los del resto de subdominios |
| Un único punto de fallo | Si NPM se cae, caen todos los subdominios, incluido este |
| Aislamiento | `pokedex-web` entra en la red compartida de NPM y **puede ver a los demás contenedores de esa red** (y ellos a él). `db` sigue solo en la red privada `pokedex_backend`, inaccesible desde fuera de este proyecto |
| Dependencia al arrancar | Si NPM arranca después, no importa: resuelve el nombre `pokedex-web` en cada petición. La red de NPM debe existir antes de ejecutar `docker compose up` |
| IP del visitante | Los logs de Apache verán la IP de NPM, no la del visitante (NPM la envía en `X-Forwarded-For`). La aplicación no usa la IP |
| Copias de seguridad | La configuración del proxy y los certificados están en los datos de NPM, no en este repositorio: inclúyelos en tus copias |

Para reducir el riesgo de aislamiento, si prefieres que los proyectos no se vean entre sí, crea una red por proyecto y conecta NPM a cada una (`docker network connect red_pokedex npm`). Es más trabajo y no es necesario para este proyecto de clase.

## 6. Problemas frecuentes

| Síntoma | Causa probable | Solución |
|---|---|---|
| `network ... declared as external, but could not be found` | `NPM_NETWORK` mal escrito | Repite el paso 2 y copia el nombre exacto |
| NPM muestra **502 Bad Gateway** | NPM y `pokedex-web` no comparten red, o el nombre/puerto del destino está mal | `docker network inspect NOMBRE_RED` debe listar `npm` y `pokedex-web`; destino `pokedex-web` puerto `80`, esquema `http` |
| NPM muestra **500 Internal Server Error** y el log de NPM dice `invalid port in upstream` | El campo *Forward Hostname* contiene el puerto (`pokedex-web:80`) o un carácter invisible al pegar; el puerto sale duplicado (`:80:80`) o corrupto | Sin tocar la app: en el Proxy Host deja el hostname solo como `pokedex-web`, puerto `80` aparte. Si persiste, borra el Proxy Host y créalo de nuevo **tecleando** los valores. Diagnóstico: `docker exec npm sh -c 'tail -n 20 /data/logs/proxy-host-*_error.log'` (si Apache no registra peticiones, el fallo está en NPM) |
| Error al pedir el certificado | El DNS de `pokedex` no apunta al VPS | `nslookup pokedex.asir4life.com`; espera a la propagación |
| `container name "/pokedex-web" is already in use` | Quedó un contenedor de un intento anterior | `docker rm -f pokedex-web` y repite el despliegue |
| Cambié contraseñas y `db` no arranca sano | MySQL conserva las del primer arranque | Ver [user_manual.md, caso 5](user_manual.md#resolución-de-problemas) |
