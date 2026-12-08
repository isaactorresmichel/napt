# ADR-008 — Formularios con Elementor Pro Form

- **Estado:** aceptado
- **Fecha:** 2026-12-08

## Contexto

El legacy usa Ninja Forms 3.4.13 con 2 formularios simples (Name, Email, Message). El cliente aprobó Elementor Pro y pidió que los formularios se vean **idénticos** (labels arriba, inputs con borde inferior, botón rojo), corrigiendo los labels ES.

## Decisión

- Usar **Elementor Pro Form**.
- Recrear los 2 formularios con:
  - EN: Name / Email / Message / Submit.
  - ES: **Nombre / Correo / Mensaje / Enviar**.
- Replicar el estilo con CSS del tema hijo.
- No migrar los 91 envíos históricos.
- Antispam: honeypot/reCAPTCHA de Elementor Pro.
- Pruebas con Mailpit en local y Resend/SMTP en staging.

## Alternativas

1. **Fluent Forms Pro**: más gestor de entradas, pero otro plugin y no es necesario para 2 formularios simples.
2. **Contact Form 7 / WPForms Lite**: menos integración visual con Elementor.
3. **Mantener Ninja Forms**: descartado por antigüedad y PII.

## Consecuencias

**Positivas:**

- Menos plugins.
- Control visual nativo.
- Integración con Elementor Pro.
- Corrección de labels ES.

**Negativas:**

- Las entradas viven en Elementor Pro; si se necesita un gestor avanzado, migrar a Fluent Forms.
- Dependencia de Elementor Pro para formularios.

## Reglas

- No importar envíos históricos.
- Replicar el estilo 1:1.
- Probar envío y entrega de correo.
