# ADR-001 — Stack del sitio nuevo (B)

- **Estado:** propuesto
- **Fecha:** 2026-12-08
- **Decisores:** Isaac Torres, Carla Rodríguez (pendiente de aprobación)

## Contexto

El sitio legacy corre en WordPress 5.2.1 / PHP 7.2.34 con un tema propio basado en Sage 9 y una estructura tipo Bedrock. Se necesita un sitio moderno, mantenible y actualizado, con Elementor Free y capacidad de staging/despliegue reproducible.

## Decisión

Usar **Bedrock** como base, con:

- WordPress última estable fijada en `composer.lock`.
- PHP **8.4** en Docker (arm64 nativo).
- MariaDB **11.4 LTS**.
- NGINX + PHP-FPM.
- Composer para core, plugins y tema.
- Docker Compose con healthchecks, versiones fijas y volúmenes nombrados.
- Tema **Hello Elementor + tema hijo**.
- Configuración por entornos (`development`, `staging`, `production`).
- WP-CLI y Mailpit como servicios de desarrollo.

## Alternativas consideradas

1. **WordPress tradicional (no Bedrock)** con `wp-content` versionado.
   - Más simple para hosting compartido, pero peor para reproducibilidad y gestión de secretos.
2. **Hosting administrado con WordPress + Elementor**.
   - Menos operación, pero limita el control de Bedrock, Composer y Docker.
3. **Block theme + Gutenberg** sin Elementor.
   - Mejor performance y futuro, pero el cliente pidió Elementor.

## Consecuencias

**Positivas:**

- Core y plugins gestionados por Composer; actualizaciones reproducibles.
- Secretos fuera del docroot.
- Entornos consistentes.
- Fácil de desplegar en VPS o staging.

**Negativas:**

- Requiere Composer y Docker en el flujo de desarrollo.
- Algunos hostings administrados no soportan Bedrock.
- El equipo debe conocer la estructura `web/wp` + `web/app`.

## Pendientes

- Confirmar hosting de staging/producción.
- Confirmar PHP 8.4 vs 8.5 al momento de crear el proyecto.
- Confirmar si se usa Redis para object cache.
