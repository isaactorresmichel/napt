# ADR-001 — Stack del sitio nuevo (B)

- **Estado:** aceptado
- **Fecha:** 2026-12-08
- **Decisores:** [CLIENTA] (negocio), [DEVELOPER] (técnico)

## Contexto

El legacy corre en WordPress 5.2.1 / PHP 7.2.34 con un tema propio basado en Sage 9 y una estructura tipo Bedrock. Se necesita un sitio moderno, mantenible y actualizado, con Elementor Pro, diseño 1:1 y capacidad de staging/despliegue reproducible.

## Decisión

- **Bedrock** como base.
- WordPress última estable (7.1.5 al crear el proyecto), fijado en `composer.lock`.
- **PHP 8.4** en Docker (arm64 nativo).
- **MariaDB 11.4 LTS**.
- NGINX + PHP-FPM.
- Composer para core y dependencias.
- Docker Compose con versiones fijas, healthchecks y volúmenes nombrados.
- **Sin bind mounts del código**: el código se hornea en las imágenes.
- Tema **Hello Elementor + tema hijo**.
- Configuración por entornos (`development`, `staging`, `production`).
- WP-CLI y Mailpit como servicios de desarrollo.

## Alternativas consideradas

1. WordPress tradicional con `wp-content` versionado.
2. Hosting administrado con WordPress + Elementor.
3. Block theme + Gutenberg sin Elementor.

## Consecuencias

**Positivas:**

- Core y plugins reproducibles.
- Secretos fuera del docroot y de las imágenes.
- Entornos consistentes.
- Mejor performance en macOS al no usar bind mounts.

**Negativas:**

- Requiere Composer y Docker.
- Algunos hostings administrados no soportan Bedrock.
- Cambios de código requieren rebuild.

## Pendientes

- Hosting de staging/producción.
- PHP 8.4 vs 8.5 al momento de crear el proyecto.
- Redis/object cache si se necesita.
