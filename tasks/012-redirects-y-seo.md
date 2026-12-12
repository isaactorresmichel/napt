# T-012 — Redirects y SEO

- **Estado:** ⏳ pending
- **Prioridad:** media
- **Depende de:** T-010
- **Documentos:** [`docs/09-mapa-urls-y-redirects.md`](../docs/09-mapa-urls-y-redirects.md), [`docs/06-plan-migracion-elementor.md`](../docs/06-plan-migracion-elementor.md)

## Contexto

Cierre de URLs y SEO tras las olas de contenido (Ola 4 de
[`docs/06`](../docs/06-plan-migracion-elementor.md)). El alcance general es
“redirects y SEO”; el detalle está **por definir**.

## Alcance

- Redirects 301, SEO (Rank Math), sitemap, robots y Search Console.
- **Alcance por definir**: no se detalla aquí para no inventar contenido.
- Decisión ya tomada (fuera de esta tarea): **`/es/` responde `301` a
  `/es/inicio/`**, que es la URL canónica del Home ES. Se aplica en A y en B; no
  se sirve `/es/` con `200` en ningún entorno (ver
  [`docs/09`](../docs/09-mapa-urls-y-redirects.md) y
  [`docs/10`](../docs/10-staging-y-despliegue.md)).

## Notas de alcance

- Se ejecuta **después de las olas de contenido** (T-010 y T-011), planificada
  junto con la Ola 3 de tienda.
- El mapeo `/services/` vs `/shop/` se decide en T-011; esta tarea solo aplica
  los redirects resultantes.
- La lista de URLs EN/ES vigente está en
  [`docs/09`](../docs/09-mapa-urls-y-redirects.md).

## Criterios de aceptación

- [ ] Alcance por definir.

## Evidencia

(pendiente)
