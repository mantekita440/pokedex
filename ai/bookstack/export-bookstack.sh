#!/usr/bin/env bash
# Exporta todas las páginas de BookStack a Markdown usando la API REST (sin MCP).
# El resultado es una carpeta de ficheros .md que se puede dar a cualquier IA
# o añadir como contexto a un proyecto.
#
# Uso:
#   export BOOKSTACK_URL=https://wiki.asir4life.com
#   export BOOKSTACK_TOKEN_ID=...        # token de un usuario de solo lectura
#   export BOOKSTACK_TOKEN_SECRET=...
#   ./ai/bookstack/export-bookstack.sh [carpeta_salida]   # por defecto ./bookstack-export
#
# Requiere: curl y jq.
set -euo pipefail

: "${BOOKSTACK_URL:?Define BOOKSTACK_URL (sin / final)}"
: "${BOOKSTACK_TOKEN_ID:?Define BOOKSTACK_TOKEN_ID}"
: "${BOOKSTACK_TOKEN_SECRET:?Define BOOKSTACK_TOKEN_SECRET}"
command -v jq >/dev/null || { echo "Falta jq (sudo apt install jq)"; exit 1; }

SALIDA="${1:-bookstack-export}"
AUTH="Authorization: Token ${BOOKSTACK_TOKEN_ID}:${BOOKSTACK_TOKEN_SECRET}"
API="${BOOKSTACK_URL%/}/api"
mkdir -p "$SALIDA"

api() { curl -fsS -H "$AUTH" "$API/$1"; }

# Comprobación previa con un mensaje claro según el código HTTP
codigo=$(curl -s -o /dev/null -w '%{http_code}' -H "$AUTH" "$API/books?count=1" || true)
case "$codigo" in
    200) ;;
    401) echo "ERROR 401: token incorrecto o caducado."; exit 1 ;;
    403) echo "ERROR 403: el usuario no tiene el permiso «Acceder a la API del sistema»."; exit 1 ;;
    000) echo "ERROR: no hay conexión con $BOOKSTACK_URL."; exit 1 ;;
    *)   echo "ERROR: la API respondió HTTP $codigo."; exit 1 ;;
esac

# Nombre de fichero seguro: minúsculas, sin caracteres raros
slug() { tr '[:upper:]' '[:lower:]' <<<"$1" | sed 's/[^a-z0-9áéíóúñü]\+/-/g; s/^-//; s/-$//'; }

# Libros: id -> nombre, para agrupar las páginas en carpetas
declare -A LIBROS
while IFS=$'\t' read -r id nombre; do LIBROS[$id]="$nombre"; done < <(
    api "books?count=500" | jq -r '.data[] | [.id, .name] | @tsv')

total=0; offset=0
while :; do
    lote=$(api "pages?count=100&offset=${offset}&sort=+id")
    n=$(jq '.data | length' <<<"$lote")
    (( n == 0 )) && break
    while IFS=$'\t' read -r id libro nombre; do
        carpeta="$SALIDA/$(slug "${LIBROS[$libro]:-sin-libro}")"
        mkdir -p "$carpeta"
        api "pages/${id}/export/markdown" > "$carpeta/$(slug "$nombre").md"
        total=$((total + 1))
    done < <(jq -r '.data[] | [.id, .book_id, .name] | @tsv' <<<"$lote")
    offset=$((offset + n))
done

echo "Exportadas $total páginas en $SALIDA/"
