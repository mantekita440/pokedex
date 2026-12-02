# Manual de usuario

Guía para consultar la Pokédex desde el navegador y, al final, para resolver los problemas más habituales de la instalación.

Dirección de acceso: `http://IP_DEL_SERVIDOR:8080` (pregúntala al administrador o consulta [deployment.md](deployment.md)).

## 1. Pantalla principal: listado de Pokémon

![Listado de Pokémon](img/01-listado.png)

En la cabecera aparecen el rango de generaciones y el número total de Pokémon (1025). Cada tarjeta muestra la ilustración, el número de la Pokédex Nacional, el nombre, los tipos y, si existen, cuántas formas alternativas tiene. Haz clic en una tarjeta para abrir su ficha.

El menú de la derecha cambia entre **Pokémon** y **Habilidades**.

## 2. Buscar

![Buscador con sugerencias](img/02-buscador.png)

- Escribe un **nombre** (o parte de él) o un **número** (`150` → Mewtwo).
- Mientras escribes aparecen hasta 6 **sugerencias**: primero las que empiezan por lo escrito. Muévete con `↑` `↓`, elige con `Intro` o con un clic; `Esc` las cierra.
- Pulsa **Buscar** para ver todos los resultados.

## 3. Filtrar por generación y tipo

![Filtros por generación y tipo](img/03-filtros.png)

Debajo del buscador hay dos filas de botones:

- **Generación**: muestra la región (Kanto, Johto…). *Todas* quita el filtro.
- **Tipo**: cada botón lleva el color oficial del tipo. *Todos* quita el filtro.

Los filtros se combinan entre sí y con la búsqueda. El contador indica cuántos resultados hay («3 de 1025 Pokémon»). Si no hay ninguno, aparece un enlace para **quitar todos los filtros**.

Como los filtros forman parte de la dirección de la página, puedes **guardarla en favoritos o compartirla**.

## 4. Ficha de un Pokémon

![Ficha de un Pokémon](img/04-ficha.png)

| Zona | Qué muestra |
|---|---|
| Cabecera | Enlaces al Pokémon **anterior** y **siguiente** |
| Tarjeta grande | Ilustración, nombre, tipos, generación y región; si es bebé, legendario o singular, también lo indica |
| Estadísticas base | PS, Ataque, Defensa, At. Esp., Def. Esp. y Velocidad en **barras** (rojo < 50, ámbar < 80, verde < 120, turquesa ≥ 120) y en un **gráfico radar**, con el total |
| Habilidades | Nombre y descripción; las **ocultas** llevan la marca «Oculta». Clic en una para ver su detalle |
| Línea evolutiva | Toda la familia con el método de evolución (nivel, piedra, intercambio, amistad o especial) y sus condiciones. El Pokémon actual aparece resaltado |

### 4.1 Formas alternativas

![Pestañas de formas y botón Cambiar forma](img/05-formas.png)

Si el Pokémon tiene megaevoluciones, formas regionales (Alola, Galar, Hisui, Paldea) o regresión primigenia, aparecen **pestañas** encima de la ficha (por ejemplo Charizard: *Forma base*, *Mega Charizard X*, *Mega Charizard Y*). Cada pestaña tiene sus propios tipos, estadísticas y habilidades.

Si tiene **cambios de forma** o **diferencias por género**, aparece el botón **Cambiar forma**, que las recorre en bucle e indica la posición («2 de 3»).

### 4.2 Línea evolutiva

![Línea evolutiva ramificada](img/06-evolucion.png)

Las evoluciones con varias ramas se muestran en vertical (Eevee tiene 8). Cada Pokémon de la línea es un enlace a su ficha.

## 5. Modo shiny

![Modo shiny activado](img/07-shiny.png)

El botón **Shiny** de la cabecera cambia todas las ilustraciones por su versión variocolor. La preferencia se recuerda en el navegador durante un año. Si de algún Pokémon no existe la versión shiny, se muestra la normal.

## 6. Habilidades

![Detalle de una habilidad](img/08-habilidad.png)

- **Listado**: todas las habilidades por orden alfabético, con su descripción, la generación en que aparecieron y en cuántos Pokémon están. Tiene su propio buscador con sugerencias.
- **Detalle**: nombre en castellano e inglés, generación, descripción y los Pokémon (y formas alternativas) que la tienen, indicando cuándo es oculta.

## 7. Accesibilidad

- Toda la aplicación se maneja con teclado (`Tab`, `Intro`, flechas en las sugerencias) y el foco se ve claramente.
- Las pestañas de formas y el gráfico radar tienen descripciones para lectores de pantalla.
- Se respeta la preferencia del sistema de **reducir movimiento**.
- Es *responsive*: en móvil la ficha se apila en una columna.

---

## Resolución de problemas

Antes de nada, comprueba el estado desde la carpeta del proyecto en el servidor:

```bash
docker compose ps
curl http://localhost:8080/health.php
docker compose logs --tail=50 web db
```

```mermaid
flowchart TD
    A{¿Carga la página?} -->|No, el navegador no conecta| B[Contenedores parados, puerto o red<br/>→ casos 1, 2 y 3]
    A -->|Sí, pero «Pokédex no disponible» 503| C[La web no llega a MySQL<br/>→ casos 4 y 5]
    A -->|Sí, pero sin imágenes| D[El navegador no llega a GitHub<br/>→ caso 6]
    A -->|Sí, con tildes raras o menos Pokémon| E[Importación incorrecta<br/>→ caso 7]
```

| # | Síntoma | Causa probable | Solución |
|---|---|---|---|
| 1 | El navegador no conecta; `docker compose ps` no muestra nada | Los contenedores están parados | `docker compose up -d` |
| 2 | `docker compose up` falla con `port is already allocated` | Otro programa usa el puerto 8080 | Averigua cuál: `sudo ss -tlnp \| grep 8080`. Cambia `WEB_PORT` en `.env` y repite `docker compose up -d` |
| 3 | Funciona con `curl` en la VM pero no desde otro equipo | Adaptador de red en NAT, IP equivocada o cortafuegos | Usa el modo puente o reenvía el puerto en VirtualBox/VMware. Comprueba la IP con `ip -br a` |
| 4 | Página «Pokédex no disponible» (503) y `health.php` devuelve `"database":"down"` | `db` no está `healthy` (arrancando, parada o con error) | Espera 30 s y repite. Revisa `docker compose logs db`. Si la importación terminó pero sigue sin estar `healthy`, ve al caso 5 |
| 5 | `db` se queda en `starting`/`unhealthy` para siempre. Al probar `docker compose exec db sh -c 'mysql -h 127.0.0.1 -u"$DB_USER" -p"$DB_PASSWORD" -e "SELECT 1"'` sale `ERROR 1045 ... Access denied` | Se cambió `DB_USER` o `DB_PASSWORD` en `.env` **después** del primer despliegue; MySQL conserva los valores antiguos | Opción A (pierde datos, en este proyecto no importa): `docker compose down -v && docker compose up -d`. Opción B: `docker compose exec db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "ALTER USER \"$DB_USER\"@\"%\" IDENTIFIED BY \"$DB_PASSWORD\""'` |
| 6 | Todo carga pero no se ven las ilustraciones | El equipo del **usuario** no puede acceder a `raw.githubusercontent.com` (proxy, red del aula, sin Internet) | Prueba en el navegador: `https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/25.png`. Si no carga, es un problema de red del cliente, no de la aplicación |
| 7 | Nombres con caracteres raros (`PokÃ©mon`) o el contador muestra menos de 1025 | La importación inicial se cortó o se hizo con otra codificación | `docker compose logs db \| grep -i error`. Reinstala: `docker compose down -v && docker compose up -d` |
| 8 | `permission denied ... /var/run/docker.sock` | El usuario no está en el grupo `docker` | `sudo usermod -aG docker $USER` y cierra y abre la sesión |
| 9 | Cambios en `.env` o en el código no se aplican | El contenedor sigue con la configuración anterior | `docker compose up -d --build` (recrea lo que haya cambiado) |
| 10 | `/config.php` devuelve 403 Forbidden | **Es lo esperado**: Apache bloquea ese fichero a propósito | — |
| 11 | La imagen *shiny* de una forma rara muestra la normal | PokeAPI no tiene esa imagen *shiny* | Comportamiento previsto (la aplicación recurre a la imagen normal) |

Si el problema no está en la tabla, regístralo como **incidencia** en la base de conocimiento (síntoma, causa y solución) para que la próxima persona lo encuentre resuelto.
