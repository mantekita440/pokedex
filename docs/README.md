# Documentación de la Pokédex

Esta carpeta es la **documentación oficial** del proyecto. Vive junto al código (*Docs as Code*): se versiona con Git, se revisa con cada cambio y GitHub la muestra ya formateada, diagramas Mermaid incluidos.

## ¿Por dónde empiezo?

```mermaid
flowchart TD
    Q{¿Qué necesitas?}
    Q -->|Desplegarla en un servidor| S[deployment.md]
    Q -->|Entender cómo está hecha| A[architecture.md]
    Q -->|Consumir sus rutas o el JSON| API[api.md]
    Q -->|Usarla| U[user_manual.md]
    Q -->|Algo falla| T[user_manual.md · Resolución de problemas]
    Q -->|Saber por qué se decidió algo| KB[Base de conocimiento<br/>BookStack / Obsidian]
```

| Documento | Contenido |
|---|---|
| [architecture.md](architecture.md) | Contenedores y red, flujo de una petición, primer arranque, modelo de datos, seguridad |
| [deployment.md](deployment.md) | Requisitos, instalación de Docker, variables de entorno, despliegue, verificación, copias de seguridad |
| [deployment-vps.md](deployment-vps.md) | Despliegue en un VPS Debian 13 con dominio propio y HTTPS automático (Caddy) |
| [deployment-vps-npm.md](deployment-vps-npm.md) | Despliegue detrás de Nginx Proxy Manager (la variante usada en el VPS de OVH) |
| [api.md](api.md) | Rutas, parámetros y respuestas (HTML y JSON) con ejemplos `curl` |
| [user_manual.md](user_manual.md) | Manual de usuario con capturas y guía de resolución de problemas |

## Qué va aquí y qué va en la wiki

| En el repositorio (`/docs`) | En la base de conocimiento (BookStack / Obsidian) |
|---|---|
| Cómo está construida y cómo se despliega **la versión actual** | **Por qué** se tomaron las decisiones (ADR) |
| Comandos y configuración que cambian con el código | Actas de reuniones y reparto de tareas |
| Referencia de rutas | Registro de incidencias y su solución |

Regla de oro: **la wiki enlaza al repositorio, no lo copia.** Si un procedimiento ya está aquí, la wiki pone un enlace para que nunca existan dos versiones distintas.

## Convenciones

- Markdown con extensiones de GitHub (tablas, bloques de código).
- Diagramas siempre como código con [Mermaid](https://mermaid.js.org/) dentro de bloques ` ```mermaid `.
- Bloques de código con el lenguaje indicado (`bash`, `json`, `yaml`…) para el resaltado de sintaxis.
- Los comandos de [deployment.md](deployment.md) se han ejecutado en el entorno que allí se describe.
- Las capturas de pantalla se guardan en [`img/`](img/README.md).
