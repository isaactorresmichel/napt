# 03 — Base de datos legacy

## Metadatos del dump

| Campo | Valor |
|---|---|
| Archivo | `napt-legacy/db/dumps/wordpress.napt-2026-12-08.sql` |
| Fecha del dump | 2026-12-08 09:46:28 |
| Servidor origen | MariaDB 10.4.18 (Debian) |
| Base | `wordpress.napt` |
| Prefijo | `wp_` |
| Charset | `utf8mb4` / `utf8mb4_unicode_ci` |
| Tablas | 93 |
| Filas (tablas con INSERT) | 10,274 |
| Tamaño | 3.0 MB |
| SHA-256 | `c3b1f0edc0e826859536950baaac601b904dde700805d86fcda3f482e655af6f` |

El listado completo de tablas y filas está en [`anexos/esquema-bd.md`](anexos/esquema-bd.md).

> **`wp_woocommerce_sessions`:** 967 filas según el dump. Un conteo previo de 300
> (probablemente tomado en A después de que WooCommerce purgara sesiones
> expiradas) producía un total de 9,607; el dump es la fuente, así que el total
> es **10,274**.

---

## Decisiones de migración de datos

| Dato | Decisión |
|---|---|
| Productos | **Migrar los 33** (EN/ES) con precios, moneda y stock actuales |
| Pedidos | **Archivar** en A; no se migran a B |
| Clientes | **Archivar**; B solo crea cuentas de staff |
| Comentarios | No migrar (son notas de WooCommerce/desarrollo) |
| Envíos Ninja Forms | No migrar (PII) |
| WP ERP / CRM | No migrar |
| Tablas huérfanas | No migrar |
| EWWW / cachés / sesiones | No migrar |

### Configuración de WooCommerce a conservar

| Opción | Valor legacy |
|---|---|
| Moneda | USD |
| País base | Canadá (AB) |
| Precios incluyen impuesto | No |
| Impuesto | GST 5% |
| Cálculo de impuesto | Base |
| Guest checkout | Sí |
| Registro en checkout | Sí |
| Registro en Mi cuenta | No |
| Envío | Todos los países (servicios, sin envío físico) |

Los precios y el contenido se mantienen; las actualizaciones de contenido se harán después.

---

## Volumen por área

| Área | Datos |
|---|---|
| WordPress core | 323 posts, 5,064 postmeta, 135 comments, 437 usermeta, 522 options |
| Usuarios | 14 |
| WooCommerce | 72 pedidos, 133 order items, 957 order itemmeta, 40 product lookup, 967 sesiones |
| Ninja Forms | 2 formularios, 91 envíos (`nf_sub`), 8 campos, 176 action meta |
| WP ERP | 62 asientos contables, 16 chart types, 5 chart classes, 2 bancos; resto vacío |
| LayerSlider | 2 sliders |
| MasterSlider | 1 slider (plugin ausente) |
| Nextend Smart Slider | 1 slider, 4 slides (plugin ausente) |
| EWWW Image Optimizer | 501 registros de imágenes (plugin inactivo) |
| Polylang | 28 grupos de traducción, 2 idiomas, 5 menús |
| CRM legado | Tablas de Ukuu, ZeroBS y WP-CRM vacías (plugins ausentes) |

---

## Usuarios

14 cuentas. No se listan logins ni emails por privacidad; los logins se
sustituyen por identificadores genéricos.

| ID | Usuario | Rol principal | Notas |
|---:|---|---|---|
| 1 | `usuario_01` | Administrator + roles ERP | Cuenta de desarrollo (crayon.com.mx) |
| 2 | `usuario_02` | Shop manager + CRM manager | Cuenta de diseño |
| 3 | `usuario_03` | Subscriber + Shop manager + CRM manager + `create_users`/`delete_users` | Cuenta de la clienta; permisos atípicos que conviene revisar |
| 11 | `usuario_04` | Customer | Cuenta de agencia |
| 12 | `usuario_05` | Customer | |
| 13 | `usuario_06` | Customer | |
| 14 | `usuario_07` | Customer | |
| 15 | `usuario_08` | Customer | |
| 16 | `usuario_09` | Customer | |
| 17 | `usuario_10` | Customer | |
| 18 | `usuario_11` | Customer | El login contiene un espacio; revisar al migrar |
| 19 | `usuario_12` | Customer | |
| 20 | `usuario_13` | Customer | El login contiene un espacio |
| 21 | `usuario_14` | Customer | |

> Los hashes de contraseña están en formato phpass (`$P$`) y bcrypt (`$2y$`). **No se migran** a B: los clientes se archivan y solo se recrean cuentas de staff.

---

## Contenido

| Tipo | Cantidad | Estados |
|---|---:|---|
| Páginas | 21 publicadas + 1 borrador | EN/ES |
| Posts | 2 | `online-training`, `training-hills-can-be-fun` |
| Productos | 33 publicados | 18 con precio/stock, 15 “out of stock” por cotización |
| Videos (CPT) | 9 | |
| Sponsors (CPT) | 4 | |
| Órdenes | 72 | 62 processing, 7 completed, 3 cancelled |
| Envíos Ninja Forms | 91 | |
| Adjuntos | 29 | Todos de 2017 |
| Revisiones | 30 | |
| Items de menú | 23 | 5 menús |
| Comentarios | 135 | 133 aprobados, 2 pendientes |

### Fechas

- Primer post: 2017-02-10.
- Último pedido: 2026-11-14.
- Última modificación de contenido: 2026-11-21.

---

## Pedidos

| Año | Pedidos | Monto |
|---|---:|---:|
| 2017 | 11 | $462.45 |
| 2018 | 1 | $80.00 |
| 2019 | 1 | $78.75 |
| 2020 | 6 | $472.50 |
| 2021 | 24 | $1,564.50 |
| 2022 | 12 | $1,244.25 |
| 2023 | 2 | $173.25 |
| 2024 | 4 | $509.25 |
| 2025 | 1 | $47.25 |
| 2026 | 10 | $504.00 |
| **Total** | **72** | **$5,136.20** |

- **Métodos de pago:** PayPal Express 59, contra reembolso 8, PayPal estándar 5.
- **Países de facturación:** CA 19, MX 12, US 5, sin dato 35, vacío 1.
- **Moneda:** USD.
- **País de tienda:** Canadá (AB).
- **Impuestos:** GST 5%, precios sin impuesto incluido.
- **Migración:** los pedidos **no se migran**; quedan archivados en A y en el dump.

---

## Productos

18 productos con precio y stock (9 EN / 9 ES). El resto son servicios por cotización marcados `outofstock`.

| ID EN | Producto | Precio | Regular |
|---:|---|---:|---:|
| 131 | Personal training 1:1 — 10 sesiones | 380 | 400 |
| 134 | Grupo (máx. 2) — 10 sesiones | 265 | 270 |
| 135 | Grupo (máx. 2) — sesión única | 38 | 45 |
| 137 | Personal training 1:1 — 1 sesión | 45 | 55 |
| 138 | Running presencial — 1 carrera | 200 | 250 |
| 139 | Entrenamiento online — 6 semanas | 120 | 140 |
| 140 | Online — 1 carrera | 125 | 160 |
| 142 | Nutrición básica | 75 | 80 |
| 143 | Nutrición deportiva | 120 | 125 |
| 177 | Programa online 8 semanas | 60 | 80 |
| 248 | Cuota mensual running | 45 | 50 |

Los productos ES (486–503, 506) replican estos precios.

---

## Opciones relevantes

| Opción | Valor |
|---|---|
| `db_version` | `44719` (WP 5.2) |
| `siteurl` / `home` | `http://dev.nutritionanpersonaltraining.com/app` (ignorado por las constantes) |
| `template` / `stylesheet` | `napt` |
| `permalink_structure` | `/%postname%/` |
| `WPLANG` | `en_CA` |
| `show_on_front` | `page` |
| `page_on_front` | `15` (Home EN) |
| `page_for_posts` | `18` (Blog EN) |
| `active_plugins` | 19 plugins (ver matriz) |
| `woocommerce_currency` | `USD` |
| `woocommerce_default_country` | `CA:AB` |
| `users_can_register` | `0` |
| `default_role` | `subscriber` |
| `blog_public` | `1` |

El array `active_plugins` tiene 19 entradas con un hueco en el índice 17 (plugin eliminado en el pasado). Es válido para PHP, pero conviene limpiarlo en B.

---

## Tablas huérfanas y bloat

### Huérfanas (plugins ausentes)

- `wp_ukuu_favorites` — UkuuPeople CRM.
- `wp_zbscrm_api_keys` — ZeroBS CRM.
- `wp_crm_log`, `wp_crm_log_meta` — WP-CRM.
- `wp_masterslider_options`, `wp_masterslider_sliders` — MasterSlider.
- `wp_nextend2_*` — Nextend Smart Slider 3.

### Plugins activos con datos escasos

- WP ERP: solo datos de configuración contable (62 asientos), sin contactos ni empleados.
- LayerSlider: 2 sliders; se reemplazan por Elementor.

### Bloat

| Tabla | Filas | Acción propuesta |
|---|---:|---|
| `wp_woocommerce_sessions` | 967 | Vaciar en B |
| `wp_ewwwio_images` | 501 | No migrar |
| `wp_options` (transients) | 88 | Limpiar |
| `wp_postmeta` | 5,064 | Revisar y limpiar al migrar |
| `wp_usermeta` | 437 | Recrear usuarios |

---

## Integridad

- El dump tiene la marca de finalización `-- Dump completed on 2026-12-08 9:46:28`.
- 93 `CREATE TABLE` y sus `INSERT` correspondientes.
- Los 29 adjuntos referenciados en `_wp_attached_file` existen en `public/content/uploads`.
- Las cadenas serializadas usan comillas escapadas (`\"`); no hacer `sed` ingenuo: rompería longitudes de serialización.
- El dominio `nutritionandpersonaltraining.com` aparece en contenido y opciones; el dominio de desarrollo `dev...` y rutas `/var/www/...` están solo en la tabla de caché EWWW, no en contenido.

---

## Datos sensibles

| Dato | Ubicación | Acción |
|---|---|---|
| Credenciales live de PayPal (`api_username`, `api_password`, `api_signature`) | `wp_options` → `woocommerce_ppec_paypal_settings` | Rotar antes de cualquier copia |
| Credenciales PayPal estándar (`identity_token`) | `wp_options` → `woocommerce_paypal_settings` | Rotar |
| Secreto OAuth de Ninja Forms | `wp_options` | Rotar o descartar |
| Hashes de contraseñas | `wp_users` | No migrar |
| Emails, direcciones, teléfonos, IPs | `wp_users`, `wp_usermeta`, `wp_postmeta`, pedidos | Sanitizar para staging |
| Logs de acceso y auditoría | `uploads/sucuri`, `uploads/wc-logs` | No migrar |

---

## Restauración local

1. Crear la base (`wordpress_napt` o `wordpress.napt`).
2. Importar el dump.
3. No es necesario actualizar `siteurl`/`home` si se usan las constantes de `config/application.php`; si se ejecuta WP-CLI, conviene fijarlos al host local.
4. Verificar 93 tablas y los 29 adjuntos.
5. Ejecutar el smoke test de [`07-entorno-a-legacy.md`](07-entorno-a-legacy.md).
