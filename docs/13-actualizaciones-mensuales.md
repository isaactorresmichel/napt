# 13 — Actualizaciones mensuales

> **B archivado (2026-12-16).** B (`napt-next`) quedó archivado y su ambiente
> retirado (`docs/adr/009-archivo-b.md`); no se actualizan sus plugins ni su tema.
> Las actualizaciones del proyecto principal (C: GeneratePress free + plugins GPL
> Club) siguen su propio plan en [`19-plan-c.html`](19-plan-c.html). Las secciones
> específicas de B se conservan como referencia histórica.

## Política

Usamos **GPL Plugins Club** con actualizaciones **manuales mensuales**. No hay auto-updates en producción.

- Versiones fijadas en `docs/anexos/plugins-descargados.md`.
- ZIPs guardados en `plugins/` (ignorado por git).
- Cambios de versión documentados.
- Staging primero; producción después de validar.

---

## Cadencia

- **Frecuencia:** mensual.
- **Ventana:** día/horario acordado con la clienta (propuesta: primer lunes del mes, fuera de horario de clases).
- **Duración estimada:** 1–2 horas.
- **Responsable:** desarrollo + aprobación de la clienta para producción.

---

## Proceso

### 1. Preparación

- [ ] Backup de BD y uploads (UpdraftPlus o script).
- [ ] Snapshot de imágenes/tags actuales.
- [ ] Revisar changelogs de plugins críticos (Elementor Pro, WooCommerce, Polylang, Wordfence, WP Rocket).
- [ ] Descargar versiones nuevas del club y WP.org.
- [ ] Verificar hashes/integridad.

### 2. Staging

- [ ] Reemplazar ZIPs en `plugins/` (C los inyecta en build; B archivado usaba `archived/napt-next/web/app/plugins`).
- [ ] `make build && make up`.
- [ ] Regenerar WP Rocket con `make rocket-init`.
- [ ] Ejecutar migraciones de BD si aplica.
- [ ] Smoke test.
- [ ] Preview de Elementor 200 en Home EN/ES.
- [ ] Verificar idiomas y parejas Polylang EN/ES.
- [ ] Comparación visual 1:1.
- [ ] Assert de pila tipográfica del kit: `getComputedStyle` de
      `.elementor-widget-text-editor`, `.elementor-button` y `.ls-wp-container` devuelve
      `"Myriad Pro Regular", "Open Sans", "PT Sans", Helvetica, Arial, sans-serif`; ninguna
      familia computada empieza por `""`; los `font-family` de `post-4.css` no contienen
      otros valores del kit alterados.
- [ ] Revisar logs y errores PHP/JS.
- [ ] Probar formularios, pagos (sandbox) y checkout.

### 3. Producción

- [ ] Backup final.
- [ ] Desplegar imágenes/tags aprobados.
- [ ] Smoke test en producción.
- [ ] Monitoreo 24–48 h.
- [ ] Documentar versiones y cambios.

### 4. Rollback

- [ ] Mantener imagen/tag anterior.
- [ ] Restaurar BD/uploads si la actualización rompe datos.
- [ ] Revertir DNS si aplica.
- [ ] Documentar causa y acciones.

---

## Plugins críticos

| Plugin | Riesgo | Nota |
|---|---|---|
| Elementor Pro | Alto | Probar editor, plantillas y formularios |
| WooCommerce | Alto | Probar checkout y pagos |
| Polylang Pro / WC | Alto | Revisar traducciones y productos |
| Wordfence | Medio | Free (sin license key); WAF optimizado diferido a staging |
| WP Rocket | Medio | Revisar caché y exclusiones de Woo; minify apagado |
| Rank Math Pro | Medio | Revisar sitemap y redirects |
| WP Mail SMTP Pro | Medio | Probar Resend/SMTP |
| UpdraftPlus | Bajo | Verificar backups |
| LayerSlider | Medio | Revisar sliders y responsive |
| Complianz | Bajo | Revisar banner y consentimientos |

---

## Registro de versiones

Mantener una tabla con:

| Fecha | Plugin | Versión anterior | Versión nueva | Entorno | Resultado | Notas |
|---|---|---|---|---|---|---|

Actualizar `docs/anexos/plugins-descargados.md` con versiones/hashes.

### Herramientas operativas (scripts y skills)

Los cambios en `scripts/` y `.opencode/skills/` **no** son versiones de plugins y
no entran en la tabla anterior; se registran en el task file que los
introduce. Último registro: [`tasks/018`](../tasks/done/018-scripts-y-skills-entornos.md)
— `env-a-up.sh`, `env-b-up.sh`, `scripts/README.md` y skills `napt-env-a` /
`napt-env-b` (commits `ac5d995` y `9d5d0bb`).

---

## Configuración de plugins congelada (local y pre-staging)

Estas decisiones se mantienen hasta que exista una tarea que las cambie y
verifique. No se tocan “para probar” en producción.

### WP Rocket — minify apagado

- `minify_css`, `minify_js`, `minify_concatenate_css`, `minify_concatenate_js` y
  `minify_google_fonts` **permanecen en `0`**.
- Motivo: el minify de WP Rocket escribe los archivos procesados en
  `web/app/cache/min`, que NGINX debe servir. Mientras NGINX y PHP-FPM no
  compartan esa caché de forma explícita y verificada, el minify produce 404 de
  assets combinados o CSS/JS obsoleto.
- Reactivar solo después de: (1) montar/servir la misma ruta de caché en ambos
  contenedores, (2) probar que los assets combinados responden 200, (3) comparar
  visualmente. Mientras tanto, la optimización de assets va por NGINX (gzip,
  cache headers en `docker/nginx/default.conf`).

### Wordfence — free, desactivado en local

- Wordfence opera en **modo free**: **no** hay license key de Premium, así que no
  se asumen reglas, escaneos ni soporte premium.
- **Decisión (2026-12-08): Wordfence se desactiva en B local**
  (`plugin deactivate wordfence`) para que el admin y el editor de Elementor sean
  utilizables. En **staging y producción debe permanecer activo** y medirse antes
  de exponer.
- El **WAF** se mantiene `disabled` en local; no se configura WAF local. El WAF
  optimizado / extended protection se validará en staging: requiere escribir
  `.user.ini` y `wordfence-waf.php` en la raíz web, que en B es **read-only**
  (ver [`11-docker-sin-bind-mounts.md`](11-docker-sin-bind-mounts.md#permisos-runtime-b)).
- **Limitación observada (2026-12-08):** con Wordfence activo en local, cada
  petición PHP no cacheada tardaba ~16 s (medido en `wp-login.php` y páginas no
  cacheadas). Desactivar solo el WAF no lo corregía; desactivar el plugin sí
  (<0,2 s). El origen exacto queda pendiente. No es un problema de permisos ni
  de WP Rocket.
- Wordfence crea archivos en `web/app/wflogs`; ejecutar WP-CLI como `www-data`
  para no dejar esos archivos con dueño `root`.

### WordPress — pin 7.1.5

- `composer.json` fija `roots/wordpress:7.1.5` y `composer.lock` lo replica.
- **No** se actualiza a 7.2 sin tarea, rebuild, smoke test y comparación visual
  (salvo urgencia de seguridad documentada).
- Toda actualización de core entra por Composer + rebuild de imagen, no por el
  admin (el código es read-only).

### WP-CLI — siempre como `www-data`

- En B, WP-CLI se ejecuta como `www-data`:
  `docker compose exec -u www-data php-fpm wp --path=/var/www/html/web/wp ...`
  (`make wp ARGS="..."` ya lo hace así).
- **No** se usa `--allow-root`. El código es read-only y solo `www-data` debe
  escribir en `uploads`, `cache`, `wflogs` y `updraft`.
- Revisar tras actualizar que no queden archivos de `root` en directorios
  mutables: `find web/app/{uploads,cache,wflogs,updraft} -user root`.
- Los backups usan `mariadb-dump` / `mariadb` en MariaDB 11.4 (ya no existen
  `mysqldump` / `mysql`); `scripts/db-export.sh` y `scripts/db-import.sh` hacen
  el fallback automático.

### Polylang — asignación y traducciones

- EN por defecto; ES en `/es/`.
- Asignar idioma **por ID** con `pll_set_post_language()` y enlazar parejas con
  `pll_save_post_translations()`. No usar operaciones masivas ni editar tablas
  internas de Polylang.
- Tras una actualización, verificar con
  `pll language list` y `pll_get_post_translations()` que las páginas EN/ES
  (Home, WooCommerce) siguen enlazadas y con el idioma correcto.

### Elementor — preview operativo

- Abrir el editor con sesión de admin:
  `/wp/wp-admin/post.php?post=<id>&action=elementor`.
- El iframe `?elementor-preview=<id>` debe responder **200** (no 404).
- Abrir el editor marca `_elementor_edit_mode=builder`.
- Las capturas del editor son artefactos locales (`.playwright-tmp/`); no se
  versionan.

---

## Reglas

- No actualizar en producción sin staging.
- No actualizar todos los plugins el mismo día del lanzamiento.
- No instalar betas/RC.
- No usar “activators” ni bypass de licencias.
- Si un plugin crítico falla, rollback inmediato.
- Documentar todo.

---

## Criterios de aceptación

- [ ] Backup verificado.
- [ ] Staging actualizado y probado.
- [ ] Comparación visual sin regresiones.
- [ ] Producción actualizada.
- [ ] Rollback disponible.
- [ ] Registro de versiones actualizado.
