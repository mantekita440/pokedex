#!/usr/bin/env bash
# Prueba de humo de la Pokédex desplegada.
# Uso:  ./tests/smoke.sh [URL_BASE]      (por defecto http://localhost:8080)
set -uo pipefail

BASE="${1:-http://localhost:8080}"
FALLOS=0

comprobar() {   # comprobar "descripción" ruta código_esperado [texto_esperado]
    local desc="$1" ruta="$2" codigo="$3" texto="${4:-}"
    local cuerpo estado
    cuerpo=$(curl -s -w '\n%{http_code}' "${BASE}${ruta}")
    estado=$(tail -n1 <<<"$cuerpo")
    cuerpo=$(sed '$d' <<<"$cuerpo")
    if [[ "$estado" != "$codigo" ]]; then
        echo "FALLO  $desc -> HTTP $estado (esperado $codigo)"; FALLOS=$((FALLOS + 1)); return
    fi
    if [[ -n "$texto" ]] && ! grep -qF -- "$texto" <<<"$cuerpo"; then
        echo "FALLO  $desc -> no contiene «$texto»"; FALLOS=$((FALLOS + 1)); return
    fi
    echo "OK     $desc"
}

echo "Probando $BASE"

# Si no hay conexión, todas las comprobaciones fallarían igual: avisamos una sola vez y con la causa probable.
codigo_base=$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 "${BASE}/health.php")
if [[ "$codigo_base" == "000" ]]; then
    echo "ERROR  No hay conexión con $BASE (curl no recibe respuesta)."
    echo "       - Con docker-compose.npm.yml o .https.yml la web NO publica el puerto 8080:"
    echo "         pasa la URL pública -> ./tests/smoke.sh https://tu-dominio"
    echo "       - Con el compose básico comprueba que el contenedor está arriba: docker compose ps"
    exit 2
fi
comprobar "Estado (health.php)"              "/health.php"                                200 '"status":"ok"'
comprobar "Listado completo"                 "/"                                          200 '1025 Pokémon'
comprobar "Búsqueda por nombre"              "/?vista=pokemon&q=pika"                     200 'Pikachu'
comprobar "Búsqueda por número"              "/?vista=pokemon&q=150"                      200 'Mewtwo'
comprobar "Filtro por tipo y generación"     "/?vista=pokemon&tipo=fuego&gen=1"           200 'Charmander'
comprobar "Ficha con formas alternativas"    "/?vista=ficha&n=6"                          200 'Mega Charizard X'
comprobar "Ficha con línea evolutiva"        "/?vista=ficha&n=133"                        200 'Línea evolutiva'
comprobar "Listado de habilidades"           "/?vista=habilidades"                        200 'habilidades'
comprobar "Detalle de habilidad"             "/?vista=habilidad&id=65"                    200 'Espesura'
comprobar "Sugerencias (JSON)"               "/?sugerir=bulba"                            200 '"Bulbasaur"'
comprobar "Pokémon inexistente -> 404"       "/?vista=ficha&n=9999"                       404
if [[ "${SKIP_APACHE:-0}" != "1" ]]; then
    comprobar "config.php bloqueado -> 403"  "/config.php"                                403
fi

echo
if (( FALLOS == 0 )); then echo "Todas las comprobaciones han pasado."; else echo "$FALLOS comprobación(es) fallida(s)."; fi
exit $(( FALLOS > 0 ))
