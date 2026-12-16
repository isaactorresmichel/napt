# Auditoría productos y medios — napt-progressive

**Fecha:** 2026-12-14 (UTC) · **Alcance:** solo lectura · **Sitio:** http://napt-progressive.localhost:8100
**Fuentes:** `content/manifest/products.json`, `content/manifest/media.json` vs WordPress/WooCommerce en vivo (`wp ... --format=json`, SQL `SELECT`).

## Resultado

| Área | Esperado | En vivo | Coinciden | Diferencias |
|---|---:|---:|---:|---:|
| Productos | 33 (17 EN / 16 ES) | 33 | 14 | 19 |
| Con imagen destacada | 33 | 33 | 33 | 0 |
| Adjuntos del manifest | 29 | 30 | 29 | 1 extra |
| Adjuntos con ruta `2017/…` | 28 | 28 | 28 | 0 |
| Adjuntos con alt vacío | 29 | 29 | 29 | 0 |
| Archivos faltantes en disco | 0 | 0 | — | 0 |

- Slugs: **33/33** coinciden. `_napt_legacy_id` coincide con el ID legacy en **33/33**. Idiomas: **17 EN / 16 ES**.
- Precio, precio regular, precio de oferta y stock: **33/33** coinciden. 11 productos sin precio y `outofstock`, coherente con el manifest.
- Producto **256** (`group-nutrition-and-education-speaking`): solo EN, sin `_napt_legacy_translation_id`. Correcto.
- Thumbnails: **33/33** apuntan al adjunto con el mismo `_wp_attached_file` que el manifest; **0** productos sin imagen y **0** adjuntos referenciados inexistentes.

## Diferencias (no corregidas)

**Categorías — 19 productos (16 ES + 3 EN).** El sitio en vivo solo tiene 4 términos `product_cat` con slugs en inglés (`personal-training`, `running-coaching`, `nutrition-coaching`, `other-services`). El manifest espera slugs en español para los 16 productos ES y `running` (no `running-coaching`) para 3 EN.

| Productos | Esperado (manifest) | En vivo |
|---|---|---|
| 486–490, 495 (ES) | `entrenamiento-personal` | `personal-training` |
| 491, 492, 496 (ES) | `coaching-de-running` | `running-coaching` |
| 497, 498, 499 (ES) | `consulta-de-nutricion` | `nutrition-coaching` |
| 501, 502, 503, 506 (ES) | `otros-servicios` | `other-services` |
| 138, 140, 248 (EN) | `running` | `running-coaching` |

**Medios.** 29/29 adjuntos del manifest presentes con ruta y archivo correctos (28 bajo `2017/` + `woocommerce-placeholder.png` en raíz, tal como define el manifest). Hay **1 adjunto extra**: ID 4, `2026/12/woocommerce-placeholder.webp`, generado por WooCommerce 11.3.1 (no viene del legacy; no lo usa ningún producto). El manifest incluye además el placeholder PNG en raíz.

**Imágenes sin producto.** 15 adjuntos no son thumbnail de ningún producto: 13 legacy usados por páginas/tema/slider o sin uso, y los 2 placeholders de WooCommerce. De ellos, **5 no tienen uso declarado en el manifest** (copias legacy intencionales): `2017/02/running.jpg`, `2017/04/final-challenge-training.jpg`, `2017/04/final-nutrition-consultation.jpg`, `2017/05/basic-consultation.jpg`, `2017/04/sports-nutrition.jpg`. No hay huérfanos no intencionales ni rutas incorrectas.

**Nota del manifest.** El campo `source.note` indica 15 servicios sin precio/`outofstock`; el conteo real del propio manifest es **11** productos sin precio y `outofstock`. Inconsistencia de documentación, no de datos.

## Evidencia

```text
wp wc product list --per_page=100 --format=json        -> 33 productos
wp post list --post_type=product --format=count        -> 33
wp post list --post_type=attachment --format=count     -> 30
SQL product meta (_price/_regular_price/_sale_price/
  _stock_status/_thumbnail_id/_napt_legacy_*)          -> 33/33 match
SQL _wp_attached_file / _wp_attachment_image_alt       -> 29/29 rutas y alt vacío
uploads volumen: 28 originales 2017/… + placeholders    -> 0 archivos faltantes
```

Archivos: `products-media-report.json` (detalle por producto y adjunto) y `summary.json` (conteos).
Sin cambios en `napt-legacy` ni `napt-next` (`git status` limpio para ambas rutas).
