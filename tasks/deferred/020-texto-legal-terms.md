# T-020 — Revisión y aprobación del texto legal de Terms

- **Estado:** ⏳ deferred
- **Prioridad:** baja
- **Depende de:** aprobación de la clienta (texto legal)
- **Documentos:** [`docs/15-ajustes-finales.md`](../../docs/15-ajustes-finales.md), [`docs/16-propuesta-terms.md`](../../docs/16-propuesta-terms.md), [`docs/04-seguridad-hallazgos.md`](../../docs/04-seguridad-hallazgos.md)

## Contexto

Las páginas **Terms** EN/ES (75/76) están vacías, igual que en A (132/473) y en
producción. El borrador interno vive en
[`docs/16-propuesta-terms.md`](../../docs/16-propuesta-terms.md) y **no está
revisado ni aprobado**: no debe publicarse ni tomarse como texto definitivo.
Corresponde a **AJ-65** de `docs/15`.

Esta tarea se difiere porque el texto legal es una **decisión de la clienta**
(con revisión legal) y no una implementación técnica pendiente.

## Alcance

- Redactar o revisar el texto legal de Terms EN/ES, coherente con el borrador de
  `docs/16` y con la actividad real del sitio (nutrición y entrenamiento
  personal, Canadá).
- Someterlo a revisión legal y a la aprobación de la clienta **antes** de
  publicarlo.
- Aplicar el texto aprobado en las páginas 75/76 cuando la clienta lo autorice.
- No incluir datos personales, credenciales ni información de clientes.

## Criterios de aceptación

- [ ] Texto EN/ES revisado y **aprobado por la clienta**.
- [ ] Nota de **revisión legal** registrada (quién y cuándo).
- [ ] Sin datos personales ni PII en el texto ni en la evidencia.
- [ ] Texto aplicado en 75/76 solo tras la aprobación; AJ-65 actualizado en
      `docs/15`.
- [ ] Si se publica, smoke test del sitio en verde.

## Evidencia

(pendiente)

Ruta prevista: `docs/qa/evidencia/T-020/<YYYY-MM-DD>-legal/`.
