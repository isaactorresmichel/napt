# Secretos y rotación

> **Este documento no contiene valores.** Solo indica dónde vive cada secreto y qué hacer con él.

## Dónde están los secretos del legacy

| Secreto | Ubicación | ¿Está en git? |
|---|---|---|
| Credenciales de BD de desarrollo | `napt-legacy/config/.env` | No (ignorado) |
| Salts de WordPress | `napt-legacy/config/wp-salts.php` | No (ignorado) |
| Credenciales PayPal live | `wp_options` → `woocommerce_ppec_paypal_settings` (dump) | No (dump ignorado) |
| Token PayPal estándar | `wp_options` → `woocommerce_paypal_settings` | No |
| Secreto OAuth Ninja Forms | `wp_options` → `ninja_forms_oauth_client_secret` | No |
| Hashes de contraseñas | `wp_users` | No |
| Hash htpasswd `usuario_01` | `napt-legacy/.info` | **Sí** (versionado) |
| Credenciales SMTP | Posiblemente en `wp_options` (Easy WP SMTP) | No |
| License keys de plugins GPL Club | Cuenta del club / `plugins/` / `.env` | No (`plugins/` ignorado) |
| Credenciales de Resend | `.env` / gestor de contraseñas | No |

## Qué rotar y cuándo

### Antes de cualquier staging o copia compartida

- [ ] PayPal: revocar/rotar `api_password`, `api_signature` y `identity_token`.
- [ ] Ninja Forms: revocar el secreto OAuth (o descartar el plugin).
- [ ] Salts de WordPress: regenerar.
- [ ] Contraseñas de administradores del legacy.
- [ ] Contraseña del `.info` si se usó en algún entorno.

### Antes de producción B

- [ ] Generar salts nuevos.
- [ ] Generar credenciales nuevas de BD.
- [ ] Configurar PayPal en sandbox y luego live con credenciales nuevas.
- [ ] Configurar SMTP con credenciales dedicadas.
- [ ] Guardar todo en el gestor de contraseñas del equipo.
- [ ] Verificar que `.env` y `wp-salts.php` estén fuera de git.

## Dónde guardar los nuevos secretos

- **Local:** `.env` no versionado; `.env.example` con placeholders.
- **CI/CD:** variables protegidas del proveedor (GitLab/GitHub).
- **Producción:** gestor de secretos del hosting o variables de entorno del contenedor.
- **Equipo:** 1Password/Bitwarden con bóveda separada.

## Reglas

1. Nunca pegar secretos en docs, issues, chats o commits.
2. Nunca reutilizar credenciales del legacy en B.
3. Nunca incluir el dump en un repositorio.
4. Si un secreto se expone, rotarlo inmediatamente y documentar el incidente.
5. Los documentos deben usar `***REDACTADO***` y referenciar este archivo.

## Incidente del backdoor

El script `/dev/password_reset.php` permitía cambiar contraseñas sin autenticación. Aunque no hay evidencia de explotación, se debe asumir que las credenciales del legacy pudieron quedar comprometidas. Rotar todo antes de reutilizar cualquier cuenta.
