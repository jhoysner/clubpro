# Progreso — ClubPro

> Nota de continuidad. Contexto permanente y arquitectura en `CLAUDE.md`.

## Estado al 2026-11-25

- **Definición, análisis de mercado y planificación completadas (2026-11-25) ✔:**
  - Analizados `UbicaPRO` (multi-tenant `tenant_id`, web propia + CRM + `/admin`), `RepuestosPRO` (POS multi-moneda, subida WebP R2, Nuxt SSR/SPA) y `FarmaSede` (tasa BCV automática, arqueo por turnos, gastos, nómina con recibos y cierre mensual del dueño).
  - Investigado el mercado local de referencia en Barinas (`Barinas Padel Club`, `Arenas Palas Club`, `Padel Sport Barinas` con app de 109 Apps SAS), confirmando la oportunidad de un sistema web sin descargas con soporte multi-deporte (Pádel, Beach Tennis, Volley Beach, Voleibol de Piso, Pickleball), carta digital QR y POS integrado.
  - Creado el repositorio independiente en `c:\laragon\www\clubpro` (puertos locales `8004`/`4004`) con `.gitignore`, `CLAUDE.md` y `PROGRESO.md`.

- **Siguiente (en este orden):**
  1. **Fase 0 — Base Multi-Tenant, Auth y Panel Plataforma:** crear `api/` (Laravel 13) y `web/` (Nuxt 3), configurar PostgreSQL `clubpro`, `ResolveTenant` + `BelongsToTenant`, `/admin` y seeder demo `arenaspalas`.
  2. **Fase 1 — Deportes, Canchas Multi-Deporte, Grilla de Disponibilidad Pública + WhatsApp y Agenda del Panel** (MVP vendible).
  3. **Fase 2 — Servicios del Club + Carta Digital QR (Resto Bar / Pro Shop / Alquiler).**
  4. **Fase 3 — POS Integrado, Arqueo por Turnos y Tasa BCV Automática.**
  5. **Fase 4 — Gastos, Nómina y Panel del Dueño / Cierre Mensual.**
