<script setup lang="ts">
const config = useRuntimeConfig()
const baseDomain = config.public.baseDomain || 'localhost'

const demoClubs = [
  {
    name: 'Arenas Palas Club',
    subdomain: 'arenaspalas',
    style: 'Clásica Multi-Deporte',
    sports: 'Pickleball · Beach Tennis · Volley Beach · Pádel',
    image: '/images/hero-club.jpg',
    badgeBg: '#84cc16',
    badgeText: '#0f172a',
    description: 'Complejo híbrido de arena y pista con carta digital de comidas/cocteles, parque infantil y reservas por WhatsApp.',
    loginEmail: 'dueno@arenaspalas.com',
  },
  {
    name: 'Padel Sport Barinas',
    subdomain: 'padelsportbarinas',
    style: 'Estadio Pro Nocturno',
    sports: '4 Pistas Pádel Indoor · Beach Tennis',
    image: '/images/cancha-padel.jpg',
    badgeBg: '#0a1d4d',
    badgeText: '#c8f500',
    description: 'Club de pádel indoor enfocado en torneos eliminatorios FVP, academia por categorías y transmisión de partidos.',
    loginEmail: 'dueno@padelsportbarinas.com',
  },
  {
    name: 'Barinas Padel Club (BPC)',
    subdomain: 'barinaspadelclub',
    style: 'Editorial Luminosa',
    sports: '4 Pistas Pádel Techadas · Academia · Drink Padel',
    image: '/images/cancha-beach.jpg',
    badgeBg: '#152cf6',
    badgeText: '#ffffff',
    description: 'Estilo limpio en blanco y azul cobalto con enfoque en academia mensual de 12 clases y terraza social Drink Padel.',
    loginEmail: 'dueno@barinaspadelclub.com',
  },
]

const features = [
  {
    icon: 'lucide:smartphone',
    title: 'Web propia sin descargar apps',
    desc: 'Tus jugadores abren tu enlace desde Instagram o WhatsApp, ven bloques libres reales y reservan en segundos.',
  },
  {
    icon: 'lucide:calendar-days',
    title: 'Agenda Multi-Deporte',
    desc: 'Soporta canchas compartidas (ej. Beach Tennis y Volley en la misma arena) con bloques de 30, 60 o 90 minutos y control anti-doble-reserva.',
  },
  {
    icon: 'lucide:receipt',
    title: 'POS Cancha + Barra + Pro Shop',
    desc: 'Junta el alquiler de la cancha, palas y consumo de bebidas o comida en una sola cuenta, divide entre jugadores y cobra mixto en USD/Bs.',
  },
  {
    icon: 'lucide:refresh-cw',
    title: 'Tasa BCV al día',
    desc: 'Actualización oficial automática del BCV con cálculo instantáneo de tarifas y cuentas en dólares y bolívares.',
  },
  {
    icon: 'lucide:vault',
    title: 'Ingresos, Caja y Gastos',
    desc: 'Historial filtrable de cobros (Canchas vs. Barra), arqueo por turno de cajero y registro de gastos operativos del club.',
  },
  {
    icon: 'lucide:bar-chart-3',
    title: 'Nómina y Balance del Dueño',
    desc: 'Recibos de pago para profesores y personal listos para imprimir o enviar por WhatsApp, y cierre mensual exportable a Excel (.xlsx) y PDF.',
  },
]

function clubUrl(subdomain: string): string {
  return baseDomain === 'localhost'
    ? `http://${subdomain}.localhost:4004`
    : `https://${subdomain}.${baseDomain}`
}
</script>

<template>
  <div class="min-h-screen bg-white text-slate-900 flex flex-col">
    <!-- Header limpio -->
    <header class="sticky top-0 z-30 bg-slate-950/95 backdrop-blur border-b border-white/10 text-white">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <a href="#" class="flex items-center gap-2.5 shrink-0">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" fill="none" class="h-9 w-9">
            <rect x="2" y="2" width="44" height="44" rx="12" fill="#14b8a6" />
            <rect x="11" y="11" width="26" height="26" rx="4" stroke="#020617" stroke-width="2.6" />
            <line x1="24" y1="11" x2="24" y2="37" stroke="#020617" stroke-width="2.4" />
            <line x1="11" y1="24" x2="37" y2="24" stroke="#020617" stroke-width="2.2" stroke-dasharray="3 2" />
            <circle cx="31" cy="17" r="3.2" fill="#020617" />
          </svg>
          <span class="font-display font-black text-xl tracking-tight text-white">Club<span class="text-teal-400">Pro</span></span>
        </a>

        <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-slate-300">
          <a href="#demos" class="hover:text-white transition">Clubes Demo</a>
          <a href="#modulos" class="hover:text-white transition">Módulos</a>
          <a href="#planes" class="hover:text-white transition">Planes</a>
        </nav>

        <div class="flex items-center gap-2">
          <NuxtLink
            to="/panel/login"
            class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold text-slate-200 hover:bg-white/10 transition"
          >
            Iniciar sesión
          </NuxtLink>
          <NuxtLink
            to="/admin"
            class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-bold bg-teal-500 hover:bg-teal-400 text-slate-950 transition"
          >
            Plataforma
          </NuxtLink>
        </div>
      </div>
    </header>

    <main class="flex-1">
      <!-- Hero con fotografía real de canchas -->
      <section class="relative bg-slate-950 text-white overflow-hidden">
        <img
          src="/images/hero-club.jpg"
          alt="Canchas deportivas iluminadas"
          class="absolute inset-0 w-full h-full object-cover opacity-35"
        >
        <div class="absolute inset-0 bg-gradient-to-r from-slate-950 via-slate-950/85 to-slate-950/55" />

        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-24 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
          <div class="lg:col-span-7 space-y-6">
            <p class="text-xs font-bold uppercase tracking-widest text-teal-400">
              Software para Clubes Deportivos · Venezuela y Latam
            </p>

            <h1 class="font-display text-4xl sm:text-5xl font-black tracking-tight leading-[1.08]">
              Administra tus canchas de pádel, beach tennis y pickleball sin apps complicadas.
            </h1>

            <p class="text-slate-200 text-base sm:text-lg leading-relaxed max-w-2xl">
              Cada club recibe su propia web con horarios en vivo y reservas por WhatsApp, más un panel completo con agenda, POS de cancha + barra, tasa BCV automática, caja por turnos, nómina y cierre mensual del dueño.
            </p>

            <div class="flex flex-wrap items-center gap-3 pt-1">
              <a
                href="#demos"
                class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-teal-500 hover:bg-teal-400 text-slate-950 font-extrabold text-sm shadow-lg transition"
              >
                <span>Ver 3 clubes funcionando</span>
                <Icon name="lucide:arrow-down" class="w-4 h-4" />
              </a>
              <NuxtLink
                to="/panel/login"
                class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white font-bold text-sm transition"
              >
                <Icon name="lucide:layout-dashboard" class="w-4 h-4" />
                <span>Probar Panel Interno</span>
              </NuxtLink>
            </div>
          </div>

          <!-- Mosaico real de canchas -->
          <div class="lg:col-span-5 grid grid-cols-2 gap-3">
            <div class="col-span-2 rounded-2xl overflow-hidden border border-white/15 shadow-2xl h-52 relative">
              <img src="/images/cancha-padel.jpg" alt="Pistas de pádel" class="w-full h-full object-cover">
              <span class="absolute bottom-2.5 left-2.5 px-2.5 py-1 rounded-lg bg-slate-950/80 text-white text-[11px] font-bold">
                Pádel Indoor &amp; Exterior
              </span>
            </div>
            <div class="rounded-2xl overflow-hidden border border-white/15 shadow-xl h-36 relative">
              <img src="/images/cancha-beach.jpg" alt="Beach Tennis" class="w-full h-full object-cover">
              <span class="absolute bottom-2 left-2 px-2 py-0.5 rounded bg-slate-950/80 text-white text-[10px] font-bold">
                Beach Tennis
              </span>
            </div>
            <div class="rounded-2xl overflow-hidden border border-white/15 shadow-xl h-36 relative">
              <img src="/images/cancha-volley.jpg" alt="Volley Beach" class="w-full h-full object-cover">
              <span class="absolute bottom-2 left-2 px-2 py-0.5 rounded bg-slate-950/80 text-white text-[10px] font-bold">
                Volley Beach
              </span>
            </div>
          </div>
        </div>
      </section>

      <!-- Barra de beneficios clave sobre blanco -->
      <section class="border-b border-slate-200 bg-slate-50">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 grid grid-cols-2 lg:grid-cols-4 gap-4 text-center sm:text-left">
          <div class="flex items-center gap-3 justify-center sm:justify-start">
            <Icon name="lucide:globe" class="w-5 h-5 text-teal-600 shrink-0" />
            <span class="text-xs sm:text-sm font-bold text-slate-800">Sin descargas de App Store</span>
          </div>
          <div class="flex items-center gap-3 justify-center sm:justify-start">
            <Icon name="lucide:banknote" class="w-5 h-5 text-teal-600 shrink-0" />
            <span class="text-xs sm:text-sm font-bold text-slate-800">Tasa BCV + Pago Móvil / Zelle</span>
          </div>
          <div class="flex items-center gap-3 justify-center sm:justify-start">
            <Icon name="lucide:utensils" class="w-5 h-5 text-teal-600 shrink-0" />
            <span class="text-xs sm:text-sm font-bold text-slate-800">POS Cancha + Resto Bar</span>
          </div>
          <div class="flex items-center gap-3 justify-center sm:justify-start">
            <Icon name="lucide:file-spreadsheet" class="w-5 h-5 text-teal-600 shrink-0" />
            <span class="text-xs sm:text-sm font-bold text-slate-800">Cierre del Dueño en Excel</span>
          </div>
        </div>
      </section>

      <!-- 3 Clubes Demo en Vivo -->
      <section id="demos" class="max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-20">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
          <div>
            <p class="text-xs font-extrabold uppercase tracking-widest text-teal-700">Demos Reales en Vivo</p>
            <h2 class="mt-1 font-display text-3xl font-black text-slate-950">
              Cada club con su marca, colores y diseño propio
            </h2>
          </div>
          <p class="text-sm text-slate-500 max-w-md">
            Explora 3 estilos distintos funcionando sobre el mismo sistema multi-club.
          </p>
        </div>

        <div class="mt-10 grid grid-cols-1 md:grid-cols-3 gap-6">
          <div
            v-for="club in demoClubs"
            :key="club.subdomain"
            class="rounded-2xl border border-slate-200 bg-white overflow-hidden flex flex-col justify-between shadow-sm hover:shadow-lg transition"
          >
            <div>
              <div class="relative h-48 overflow-hidden bg-slate-900">
                <img :src="club.image" :alt="club.name" class="w-full h-full object-cover">
                <span
                  class="absolute top-3 left-3 px-3 py-1 rounded-full text-[11px] font-extrabold shadow"
                  :style="{ backgroundColor: club.badgeBg, color: club.badgeText }"
                >
                  {{ club.style }}
                </span>
              </div>
              <div class="p-5 space-y-2.5">
                <h3 class="font-display text-xl font-black text-slate-950">{{ club.name }}</h3>
                <p class="text-xs font-semibold text-teal-700">{{ club.sports }}</p>
                <p class="text-sm text-slate-600 leading-relaxed">{{ club.description }}</p>
                <p class="text-[11px] font-mono text-slate-500 bg-slate-50 rounded-lg px-3 py-2 border border-slate-200">
                  Panel: {{ club.loginEmail }} · password
                </p>
              </div>
            </div>
            <div class="px-5 pb-5">
              <a
                :href="clubUrl(club.subdomain)"
                target="_blank"
                rel="noopener"
                class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition"
              >
                <span>Abrir Web Pública</span>
                <Icon name="lucide:external-link" class="w-3.5 h-3.5" />
              </a>
            </div>
          </div>
        </div>
      </section>

      <!-- Módulos -->
      <section id="modulos" class="bg-slate-50 border-y border-slate-200 py-16 sm:py-20">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">
          <div class="max-w-2xl">
            <p class="text-xs font-extrabold uppercase tracking-widest text-teal-700">Operación Completa</p>
            <h2 class="mt-1 font-display text-3xl font-black text-slate-950">
              Todo tu club organizado en una sola plataforma
            </h2>
          </div>

          <div class="mt-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <div
              v-for="feat in features"
              :key="feat.title"
              class="rounded-2xl bg-white border border-slate-200 p-6 shadow-sm"
            >
              <div class="w-10 h-10 rounded-xl bg-teal-50 border border-teal-200 flex items-center justify-center text-teal-700">
                <Icon :name="feat.icon" class="w-5 h-5" />
              </div>
              <h3 class="mt-4 font-display font-bold text-base text-slate-950">{{ feat.title }}</h3>
              <p class="mt-2 text-sm text-slate-600 leading-relaxed">{{ feat.desc }}</p>
            </div>
          </div>
        </div>
      </section>

      <!-- Planes -->
      <section id="planes" class="max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-20">
        <div class="text-center max-w-2xl mx-auto">
          <p class="text-xs font-extrabold uppercase tracking-widest text-teal-700">Planes Mensuales</p>
          <h2 class="mt-1 font-display text-3xl font-black text-slate-950">
            Sin comisiones por reserva ni sorpresas
          </h2>
          <p class="mt-2 text-sm text-slate-500">
            Pagas una tarifa fija mensual por tu club. Incluye soporte, actualizaciones y respaldos diarios.
          </p>
        </div>

        <div class="mt-10 grid grid-cols-1 md:grid-cols-2 gap-6 max-w-4xl mx-auto">
          <div class="rounded-2xl bg-white border border-slate-200 p-8 flex flex-col justify-between shadow-sm">
            <div>
              <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Plan Club Esencial</p>
              <p class="mt-3 font-display text-4xl font-black text-slate-950">
                $60 <span class="text-sm font-medium text-slate-500">/ mes</span>
              </p>
              <p class="mt-2 text-sm text-slate-600">Ideal para clubes de hasta 4 canchas que quieren digitalizar reservas y horarios.</p>
              <ul class="mt-6 space-y-2.5 text-sm text-slate-700">
                <li class="flex items-center gap-2"><Icon name="lucide:check" class="w-4 h-4 text-teal-600" /> Web propia con tu logo y colores</li>
                <li class="flex items-center gap-2"><Icon name="lucide:check" class="w-4 h-4 text-teal-600" /> Horarios en vivo + reserva por WhatsApp</li>
                <li class="flex items-center gap-2"><Icon name="lucide:check" class="w-4 h-4 text-teal-600" /> Agenda visual diaria y bloqueos fijos</li>
                <li class="flex items-center gap-2"><Icon name="lucide:check" class="w-4 h-4 text-teal-600" /> Tasa BCV automática</li>
              </ul>
            </div>
            <NuxtLink
              to="/panel/login"
              class="mt-8 w-full inline-flex items-center justify-center px-5 py-3 rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-900 text-sm font-bold transition"
            >
              Entrar a Demo
            </NuxtLink>
          </div>

          <div class="rounded-2xl bg-slate-950 text-white border-2 border-teal-500 p-8 flex flex-col justify-between shadow-xl">
            <div>
              <div class="flex items-center justify-between">
                <p class="text-xs font-bold uppercase tracking-wider text-teal-400">Plan Club Completo</p>
                <span class="px-2.5 py-0.5 rounded-full bg-teal-500 text-slate-950 text-[10px] font-black uppercase">
                  Más elegido
                </span>
              </div>
              <p class="mt-3 font-display text-4xl font-black text-white">
                $100 <span class="text-sm font-medium text-slate-400">/ mes</span>
              </p>
              <p class="mt-2 text-sm text-slate-300">Control total de canchas, resto bar, caja por turnos, gastos, nómina y cierre del dueño.</p>
              <ul class="mt-6 space-y-2.5 text-sm text-slate-100">
                <li class="flex items-center gap-2"><Icon name="lucide:check" class="w-4 h-4 text-teal-400" /> Canchas y deportes ilimitados</li>
                <li class="flex items-center gap-2"><Icon name="lucide:check" class="w-4 h-4 text-teal-400" /> Carta Digital, Servicios y Pro Shop</li>
                <li class="flex items-center gap-2"><Icon name="lucide:check" class="w-4 h-4 text-teal-400" /> POS Integrado (Cancha + Barra + División)</li>
                <li class="flex items-center gap-2"><Icon name="lucide:check" class="w-4 h-4 text-teal-400" /> Ingresos, Caja por Turnos, Gastos y Nómina</li>
                <li class="flex items-center gap-2"><Icon name="lucide:check" class="w-4 h-4 text-teal-400" /> Balance Mensual del Dueño (.xlsx y PDF)</li>
              </ul>
            </div>
            <NuxtLink
              to="/admin"
              class="mt-8 w-full inline-flex items-center justify-center px-5 py-3 rounded-xl bg-teal-500 hover:bg-teal-400 text-slate-950 text-sm font-extrabold transition"
            >
              Administrar Clubes
            </NuxtLink>
          </div>
        </div>
      </section>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-950 text-slate-400 border-t border-white/10 py-10">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
        <div class="flex items-center gap-2.5">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" fill="none" class="h-7 w-7">
            <rect x="2" y="2" width="44" height="44" rx="12" fill="#14b8a6" />
            <rect x="11" y="11" width="26" height="26" rx="4" stroke="#020617" stroke-width="2.6" />
            <line x1="24" y1="11" x2="24" y2="37" stroke="#020617" stroke-width="2.4" />
            <line x1="11" y1="24" x2="37" y2="24" stroke="#020617" stroke-width="2.2" stroke-dasharray="3 2" />
            <circle cx="31" cy="17" r="3.2" fill="#020617" />
          </svg>
          <span class="font-display font-black text-base text-white">Club<span class="text-teal-400">Pro</span></span>
          <span>· Desarrollado por <strong class="text-white">CrownSystems</strong></span>
        </div>
        <div class="flex items-center gap-5">
          <NuxtLink to="/panel/login" class="hover:text-white transition">Panel del Club</NuxtLink>
          <NuxtLink to="/admin" class="hover:text-white transition">Admin Plataforma</NuxtLink>
        </div>
      </div>
    </footer>
  </div>
</template>
