# Auditoría UI ES final — selector, cadenas, menús y sidebar

**Fecha:** 2026-12-14 · **Modo:** solo lectura · **Sitio:** http://napt-progressive.localhost:8100
**Sin cambios** en tema, BD, HTML, nginx, compose, A ni B.

## 1. Selector de idioma

Verificado en EN y ES a 1440/1024/768/390 (8 combinaciones).

| Ancho | Selector | Banderas | Labels EN/ES | Caja UL |
|---:|---|---|---|---|
| 1440 | visible | 2/2 (18×12) | en DOM, `display:none` | 46×12 |
| 1024 | visible | 2/2 (18×12) | en DOM, `display:none` | 46×12 |
| 768 | visible | 2/2 (18×12) | en DOM, `display:none` | 23×24 (apiladas) |
| 390 | visible | 2/2 (18×12) | en DOM, `display:none` | 23×24 (apiladas) |

- Banderas correctas: EN = Canadá (`ca`), ES = México (`mx`); enlaces EN/ES apuntan a la traducción de la página actual.
- Las etiquetas “EN/ES” existen en el DOM pero están ocultas; visualmente solo banderas, igual que A.
- **A11y:** `alt=""` y sin `aria-label`; A tenía `alt="English"`/`alt="Español"` (UI-08).
- `hreflang` en-US/es-ES frente a en-CA/es-MX de A (config de locale, sin efecto visual).

## 2. Barrido de cadenas EN visibles (9 páginas)

Sin cadenas de UI en inglés salvo estos casos:

| Página | Cadena | Ubicación | Origen |
|---|---|---|---|
| `/es/servicios/` | `Menu` | `aside h3` | título de widget (config) |
| `/es/servicios/` | `Services` | `aside h3` | título de widget (config) |
| `/es/servicios/` | `Uncategorized` | `aside a` | categoría default sin traducir |
| `/es/contacto/` | `Name *`, `Email *`, `Message *` | labels Ninja Forms | configuración del formulario (A igual) |
| `/es/contacto/` | `Contact Me - Copy` | título del formulario | configuración (A igual) |

- **Neutrales (no son fuga):** “Blog”, “Videos” se escriben igual en ES.
- **Contenido, no UI:** marca “Nutrition and Personal Training”, títulos de vídeos (`SWIMMING SISTERS`, `PADDLES SWIMMING`), nombres de producto y fechas.
- Cart/checkout/account en español; la notice “has been added to your cart” aparece en inglés solo si el carrito se llena desde una URL EN. Con flujo iniciado en ES, todo en español.
- `/es/caja/` con carrito vacío redirige a `/es/carrito-de-compras/`; con producto responde 200 y textos ES.

## 3. Menús, footer y sidebar

**Menú ES (header):** Inicio, Acerca de nosotros, Servicios, Blog, Videos, Contacto (6/6, orden de A). Todos sin slash final → 301 adicional. “Servicios” enlaza a `/es/services/`.

**`/es/services/` (D-25):** responde **200**, con el mismo `title`, H1 “Servicios” y 6 productos que `/es/servicios/`, **sin canonical**. La regla 410 de docs/09 no está aplicada; el menú ES apunta ahí. Es el hallazgo de mayor impacto (UI-01).

**Footer ES:**
- `#footer-top` traducido (“¡Gracias por contactarme!” + “Llama o enví…”) y oculto en contacto/videos/blog como A.
- Enlace “Blog” apunta a `/blog/` (EN); A hace lo mismo (UI-06).
- **No se imprime el menú social**: `widget_nav_menu-3` apunta a `nav_menu=2`, que no existe (los menús actuales son 20–24). A mostraba Facebook/Twitter/Youtube (UI-02).
- Email, teléfono y firma vacíos (theme mods); A los mostraba (UI-03, D-14).

**Sidebar:** solo se imprime en el archivo de tienda (`/es/servicios/`), igual que A solo en `/services/`. En ES muestra:
- Menú “Tienda” con Mi cuenta / Carrito de compras / Términos y condiciones (el item “Cerrar sesión” queda oculto, igual que A).
- Categorías con nombres ES, pero título “Services” y categoría “Uncategorized”.
- Carrito “Carrito”.
- Cart/checkout/account sin sidebar (paridad con A).

## 4. Hallazgos para Deferred (no corregidos)

| ID | Severidad | Hallazgo | Ref. |
|---|---|---|---|
| UI-01 | media-alta | `/es/services/` 200 duplica `/es/servicios/`, sin canonical; el menú ES enlaza ahí | D-25 / AUD-02 |
| UI-02 | media | Footer sin menú social por widget apuntando a menú inexistente (2) | C-08-04 config |
| UI-03 | media | Footer sin email/teléfono/firma | D-14 |
| UI-04 | baja | Títulos “Menu”/“Services” y “Uncategorized” en sidebar ES | D-23 / PM-08 |
| UI-05 | baja | Labels y título del formulario en inglés (paridad con A) | C-08-05 |
| UI-06 | baja | Enlace “Blog” del footer a `/blog/` EN desde ES (paridad A) | D-25 |
| UI-07 | baja | 6 items de menú sin slash final → 1 hop extra (paridad A) | D-25 |
| UI-08 | baja | Banderas sin `alt`/`aria-label` (A sí los tenía) | D-08 a11y |
| UI-09 | info | Labels EN/ES ocultos; solo banderas (igual que A) | — |
| UI-10 | info | hreflang en-US/es-ES vs en-CA/es-MX de A | config |
| UI-11 | media | `/es/terminos-y-condiciones/` sin cuerpo legal | D-05 |
| UI-12 | info | Conteo de categoría “Otros servicios (4)” vs 5 de A | auditoría productos |

## 5. Evidencia

- Capturas: `content/qa/ui-es-final/` (8 de header + 9 de página) y datos crudos en `ui-es-final.json`.
- Playwright 1440/1024/768/390 para selector y texto visible; `curl` para estados HTTP, canonical y markup de menús/footer/sidebar.
- Datos: 7 cadenas EN de UI (3 sidebar, 4 formulario), 0 fugas en el resto de páginas; 2 banderas visibles en 8/8 comprobaciones.

## 6. Límites

- No se probó checkout E2E: bloqueado por D-46/D-48 (sin pasarela).
- La sesión de carrito usada para verificar textos no contiene datos de cliente.

**Estado:** auditoría completa (100%); UI ES correcta en lo esencial, con UI-01/UI-02/UI-03 para Deferred.
