# Auditoría consola y red — C (napt-progressive)

**Fecha:** 2026-12-14T06:02:42+00:00 UTC · **Sitio:** http://napt-progressive.localhost:8100 · **Chromium** 1440×900 · **Solo GET**

## Resumen

| Métrica | Valor |
|---|---:|
| Páginas auditadas | 16 |
| HTTP 200 | 16 |
| Páginas con errores locales | 0 |
| Errores JS de consola (locales) | 0 |
| Pageerrors | 0 |
| Requests fallidos (locales) | 0 |
| Assets 404/4xx/5xx | 0 |
| Mixed content | 0 |
| Warnings de consola | 0 |
| Errores externos (bloqueados) | 34 |
| Requests externos bloqueados | 34 |
| Requests no-GET bloqueados | 0 |

## Páginas

| Página | Status | Título | JS local | Pageerrors | Fallidos | 404 | Externos | Resultado |
|---|---:|---|---:|---:|---:|---:|---:|---|
| `/` | 200 | Nutrition and Personal Training | 0 | 0 | 0 | 0 | 2 | warnings |
| `/es/inicio/` | 200 | Nutrition and Personal Training | 0 | 0 | 0 | 0 | 2 | warnings |
| `/about-us/` | 200 | About us – Nutrition and Personal Traini | 0 | 0 | 0 | 0 | 2 | warnings |
| `/es/nosotros/` | 200 | Acerca de nosotros – Nutrition and Perso | 0 | 0 | 0 | 0 | 2 | warnings |
| `/services/` | 200 | Services – Nutrition and Personal Traini | 0 | 0 | 0 | 0 | 2 | warnings |
| `/videos/` | 200 | Videos – Nutrition and Personal Training | 0 | 0 | 0 | 0 | 2 | warnings |
| `/es/videos-es/` | 200 | Videos – Nutrition and Personal Training | 0 | 0 | 0 | 0 | 2 | warnings |
| `/contact/` | 200 | Contact – Nutrition and Personal Trainin | 0 | 0 | 0 | 0 | 2 | warnings |
| `/es/contacto/` | 200 | Contacto – Nutrition and Personal Traini | 0 | 0 | 0 | 0 | 2 | warnings |
| `/terms-and-conditions/` | 200 | Terms and conditions – Nutrition and Per | 0 | 0 | 0 | 0 | 2 | warnings |
| `/blog/` | 200 | Blog – Nutrition and Personal Training | 0 | 0 | 0 | 0 | 2 | warnings |
| `/shop/` | 200 | Shop – Nutrition and Personal Training | 0 | 0 | 0 | 0 | 2 | warnings |
| `/product/personal-training-one-on-one-10-sessions/` | 200 | One on One – Nutrition and Personal Trai | 0 | 0 | 0 | 0 | 3 | warnings |
| `/es/product/una-persona/` | 200 | Una persona – Nutrition and Personal Tra | 0 | 0 | 0 | 0 | 3 | warnings |
| `/cart/` | 200 | Cart – Nutrition and Personal Training | 0 | 0 | 0 | 0 | 2 | warnings |
| `/my-account/` | 200 | My account – Nutrition and Personal Trai | 0 | 0 | 0 | 0 | 2 | warnings |

## Hallazgos para Deferred

### F1. Sin errores locales en 16/16 páginas (info)

0 errores JS locales, 0 pageerrors, 0 requests fallidos, 0 respuestas 404/4xx de assets y 0 mixed content.

### F2. Dependencia de Google Fonts externas (low)

Cada página solicita https://fonts.googleapis.com/css?family=Open+Sans:300 y PT+Sans:400. Bloqueadas por la política de QA (abort), generan 2 errores de consola por página (32 en total). No es defecto funcional; sí dependencia externa (privacidad/rendimiento) para Deferred.

### F3. Emoji SVG externo de s.w.org en productos (low)

Las páginas de producto solicitan https://s.w.org/images/core/emoji/17.0.2/svg/1f50d.svg (loader de emojis de WordPress). Bloqueado en QA; 2 errores externos adicionales.

### F4. jQuery Migrate en modo logging (info)

16/16 páginas registran en consola: "JQMIGRATE: Migrate is installed with logging active, version 3.4.1" como type=log. No es error; ruido de diagnóstico (WP_DEBUG/SCRIPT_DEBUG en development).

## Política y limitaciones

- Recursos externos (Google Fonts, s.w.org) **bloqueados y registrados** con `abort`; no se forzaron.
- Cualquier request no-GET se bloqueó y registró (0 en esta pasada).
- Sin formularios, pagos ni login; solo navegación GET y scroll para disparar lazy-load.
- Los errores externos son consecuencia de la política de bloqueo, no defectos del sitio.

JSON completo: `console-network.json`. Sin cambios en tema, BD, HTML, nginx, compose, A ni B.
