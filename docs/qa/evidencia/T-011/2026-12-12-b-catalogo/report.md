# T-011 — Catálogo de la tienda en B (fases 1–4): verificación

- **Fecha:** 2026-12-12 (local).
- **Sitios:** B `http://napt-next.localhost:8090`; A `http://napt-legacy.localhost:8080` (solo lectura).
- **Versiones:** workspace `93108d7`; `napt-next` `d0bbf37` (archivo Woo: `08715c6` y `c32e82d`, 2026-12-09).
- **Alcance:** inventario de A, categorías y productos EN/ES, `/services/` como archivo Woo.
- **Veredicto:** **parcial**. Estructura, alcance de 34 productos y `/es/tienda/`
  verificados; el cierre de T-011 sigue pendiente por plantillas y QA visual (AC7).

## 1. Inventario de A (SQL, solo lectura)

```bash
cd napt-legacy && docker compose -f .docker/docker-compose.local.yml exec -T mariadb \
  mariadb -u wp_napt -pnapt_local_dev wordpress_napt -N -B -e "..."
```

| Dato | Valor |
|---|---|
| Productos publicados | **33** = 17 EN + 16 ES |
| Productos con imagen destacada | **33/33** |
| Productos con precio (`_price` con valor) | 22; 6 con `_price` vacío y 5 sin fila `_price` |
| Tipos de producto | 33 simples (0 variables) |
| Categorías `product_cat` | 10: 4 EN + `Uncategorized` y 4 ES + `Sin categoría` |
| Categorías con imagen y descripción | 4/4 por idioma (`Uncategorized` sin imagen) |
| Adjuntos | 29 |
| EN sin traducción ES en A | `group-nutrition-and-education-speaking` (A 256) |

Inventario crudo: `/tmp/napt-A-inventory.json` (scratch, no versionado).

## 2. Catálogo en B

El catálogo ya estaba creado en B desde el **2026-12-09** (migración no versionada;
commits del tema `08715c6` y `c32e82d`). Esta ejecución lo verificó, no lo recreó.

| Comprobación | Resultado |
|---|---|
| `wp post list --post_type=product --format=count` | **34** (17 EN + 17 ES) |
| `sin_es` (AC2) | **0** |
| Rutas de producto EN/ES | **34/34 `200`** |
| Categorías | 10 términos; 4 pares EN/ES + `Uncategorized`/`uncategorized-es` |
| Imágenes de producto | 34/34 con `_thumbnail_id` |
| Adjuntos | 31 |
| Precios (22 productos con precio) | `diff` A vs B **vacío** |

Producto extra respecto a A: `charlas-de-nutricion-y-educacion-para-grupos`
(ID 151, ES), traducción asistida del EN 256, marcada
`_napt_translation_status=assisted_pending_editorial` y
`_napt_translation_source=A:256`.

## 3. `/services/` como archivo Woo

| Comprobación | Resultado |
|---|---|
| `woocommerce_shop_page_id` | **26** (Services) |
| `GET /services/` | **200**; H1 `Services` |
| `GET /es/servicios/` | **200**; H1 `Servicios` |
| `GET /shop/` | **200** (página 6, sin redirect) |
| `product-category` en el HTML | 13 |
| `elementor-widget-` en el HTML | **0** |
| Conteos 6.5 EN | `Personal Training (6)`, `Running Coaching (3)`, `Nutrition Coaching (3)`, `Other services available (5)` |
| Conteos en `/es/servicios/` | `Entrenamiento personal (6)`, `Coaching de running (3)`, `Consulta de nutrición (3)`, `Otros servicios disponibles (5)` (A: 4) |
| Badge PayPal | **4** `<img class="paypal">` |
| Sidebar | `widget_nav_menu` → `widget_product_categories` → `widget_shopping_cart` |
| Encabezados de sidebar | `<h3>Menu</h3>`, `<h3>Services</h3>`, `<h3>Cart</h3>` |
| Entradas de categoría en sidebar | 5, incluida `uncategorized` |
| 6.8 footer | `#footer-top` tras `</aside>`; contacto sigue literal en `footer.php` (pendiente de T-011) |

## 4. Hallazgos y desviaciones

1. **33 vs 34 (decisión pendiente).** A tiene 33 (17 EN + 16 ES) y su EN 256 no
   tiene traducción ES. AC1 exige 33 en B y AC3 un `diff` vacío; AC2 exige
   `sin_es=0`. Con 34 se cumple AC2 pero fallan AC1 y AC3; con 33 (réplica de A)
   se cumple AC1 y falla AC2 en 1 producto. No se modifica contenido sin decisión.
2. **AC3 no puede dar vacío tal como está escrito.** El comando de A devuelve
   **28 filas**, no 33: 5 productos ES no tienen fila `_price` (el `JOIN` los
   excluye). El comando de B enumera los 34 publicados. El `diff` actual muestra
   6 líneas extra: las 5 ES sin `_price` en A + la traducción asistida 151. Los
   **22 precios con valor son idénticos** (0 diferencias reales).
3. **AC6.6/6.7: selector desalineado.** B renderiza
   `<aside class="napt-woo__sidebar sidebar">` (A: `<aside class="sidebar">`);
   el `sed -n '/<aside class="sidebar"/'` del AC no casa, aunque la estructura,
   el orden y las 5 entradas son correctos. El CSS del tema hijo depende de
   `.napt-woo__sidebar`.
4. **Copy corregido en B (desviación de 1:1).** `loosing`→`losing`,
   `Montly`→`Monthly` (249) y `carreara`→`carrera` (descripción ES), además de
   reescribir enlaces internos de A (`local.../contact`) a `/contact/` y
   `/es/contacto/`. No hay otras diferencias de texto.
5. **ES `Uncategorized`.** B usa nombre `Uncategorized` y slug `uncategorized-es`;
   A usa `Sin categoría` / `sin-categoria`. La sidebar ES lo muestra como
   «Sin categoría», pero la URL del archivo ES difiere de A.
6. **`/es/tienda/` responde 404.** Resuelto el 2026-12-12 con la página ES 158
   (`tienda`), traducción de `/shop/` (6); ver §6.

## 5. Evidencia de estado

- `git status --short` en workspace y en `napt-next`: **vacío**.
- No se modificó A ni el contenido/BD de B en esta ejecución.

## 6. Actualización 2026-12-12 — AC, migración versionada y tienda ES

Decisión del usuario: **mantener 34 productos** (17 EN + 17 ES). Se ajustaron
AC1/AC3/AC6.6/6.7 de `tasks/011` a los datos reales.

| Comprobación | Comando | Resultado |
|---|---|---|
| Productos publicados (AC1) | `wp post list --post_type=product --format=count` | **34** |
| Precios con `_price` (AC3) | `diff /tmp/precios-A.csv /tmp/precios-B.csv` | **vacío**, 22 filas por lado |
| Sidebar 6.6 | `sed -n '/<aside class="[^"]*sidebar"/' /tmp/services-b.html` | 5 entradas, incluida `uncategorized` |
| Sidebar 6.7 | idem | `nav_menu` → `product_categories` → `shopping_cart`; `Menu/Services/Cart` |
| `/es/tienda/` (AC5) | `curl` tras crear la página 158 | **`200`**, H1 `Tienda` |
| `/shop/`, `/services/`, `/es/servicios/` | `curl` | **`200`** los tres |
| Shop page | `wp option get woocommerce_shop_page_id` | **26** (sin cambios) |

- Página ES **158** (`tienda`): `post_status=publish`, idioma `es`, enlazada a
  la **6** (`/shop/`). Es página vacía, equivalente a `/shop/`; la shop archive
  EN/ES sigue en 26/27 (`/services/`, `/es/servicios/`).
- **Migración reproducible:** `scripts/wp-migrate-woo-catalog.php` (WP-CLI
  `eval-file` dentro de B, inventario JSON como argumento). Sin credenciales,
  rutas personales ni PII; validado con `php -l`.
- `/checkout/` y `/es/caja/` responden `302` sin carrito (esperado; con producto,
  `200`). No se ejecutaron pagos ni pedidos.
- No se modificó A. Sin capturas ni dumps versionados.

### Estado de git

- Workspace: commit `docs(tasks): alinear AC de T-011 a 34 productos, versionar migración y tienda ES`.
- `git status --short`: **vacío**.
