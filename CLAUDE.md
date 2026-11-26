# CLAUDE.md — Sistema Integral para Clubes Deportivos y Sociales (ClubPro)

> Contexto maestro para el desarrollo de **ClubPro** (CrownSystems). Leer completo antes de generar código.
> Idioma del proyecto: código en inglés (tablas, clases, variables), textos de la interfaz en español.
> **Responder siempre en español.** Estado del trabajo en `PROGRESO.md` (leerlo antes de retomar).
> **Proyecto independiente:** vive en `c:\laragon\www\clubpro`. No modificar `ubicapro`, `repuestospro` ni `farmasede`.

---

## 1. Qué es ClubPro

SaaS vertical multi-tenant para **clubes deportivos, complejos de canchas y centros recreativos** en Venezuela y Latinoamérica (pádel, beach tennis, volley beach, voleibol de piso, pickleball, tenis, fútbol 5 y cualquier deporte por bloques horarios).

A diferencia de apps cerradas del extranjero (como 109 Apps o Playtomic) que obligan al jugador a descargar una app y no manejan tasa BCV ni pagos locales, **ClubPro** entrega a cada club:

1. **Web pública instantánea por club (`<club>.clubpro.app` o dominio propio, sin descargas):**
   - Portada con logo, colores, galería de canchas, ubicación (Google Maps), horarios y redes sociales.
   - **Consultor de horarios libres en vivo:** el jugador elige **Deporte → Fecha**, ve los bloques libres y ocupados, selecciona uno o varios bloques consecutivos (1h, 1.5h, 2h) con el precio calculado en **USD y Bs (tasa BCV)** + extras opcionales (palas, pelotas, iluminación), y puede **Copiar bloque / Reservar por WhatsApp** (con pre-reserva temporal opcional).
   - **Servicios del Club:** tarjetas configurables (Academia / Clases, Torneos y Ligas, Parque Infantil, Eventos Privados / Cumpleaños, Estacionamiento).
   - **Carta / Menú Digital QR (`Resto Bar` y `Pro Shop`):** menú público con categorías (Comidas, Bebidas, Cocteles, Licores, Tienda Deportiva) ideal para abrir desde Instagram o desde códigos QR en las mesas.

2. **Panel administrativo del club (`/panel`):**
   - **Agenda visual diaria por cancha:** grilla horaria para crear, mover, confirmar, cobrar o cancelar reservas + bloqueos recurrentes (clases fijas de academia, clientes fijos semanales, mantenimiento o torneos).
   - **Botón "Copiar horarios libres de hoy":** genera un texto formateado y limpio listo para pegar en WhatsApp o historias de Instagram en 2 segundos.
   - **POS integrado (Cancha + Extras + Resto Bar + Pro Shop):** cobra la cancha, el alquiler de palas/pelotas y el consumo de barra/comida en una sola cuenta, con **división de cuenta entre jugadores** y **pagos mixtos USD/Bs** (Efectivo USD/Bs, Pago Móvil, Punto, Zelle, Transferencia).
   - **Arqueo de caja por turnos**, CRM de **Clientes / Jugadores**, **Gastos operativos del club** (reflectores, mantenimiento de arena/grama, alquiler, internet, soporte), **Nómina con recibos imprimibles/WhatsApp** (profesores, cajeros, mesoneros), **Tasa BCV automática** y **Panel del Dueño** (cierre mensual por club con saldo positivo o negativo).

3. **Panel de plataforma (`/admin`, `super_admin`):**
   - Registro y suspensión de clubes, límite de canchas contratadas (`max_courts`), subdominios/dominios propios y plantillas.

### Referencia de mercado local validada (Barinas, Venezuela)
- **Barinas Padel Club (`@barinaspadelclub`):** pistas techadas, academia, torneos, gastronomía y tienda (*Drink Padel*); hoy reservan 100% manual por WhatsApp.
- **Arenas Palas Club (`@arenas_palas_club`, Av. 23 de Enero, La Floresta):** club multi-deporte real (**Pickleball \$10/h, Beach Tennis \$10/h, Volley Beach \$10/h**) con parque infantil, iluminación nocturna y menú de comidas/cocteles; reservan 100% manual por WhatsApp.
- **Padel Sport Barinas (`@padelsportbarinas`):** Pádel Indoor, Beach Tennis, Academia, Pro Shop & Resto Bar; usan app externa de 109 Apps SAS pero igual dependen de WhatsApp en su bio.

---

## 2. Stack y entorno local

- **Backend:** Laravel 13 (API REST) + Sanctum (cookies SPA).
- **Frontend:** Nuxt 3 + Tailwind CSS
  - SSR para la web pública de cada club (SEO + vistas previas Open Graph al compartir por WhatsApp).
  - SPA para el panel (`/panel`) y administración (`/admin`).
- **Base de datos:** PostgreSQL 16 (con extensión `pg_trgm` para búsqueda difusa en clientes, menú y reservas).
  - **Una sola BD `clubpro` con aislamiento por `tenant_id`** (permite a futuro lanzar un portal público estilo UbicaInmuebles con *"canchas libres hoy por ciudad"* sin consolidar múltiples BDs).
- **Imágenes:** almacenamiento externo S3 compatible: **Cloudflare R2** (imágenes WebP redimensionadas, nunca en el disco del servidor en producción), organizadas por prefijo `<club_slug>/...`. En local, disco `public`.
- **Infraestructura de producción:** Droplet de DigitalOcean (Ubuntu 24.04), DNS y SSL wildcard/custom domain en Cloudflare, respaldos diarios `pg_dump` hacia R2.
- **Estructura monorepo:**

```text
/api         → Laravel 13
/web         → Nuxt 3
CLAUDE.md
PROGRESO.md
```

### Entorno local (Windows + Laragon)
- **API:** `http://localhost:8004` (`php artisan serve --host=0.0.0.0 --port=8004`)
- **Web:** `http://localhost:4004` (`npm run dev`, siempre `localhost`, nunca `127.0.0.1`)
- **Clubes en local:** `<subdominio>.localhost:4004` (ej. `arenaspalas.localhost:4004`, `demo.localhost:4004`). `CLUBPRO_BASE_DOMAIN=localhost`.
- **PHP:** `/c/laragon/bin/php/php-8.3.16-Win32-vs16-x64/php`
- **Composer:** `php /c/laragon/bin/composer/composer.phar`
- **PostgreSQL local:** BD `clubpro` + BD de tests `clubpro_test`.

---

## 3. Arquitectura Multi-Tenant (Regla de Oro)

Modelo inspirado en **UbicaPRO** y **RepuestosPRO**:

- **Toda tabla operativa de un club lleva `tenant_id`.** Sin excepción, aunque exista un solo club piloto.
- **Resolución de tenant:** middleware `ResolveTenant` ejecutado **antes** de `SubstituteBindings`, `EnsureFrontendRequestsAreStateful` y `AuthenticatesRequests` en `bootstrap/app.php`.
  - Lee `X-Tenant-Host` (enviado por el puente SSR/proxy de Nuxt) o `Host`, busca en `tenants` por `custom_domain` o `subdomain` (`<subdominio>.<base_domain>`).
  - Si el club está en `status = suspended`, responde `403` con mensaje claro tanto en web pública como en `/panel`.
- **Aislamiento automático:** trait `BelongsToTenant` con global scope por `tenant_id` y asignación automática al crear registros.
- **Módulos activables por club (`tenants.features` JSONB):**
  - `bookings` (canchas y reservas — activo por defecto)
  - `services` (academia, torneos, parque, eventos)
  - `menu_bar` (carta digital QR de comidas/bebidas/cocteles)
  - `pro_shop` (tienda y alquiler de equipamiento)
  - `pos` (caja integrada de cancha + barra)
  - `finance` (arqueo, gastos, nómina y cierre mensual del dueño)

---

## 4. Modelo Flexible Multi-Deporte y Motor Anti-Doble-Reserva

El corazón de **ClubPro** soporta tanto clubes exclusivos de pádel como complejos híbridos (arena, piso, tabloncillo, cemento, grama sintética):

1. **Deportes (`sports` por club):**
   - Ejemplos: `Pádel`, `Beach Tennis`, `Volley Beach`, `Voleibol de Piso`, `Pickleball`, `Tenis`, `Fútbol 5`.
   - Define `default_slot_minutes` (`60`, `90`, `120`), `color` e `icon`.

2. **Canchas físicas (`courts` por club):**
   - Representa el espacio físico real (`Pista 1 Techada`, `Cancha Arena 1`, `Cancha Multiuso Piso`).
   - Campos: `surface_type` (`cristal_cesped|arena|piso_tablon|cemento|grama_sintetica|otro`), `is_indoor`, `has_lighting`, `open_time`, `close_time`, `slot_minutes`, `is_active`, fotos.

3. **Relación N:M `court_sport` (canchas compartidas):**
   - Una misma cancha física puede habilitarse para varios deportes (ej. *Cancha Arena 1* habilitada para **Beach Tennis** y **Volley Beach**; *Cancha Piso 1* para **Voleibol de Piso** y **Pickleball**).
   - Cada par `(court_id, sport_id)` define su **precio base por bloque** (`price_usd`), tarifa nocturna opcional (`night_start_time`, `night_price_usd`) y tarifa de fin de semana (`weekend_price_usd`).

4. **Regla de Oro Anti-Solapamiento:**
   - La disponibilidad se calcula y valida **siempre sobre `court_id`** (el espacio físico), nunca solo por deporte.
   - Al crear o mover una reserva en `[starts_at, ends_at)`, se ejecuta `lockForUpdate()` sobre la fila de `courts` dentro de `DB::transaction` y se valida que no existan reservas activas (`pending_payment` vigente, `confirmed`, `checked_in`, `completed`) ni `court_blocks` superpuestos en esa misma `court_id`.
   - Resultado: si alguien reserva *Cancha Arena 1* de `7:00 pm` a `8:00 pm` para **Volley Beach**, ese bloque aparece ocupado automáticamente también en **Beach Tennis**.

5. **Modos de reserva web (`tenants.booking_mode`):**
   - `whatsapp_only`: el jugador arma su bloque y lo envía/copia por WhatsApp sin bloquear cupo en BD (cero fricción).
   - `pre_booking_whatsapp` *(por defecto)*: crea la reserva en estado `pending_payment` con vencimiento automático (`hold_expires_at = now() + hold_minutes`, ej. 20 min) y abre WhatsApp con el código de reserva y el monto en USD/Bs para enviar el comprobante. Un job/consulta ignora reservas `pending_payment` expiradas.
   - `instant`: confirma directo (para clientes frecuentes o recepción).

---

## 5. Esquema de base de datos (`clubpro` PostgreSQL)

### Plataforma y Usuarios
```text
tenants
  id, name, slug (unique), subdomain (unique), custom_domain (nullable, unique),
  theme (default 'club_base'), logo_path (nullable), cover_path (nullable),
  primary_color, secondary_color,
  whatsapp (584XXXXXXXXX), phone (nullable), email (nullable),
  city (nullable), address (nullable), maps_url (nullable), schedule_text (nullable),
  social_links (jsonb, nullable),
  exchange_rate (decimal 12,4), exchange_rate_updated_at (nullable),
  booking_mode (whatsapp_only|pre_booking_whatsapp|instant, default 'pre_booking_whatsapp'),
  hold_minutes (smallint, default 20),
  max_courts (int, default 6),
  features (jsonb),                   -- {bookings, services, menu_bar, pro_shop, pos, finance}
  landing_config (jsonb, nullable),
  status (active|suspended), billing_notes (nullable), timestamps

users
  id, tenant_id (nullable para super_admin),
  name, email (unique), password,
  role (super_admin|owner|manager|receptionist|bar_cashier),
  is_active (bool, default true), timestamps
```

### Deportes, Canchas, Bloqueos y Reservas
```text
sports
  id, tenant_id, name, slug, icon (nullable), color (nullable),
  default_slot_minutes (smallint, default 60),
  is_active (bool, default true), sort (int, default 0), timestamps
  UNIQUE (tenant_id, slug)

courts
  id, tenant_id, name, slug,
  surface_type (cristal_cesped|arena|piso_tablon|cemento|grama_sintetica|otro),
  description (nullable),
  is_indoor (bool, default false), has_lighting (bool, default true),
  open_time (time, default '07:00'), close_time (time, default '23:00'),
  slot_minutes (smallint, default 60),
  is_active (bool, default true), sort (int, default 0), timestamps
  UNIQUE (tenant_id, slug)

court_sport
  id, tenant_id, court_id, sport_id,
  price_usd (decimal 12,2),
  night_start_time (time, nullable),
  night_price_usd (decimal 12,2, nullable),
  weekend_price_usd (decimal 12,2, nullable),
  is_active (bool, default true), timestamps
  UNIQUE (court_id, sport_id)

court_images
  id, tenant_id, court_id, path, sort (int, default 0), timestamps

court_blocks                        -- bloqueos por mantenimiento, torneos o clases fijas recurrentes
  id, tenant_id, court_id, user_id,
  title, block_type (maintenance|academy|tournament|fixed_booking|other),
  day_of_week (smallint, nullable),  -- 0..6 para recurrencia semanal (ej. todos los martes)
  specific_date (date, nullable),    -- si es fecha puntual
  starts_time (time), ends_time (time),
  starts_on (date, nullable), ends_on (date, nullable),
  is_active (bool, default true), notes (nullable), timestamps

customers                           -- jugadores y clientes del club
  id, tenant_id, name, phone (nullable), document (nullable),
  email (nullable), favorite_sport_id (nullable),
  notes (nullable), is_default (bool, default false), timestamps, softDeletes
  INDEX (tenant_id, phone)

bookings
  id, tenant_id, court_id, sport_id, customer_id (nullable), user_id (nullable),
  code (varchar 20),                 -- ej. RES-000124
  date (date, index), starts_at (timestamp), ends_at (timestamp),
  duration_minutes (smallint),
  player_name, player_phone (nullable), players_count (smallint, default 4),
  status (pending_payment|confirmed|checked_in|completed|cancelled|no_show),
  source (web|panel),
  court_price_usd (decimal 12,2),
  extras_usd (decimal 12,2, default 0.00),
  total_usd (decimal 12,2),
  paid_usd (decimal 12,2, default 0.00),
  payment_status (unpaid|partial|paid),
  exchange_rate (decimal 12,4),
  hold_expires_at (timestamp, nullable),
  cancelled_reason (nullable), notes (nullable), timestamps
  INDEX (tenant_id, court_id, date, status)

booking_extras                      -- palas, pelotas, agua, iluminación extra incluidos en la reserva
  id, tenant_id, booking_id, menu_item_id (nullable),
  name, quantity (int), unit_price_usd (decimal 12,2), subtotal_usd (decimal 12,2), timestamps
```

### Servicios del Club y Carta Digital / Pro Shop
```text
club_services                       -- Academia, Torneos, Parque Infantil, Eventos, Estacionamiento
  id, tenant_id, category (academy|tournament|kids_zone|events|shop|other),
  title, subtitle (nullable), description (nullable),
  schedule_text (nullable), price_label (nullable),
  image_path (nullable), whatsapp_message (nullable),
  is_published (bool, default true), sort (int, default 0), timestamps

menu_categories                     -- Comidas, Bebidas, Cocteles, Licores, Pro Shop, Alquiler Equipos
  id, tenant_id, name, slug, icon (nullable),
  section (bar|kitchen|pro_shop|rental),
  show_on_public (bool, default true), sort (int, default 0), timestamps

menu_items
  id, tenant_id, menu_category_id,
  sku (nullable), name, slug, description (nullable),
  price_usd (decimal 12,2), cost_usd (decimal 12,2, nullable),
  is_rental (bool, default false),   -- true = pala/balón alquilable en cancha
  track_stock (bool, default false), stock (int, default 0), min_stock (int, default 0),
  image_path (nullable),
  show_on_public_menu (bool, default true),
  is_available (bool, default true), sort (int, default 0), timestamps, softDeletes
```

### POS Integrado, Caja y Finanzas del Club
```text
orders                              -- cuentas de bar, pro shop o liquidación conjunta de cancha + consumo
  id, tenant_id, booking_id (nullable, FK bookings), customer_id (nullable), user_id,
  number (correlativo por club), table_or_court_label (nullable),
  date (timestamp), status (open|completed|cancelled),
  subtotal_usd (decimal 12,2), discount_usd (decimal 12,2, default 0), total_usd (decimal 12,2),
  exchange_rate (decimal 12,4), total_bs (decimal 14,2),
  split_players (smallint, default 1), -- para mostrar "cuánto toca por jugador"
  notes (nullable), cancelled_reason (nullable), timestamps

order_items
  id, tenant_id, order_id, menu_item_id (nullable), item_name,
  item_type (court|rental|bar|pro_shop|other),
  quantity (int), unit_price_usd (decimal 12,2), unit_cost_usd (decimal 12,2, nullable),
  subtotal_usd (decimal 12,2)

order_payments                      -- pagos mixtos USD/Bs
  id, tenant_id, order_id,
  method (cash_usd|cash_bs|pago_movil|transfer|pos|zelle|other),
  amount (decimal 14,2), currency (USD|VES),
  amount_usd (decimal 12,2), reference (nullable), created_at

cash_shifts                         -- arqueo formal de caja por turno
  id, tenant_id, opened_by, closed_by (nullable), status (open|closed),
  opened_at, closed_at (nullable),
  opening_usd, opening_bs, expected_cash_usd, expected_cash_bs,
  counted_cash_usd, counted_cash_bs, difference_usd, difference_bs,
  expected_summary (jsonb, nullable), opening_notes, closing_notes, timestamps

expense_categories & expenses       -- luz/reflectores, mantenimiento arena/grama, agua, alquiler, compras barra
employees & payroll_payments        -- profesores de academia, cajeros, mesoneros, mantenimiento + recibos
```

---

## 6. API REST y Pantallas Clave

### Web pública del club (`/api/public/*`, `ResolveTenant`)
- `GET /club`: identidad, colores, fotos, deportes, canchas, servicios, módulos activos y tasa BCV.
- `GET /availability?sport_id=&date=`: grilla de bloques horarios por cancha habilitada para ese deporte (ocupados si hay `booking` vigente o `court_block`), con precio diurno/nocturno en USD y Bs.
- `POST /bookings`: crea pre-reserva (`pre_booking_whatsapp` / `instant`) o solo arma el payload de WhatsApp (`whatsapp_only`), devolviendo código, resumen formateado y enlace `wa.me/...`.
- `GET /services`: lista de servicios del club (Academia, Torneos, Parque infantil, Eventos).
- `GET /menu`: carta digital QR agrupada por categorías (`bar`, `kitchen`, `pro_shop`, `rental`).

### Pantallas Web Pública (Nuxt SSR)
1. **Inicio (`/`):** presentación del club, deportes disponibles, acceso directo a **"Consultar horarios y reservar"**, resumen de servicios y menú/bar.
2. **Horarios y Reservas (`/reservar`):** selector de **Deporte → Fecha**, grilla visual de bloques por cancha, carrito de bloques consecutivos + alquiler de palas/pelotas, cálculo USD/Bs y botón **"Copiar bloque"** / **"Reservar por WhatsApp"**.
3. **Carta / Menú Digital (`/menu`):** vitrina optimizada para móvil y QR en mesas con precios en USD y Bs.
4. **Servicios (`/servicios`):** academia, torneos y eventos con botón directo a WhatsApp.

### Panel Operativo del Club (`/api/panel/*` + `/panel`)
- **Agenda de Canchas (`/panel/agenda`):** vista horaria del día, crear/editar/confirmar/check-in/cancelar reserva, bloqueos fijos y botón **"Copiar horarios libres de hoy"** para redes.
- **Deportes y Canchas (`/panel/canchas`):** CRUD de deportes, canchas físicas, asignación multi-deporte `court_sport` con tarifas día/noche/fin de semana y galería WebP.
- **POS Cuenta / Barra (`/panel/pos`):** cobrar reservas + consumo de bar/pro shop, cuenta abierta por cancha/mesa, división entre jugadores y pagos mixtos USD/Bs + ticket 80 mm / WhatsApp.
- **Servicios y Carta (`/panel/servicios`, `/panel/menu`):** gestión de servicios del club y productos/comidas/alquileres.
- **Caja, Gastos, Nómina y Dueño (`/panel/caja`, `/panel/gastos`, `/panel/nomina`, `/panel/dueno`):** arqueo por turnos, gastos del club, recibos de nómina y balance mensual positivo/negativo exportable a `.xlsx`.

---

## 7. Piezas a reutilizar de UbicaPRO, RepuestosPRO y FarmaSede

| Origen | Pieza reutilizable | Uso en ClubPro |
|---|---|---|
| **UbicaPRO / RepuestosPRO** | `ResolveTenant` + `BelongsToTenant` + `/admin` | Aislamiento por `tenant_id`, subdominios/dominios propios y alta de clubes. |
| **FarmaSede** | `ImageUploader.php` + `StoreShell.vue` + `useApi.ts` | Subida WebP a Cloudflare R2 (`<club_slug>/...`) y puente SSR/CSRF/CORS. |
| **FarmaSede** | `BcvRateService.php` + `SyncBcvRateCommand` | Tasa BCV oficial automática (DolarApi + respaldo `bcv.org.ve`) y scheduler diario. |
| **FarmaSede** | `CashShiftService.php` + `SaleTicketModal.vue` | Arqueo formal de caja por turno y ticket 80 mm / WhatsApp. |
| **FarmaSede** | `ExpenseController`, `PayrollController`, `OwnerDashboardController` | Gastos operativos, nómina con recibos y cierre mensual del dueño (`.xlsx`/PDF). |
| **FarmaSede** | `SimpleSpreadsheet.php` | Exportación `.xlsx` sin dependencias pesadas. |

### Lecciones aprendidas obligatorias (no repetir)
- **`ResolveTenant` antes de `SubstituteBindings`, `EnsureFrontendRequestsAreStateful` y `AuthenticatesRequests`** en `bootstrap/app.php`.
- **`ClubShell.vue` como componente, no `<NuxtLayout>` dentro de página pública** (evita SSR vacío al entrar directo por URL).
- **`features: { inlineStyles: false }` en `nuxt.config.ts`** para preservar meta Open Graph en WhatsApp.
- **Sin regex ni backslashes en `<template>` de Vue** (rompen `nuxt build`).
- **Compilar (`npx nuxt build`) con `npm run dev` cerrado** antes de desplegar.
- **Montos y tasas siempre en `decimal`**, nunca `float`.

---

## 8. Plan de desarrollo por fases

- **Fase 0 — Base Multi-Tenant, Auth y Panel Plataforma (~2 días):**
  - Scaffold `api/` (Laravel 13 + Sanctum + Pest) y `web/` (Nuxt 3 + Tailwind CSS) en puertos `8004`/`4004`.
  - Tabla `tenants` y `users`, middleware `ResolveTenant` + `BelongsToTenant`, `/admin` (`super_admin`), base de `/panel` y seeder demo `arenaspalas` (multi-deporte: Pickleball, Beach Tennis, Volley Beach + Pádel).
- **Fase 1 — Deportes, Canchas Multi-Deporte, Horarios Libres Públicos + WhatsApp y Agenda (~3–4 días):** *(MVP vendible de inmediato)*
  - CRUD `sports`, `courts`, `court_sport` (tarifas día/noche/fin de semana) y `court_blocks`.
  - Motor de disponibilidad anti-doble-reserva (`lockForUpdate` sobre `court_id`).
  - Web pública: portada del club + `/reservar` (grilla en vivo por deporte/fecha, selección por bloques, cálculo USD/Bs, copiar bloque y reserva por WhatsApp con pre-reserva temporal).
  - `/panel/agenda` con grilla diaria, reservas recurrentes/fijas y botón **"Copiar horarios libres de hoy"**.
- **Fase 2 — Servicios del Club + Carta Digital QR (Resto Bar / Pro Shop / Alquiler) (~2–3 días):**
  - CRUD `club_services`, `menu_categories`, `menu_items` con fotos WebP.
  - Web pública `/servicios` y `/menu` (optimizada para QR en mesas y móviles, con precios USD/Bs).
- **Fase 3 — POS Integrado (Cancha + Barra + Equipos), Caja por Turnos y Tasa BCV (~3 días):**
  - Cuentas abiertas/cerradas vinculadas a reservas o mesas, división entre jugadores, pagos mixtos USD/Bs, ticket 80 mm y WhatsApp.
  - `CashShiftService` (arqueo por turnos) + `BcvRateService` (`Sync BCV` + scheduler).
- **Fase 4 — Gastos, Nómina, Balance Mensual del Dueño y Torneos (~2–3 días):**
  - Gastos operativos/técnicos del club, nómina de profesores/staff con recibo imprimible/WhatsApp y Balance Mensual del Dueño exportable a `.xlsx`/PDF.
  - Respaldo automático `pg_dump` hacia R2.

---

## 9. Modelo comercial sugerido (Venezuela / Latam)

- **Setup inicial (marca, carga de canchas, tarifas, carta QR y capacitación):** **\$300 – \$600 USD** (pago único).
- **Mensualidad recurrente:**
  - **Plan Club Esencial (hasta 4 canchas + Web de horarios + WhatsApp + Agenda):** **\$60 USD/mes**.
  - **Plan Club Completo (canchas ilimitadas + Carta QR + POS Barra/Tienda + Caja + Nómina + Balance Dueño):** **\$100 – \$120 USD/mes** (o anual: paga 10 meses y recibe 12).
- **Comparativa ganadora:** una app nativa marca blanca (como 109 Apps) suele costar mucho más en setup y mensualidad, obliga a bajar una app de tienda y no incluye POS de barra, tasa BCV ni cierre financiero venezolano.
