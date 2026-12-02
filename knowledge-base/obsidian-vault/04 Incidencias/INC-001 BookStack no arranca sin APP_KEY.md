---
tags: [incidencia]
estado: Resuelta
severidad: media
fecha: 2026-12-06
owner: "@TU_NOMBRE"
---
# INC-001 · BookStack no arranca sin APP_KEY

## Síntoma
Tras `docker compose up -d`, el contenedor `bookstack` aparece *Up* pero la web en el puerto 6875 no responde.

## Diagnóstico
```bash
docker compose logs bookstack | tail
# The application key is missing, halting init!
```

## Causa raíz
La imagen de LinuxServer **no genera** la clave `APP_KEY`: hay que proporcionarla. Sin ella el arranque se detiene indefinidamente.

## Solución
```bash
docker run -it --rm --entrypoint /bin/bash lscr.io/linuxserver/bookstack:latest appkey
# copiar la salida (base64:...) en APP_KEY del .env
docker compose up -d
```

## Prevención
Paso añadido en la guía de despliegue de BookStack (`knowledge-base/README.md`).

## Relacionado

- [[ADR-0004 BookStack y Obsidian como base de conocimiento]]
- [[Docker Compose]]
- [[Git]]
