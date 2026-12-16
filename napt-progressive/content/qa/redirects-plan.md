# Plan de redirects — C-09-04 (napt-progressive)

**Fecha:** 2026-12-14 · **Estado:** **aplicada** (7 reglas; ver «Aplicación» al final). Deferred sin tocar: AUD-01, AUD-02/D-25. · **Alcance:** solo NGINX; sin cambios en tema, BD, HTML, A ni B.

**Entradas:** `docs/09-mapa-urls-y-redirects.md` (secciones «Redirects aplicados», «Reglas comodín», «Scripts heredados bloqueados», «URLs bloqueadas (410)», «URLs no editoriales») y `content/manifest/redirects-audit.json`.

**Entorno verificado:** `napt-progressive-dev-nginx`, nginx/1.27.5. El `default.conf` del contenedor es idéntico al del repo (`md5 27254dd5d7fe1ee0c39d4276fc38d177`). No hay bind mounts: aplicar requiere rebuild.

## Estado actual de cada ruta (antes del patch)

Peticiones `GET` con `Host: napt-progressive.localhost:8100`:

| Ruta | Hoy | Observación |
|---|---|---|
| `/es`, `/es/` | `301` → `/es/inicio/` | Regla NGINX ya presente; `/es/inicio/` responde `200` (1 salto) |
| `/es/inicio/` | `200` | — |
| `/sitemap.xml` | `301` → `/wp-sitemap.xml` | Redirect de WordPress core |
| `/wp-sitemap.xml` | `404` | Sitemap core deshabilitado por `blog_public` efectivo 0 (`bedrock-disallow-indexing`) |
| `/sitemap_index.xml` | `404` | No hay Rank Math en C |
| `/wp-login.php` | `404` | Sin regla |
| `/app/wp-login.php` | `404` | Sin regla |
| `/wp/wp-login.php` | `200` | Login real de Bedrock |
| `/content/uploads/2017/02/20160206_135722.jpg` | `404` | Sin regla |
| `/app/uploads/2017/02/20160206_135722.jpg` | `200` | Destino real (volumen de uploads) |
| `/app/wp-admin/` | `404` | Sin regla |
| `/wp/wp-admin/` | `302` → login | Comportamiento esperado |
| `/info.php` | `404` | Solo porque el archivo no existe; sin bloqueo explícito |
| `/dev/password_reset.php` | `404` | Ídem |
| `/xmlrpc.php` | `404` | Regla NGINX explícita ya presente |
| `/app/xmlrpc.php` | `404` | Sin bloqueo explícito |
| `/es/services/` | `301` → `/services/` | Polylang; no hay 410 |
| `/es/servicios/`, `/services/`, `/shop/` | `200` | — |
| `/es/tienda/` | `404` | La página ES 480 era draft en A; no hay URL legacy que conservar |
| `/feed/`, `/robots.txt` | `200` | — |

## Decisión por regla

| # | Regla (docs/09) | Hoy en C | Decisión | Motivo |
|---|---|---|---|---|
| 1 | `/es` → `301 /es/inicio/` | `301` | `ya_existe` | NGINX `default.conf` líneas 38-40; 1 salto verificado |
| 2 | `/es/` → `301 /es/inicio/` | `301` | `ya_existe` | NGINX líneas 41-43; 1 salto verificado |
| 3 | `/sitemap.xml` → `/sitemap_index.xml` | `301` → `/wp-sitemap.xml` (404) | `deferred` | AUD-01: doble tratamiento en docs/09 (mantener vs 301). Además C no tiene Rank Math y el sitemap core está deshabilitado por noindex. Se decide en C-09-06 |
| 4 | `/wp-login.php` → `/wp/wp-login.php` | `404` | `aplicar` | Login de A bajo `/wp-login.php`; Bedrock lo sirve en `/wp/` |
| 5 | `/app/wp-login.php` → `/wp/wp-login.php` | `404` | `aplicar` | A servía el login bajo `/app/` |
| 6 | `/content/*` → `/app/*` | `404` | `aplicar` | wp-content de A → wp-content de Bedrock; destino de muestra `/app/uploads/...` responde 200 |
| 7 | `/app/wp-admin/*` → `/wp/wp-admin/*` | `404` | `aplicar` | Comodín documentado; solo wp-admin, no `/app/*` genérico (rompería `/app/uploads` y `/app/themes`) |
| 8 | `/dev/password_reset.php` (y `/dev/*`) | `404` incidental | `aplicar` | Bloqueo explícito; hoy solo falla porque el archivo no existe |
| 9 | `/info.php` | `404` incidental | `aplicar` | Bloqueo explícito por seguridad |
| 10 | `/xmlrpc.php` | `404` | `ya_existe` | `default.conf` línea 49; no se duplica |
| 11 | `/app/xmlrpc.php` | `404` incidental | `aplicar` | Bloqueo explícito por seguridad |
| 12 | `/es/services/` → `410` | `301` → `/services/` | `deferred` | AUD-02/D-25: el item 435 del menú ES apunta ahí; decidir regla o ítem antes de aplicar |
| 13 | Logout `/my-account/customer-logout` sin `/es/` | n/a | `no_aplica` | No es redirect de NGINX; decisión de contenido (D-25) |
| 14 | Slash final en menús 64/112 | n/a | `no_aplica` | Decisión de contenido (D-25) |
| 15 | `/es/tienda/` | `404` | `no_aplica` | AUD-03: no hay URL legacy (480 draft); no se inventa redirect |
| 16 | `/services/` ↔ `/shop/` | `200` / `200` | `no_aplica` | Sin redirect entre ellas (docs/09 Ola 3) |
| 17 | `/videos/<slug>/`, `/es/videos-es/<slug>/` | n/a | `no_aplica` | 404 intencional vía mu-plugin `napt-content-types.php` |
| 18 | `?p=ID`, `?page_id=ID` | n/a | `no_aplica` | IDs de A no existen en C; decisión cerrada sin redirect |
| 19 | Adjuntos `?attachment_id=ID` | n/a | `deferred` | «301 si se detecta»; no se detectó ninguno |
| 20 | `/feed/` | `200` | `no_aplica` | Mantener; sin cambio |
| 21 | `/robots.txt` | `200` | `no_aplica` | Lo genera WordPress; sin cambio |
| 22 | `/app/*` genérico (core) | n/a | `no_aplica` | Solo se implementa el comodín documentado `/app/wp-admin/*`; una regla `/app/*` rompería rutas válidas de Bedrock |
| 23 | Dominio/`www`/prefijo ES | n/a | `deferred` | Estrategia de lanzamiento (docs/09 §1-2, §5); fuera de local |

Resumen: **7 aplicar**, **3 ya_existe**, **4 deferred**, **9 no_aplica**.

## Bloque propuesto

Archivo: `content/qa/nginx-redirects.conf`. Se inserta **dentro de `server { }`**, después de los bloques `location = /es` y `location = /es/` y **antes de `location / {`**, para que las regex queden antes de `location ~ \.php$`.

Contenido exacto (sin los comentarios de cabecera, que sí están en el archivo):

```nginx
location = /wp-login.php {
    return 301 /wp/wp-login.php;
}

location = /app/wp-login.php {
    return 301 /wp/wp-login.php;
}

location ~ ^/content/(.*)$ {
    return 301 /app/$1;
}

location ~ ^/app/wp-admin/(.*)$ {
    return 301 /wp/wp-admin/$1;
}

location = /info.php {
    return 404;
}

location ^~ /dev/ {
    return 404;
}

location = /app/xmlrpc.php {
    return 404;
}
```

Notas de implementación:

- `/content/*` se mapea quitando el prefijo `/content/` y anteponiendo `/app/` (`/content/uploads/x` → `/app/uploads/x`). No se usa `/app/$request_uri`, que produciría `/app/content/...`.
- `/app/wp-admin/*` se mapea a `/wp/wp-admin/*` quitando `/app/` (no `/wp/app/...`).
- Los destinos bajo `/app/` existen; los de `/content/*` pueden no existir (docs/09 líneas 176-179): la regla es de path y no garantiza 200.
- No se duplica `/xmlrpc.php` ni se toca `/es`/`/es/`.

## Patch de referencia

```diff
--- docker/nginx/default.conf
+++ docker/nginx/default.conf (propuesto)
@@ -42,6 +42,60 @@
         return 301 /es/inicio/;
     }
 
+# ============================================================================
+# C-09-04 — Redirects documentados (docs/09) para napt-progressive
+# ----------------------------------------------------------------------------
+# Estado: PROPUESTA. NO aplicado. Recordatorio: no editar el default.conf del
+# contenedor en caliente; el código va horneado en la imagen (sin bind mounts),
+# así que tras aplicar el bloque hay que reconstruir: `make build && make up`.
+#
+# Fuente: docs/09-mapa-urls-y-redirects.md + content/manifest/redirects-audit.json
+# Inserción: dentro de `server { ... }` de docker/nginx/default.conf,
+#   - después de los bloques `location = /es` y `location = /es/`;
+#   - antes de `location / { ... }` (así estas regex se evalúan antes de
+#     `location ~ \.php$` y un .php no se sirve por PHP-FPM).
+#
+# No incluye: /sitemap.xml (AUD-01), /es/services/ (AUD-02/D-25),
+# logout o slash final de menús ES (D-25), ni /xmlrpc.php (ya existe).
+# ============================================================================
+
+# 1) Login legacy. A servía el login bajo /app/; Bedrock lo sirve en /wp/.
+#    Ambos devuelven 404 en C en la actualidad.
+location = /wp-login.php {
+    return 301 /wp/wp-login.php;
+}
+
+location = /app/wp-login.php {
+    return 301 /wp/wp-login.php;
+}
+
+# 2) Assets legacy: /content/* -> /app/* (wp-content de A -> wp-content de C).
+#    Se elimina el prefijo /content/ y se antepone /app/. El archivo de destino
+#    puede no existir (docs/09 líneas 176-179): la regla es de path, no garantiza 200.
+location ~ ^/content/(.*)$ {
+    return 301 /app/$1;
+}
+
+# 3) Core legacy: /app/wp-admin/* -> /wp/wp-admin/*.
+#    No se crea una regla genérica /app/* porque rompería /app/uploads y
+#    /app/themes, que son rutas válidas de Bedrock en C.
+location ~ ^/app/wp-admin/(.*)$ {
+    return 301 /wp/wp-admin/$1;
+}
+
+# 4) Scripts heredados: bloqueo explícito (hoy 404 solo porque no existen).
+#    /xmlrpc.php ya está bloqueado en default.conf: no se duplica.
+location = /info.php {
+    return 404;
+}
+
+location ^~ /dev/ {
+    return 404;
+}
+
+location = /app/xmlrpc.php {
+    return 404;
+}
+
     location / {
         try_files $uri $uri/ /index.php?$args;
     }
```

## Validación de sintaxis (sin recargar)

Se copió el `default.conf` real y el bloque a `/tmp` **dentro del contenedor nginx** (no se modificó el archivo en uso) y se validó:

```text
nginx -t -c /tmp/test.conf        -> syntax is ok / test is successful
nginx -t -c /tmp/snippet-test.conf -> syntax is ok / test is successful
nginx -t (config real, intacta)    -> syntax is ok / test is successful
```

El archivo validado es idéntico byte a byte al diff de referencia (`diff -q` sin diferencias). No hubo reload ni restart.

## Verificación posterior (cuando se aplique)

| Petición | Esperado |
|---|---|
| `GET /wp-login.php` | `301` → `/wp/wp-login.php`; destino `200`; 1 salto |
| `GET /app/wp-login.php` | `301` → `/wp/wp-login.php`; destino `200`; 1 salto |
| `GET /content/uploads/2017/02/20160206_135722.jpg` | `301` → `/app/uploads/...`; destino `200` |
| `GET /content/plugins/<x>` | `301` → `/app/plugins/<x>` (destino puede ser 404) |
| `GET /app/wp-admin/` | `301` → `/wp/wp-admin/`; luego `302` a login |
| `GET /info.php` | `404` |
| `GET /dev/password_reset.php`, `GET /dev/<x>` | `404` |
| `GET /app/xmlrpc.php` | `404` |
| Regresión `GET /es/`, `/es/inicio/`, `/wp/wp-login.php`, `/app/uploads/...` | `301` / `200` / `200` / `200` |
| Sin cambio `GET /sitemap.xml`, `/es/services/`, `/shop/`, `/services/`, `/es/servicios/`, `/feed/`, `/robots.txt` | Mismo estado que la tabla base |

## Riesgos y rollback

- **Orden de inserción:** si el bloque va después de `location ~ \.php$`, un `/content/*.php` podría ejecutarse por PHP-FPM. Insertar antes de `location / {`.
- **`/app/wp-admin/`** revela la ruta nueva del admin; docs/09 ya exige avisar a la clienta del cambio de login.
- **`/content/*`** puede apuntar a archivos no migrados (301 a 404): aceptado en docs/09; no es un 404 nuevo de una URL viva.
- **`/dev/`** es un prefijo amplio pero ninguna ruta de la app lo usa.
- **Sin `/sitemap.xml`:** no añadir hasta cerrar AUD-01 (C-09-06).
- **Rollback:** revertir el bloque en `docker/nginx/default.conf` y `make build && make up`. Sin cambios de BD.

## Coherencia con `redirects-audit.json`

- `applied` 4 filas: `/es/` → `ya_existe`; `/sitemap.xml` → `deferred`; los 2 logins → `aplicar`.
- `wildcards` 2: ambas → `aplicar`.
- `blocked_404` 4: `/xmlrpc.php` `ya_existe`; las otras 3 → `aplicar`.
- `gone_410` 1 → `deferred` (AUD-02/D-25).
- `no_redirect` 4 → `no_aplica`.
- El plan no introduce reglas fuera de docs/09 y no resuelve AUD-01, AUD-02, AUD-04 ni AUD-05.

## Aplicación y verificación (2026-12-14)

- **Editado:** `docker/nginx/default.conf`. Bloque insertado después de `location = /es/` y antes de `location / {`; **7 `location` nuevos**. Sin duplicar `/es` (siguen 2 bloques) ni `/xmlrpc.php` (1).
- **Rebuild solo nginx:** `docker compose build nginx && docker compose up -d nginx` (sin `down`). Config del repo y del contenedor con el mismo `md5 359745071a3710257471809e7e556952`.
- **`nginx -t`** en el contenedor: `syntax is ok` / `test is successful`.
- **Curl** (`Host: napt-progressive.localhost:8100`):

| Ruta | Resultado |
|---|---|
| `/wp-login.php` | `301` → `/wp/wp-login.php` · destino `200` · 1 salto |
| `/app/wp-login.php` | `301` → `/wp/wp-login.php` · destino `200` · 1 salto |
| `/content/uploads/2017/02/20160206_135722.jpg` | `301` → `/app/uploads/...` · destino `200` · 1 salto |
| `/content/plugins/layerslider/layerslider.php` | `301` → `/app/plugins/...` |
| `/app/wp-admin/` | `301` → `/wp/wp-admin/` · luego `302` a login |
| `/info.php` | `404` |
| `/dev/password_reset.php`, `/dev/` | `404` |
| `/app/xmlrpc.php`, `/xmlrpc.php` | `404` |

- **Regresión:** `/es/` `301`→`/es/inicio/` `200`; `/wp/wp-login.php` `200`; `/app/uploads/...` `200`; `/sitemap.xml` y `/es/services/` sin cambio (deferred); `/shop/`, `/services/`, `/es/servicios/`, `/feed/`, `/robots.txt` `200`; `/es/tienda/` y singles de vídeo `404`.
- **C-09-04:** cerrado en el alcance no conflictivo (**7/7** reglas verificadas). Quedan AUD-01 (C-09-06), AUD-02 y logout/slash (D-25) como deferred; no bloquean estas reglas.

## Siguiente paso

Seguir AUD-01 en C-09-06 y D-25 (menús/410) antes de publicar. No quedan cambios de NGINX pendientes en C-09-04.
