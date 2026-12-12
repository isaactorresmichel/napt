# T-011 — Migración ola 3: tienda y 33 productos

- **Estado:** ⏳ pending
- **Prioridad:** media
- **Depende de:** T-007
- **Documentos:** [`docs/06-plan-migracion-elementor.md`](../docs/06-plan-migracion-elementor.md), [`docs/03-base-de-datos.md`](../docs/03-base-de-datos.md), [`docs/09-mapa-urls-y-redirects.md`](../docs/09-mapa-urls-y-redirects.md), [`docs/12-paridad-visual-1a1.md`](../docs/12-paridad-visual-1a1.md), [`docs/qa/evidencia/README.md`](../docs/qa/evidencia/README.md)

## Contexto

Ola 3 del plan de migración: tienda. Alcance: 33 productos con sus slugs EN/ES,
más Services EN/ES diferido desde la Ola 2 (ver notas de alcance).

## Alcance

- **33 productos** EN/ES con precios actuales; sin pedidos históricos.
- Shop, producto, carrito, checkout y mi cuenta.
- Plantillas Woo del tema hijo para 1:1.
- **Services EN/ES** (`/services/`, `/es/servicios/`) con la plantilla de archivo
  Woo, no con contenido estático; criterios en las notas de alcance de abajo.
- Shop, cart, checkout y my-account EN/ES con las plantillas del tema hijo.
- **Sin migración de pedidos**: el historial de A queda archivado; en B solo se
  registra un pedido de prueba en sandbox.

## Notas de alcance

### Services EN/ES — diferido desde la Ola 2

En B son los placeholders **26** (`/services/`) y **27** (`/es/servicios/`); en
A son las páginas **30** y **475**.

En A `/services/` **no es una landing**: es la **página de tienda de
WooCommerce** (`woocommerce_shop_page_id = 30`) servida con el **archivo de
categorías de producto**, y `/es/servicios/` (475) está **vacía** (solo el H1).
La estructura (4 filas alternadas imagen/texto, badge PayPal, sidebar con menú,
categorías y carrito) está en `docs/06` §“Ola 3 — Tienda”. Sin categorías ni
productos en B no hay 1:1 posible ni enlaces válidos; por decisión del
arquitecto (2026-12-08) no se construye con contenido estático. Los
placeholders 26/27 se mantienen sin editar para no dejar enlaces de menú rotos.

**Criterios para retomarlo:**

1. Categorías de producto EN/ES creadas en B con descripción e imágenes.
2. Plantilla de archivo Woo del tema hijo en paridad 1:1 (filas alternadas +
   sidebar) con datos reales.
3. Resuelto el mapeo `/services/` vs `/shop/` (ver
   [`docs/09`](../docs/09-mapa-urls-y-redirects.md)).
4. QA 1:1 en 1440/1024/768/390/360 y verificación de enlaces.

## Criterios de aceptación

> **Adaptaciones de comando.** (1) A no tiene `wp-cli` en el contenedor
> (`wp: not found`), así que su lado se lee por SQL en `mariadb`. (2) Los IDs de
> producto **no son comparables** entre A y B (B los crea nuevos); la clave de
> comparación es el **slug**, que `docs/09` obliga a conservar.

### 1. 33 productos publicados

```bash
cd napt-next && make wp ARGS="post list --post_type=product --format=count"
```

→ `33` (EN + traducciones ES; no se cuentan borradores).

- [ ] `33` productos publicados.

### 2. 0 productos sin traducción ES

```bash
cd napt-next && docker compose exec -T -u www-data php-fpm wp --path=/var/www/html/web/wp eval '$n=0; foreach (get_posts(["post_type"=>"product","numberposts"=>-1,"post_status"=>"publish","lang"=>""]) as $p) { if (!pll_get_post($p->ID,"es")) { $n++; echo $p->ID."\n"; } } echo "sin_es=".$n."\n";'
```

→ `sin_es=0`, sin IDs listados.

- [ ] `sin_es=0`.

### 3. Precios idénticos a A

```bash
cd napt-next && docker compose exec -T -u www-data php-fpm wp --path=/var/www/html/web/wp eval 'foreach (get_posts(["post_type"=>"product","numberposts"=>-1,"post_status"=>"publish","lang"=>""]) as $p) { echo $p->post_name.",".get_post_meta($p->ID,"_price",true)."\n"; }' | sort > /tmp/precios-B.csv

cd napt-legacy && docker compose -f .docker/docker-compose.local.yml exec -T mariadb mariadb -u wp_napt -pnapt_local_dev wordpress_napt -N -B -e "SELECT p.post_name, pm.meta_value FROM wp_posts p JOIN wp_postmeta pm ON pm.post_id=p.ID AND pm.meta_key='_price' WHERE p.post_type='product' AND p.post_status='publish' ORDER BY p.post_name;" | awk -F'\t' 'NF{print $1","$2}' | sort > /tmp/precios-A.csv

diff /tmp/precios-A.csv /tmp/precios-B.csv
```

→ `diff` **sin salida** (0 líneas): mismo slug y mismo `_price` en las 33 filas
de A y B. A publica hoy **33** productos; si el conteo difiere, es fallo.

- [ ] `diff` vacío.
- [ ] 33 filas en ambos lados.

### 4. Las 33 rutas de producto responden `200`

```bash
cd napt-next && docker compose exec -T -u www-data php-fpm wp --path=/var/www/html/web/wp eval 'foreach (get_posts(["post_type"=>"product","numberposts"=>-1,"post_status"=>"publish","lang"=>""]) as $p) { echo get_permalink($p)."\n"; }' | while read -r u; do curl -so /dev/null -w "%{http_code} $u\n" "$u"; done
```

→ **33 líneas `200`**. `get_permalink()` respeta el idioma de cada producto, así
que la lista cubre `/product/<slug>/` (EN) y `/es/product/<slug>/` (ES); la base
`/product/` la añade WooCommerce (ver `docs/09`).

- [ ] 33/33 en `200`.

### 5. Shop, cart, checkout y my-account EN/ES en `200`

```bash
for p in /shop/ /es/tienda/ /cart/ /es/carrito-de-compras/ /checkout/ /es/caja/ /my-account/ /es/mi-cuenta/; do curl -so /dev/null -w "%{http_code} $p\n" "http://napt-next.localhost:8090$p"; done
```

→ **8 líneas `200`** (status final tras redirects; sin `force-ssl` local).

- [ ] 8/8 en `200`.

### 6. `/services/` renderiza el archivo Woo, no contenido estático

```bash
cd napt-next && make wp ARGS="option get woocommerce_shop_page_id"   # ID de Services en B
curl -s http://napt-next.localhost:8090/services/ | grep -c 'product-category'        # ≥ 4 (una por categoría)
curl -s http://napt-next.localhost:8090/services/ | grep -c 'elementor-widget-'       # 0 en el cuerpo
```

- La página de tienda (`woocommerce_shop_page_id`) es **Services**, no `/shop/`
  (mapeo decidido en esta tarea y registrado en `docs/09`).
- La plantilla de archivo del tema hijo muestra las **4 categorías** con
  descripción e imagen, la **sidebar** (menú, categorías, carrito) y el **badge
  PayPal**, en paridad con A.
- **0 contenido estático embebido**: el cuerpo no lleva filas ni bloques
  Elementor con el contenido de la landing; todo sale del archivo Woo.

- [ ] `woocommerce_shop_page_id` apunta a Services y `/es/servicios/` responde `200`.
- [ ] 4 categorías, sidebar y badge PayPal visibles.
- [ ] 0 contenido estático embebido.
- [ ] Mapeo `/services/` ↔ `/shop/` documentado en `docs/09`.

### 7. Checkout de prueba en sandbox

```bash
cd napt-next && make wp ARGS="wc shop_order list --format=count"                       # 1
cd napt-next && make wp ARGS="option get woocommerce-ppcp-settings --format=json" | jq '.sandbox_on'   # true / 1
```

- **1 pedido** creado de punta a punta con **PayPal Payments en sandbox**
  (cuenta sandbox, transacción visible en el panel de PayPal sandbox).
- **0 pedidos live**: `wc shop_order list --format=count` = 1 y su método de pago
  es el gateway en sandbox; no hay cargos reales.
- Requiere credenciales de **PayPal sandbox**; si no están disponibles, la tarea
  queda `blocked` en este punto (no se simula un pedido sin pasarela).

- [ ] 1 pedido sandbox registrado.
- [ ] 0 pedidos live.

### 8. QA visual de las 5 plantillas

```bash
cd napt-workspace && node scripts/visual-baseline.mjs http://napt-next.localhost:8090 docs/visual-baseline-b
jq '.summary' docs/visual-baseline-b/manifest.json
jq '[.entries[] | select(.page | test("^(shop|product|cart|checkout|account)-")) | select(.captured)] | length' docs/visual-baseline-b/manifest.json
```

→ **40 capturadas** (5 plantillas × EN/ES × 4 breakpoints), `notCaptured = 0`,
`failures = 0`; geometría Δ ≤ ±2 CSS px contra `docs/visual-baseline/manifest.json`
y desviaciones registradas en `docs/12`. `/es/tienda/` es excepción aprobada de A
(no existe en A: se compara contra `/shop/`, ver `docs/12`).

- [ ] 40/40 capturadas en 1440/1024/768/390.
- [ ] Δ ≤ ±2 px fuera de desviaciones registradas.

## Evidencia

(pendiente)

Ruta según [`docs/qa/evidencia/README.md`](../docs/qa/evidencia/README.md):
`docs/qa/evidencia/T-011/<YYYY-MM-DD>-local-<slug>/` — se versionan `report.md`
y `manifest.json`; capturas, diffs y traces quedan fuera de Git.
