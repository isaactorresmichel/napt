# 13 — Actualizaciones mensuales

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

- [ ] Reemplazar ZIPs en `plugins/` / `napt-next/web/app/plugins`.
- [ ] `make build && make up`.
- [ ] Ejecutar migraciones de BD si aplica.
- [ ] Smoke test.
- [ ] Comparación visual 1:1.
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
| Wordfence | Medio | License key; no bloquear tráfico legítimo |
| WP Rocket | Medio | Revisar caché y exclusiones de Woo |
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
