# Tareas diferidas

Tareas **no prioritarias** o **bloqueadas por dependencias externas**. No forman
parte del trabajo activo: se retoman **solo por decisión del usuario** y no se
revisan en la lectura mínima habitual.

| ID | Tarea | Motivo de diferimiento | Reanudar cuando |
|---|---|---|---|
| T-019 | [Validación de pago con PayPal sandbox](019-validacion-paypal-sandbox.md) | Faltan las credenciales de PayPal sandbox (dependencia externa). | El usuario entregue las credenciales sandbox y priorice la validación. |
| T-020 | [Revisión y aprobación del texto legal de Terms](020-texto-legal-terms.md) | El texto legal requiere redacción y aprobación de la clienta (AJ-65). | La clienta entregue o apruebe el texto y confirme la revisión legal. |

## Reglas

- Una tarea diferida conserva su estado (`blocked`/`deferred`) y su task file es
  la fuente única de contexto y criterios de aceptación.
- No se ejecuta ni se reabre sin una decisión explícita del usuario.
- Al retomarse, se mueve de nuevo a `tasks/` y se actualiza el índice de
  [`../README.md`](../README.md).
