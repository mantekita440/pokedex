# Referencia de rutas (interfaz HTTP)

La Pokédex no es una API REST completa: es una aplicación web que genera HTML en el servidor. Aun así, todas sus pantallas son **URLs estables con parámetros GET**, y dos rutas devuelven **JSON** pensado para máquinas (el buscador y la monitorización). Este documento las describe para quien quiera enlazarlas, probarlas o integrarlas.

URL base en los ejemplos: `http://localhost:8080`.

## Resumen

| Método | Ruta | Respuesta | Uso |
|---|---|---|---|
| GET | `/health.php` | JSON | Estado del servicio y de la base de datos |
| GET | `/?sugerir=TEXTO[&en=habilidades]` | JSON | Sugerencias del buscador |
| GET | `/` o `/?vista=pokemon` | HTML | Listado con búsqueda y filtros |
| GET | `/?vista=ficha&n=NUMERO` | HTML | Ficha de un Pokémon |
| GET | `/?vista=habilidades` | HTML | Listado de habilidades |
| GET | `/?vista=habilidad&id=ID` | HTML | Detalle de una habilidad |

Reglas comunes:

- Los parámetros de texto se recortan a **40 caracteres** y se ignoran si no son cadenas.
- Un valor de `vista` desconocido muestra el listado de Pokémon.
- Una ficha o habilidad inexistente responde **404** con un aviso en HTML.
- Si la base de datos no responde, cualquier página devuelve **503** con un mensaje genérico (el detalle técnico queda en el log del contenedor).

## Rutas JSON

### `GET /health.php`

Comprueba que PHP se ejecuta y que la base de datos responde y tiene datos. La usa el *healthcheck* del contenedor `web`.

```bash
curl -i http://localhost:8080/health.php
```

| Código | Cuerpo |
|---|---|
| `200` | `{"status":"ok","database":"up","pokemon":1025}` |
| `503` | `{"status":"error","database":"down"}` |

Cabeceras: `Content-Type: application/json; charset=utf-8`, `Cache-Control: no-store`.

### `GET /?sugerir=TEXTO`

Devuelve hasta **6 nombres** que contienen `TEXTO` (sin distinguir mayúsculas). Primero los que **empiezan** por el texto y después el resto, en orden alfabético. Los caracteres comodín de SQL (`%`, `_`) se escapan.

| Parámetro | Obligatorio | Valores |
|---|---|---|
| `sugerir` | Sí | Texto a buscar (máx. 40 caracteres) |
| `en` | No | `habilidades` para buscar habilidades; cualquier otro valor o ausente = Pokémon |

```bash
curl "http://localhost:8080/?sugerir=char"
```

```json
["Charcadet","Charizard","Charjabug","Charmander","Charmeleon","Chimchar"]
```

```bash
curl "http://localhost:8080/?sugerir=velo&en=habilidades"
```

```json
["Velo Agua","Velo Arena","Velo Aroma","Velo Dulce","Velo Flor","Velo Pastel"]
```

Texto vacío → `[]`.

## Rutas HTML

### Listado de Pokémon · `/?vista=pokemon`

| Parámetro | Valores | Efecto |
|---|---|---|
| `q` | Texto o número | Filtra por nombre (contiene) o por número exacto de la Pokédex Nacional |
| `gen` | `1` … `9` | Filtra por generación |
| `tipo` | slug del tipo: `normal`, `fuego`, `agua`, `planta`, `electrico`, `dragon`… | Pokémon que tienen ese tipo como primario o secundario |

Los filtros se combinan (Y lógico). Valores no válidos se ignoran.

```bash
# Pokémon de tipo dragón de la 1.ª generación
curl -s "http://localhost:8080/?vista=pokemon&tipo=dragon&gen=1" | grep -o '<p class="resumen">[^<]*'
# <p class="resumen">3 de 1025 Pokémon
```

### Ficha · `/?vista=ficha&n=NUMERO`

| Parámetro | Valores |
|---|---|
| `n` | Número de la Pokédex Nacional (1 – 1025) |

Muestra estadísticas, habilidades, pestañas de formas alternativas, línea evolutiva y enlaces al anterior/siguiente.

```bash
curl -s -o /dev/null -w "%{http_code}\n" "http://localhost:8080/?vista=ficha&n=25"    # 200
curl -s -o /dev/null -w "%{http_code}\n" "http://localhost:8080/?vista=ficha&n=9999"  # 404
```

### Habilidades · `/?vista=habilidades`

| Parámetro | Valores |
|---|---|
| `q` | Filtra por nombre (contiene) |

### Detalle de habilidad · `/?vista=habilidad&id=ID`

| Parámetro | Valores |
|---|---|
| `id` | Número oficial de la habilidad (p. ej. `65` = Espesura) |

Lista los Pokémon y las formas alternativas que la tienen, indicando si es oculta.

## Preferencias del usuario

| Cookie | Valores | Efecto |
|---|---|---|
| `shiny` | `1` / `0` | Muestra las ilustraciones *shiny* en todas las páginas. Dura 1 año. Si una imagen *shiny* no existe, se muestra la normal |

## Imágenes

Las URLs de las ilustraciones se construyen como `SPRITE_BASE + id + ".png"`. Por defecto apuntan a `https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/` (y `.../shiny/`). Se pueden cambiar con las variables de entorno `SPRITE_BASE` y `SPRITE_SHINY_BASE` del servicio `web`, por ejemplo para servirlas desde un espejo interno.
