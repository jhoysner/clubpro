# Progreso — ClubPro

> Nota de continuidad. Contexto permanente y arquitectura en `CLAUDE.md`.

## Estado al 2026-11-25

- **Definición, análisis de mercado y planificación completadas (2026-11-25) ✔:**
  - Analizados `UbicaPRO` (multi-tenant `tenant_id`, web propia + CRM + `/admin`), `RepuestosPRO` (POS multi-moneda, subida WebP R2, Nuxt SSR/SPA) y `FarmaSede` (tasa BCV automática, arqueo por turnos, gastos, nómina con recibos y cierre mensual del dueño).
  - Investigado el mercado local de referencia en Barinas (`Barinas Padel Club`, `Arenas Palas Club`, `Padel Sport Barinas` con app de 109 Apps SAS), confirmando la oportunidad de un sistema web sin descargas con soporte multi-deporte (Pádel, Beach Tennis, Volley Beach, Voleibol de Piso, Pickleball), carta digital QR y POS integrado.
  - Creado el repositorio independiente en `c:\laragon\www\clubpro` (puertos locales `8004`/`4004`) con `.gitignore`, `CLAUDE.md` y `PROGRESO.md`.

- **Fase 0 — Base Multi-Tenant, Auth y Panel Plataforma completada (2026-11-25) ✔:**
  - PostgreSQL `clubpro` y `clubpro_test` (`pg_trgm`), Laravel 13 + Sanctum + Pest (`8004`), Nuxt 3 + Tailwind CSS (`4004`), `ResolveTenant`, `BelongsToTenant`, `/admin`, `/panel` base y seeder `arenaspalas`.

- **Fase 1 — Deportes, Canchas Multi-Deporte, Horarios Libres Públicos + WhatsApp y Agenda completada (2026-11-25) ✔:** *(MVP vendible)*
  - Tablas `sports`, `courts`, `court_sport`, `court_blocks`, `customers`, `bookings`, `booking_extras`.
  - Motor `AvailabilityService` + `BookingService` (`lockForUpdate` sobre `court_id`, anti-solapamiento multi-deporte, vencimiento de pre-reservas, modos `whatsapp_only`/`pre_booking_whatsapp`/`instant` y texto **"Horarios libres de hoy"**).
  - Pantallas `/reservar`, `/panel/canchas` y `/panel/agenda`.

- **Fase 2 — Servicios del Club + Carta Digital QR (Resto Bar / Pro Shop / Alquiler) completada (2026-11-25) ✔:**
  - Tablas `club_services`, `menu_categories`, `menu_items`, subida WebP (`ImageUploader.php`) y pantallas `/servicios`, `/menu`, `/panel/servicios` y `/panel/menu`.

- **Fase 3 — POS Integrado (Cancha + Barra + Equipos), Caja por Turnos y Tasa BCV Automática completada (2026-11-25) ✔:**
  - **BD y modelos (`tenant_id` + `BelongsToTenant`):** `orders`, `order_items`, `order_payments` (pagos mixtos USD/VES) y `cash_shifts`.
  - **Servicios de negocio:**
    - `PosOrderService`: cuentas abiertas por mesa/cancha o cobro directo, vinculación a `booking_id` (precargando cancha + extras y marcando la reserva como pagada/confirmada al cobrar), división entre jugadores (`split_players`), pagos mixtos USD/Bs, descuento/restauración de stock y generador de ticket 80 mm / WhatsApp.
    - `CashShiftService`: apertura de turno (bloqueando doble turno abierto), resumen en vivo por método de pago (`cash_usd`, `cash_bs`, `pago_movil`, `pos`, `zelle`, `transfer`, `other`) y cierre formal con diferencias USD/Bs.
    - `BcvRateService` + comando `clubpro:sync-bcv` + scheduler diario (`routes/console.php`, 9:00 am y 5:00 pm) con DolarApi primario y respaldo `bcv.org.ve`.
  - **API REST:** `/api/panel/bcv/sync`, `/api/panel/orders` (`store`, `show`, `addItems`, `pay`, `cancel`) y `/api/panel/cash-shifts` (`index`, `open`, `close`).
  - **Frontend Nuxt 3:**
    - `/panel/pos`: catálogo rápido (Reservas por cobrar hoy + Cocina/Barra/Pro Shop/Alquiler), cuentas abiertas, división entre jugadores, modal de pagos mixtos USD/Bs y modal de ticket 80 mm imprimible + copiar WhatsApp.
    - `/panel/caja`: apertura, resumen en vivo por método de pago, arqueo/cierre formal con diferencias e historial de turnos.
    - Botón de sincronización BCV en vivo en `PanelShell.vue`.
  - **Verificación:** 20/20 tests Pest pasando (108 assertions) en `clubpro_test` y `npx nuxt build` completado sin errores.

- **Siguiente (en este orden):**
  1. **Fase 4 — Gastos, Nómina, Balance Mensual del Dueño (`.xlsx`/PDF) y Respaldo `pg_dump` hacia R2.**
