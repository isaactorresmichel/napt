# 10 — Staging y despliegue (bosquejo)

**Estado:** fase posterior. Este documento define las decisiones que habrá que tomar, no el diseño final.

> **Nota (2026-12-16):** B (`napt-next`) está archivado (`docs/adr/009-archivo-b.md`); el proyecto principal es C (`napt-progressive`, ver `docs/19-plan-c.html`). Las menciones a B se actualizan a C o se conservan como históricas.

---

## Entornos

| Entorno | Propósito | Datos | Acceso |
|---|---|---|---|
| Local A | Referencia legacy | Dump completo | Solo dev |
| Local C (Plan C) | Desarrollo | Vacío / sintético | Solo dev |
| Staging | Validación con clienta | Copia sanitizada | Basic auth + noindex |
| Producción | Sitio público | Datos reales | Público |

---

## Modelo de despliegue

Sin bind mounts: se despliegan **imágenes** construidas desde el repo, no el código del host.

```text
Git (napt-progressive)
  → CI: composer install + build de imágenes
  → Registro de imágenes (tag por commit)
  → Staging (docker compose con imágenes)
  → Smoke + comparación visual
  → Producción (mismas imágenes, env de producción)
```

- BD y uploads en volúmenes o almacenamiento persistente.
- `.env`/secretos inyectados en runtime, nunca en la imagen.
- Rollback por tag de imagen + restauración de BD.

---

## Opciones de hosting

1. **VPS con Docker Compose** (mismo stack que C).
   - Control total, costo predecible.
   - Requiere administración de servidor, SSL, backups y monitoreo.
2. **Hosting WordPress administrado** (Kinsta, WP Engine, SiteGround, etc.).
   - Menos operación, pero puede no soportar Bedrock o Docker.
3. **Plataforma tipo Railway/Render/Fly.io**.
   - Cómodo para staging; revisar persistencia de uploads y correo.

**Decisión pendiente.** Si se elige VPS, el compose de C se reutiliza con `config/environments/production.php`.

---

## CI/CD propuesto

```text
Push a main
  → composer install --no-dev
  → build de imagen PHP/NGINX
  → lint (php -l, PHPCS)
  → deploy a staging
  → smoke tests
  → aprobación manual
  → deploy a producción
  → smoke tests + rollback automático si falla
```

- GitLab CI (el proyecto legacy ya usa GitLab) o GitHub Actions.
- Imágenes versionadas por tag/commit.
- Secretos en variables CI, nunca en el repo.
- Migraciones de BD con WP-CLI y backup previo.

---

## Backups

- **BD:** dump diario cifrado, retención 30 días.
- **Uploads:** sincronización diaria a almacenamiento externo.
- **Código:** git + imagen.
- La restauración es el único rollback disponible: ver el requisito previo al cutover.

---

## Requisito previo al cutover: prueba de restauración

Ningún cutover se ejecuta sin una **prueba de restauración completa realizada en
staging** y registrada en este documento. Un backup sin restauración verificada
no cuenta como rollback disponible.

| Campo | Contenido a registrar |
|---|---|
| Fecha | Fecha de ejecución |
| Responsable | Rol (clienta, developer, infra), no nombre de persona |
| Origen | Dump verificado por SHA-256 + tag de imagen |
| Alcance | BD + uploads + imágenes, en staging |
| Verificación | Smoke test + comparación visual 1440/1024/768/390 |
| Resultado | OK / incidencias y tiempo total de restauración |

- Guardar la evidencia (comando, SHA-256 del dump, tag de imagen y salida del
  smoke test) junto a la tabla.
- Repetir la prueba si cambian el hosting, el esquema de backups o el
  procedimiento de despliegue.
- Si la prueba falla, el cutover se pospone: no se lanza con rollback dudoso.

---

## Staging

- Clonar producción/C con dump **sanitizado**.
- `noindex, nofollow`, basic auth, HTTPS.
- Correo desviado a Mailpit o a una cuenta de prueba (no enviar a clientes).
- Pagos en sandbox.
- Mismos plugins y tema que producción.

---

## Cutover DNS

1. Bajar TTL del DNS 24–48 h antes.
2. Congelar contenido en legacy (aviso a la clienta).
3. Exportar BD final y sanitizar para staging.
4. Desplegar C en producción.
5. Importar contenido definitivo (solo editorial).
6. Configurar redirects 301, incluida la regla **`/es/` → `301` a `/es/inicio/`**
   (ver [`09-mapa-urls-y-redirects.md`](09-mapa-urls-y-redirects.md)).
7. Cambiar DNS.
8. Verificar SSL, correo, formularios, pagos y analytics.
9. Monitorear 404, errores PHP y tráfico.
10. Confirmar que **A queda aislado**: sin DNS, sin subdominio y sin acceso
    público. A no se publica en ninguna fase ni se usa como estrategia de
    rollback.

---

## Rollback

**Decisión cerrada: A no se expone públicamente en ninguna fase.** No hay
ventana de “legacy público sin indexar”. El rollback se ejecuta sobre C
desplegado, con la prueba de restauración previa como condición.

1. **DNS:** revertir el cambio de DNS al valor anterior documentado si el fallo
   es de resolución o TLS; si el DNS aún no apunta a C, no se toca.
2. **Dump:** restaurar el último dump verificado (SHA-256 registrado) y
   regenerar salts si el incidente lo requiere.
3. **Imágenes:** redesplegar el tag de imagen del último estado saludable y
   levantar el compose con el env de producción.
4. **Causa:** documentar causa, hora, ventana de impacto, acciones y evidencias;
   abrir la tarea de corrección y repetir la prueba de restauración si el fallo
   fue de datos.

> Si C no se recupera dentro de la ventana acordada, se mantiene la última imagen
> estable de C. A sigue aislado: exponerlo exigiría antes cerrar el backdoor de
> reseteo y `phpinfo()` (ver [`04-seguridad-hallazgos.md`](04-seguridad-hallazgos.md)).

---

## Actualizaciones mensuales

- Política y proceso en [`13-actualizaciones-mensuales.md`](13-actualizaciones-mensuales.md).
- Staging primero, backup, smoke test y comparación visual.
- Producción después de aprobación.
- Rollback disponible.

---

## Post-lanzamiento

- [ ] Search Console y sitemap.
- [ ] Analítica y eventos.
- [ ] Monitoreo uptime y errores.
- [ ] Backups automáticos verificados.
- [ ] Actualizaciones de seguridad programadas.
- [ ] Documentación de operación entregada.

---

## Pendientes

- Elegir hosting.
- Definir proveedor de correo transaccional (SMTP).
- Definir política de backups y retención.
- Definir si se usa CDN.
- Definir presupuesto y ventana de lanzamiento.
