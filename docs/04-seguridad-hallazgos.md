# 04 — Hallazgos de seguridad

**Fecha:** 2026-12-08
**Alcance:** producción `nutritionandpersonaltraining.com`, dump SQL y configuración del respaldo.
**Nota:** este documento no contiene secretos; los valores reales se indican solo por ubicación.

---

## Resumen por severidad

| Severidad | Hallazgo | Estado |
|---|---|---|
| 🔴 Crítica | Backdoor de reseteo de contraseña en `/dev/password_reset.php` | **Abierto en A** — mitigación requerida antes de arrancar A fuera de localhost |
| 🔴 Crítica | Credenciales live de PayPal y secreto OAuth dentro del dump | **Abierto en el respaldo** |
| 🟠 Alta | Stack EOL: WordPress 5.2.1, PHP 7.2.34, plugins de 2019 | Abierto |
| 🟠 Alta | `phpinfo()` público en `/info.php` y `/dev/index.php` | **Abierto en A** — mitigación requerida antes de arrancar A fuera de localhost |
| 🟡 Media | XML-RPC, `readme.html`, `install.php` expuestos | Abierto |
| 🟡 Media | `www` sin certificado TLS válido | Abierto |
| 🟡 Media | Permisos atípicos de la cuenta `usuario_01` | Revisar |
| 🟢 Baja | `.info` con hash htpasswd versionado | Revisar |
| 🟢 Baja | Logs de WooCommerce y Sucuri dentro de uploads | No migrar |

---

## Decisión — A no se expone públicamente

**Fecha:** 2026-12-11. **Estado:** cerrada.

- A permanece **aislado en todo el ciclo**: no hay ventana pública, ni subdominio
  temporal, ni periodo de “legacy sin indexar” durante el cutover.
- A se usa solo como **referencia local** (consulta, exportación y baseline). No
  se actualiza, no recibe contenido nuevo y no es fallback de B.
- Por tanto, **el backdoor `/dev/password_reset.php` y `phpinfo()`
  (`/info.php`, `/dev/index.php`) deben cerrarse igualmente**: si A llegara a
  arrancar fuera de `localhost` (prueba, migración puntual, soporte), la
  mitigación es requisito previo, no opcional.
- El rollback se resuelve sobre B (backup verificado + imágenes congeladas), ver
  [`10-staging-y-despliegue.md`](10-staging-y-despliegue.md).

---

## 1. Backdoor de reseteo de contraseña (CRÍTICA)

### Evidencia

- URL: `https://nutritionandpersonaltraining.com/dev/password_reset.php`
- Responde HTTP **404**, pero el cuerpo es el formulario “WordPress Emergency PassWord Reset”.
- El POST se procesa: al enviar un usuario inexistente devuelve “That is not the correct administrator username”.
- El código (`public/dev/password_reset.php`) valida únicamente que el `user_login` exista y luego ejecuta:

```php
UPDATE wp_users SET user_pass = <nuevo hash> WHERE user_login = <usuario>
```

No hay token, nonce, autenticación ni verificación de identidad.

### Impacto

Cualquiera que conozca un nombre de usuario (`usuario_01`, `usuario_02`, `contacto` son enumerables) puede cambiar su contraseña y tomar la cuenta. Si la cuenta tiene permisos de administración o de tienda, el impacto es total.

### Acciones inmediatas

1. **Eliminar o bloquear** `/dev/` en producción. **Mitigación requerida antes de
   cualquier arranque de A fuera de localhost.**
2. Revisar logs de acceso a `/dev/password_reset.php` (posible explotación).
3. Forzar cambio de contraseña de todos los usuarios con privilegios.
4. Regenerar salts (`AUTH_KEY`, `SECURE_AUTH_KEY`, etc.) para invalidar sesiones.
5. Revisar usuarios y capacidades inusuales.
6. No copiar este archivo a B. El código equivalente `config/password.php` tampoco debe migrarse.

---

## 2. Credenciales de producción en el dump (CRÍTICA)

El dump contiene, en texto plano:

- `woocommerce_ppec_paypal_settings`: `api_username`, `api_password`, `api_signature` (ambiente **live**).
- `woocommerce_paypal_settings`: `identity_token` y email de la cuenta.
- `ninja_forms_oauth_client_secret`.
- Hashes de contraseñas de 14 usuarios.
- PII de clientes: emails, direcciones, teléfonos, IPs y user agents en pedidos y sesiones.

**Acciones:**

1. Rotar credenciales de PayPal (y cualquier token asociado) antes de reutilizar el comercio.
2. Tratar el dump como material sensible: no git, no nube pública, no staging sin sanitizar.
3. Sanitizar la copia para staging/B.
4. Usar el gestor de contraseñas para los nuevos valores.

Ver [`anexos/secretos-y-rotacion.md`](anexos/secretos-y-rotacion.md).

---

## 3. Stack sin soporte (ALTA)

| Componente | Versión | Fin de soporte |
|---|---|---|
| WordPress | 5.2.1 | Junio 2019 |
| PHP | 7.2.34 | Noviembre 2020 |
| WooCommerce | 3.6.4 | 2019 |
| Polylang | 2.5.4 | 2019 |
| WP ERP | 1.4.5 | 2019 |
| LayerSlider | 6.1.0 | 2019 |
| Ninja Forms | 3.4.13 | 2019 |
| WP Super Cache | 1.6.7 | 2019 |

Además, `DISALLOW_FILE_MODS=true` impide actualizar desde el admin. Cada versión tiene vulnerabilidades públicas conocidas. A es solo para referencia local; B debe usar versiones actuales.

---

## 4. `phpinfo()` público (ALTA)

- `https://nutritionandpersonaltraining.com/info.php` → 200.
- `https://nutritionandpersonaltraining.com/dev/index.php` → 200.

Revela versión de PHP, SAPI, rutas del servidor (`DOCUMENT_ROOT`), módulos, variables de entorno y configuración. Facilita la explotación de otros fallos.

**Acción:** eliminar ambos archivos del docroot de producción y no incluirlos en
B. **Mitigación requerida antes de cualquier arranque de A fuera de localhost.**

---

## 5. Endpoints y archivos expuestos (MEDIA)

| Recurso | Estado | Riesgo |
|---|---|---|
| `/app/xmlrpc.php` | Activo (405 a GET) | Fuerza bruta, pingbacks, ataques de amplificación |
| `/app/readme.html` | 200 | Divulga versión de WordPress |
| `/app/wp-admin/install.php` | 200 (“Already Installed”) | Divulgación menor |
| `/wp-json/` | Activo | Enumeración de usuarios y contenido |
| `/content/uploads/sucuri/*.php` | 403 (bloqueado por NGINX) | Correcto |
| `/content/uploads/wc-logs/*.log` | 403 | Correcto |
| `robots.txt` | 404 | Sin control de indexación |

**Acciones para B:** deshabilitar XML-RPC si no se usa, bloquear `readme.html`, `install.php` y `phpinfo`, definir `robots.txt`, limitar REST API si aplica.

---

## 6. TLS de `www` (MEDIA)

`https://www.nutritionandpersonaltraining.com/` falla con error de certificado: el certificado solo cubre el dominio sin `www`. El bloque HTTP redirige a `https://nutritionandpersonaltraining.com/`, pero un usuario que entre por `https://www...` ve una advertencia.

**Acción:** emitir certificado con ambos nombres o redirigir `www` a nivel DNS/HTTP antes de TLS (no es posible con HSTS). En B, incluir `www` en el certificado.

---

## 7. Permisos de usuarios (MEDIA)

La cuenta `usuario_01` (rol de la clienta) es `subscriber` pero acumula `shop_manager`, `erp_crm_manager` y las capacidades `create_users`/`delete_users`. No es administradora, pero puede crear usuarios. Conviene revisar si es intencional y, en B, asignar el rol mínimo necesario (`shop_manager` o `editor` según el caso).

El usuario `usuario_02` (rol de desarrollo) es administrador y pertenece al equipo de desarrollo; en B conviene una cuenta administrativa propia de la clienta y cuentas de desarrollo separadas.

---

## 8. `.info` con hash htpasswd (BAJA)

El archivo `.info` en la raíz del repo contiene una línea `usuario_01:$apr1$...` (hash de contraseña para autenticación básica). Está versionado y no se usa en la configuración encontrada. **Acción:** eliminarlo del repo y rotar la contraseña si se usó en algún entorno.

---

## 9. Logs y datos operativos (BAJA)

`public/content/uploads` contiene logs de Sucuri, WooCommerce, GeoIP y PDF. No son necesarios para el sitio nuevo y pueden contener IPs, errores y rutas internas.

**Acción:** no migrar `uploads/sucuri`, `uploads/wc-logs`, `uploads/wpo_wcpdf/dompdf` ni `GeoLite2`.

---

## 10. Dependencias GPL Club y supply chain

Los 10 plugins premium vienen de GPL Plugins Club. Implicaciones:

- **Sin license key oficial** ni soporte del desarrollador.
- **Sin actualizaciones automáticas** del vendor; actualización manual mensual.
- Algunas features pueden requerir licencia: plantillas de Elementor Pro, Threat Feed de Wordfence, updates de WP Rocket.
- **Wordfence Premium** necesita una license key para las funciones premium; sin key funciona como free.
- **Polylang Pro** y **WP Mail SMTP Pro** vienen preactivados; no requieren key.
- **UpdraftPlus** incluye addons premium, pero algunas funciones pueden pedir product key.
- **PDF Invoices Professional** requiere el plugin free base.

Mitigaciones:

1. Verificar hashes de los ZIPs (`docs/anexos/plugins-descargados.md`).
2. Guardar los ZIPs fuera de git (`plugins/` está ignorado).
3. Actualizar mensualmente en staging, nunca directo en producción.
4. Backup antes de cada actualización y rollback probado.
5. Para plugins críticos, evaluar licencias oficiales si el negocio lo requiere.
6. No instalar “activators”, “nulled” ni bypass de licencias.

---

## Checklist inmediato para producción legacy

- [ ] Bloquear `/dev/` y `/info.php`.
- [ ] Revisar logs de acceso a `password_reset.php`.
- [ ] Rotar contraseñas de administradores y de `usuario_01`.
- [ ] Regenerar salts.
- [ ] Rotar PayPal (API y token).
- [ ] Revisar usuarios y capacidades.
- [ ] Deshabilitar XML-RPC si no se usa.
- [ ] Bloquear `readme.html` e `install.php`.
- [ ] Emitir certificado para `www`.
- [ ] Programar actualización o migración a B.

---

## Checklist para B

- [ ] Sin `info.php` ni `dev/`.
- [ ] Sin credenciales en el repo; todo en `.env`/gestor.
- [ ] XML-RPC deshabilitado por defecto.
- [ ] `readme.html` e `install.php` bloqueados o eliminados.
- [ ] `robots.txt` y `noindex` en staging.
- [ ] HTTPS con `www` y HSTS.
- [ ] Backups automáticos y restauración probada.
- [ ] Limitación de intentos de login (un solo plugin, sin duplicados).
- [ ] Roles y capacidades mínimas.
- [ ] Actualizaciones automáticas de seguridad o proceso mensual.
