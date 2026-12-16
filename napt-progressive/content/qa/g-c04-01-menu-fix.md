# G-C04-01 — Enlace ES “Servicios” corregido

**Fecha:** 2026-12-14 · **Alcance:** solo `_menu_item_url` del ítem 129 · sin tema/HTML/nginx/compose/A/B.

## Cambio

| Campo | Antes | Después |
|---|---|---|
| `nav_menu_item` 129 (`Menu principal`, ES) | `/es/services/` | **`/es/servicios/`** |

Destino: página C 89 → `http://napt-progressive.localhost:8100/es/servicios/`.

Resto de ítems intactos: 127 Inicio `/es/inicio`, 128 Acerca de nosotros `/es/nosotros`, 130 Blog `/es/blog-es`, 131 Videos `/es/videos-es`, 132 Contacto `/es/contacto`.

## Evidencia

| Verificación | Resultado |
|---|---|
| Header en `/es/inicio/` | `Servicios` → `/es/servicios/`; sin `/es/services/` |
| Header en `/es/servicios/` | `Servicios` → `/es/servicios/`; sin `/es/services/` |
| Destino `/es/servicios/` | **200**, sin redirect |
| `/es/services/` | 200 (no se tocó; D-25 sigue abierto) |
| `wp menu item list 23` | 129 con `/es/servicios/` |
| Otros ítems del menú 23 | sin cambios |

**Estado:** enlace corregido; **G-C04-01 cerrado** (el ítem ya no apunta a `/es/services/`). D-25 permanece abierto y no se modificó.

JSON: `g-c04-01-menu-fix.json`.
