# ADR-006 — Docker sin bind mounts

- **Estado:** aceptado
- **Fecha:** 2026-12-08

## Contexto

En macOS, los bind mounts del código (`.:/app`) son lentos, especialmente con WordPress/Elementor (muchos archivos pequeños). El equipo quiere mejorar la velocidad de desarrollo y ejecución.

## Decisión

- **No usar bind mounts del código.**
- El código se copia a las imágenes `php-fpm` y `nginx` en build.
- Usar **volúmenes nombrados** solo para:
  - MariaDB.
  - Uploads de B.
  - Datos opcionales (Mailpit).
- `.env` y secretos se inyectan en runtime, no se copian a la imagen.
- Cambios de código requieren rebuild.

## Alternativas

1. Bind mounts tradicionales: simples, pero lentos en macOS.
2. Docker Compose `watch`/sync: mejor que bind mount, pero añade herramienta y complejidad.
3. Sincronización con Mutagen: potente, pero otra dependencia.

## Consecuencias

**Positivas:**

- Mejor performance en macOS.
- Imágenes reproducibles.
- Menos diferencias host/contenedor.
- Secretos fuera de la imagen.

**Negativas:**

- Rebuild tras cambios de código.
- No hot reload de PHP/CSS.
- Imágenes más grandes.

## Reglas

- No agregar `volumes: - .:/app` en ningún compose.
- Documentar rebuild en README y runbooks.
- Mantener `.dockerignore` para no copiar `.git`, dumps, `.env`, ZIPs ni basura.
