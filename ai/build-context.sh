#!/usr/bin/env bash
# Genera un único fichero Markdown con la documentación del proyecto y la bóveda
# de Obsidian, listo para adjuntarlo o pegarlo en cualquier asistente de IA (sin MCP).
#
# Uso:  ./ai/build-context.sh [fichero_salida]     # por defecto contexto-ia.md
#       INCLUIR_BOOKSTACK=bookstack-export ./ai/build-context.sh   # añade una exportación de BookStack
set -euo pipefail
[[ -n "${INCLUIR_BOOKSTACK:-}" ]] && INCLUIR_BOOKSTACK="$(realpath "$INCLUIR_BOOKSTACK")"
SALIDA="$(realpath -m "${1:-contexto-ia.md}")"
cd "$(dirname "$0")/.."

FUENTES=(AGENTS.md README.md docs knowledge-base/obsidian-vault)
[[ -n "${INCLUIR_BOOKSTACK:-}" && -d "$INCLUIR_BOOKSTACK" ]] && FUENTES+=("$INCLUIR_BOOKSTACK")

{
    echo "# Contexto del proyecto Pokédex"
    echo
    echo "Generado el $(date +%F) desde el commit $(git rev-parse --short HEAD 2>/dev/null || echo 'desconocido')."
    echo "Cada sección empieza con la ruta del fichero original."
    while IFS= read -r -d '' f; do
        echo
        echo "---"
        echo
        echo "## Fichero: \`$f\`"
        echo
        cat "$f"
    done < <(find "${FUENTES[@]}" -type f -name '*.md' \
                 -not -path '*/.obsidian/*' -not -path '*/Plantillas/*' -print0 | sort -z)
} > "$SALIDA"

echo "Generado $SALIDA ($(wc -l < "$SALIDA") líneas, $(wc -c < "$SALIDA") bytes)."
