---
tags: [chuleta, git]
---
# Chuleta · Git

| Para… | Comando |
|---|---|
| Ver cambios pendientes | `git status` |
| Guardar cambios | `git add . && git commit -m "docs: explica X"` |
| Subir / bajar | `git push` / `git pull` |
| Historial de un fichero | `git log --oneline -- docs/deployment.md` |
| Quién cambió cada línea | `git blame docs/deployment.md` |

Mensajes de commit: `docs:`, `feat:`, `fix:`, `chore:` + qué y por qué.

## Relacionado

- [[INC-001 BookStack no arranca sin APP_KEY]]
- [[ADR-0004 BookStack y Obsidian como base de conocimiento]]
