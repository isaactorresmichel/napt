# Fix de layout — /services/ y /es/servicios/

**Causa:** WooCommerce 11 eliminó de `content-product_cat.php` los wrappers
`div.thumbnail` / `div.content` y dejó de imprimir la descripción y el título
con la primera palabra en `<span>`. El CSS legacy de A depende de ese markup y
A lo resolvía con un override 2.6.1 más dos hooks en `lib/setup.php`.

**Cambios (solo child):**
- `woocommerce/content-product_cat.php`: port 1:1 de A 2.6.1; PayPal apunta a
  `assets/images/paypal.png` del child.
- `functions.php`: `woocommerce_after_subcategory_title` imprime la descripción;
  `woocommerce_shop_loop_subcategory_title` reemplaza el título por el markup de A.

**Resultado:** 4 categorías con thumbnail, contenido, descripción, PayPal y
sidebar en EN/ES; alternancia imagen/texto en 1440/1024 y apilado en 768/390,
igual que A. `/services/` y `/es/servicios/` responden 200; sin fatales.

Capturas: `before/` (segunda pasada previa) y `after/` (post-fix) por viewport.
