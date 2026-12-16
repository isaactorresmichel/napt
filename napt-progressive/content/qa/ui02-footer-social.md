# UI-02 — Redes sociales en el footer

**Fecha:** 2026-12-14 · **Alcance:** solo widget en BD de C · sin tema/HTML/nginx/compose/A/B · sin rebuild.

## Resultado

**UI-02 cerrado:** el footer de C muestra las 3 redes sociales en EN y ES, con las mismas URLs que A.

## Antes / después

| Elemento | Antes | Después |
|---|---|---|
| `sidebars_widgets.sidebar-footer` | `["nav_menu-3"]` | `["nav_menu-3"]` (sin cambios) |
| `widget_nav_menu[3]` | `{"nav_menu":2}` (menú inexistente) | `{"nav_menu":20}` (Social Networks) |
| Redes en footer EN | 0 | **3** |
| Redes en footer ES | 0 | **3** |

Se mantuvieron título (`null`), orden y `pll_lang` (`null`) como en A; solo cambió el ID de menú.

## Referencia A

- `sidebar-footer`: `["nav_menu-2"]`.
- `widget_nav_menu[2]`: `{"nav_menu":2}` → Social Networks.
- Footer con 3 redes, mismas URLs.

## Evidencia

| Página | HTTP | `<footer>` | Redes | URLs |
|---|---|---:|---:|---|
| `/` | 200 | sí | 3 | Twitter, Facebook, YouTube |
| `/es/inicio/` | 200 | sí | 3 | Twitter, Facebook, YouTube |

URLs verificadas (idénticas a A):
`https://twitter.com/carla.dimitrescu`, `https://www.facebook.com/carla.dimitrescu`, `https://www.youtube.com/channel/UCefWIznXfNVoRzl7y36eqRQ`.

Sin cambios en tema/HTML/nginx/compose ni en A; A/B git limpio. JSON: `ui02-footer-social.json`.
