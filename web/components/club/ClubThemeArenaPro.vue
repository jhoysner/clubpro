<script setup lang="ts">
import type { Tenant } from '~/types/clubpro'

const props = defineProps<{
  club: Tenant & { logo_url?: string | null; cover_url?: string | null }
}>()

const primaryColor = computed(() => props.club.primary_color || '#c8f500')
const secondaryColor = computed(() => props.club.secondary_color || '#0a1d4d')

function isLightHex(hex: string): boolean {
  const clean = hex.replace('#', '')
  if (clean.length !== 6) return false
  const r = parseInt(clean.slice(0, 2), 16)
  const g = parseInt(clean.slice(2, 4), 16)
  const b = parseInt(clean.slice(4, 6), 16)
  return (r * 299 + g * 587 + b * 114) / 1000 > 155
}

const primaryTextColor = computed(() => (isLightHex(primaryColor.value) ? '#0a1d4d' : '#ffffff'))
const liveSports = computed(() => (props.club.sports ?? []) as any[])
const featuredMenu = computed(() => ((props.club as any).featured_menu ?? []) as any[])
const highlights = computed(() => props.club.landing_config?.highlights ?? [])
const totalCourts = computed(() => liveSports.value.reduce((acc, s) => acc + Number(s.courts_count || 0), 0))

const formattedRate = computed(() => {
  const num = Number(props.club.exchange_rate || 0)
  return num > 0 ? num.toFixed(2) : null
})

const whatsappHref = computed(() => {
  if (!props.club.whatsapp) return null
  const text = encodeURIComponent(`Hola ${props.club.name}, quiero consultar horarios disponibles.`)
  return `https://wa.me/${props.club.whatsapp}?text=${text}`
})
</script>

<template>
  <div class="bg-slate-950 text-white">
    <!-- Hero Full-Bleed Centrado (Estilo Estadio Pro) -->
    <section class="relative min-h-[540px] flex items-center justify-center overflow-hidden">
      <img
        v-if="club.cover_url"
        :src="club.cover_url"
        :alt="club.name"
        class="absolute inset-0 w-full h-full object-cover opacity-40 scale-105"
      >
      <div
        class="absolute inset-0"
        :style="{
          background: `radial-gradient(circle at top center, ${secondaryColor}bb 0%, #020617 85%)`,
        }"
      />

      <div class="relative max-w-4xl mx-auto px-4 sm:px-6 py-20 text-center">
        <span
          class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-extrabold uppercase tracking-widest shadow-lg"
          :style="{ backgroundColor: primaryColor, color: primaryTextColor }"
        >
          <Icon name="lucide:zap" class="w-3.5 h-3.5" />
          <span>{{ club.city || 'Barinas' }} · Reservas Online en Vivo</span>
        </span>

        <h1 class="mt-6 font-display text-4xl sm:text-6xl font-black uppercase tracking-tight leading-none">
          {{ club.name }}
        </h1>

        <p class="mt-5 text-base sm:text-xl text-slate-200 max-w-2xl mx-auto leading-relaxed">
          {{ club.landing_config?.tagline || 'Pistas profesionales, torneos y el mejor ambiente deportivo.' }}
        </p>

        <div class="mt-9 flex flex-wrap items-center justify-center gap-3">
          <NuxtLink
            to="/reservar"
            class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full font-extrabold text-sm uppercase tracking-wide shadow-xl hover:scale-[1.02] transition"
            :style="{ backgroundColor: primaryColor, color: primaryTextColor }"
          >
            <Icon name="lucide:calendar-check" class="w-5 h-5" />
            <span>Reservar Cancha Ahora</span>
          </NuxtLink>

          <a
            v-if="whatsappHref"
            :href="whatsappHref"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full font-bold text-sm border border-white/25 bg-white/5 hover:bg-white/15 backdrop-blur-sm transition"
          >
            <Icon name="lucide:message-circle" class="w-4 h-4" />
            <span>Escribir al WhatsApp</span>
          </a>
        </div>
      </div>
    </section>

    <!-- Barra Flotante de Métricas del Club -->
    <section class="max-w-5xl mx-auto px-4 sm:px-6 -mt-10 relative z-10">
      <div
        class="rounded-2xl border border-white/15 shadow-2xl grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 lg:divide-x divide-white/10 backdrop-blur-md"
        :style="{ backgroundColor: `${secondaryColor}f2` }"
      >
        <div class="p-5 text-center">
          <p class="font-display text-2xl font-black" :style="{ color: primaryColor }">{{ totalCourts }}</p>
          <p class="text-xs text-slate-300 mt-0.5 uppercase tracking-wider">Canchas Activas</p>
        </div>
        <div class="p-5 text-center">
          <p class="font-display text-2xl font-black" :style="{ color: primaryColor }">{{ liveSports.length }}</p>
          <p class="text-xs text-slate-300 mt-0.5 uppercase tracking-wider">Disciplinas</p>
        </div>
        <div class="p-5 text-center">
          <p class="font-display text-2xl font-black text-white">
            {{ formattedRate ? `Bs. ${formattedRate}` : 'BCV' }}
          </p>
          <p class="text-xs text-slate-300 mt-0.5 uppercase tracking-wider">Tasa Oficial BCV</p>
        </div>
        <div class="p-5 text-center">
          <p class="font-display text-sm font-bold text-white leading-snug pt-1">
            {{ club.schedule_text || 'Todos los días' }}
          </p>
          <p class="text-xs text-slate-300 mt-0.5 uppercase tracking-wider">Horario</p>
        </div>
      </div>
    </section>

    <!-- Disciplinas en Tarjetas Panorámicas Grandes (2 columnas) -->
    <section id="deportes" class="max-w-6xl mx-auto px-4 sm:px-6 py-16">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
          <p class="text-xs font-extrabold uppercase tracking-widest" :style="{ color: primaryColor }">
            Nuestras Pistas
          </p>
          <h2 class="mt-1 font-display text-3xl font-black text-white">
            Selecciona tu disciplina y juega hoy
          </h2>
        </div>
        <NuxtLink
          to="/reservar"
          class="inline-flex items-center gap-1.5 text-sm font-bold hover:opacity-80"
          :style="{ color: primaryColor }"
        >
          <span>Ver grilla completa</span>
          <Icon name="lucide:arrow-right" class="w-4 h-4" />
        </NuxtLink>
      </div>

      <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6">
        <NuxtLink
          v-for="sport in liveSports"
          :key="sport.id"
          :to="`/reservar?sport=${sport.slug}`"
          class="group relative rounded-3xl overflow-hidden min-h-[260px] flex flex-col justify-end p-6 border border-white/15 shadow-xl"
        >
          <img
            v-if="sport.image_url"
            :src="sport.image_url"
            :alt="sport.name"
            class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition duration-500"
          >
          <div
            class="absolute inset-0"
            :style="{
              background: `linear-gradient(180deg, ${secondaryColor}33 0%, ${secondaryColor}ee 95%)`,
            }"
          />
          <div class="relative flex items-end justify-between gap-4">
            <div>
              <span
                class="inline-block px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider"
                :style="{ backgroundColor: primaryColor, color: primaryTextColor }"
              >
                {{ sport.courts_count }} {{ sport.courts_count === 1 ? 'cancha' : 'canchas' }}
              </span>
              <h3 class="mt-3 font-display text-2xl sm:text-3xl font-black text-white">
                {{ sport.name }}
              </h3>
              <p v-if="sport.min_price_usd" class="mt-1 text-sm text-slate-200 font-semibold">
                Desde ${{ sport.min_price_usd }} / hora
              </p>
            </div>
            <span
              class="w-12 h-12 rounded-full flex items-center justify-center shrink-0 group-hover:translate-x-1 transition"
              :style="{ backgroundColor: primaryColor, color: primaryTextColor }"
            >
              <Icon name="lucide:arrow-right" class="w-5 h-5" />
            </span>
          </div>
        </NuxtLink>
      </div>
    </section>

    <!-- Experiencia / Beneficios en Bloque Bento -->
    <section v-if="highlights.length" class="max-w-6xl mx-auto px-4 sm:px-6 pb-16">
      <div
        class="rounded-3xl p-8 sm:p-10 border border-white/10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center"
        :style="{ backgroundColor: secondaryColor }"
      >
        <div class="lg:col-span-5">
          <p class="text-xs font-extrabold uppercase tracking-widest" :style="{ color: primaryColor }">
            Experiencia {{ club.name }}
          </p>
          <h2 class="mt-2 font-display text-2xl sm:text-3xl font-black text-white">
            Diseñado para competir y compartir
          </h2>
          <p v-if="club.landing_config?.description" class="mt-3 text-sm text-slate-300 leading-relaxed">
            {{ club.landing_config.description }}
          </p>
          <div class="mt-6 flex flex-wrap gap-2.5">
            <NuxtLink
              v-if="club.features?.services"
              to="/servicios"
              class="px-5 py-2.5 rounded-full text-xs font-extrabold uppercase tracking-wide"
              :style="{ backgroundColor: primaryColor, color: primaryTextColor }"
            >
              Ver Torneos y Academia
            </NuxtLink>
            <NuxtLink
              v-if="club.features?.menu_bar"
              to="/menu"
              class="px-5 py-2.5 rounded-full text-xs font-bold uppercase tracking-wide border border-white/25 text-white hover:bg-white/10"
            >
              Explorar Resto Bar
            </NuxtLink>
          </div>
        </div>

        <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div
            v-for="(item, idx) in highlights"
            :key="item"
            class="rounded-2xl bg-slate-950/60 border border-white/10 p-4 flex items-start gap-3"
          >
            <span
              class="w-7 h-7 rounded-lg flex items-center justify-center font-display font-black text-xs shrink-0"
              :style="{ backgroundColor: primaryColor, color: primaryTextColor }"
            >
              0{{ idx + 1 }}
            </span>
            <p class="text-sm text-slate-200 font-medium leading-snug">{{ item }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Carta y Pro Shop en Tarjetas Horizontales (2 columnas) -->
    <section v-if="club.features?.menu_bar && featuredMenu.length" class="max-w-6xl mx-auto px-4 sm:px-6 pb-20">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
          <p class="text-xs font-extrabold uppercase tracking-widest" :style="{ color: primaryColor }">
            Tercer Tiempo &amp; Pro Shop
          </p>
          <h2 class="mt-1 font-display text-2xl sm:text-3xl font-black text-white">
            Comida, bebidas frías y equipamiento
          </h2>
        </div>
        <NuxtLink
          to="/menu"
          class="inline-flex items-center gap-1.5 text-sm font-bold hover:opacity-80"
          :style="{ color: primaryColor }"
        >
          <span>Abrir Carta Completa</span>
          <Icon name="lucide:arrow-right" class="w-4 h-4" />
        </NuxtLink>
      </div>

      <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4">
        <NuxtLink
          v-for="item in featuredMenu"
          :key="item.id"
          to="/menu"
          class="group rounded-2xl bg-slate-900 border border-white/10 hover:border-white/30 overflow-hidden flex items-center gap-4 p-3 transition"
        >
          <img
            :src="item.image_url"
            :alt="item.name"
            class="w-24 h-24 rounded-xl object-cover shrink-0 group-hover:scale-105 transition"
          >
          <div class="min-w-0 flex-1">
            <p v-if="item.category_name" class="text-[10px] font-bold uppercase tracking-wider" :style="{ color: primaryColor }">
              {{ item.category_name }}
            </p>
            <h3 class="font-display font-bold text-base text-white truncate">{{ item.name }}</h3>
            <p v-if="item.description" class="text-xs text-slate-400 line-clamp-2 mt-0.5">{{ item.description }}</p>
          </div>
          <div class="text-right pr-2 shrink-0">
            <p class="font-display font-black text-lg" :style="{ color: primaryColor }">${{ item.price_usd }}</p>
            <p v-if="formattedRate" class="text-[11px] text-slate-400">
              Bs. {{ (Number(item.price_usd) * Number(formattedRate)).toFixed(2) }}
            </p>
          </div>
        </NuxtLink>
      </div>
    </section>
  </div>
</template>
