# 10 — Staging y despliegue (bosquejo)

**Estado:** fase posterior. Este documento define las decisiones que habrá que tomar, no el diseño final.

---

## Entornos

| Entorno | Propósito | Datos | Acceso |
|---|---|---|---|
| Local A | Referencia legacy | Dump completo | Solo dev |
| Local B | Desarrollo | Vacío / sintético | Solo dev |
| Staging | Validación con clienta | Copia sanitizada | Basic auth + noindex |
| Producción | Sitio público | Datos reales | Público |

---

## Modelo de despliegue

Sin bind mounts: se despliegan **imágenes** construidas desde el repo, no el código del host.

```text
Git (napt-next)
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

1. **VPS con Docker Compose** (mismo stack que B).
   - Control total, costo predecible.
   - Requiere administración de servidor, SSL, backups y monitoreo.
2. **Hosting WordPress administrado** (Kinsta, WP Engine, SiteGround, etc.).
   - Menos operación, pero puede no soportar Bedrock o Docker.
3. **Plataforma tipo Railway/Render/Fly.io**.
   - Cómodo para staging; revisar persistencia de uploads y correo.

**Decisión pendiente.** Si se elige VPS, el compose de B se reutiliza con `config/environments/production.php`.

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
- **Restauración probada** al menos una vez antes del lanzamiento.

---

## Staging

- Clonar producción/B con dump **sanitizado**.
- `noindex, nofollow`, basic auth, HTTPS.
- Correo desviado a Mailpit o a una cuenta de prueba (no enviar a clientes).
- Pagos en sandbox.
- Mismos plugins y tema que producción.

---

## Cutover DNS

1. Bajar TTL del DNS 24–48 h antes.
2. Congelar contenido en legacy (aviso a la clienta).
3. Exportar BD final y sanitizar para staging.
4. Desplegar B en producción.
5. Importar contenido definitivo (solo editorial).
6. Configurar redirects 301.
7. Cambiar DNS.
8. Verificar SSL, correo, formularios, pagos y analytics.
9. Monitorear 404, errores PHP y tráfico.
10. Mantener legacy accesible en un subdominio temporal por 30 días (sin indexar) para rollback.

---

## Rollback

- DNS de vuelta al legacy.
- Restaurar dump previo.
- Restaurar imágenes.
- Documentar causa y acciones.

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
