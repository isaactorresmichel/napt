# Correcciones V-11, V-12 y V-13 — C (napt-progressive)

**Fecha:** 2026-12-14 · **Alcance:** solo BD de C + datos de A (solo lectura) · sin tema/compose/nginx/HTML/A/B · sin rebuild.

## Resumen

| Tarea | Estado | Detalle |
|---|---|---|
| V-11 About imágenes/DFI | **parcial** | `_thumbnail_id` y `dfiFeatured` asignados en EN (74) y ES (84); 3 imágenes DFI no visibles sin plugin; faltan derivadas 450×450 |
| V-12 Contact redes | **completado** | `contact-region` renderiza 3 iconos en EN/ES |
| V-13 Blog thumbnails | **completado** | `_thumbnail_id` en los 2 posts; blog EN muestra ambas imágenes |

## Cambios aplicados (BD C)

| Objeto | Campo | Antes | Después | Fuente A |
|---|---|---|---|---|
| page 74 `about-us` | `_thumbnail_id` | — | **51** (`2017/02/DSCN2241.jpg`) | page 28 → 109 |
| page 74 `about-us` | `dfiFeatured` | — | 3 entradas (serializado idéntico) | page 28 |
| page 84 `nosotros` | `_thumbnail_id` | — | **51** (`2017/02/DSCN2241.jpg`) | page 460 → 109 |
| page 84 `nosotros` | `dfiFeatured` | — | 3 entradas (serializado idéntico) | page 460 |
| widget `nav_menu-4` (`contact-region`) | `nav_menu` | 2 (inexistente) | **20** (Social Networks) | A: widget de contact-region con menú Social Networks |
| post 93 `online-training` | `_thumbnail_id` | — | **53** (`2017/02/IMG_1164.jpg`) | post 1 → 111 |
| post 94 `training-hills-can-be-fun` | `_thumbnail_id` | — | **50** (`2017/02/20160206_135722.jpg`) | post 95 → 108 |

`dfiFeatured` guardado (mismas rutas/claves que A):

```
/2017/02/run-compressed-450x450.jpg,/2017/02/run-compressed.jpg
/2017/02/IMG_0981-1-450x450.jpg,/2017/02/IMG_0981-1.jpg
/2017/02/IMG_0049-compressed-450x450.jpg,/2017/02/IMG_0049-compressed.jpg
```

## Verificación

- **V-11:** `/about-us/` y `/es/nosotros/` → 200 y featured image `DSCN2241` presente. Las 3 imágenes DFI **no** se pintan (plugin ausente).
- **V-12:** `/contact/` y `/es/contacto/` → 200 con **3 iconos**: Facebook, Twitter, YouTube. `sidebars_widgets.contact-region = ["nav_menu-4"]`; `widget_nav_menu[4].nav_menu = 20`.
- **V-13:** `/blog/` → 200 con `IMG_1164` y `20160206_135722` (2 cada uno); posts individuales muestran su thumbnail. `/es/blog-es/` → 200 sin imágenes porque no tiene posts (igual que A).

## Deferred

1. **D-V11-1 (bloqueante visual):** el plugin **Dynamic Featured Image** no está instalado (`Dynamic_Featured_Image` ausente). El tema `template-aboutus.php` solo pinta la featured image; las 3 imágenes DFI guardadas no aparecerán hasta instalar/activar el plugin. La meta ya es compatible.
2. **D-V11-2 (media):** faltan las derivadas `450x450` en C (`run-compressed`, `IMG_0981-1`, `IMG_0049-compressed`). Los originales full existen; regenerar/importar si se usa `thumb()`.
3. **D-V12-1 (bajo):** `sidebar-footer` (`nav_menu-3`) sigue con `nav_menu=2` inexistente; Social Networks del footer sin resolver, fuera de V-12.
4. **D-V12-2 (bajo):** `sidebar-primary` `nav_menu-2` apunta a `nav_menu=112` inexistente; fuera de V-12.
5. **D-V13-1 (info):** blog ES sin posts/thumbnails por falta de traducciones, mismo comportamiento que A.

Sin cambios en tema/compose/nginx/HTML ni en A. Sin PII.
