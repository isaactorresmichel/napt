# 01 — Inventario del legacy (directorio A)

## Origen y destino

| Campo | Valor |
|---|---|
| Origen | `~/Desktop/nutritionandpersonaltraining.com-dockerized` |
| Destino | `~/Desktop/napt-workspace/napt-legacy` |
| Fecha de movimiento | 2026-12-08 |
| Método | `mv` (preserva `.git`, `vendor`, uploads y permisos) |
| Rama git | `legacy/frozen` |
| Commit de snapshot | `5719812` — “Snapshot legacy NAPT 2026-12-08: plugins y cambios de produccion” |
| Tag | `legacy-snapshot-2026-12-08` |

---

## Qué contiene

```text
napt-legacy/
├── .docker/                  # nginx, php-fpm, compose de servicios y composer
├── .git/                     # historial y remoto GitLab
├── .vscode/                  # configuración de editor
├── composer.json/lock        # dependencias PHP (Bedrock-like con johnpbloch/wordpress)
├── config/                   # application.php, .env, salts, nginx de producción
├── db/                       # NUEVO: dumps ordenados y scripts de init
│   ├── dumps/
│   │   └── wordpress.napt-2026-12-08.sql
│   ├── init/.gitkeep
│   └── README.md
├── migrations/               # 4 dumps históricos de 2019
├── package.json              # scripts de Docker
├── public/
│   ├── app/                  # WordPress core 5.2.1 (ignorado por git)
│   ├── content/
│   │   ├── languages/        # traducciones
│   │   ├── plugins/          # 26 plugins
│   │   ├── themes/           # napt + twenty*
│   │   └── uploads/          # 299 archivos
│   ├── dev/                  # scripts peligrosos heredados
│   ├── index.php
│   ├── info.php              # phpinfo()
│   └── wp-config.php
├── src/                      # código PHP propio (Crayon / Isaac)
├── vendor/                   # dependencias Composer (ignorado por git)
├── README.md                 # README original del proyecto
└── wordpress.napt.sql        # (movido a db/dumps/)
```

---

## Tamaños

| Ruta | Tamaño |
|---|---:|
| `public/app` | 45 MB |
| `public/content/plugins` | 129 MB |
| `public/content/themes/napt` | 12 MB |
| `public/content/uploads` | 41 MB |
| `vendor` | 15 MB |
| Dump principal | 3.0 MB |
| Repo git (pack) | ~64 MB |
| Total del directorio | ~335 MB |

---

## Git: estado congelado

El respaldo tenía cambios de producción sin commitear y dos plugins sin trackear. Para preservarlos se creó una rama y un commit de snapshot:

- Cambios incluidos: `config/nutritionandpersonaltraining.com.conf` (Certbot), `GeoLite2-Country.mmdb`, `log.htm`.
- Plugins incluidos: `limit-login-attempts-reloaded` 2.25.3 y `wps-limit-login` 1.5.6.
- Excluidos del commit: el dump (por PII/credenciales) y `.DS_Store`.
- El dump queda ignorado por `.gitignore` (`db/dumps/*.sql`).

El remoto sigue siendo `https://izaaksom@gitlab.com/crayonmx/nutritionandpersonaltraining-dockerized.git`. **No se hizo push**; el snapshot es local.

---

## Dump principal

| Campo | Valor |
|---|---|
| Archivo | `db/dumps/wordpress.napt-2026-12-08.sql` |
| Tamaño | 3,171,078 bytes |
| SHA-256 | `c3b1f0edc0e826859536950baaac601b904dde700805d86fcda3f482e655af6f` |
| Servidor | MariaDB 10.4.18 |
| Base | `wordpress.napt` |
| Tablas | 93 |
| Fin del dump | `2026-12-08 09:46:28` |

---

## Qué falta en el respaldo

| Falta | Impacto | Mitigación |
|---|---|---|
| `.docker/mariadb` (datos del volumen) | No se puede arrancar la BD sin importar el dump | Importar `db/dumps/...` (el dump sí está completo) |
| `.docker/logs` | Solo logs de NGINX/PHP | Se recrean al levantar |
| `.env` de producción real | El `config/.env` local tiene credenciales de desarrollo | Documentar y sustituir en local |
| `wp-salts.php` de producción | El local tiene salts de desarrollo | Regenerar en B/producción |
| Medios posteriores a 2017 | No hay uploads 2019–2026 | Verificado: la BD solo referencia 29 adjuntos, todos de 2017 |

---

## Verificaciones de fidelidad

- `public/app/wp-includes/version.php` → `$wp_version = '5.2.1'`.
- El CSS del tema local y el servido en producción tienen el **mismo SHA-256**: `1948db62…57df` (2,260,247 bytes).
- `main.js` local y de producción coinciden en tamaño (1,598,504 bytes).
- Los assets de WooCommerce en vivo reportan `3.6.4`, igual que el plugin local.
- El dump contiene pedidos hasta 2026-11-14 y logs de WooCommerce de 2026-12-06, consistente con un respaldo reciente.

---

## Limitaciones de la inspección

- No se importó el dump (Docker no estaba corriendo y no hay cliente MySQL local). La restauración se validará en T-004.
- No se compararon byte a byte los PHP de producción (no son públicamente accesibles); la coincidencia se validó con assets públicos y versiones.
- La BD viva no se consultó directamente; se asume que el dump es de producción por las fechas y los datos.
